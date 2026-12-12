<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\Assignment;
use App\Models\Client;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\ApprovalRequest;
use App\Services\ActivityLogService;
use App\Services\DriverLicenseValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class TripController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /*
    |--------------------------------------------------------------------------
    | Trip Management
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;

        $query = Trip::with([
            'assignment',
            'client',
            'vehicle',
            'driver',
        ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('trip_no', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($clientQuery) use ($search) {
                        $clientQuery->where('client_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {
                        $vehicleQuery->where(function ($vehicleSearch) use ($search) {
                            $vehicleSearch
                                ->where('plate_number', 'like', "%{$search}%")
                                ->orWhere('vehicle_number', 'like', "%{$search}%");
                        });
                    })
                    ->orWhereHas('driver', function ($driverQuery) use ($search) {
                        $driverQuery->where('driver_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $trips = $query->latest()->get();

        return view('trips.index', compact('trips', 'search', 'status'));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Trip
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $assignments = Assignment::with([
            'client',
            'vehicle',
            'driver',
        ])
            ->whereIn('status', ['Planned', 'Assigned', 'Active'])
            ->latest()
            ->get();

        $clients = Client::where('status', 'Active')
            ->orderBy('client_name')
            ->get();

        $vehicles = Vehicle::whereNotIn('status', [
            'Maintenance',
            'Inactive',
            'Archived',
        ])
            ->orderBy('plate_number')
            ->get();

        $drivers = Driver::whereNotIn('employment_status', [
            'Inactive',
            'Archived',
        ])
            ->orderBy('driver_name')
            ->get();

        return view('trips.create', compact(
            'assignments',
            'clients',
            'vehicles',
            'drivers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Store Trip - No Approval Required
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->tripValidationRules(),
            $this->tripValidationMessages()
        );

        $licenseWarning = null;

        if (!empty($validated['driver_id'])) {
            $licenseWarning = app(DriverLicenseValidationService::class)
                ->check(
                    $validated['driver_id'],
                    Carbon::parse($validated['trip_start'])->toDateString()
                );
        }

        $this->validateTripResourceConflicts($validated);

        $validated['trip_no'] = $this->generateTripNumber();

        if ($request->hasFile('pod_file')) {
            $validated['pod_file'] = $request->file('pod_file')
                ->store('trips/pod', 'public');
        }

        // The workflow controls status; ignore any submitted status.
        $validated['status'] = (
            !empty($validated['driver_id'])
            && !empty($validated['vehicle_id'])
        ) ? 'Assigned' : 'Planned';

        $trip = Trip::create($validated);

        $this->activityLogService->created(
            module: 'Trips',
            subject: $trip,
            description: "Created trip {$trip->trip_no} with status {$trip->status}."
        );

        $successMessage = $trip->status === 'Assigned'
            ? 'Trip created successfully and automatically marked as Assigned.'
            : 'Trip created successfully in Planned status.';

        $redirect = redirect('/trips')->with('success', $successMessage);

        if ($licenseWarning) {
            $redirect->with('warning', $licenseWarning);
        }

        return $redirect;
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Trip Number
    |--------------------------------------------------------------------------
    */

    private function generateTripNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "AST-TRP-{$year}-";

        $lastTrip = Trip::where('trip_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->first();

        $nextNumber = $lastTrip
            ? (int) substr($lastTrip->trip_no, -5) + 1
            : 1;

        return $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }

    /*
    |--------------------------------------------------------------------------
    | Shared Trip Validation Rules
    |--------------------------------------------------------------------------
    */

    private function tripValidationRules(): array
    {
        return [
            'assignment_id' => [
                'nullable',
                'exists:assignments,id',
            ],

            'client_id' => [
                'required',
                'exists:clients,id',
            ],

            'vehicle_id' => [
                'nullable',
                'exists:vehicles,id',
            ],

            'driver_id' => [
                'nullable',
                'exists:drivers,id',
            ],

            'trip_start' => [
                'required',
                'date',
            ],

            'trip_end' => [
                'nullable',
                'date',
                'after_or_equal:trip_start',

                function ($attribute, $value, $fail) {
                    if (!$value) {
                        return;
                    }

                    $end = Carbon::parse($value);

                    if ($end->lt(today())) {
                        $fail(
                            'Trip end date must be today or a future date.'
                        );
                    }
                },
            ],

            'loading_point' => [
                'required',
                'string',
                'max:255',
                'regex:/\S/',
            ],

            'unloading_point' => [
                'required',
                'string',
                'max:255',
                'regex:/\S/',
            ],

            'rate' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
                'regex:/^\d{1,8}(\.\d{1,2})?$/',
            ],

            'freight_amount' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
                'regex:/^\d{1,8}(\.\d{1,2})?$/',
            ],

            'pod_file' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            // Status is handled separately by the workflow.
            'status' => [
                'sometimes',
                'nullable',
                Rule::in([
                    'Planned',
                    'Assigned',
                    'In Transit',
                    'Delivered',
                    'Closed',
                    'Cancelled',
                    'Suspended',
                ]),
            ],

            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'remarks' => [
                'nullable',
                'string',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validation Messages
    |--------------------------------------------------------------------------
    */

    private function tripValidationMessages(): array
    {
        return [
            'assignment_id.exists' =>
                'The selected assignment is invalid or no longer exists.',

            'client_id.required' =>
                'Please select a client.',

            'client_id.exists' =>
                'The selected client is invalid or no longer exists.',

            'vehicle_id.exists' =>
                'The selected vehicle is invalid or no longer exists.',

            'driver_id.exists' =>
                'The selected driver is invalid or no longer exists.',

            'trip_start.required' =>
                'Trip start date and time is required.',

            'trip_start.date' =>
                'Please enter a valid trip start date and time.',

            'trip_end.date' =>
                'Please enter a valid trip end date and time.',

            'trip_end.after_or_equal' =>
                'Trip end date and time cannot be earlier than the trip start date and time.',

            'loading_point.required' =>
                'Loading point is required.',

            'unloading_point.required' =>
                'Unloading point is required.',

            'loading_point.regex' =>
                'Please enter a valid loading point.',

            'unloading_point.regex' =>
                'Please enter a valid unloading point.',

            'loading_point.max' =>
                'Loading point cannot exceed 255 characters.',

            'unloading_point.max' =>
                'Unloading point cannot exceed 255 characters.',

            'rate.required' =>
                'Rate is required.',

            'rate.numeric' =>
                'Rate must be a valid number.',

            'rate.min' =>
                'Rate must be zero or greater.',

            'rate.max' =>
                'Rate exceeds the maximum allowed business limit.',

            'rate.regex' =>
                'Rate can have up to 8 digits before the decimal and 2 decimal places.',

            'freight_amount.required' =>
                'Freight amount is required.',

            'freight_amount.numeric' =>
                'Freight amount must be a valid number.',

            'freight_amount.min' =>
                'Freight amount must be zero or greater.',

            'freight_amount.max' =>
                'Freight amount exceeds the maximum allowed business limit.',

            'freight_amount.regex' =>
                'Freight amount can have up to 8 digits before the decimal and 2 decimal places.',

            'pod_file.mimes' =>
                'POD file must be a PDF, JPG, JPEG or PNG file.',

            'pod_file.max' =>
                'POD file size cannot exceed 5 MB.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Driver & Vehicle Conflict Validation
    |--------------------------------------------------------------------------
    */

    private function validateTripResourceConflicts(
        array $data,
        ?int $ignoreTripId = null
    ): void {
        $tripStart = Carbon::parse($data['trip_start']);

        $tripEnd = !empty($data['trip_end'])
            ? Carbon::parse($data['trip_end'])
            : null;

        $tripStartDate = $tripStart->toDateString();
        $tripEndDate = $tripEnd?->toDateString();

        /*
        |--------------------------------------------------------------------------
        | Assignment Conflict Query
        |--------------------------------------------------------------------------
        */

        $assignmentQuery = Assignment::query()
            ->whereIn('status', [
                'Planned',
                'Active',
                'Assigned',
                'In Transit',
                'Delivered',
                'Suspended',
            ])
            ->whereNotNull('start_date')
            ->where(function ($query) use ($tripEndDate) {
                if ($tripEndDate !== null) {
                    $query->whereDate('start_date', '<=', $tripEndDate);
                }
            })
            ->where(function ($query) use ($tripStartDate) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $tripStartDate);
            });

        if (!empty($data['assignment_id'])) {
            $assignmentQuery->where(
                'id',
                '!=',
                $data['assignment_id']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Existing Trip Conflict Query
        |--------------------------------------------------------------------------
        */

        $existingTripQuery = Trip::query()
            ->whereIn('status', [
                'Planned',
                'Assigned',
                'In Transit',
                'Delivered',
                'Suspended',
            ])
            ->where(function ($query) use ($tripEnd) {
                if ($tripEnd !== null) {
                    $query->where('trip_start', '<', $tripEnd);
                }
            })
            ->where(function ($query) use ($tripStart) {
                $query->whereNull('trip_end')
                    ->orWhere('trip_end', '>', $tripStart);
            });

        if ($ignoreTripId !== null) {
            $existingTripQuery->where('id', '!=', $ignoreTripId);
        }

        /*
        |--------------------------------------------------------------------------
        | Driver Conflict
        |--------------------------------------------------------------------------
        */

        if (!empty($data['driver_id'])) {
            $driverAssignmentConflict = (clone $assignmentQuery)
                ->where('driver_id', $data['driver_id'])
                ->exists();

            $driverTripConflict = (clone $existingTripQuery)
                ->where('driver_id', $data['driver_id'])
                ->exists();

            if ($driverAssignmentConflict || $driverTripConflict) {
                throw ValidationException::withMessages([
                    'driver_id' =>
                        'This driver is already assigned to another trip/assignment on the selected date. Please select another driver or change the date.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Vehicle Conflict
        |--------------------------------------------------------------------------
        */

        if (!empty($data['vehicle_id'])) {
            $vehicleAssignmentConflict = (clone $assignmentQuery)
                ->where('vehicle_id', $data['vehicle_id'])
                ->exists();

            $vehicleTripConflict = (clone $existingTripQuery)
                ->where('vehicle_id', $data['vehicle_id'])
                ->exists();

            if ($vehicleAssignmentConflict || $vehicleTripConflict) {
                throw ValidationException::withMessages([
                    'vehicle_id' =>
                        'This vehicle is already allocated to another trip/assignment on the selected date. Please select another vehicle or change the date.',
                ]);
            }
        }
    }
    /*
    |--------------------------------------------------------------------------
    | Show Trip
    |--------------------------------------------------------------------------
    */

    public function show(string $id)
    {
        $trip = Trip::with([
            'assignment',
            'client',
            'vehicle',
            'driver',
        ])->findOrFail($id);

        return view('trips.show', compact('trip'));
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Trip
    |--------------------------------------------------------------------------
    */

    public function edit(string $id)
    {
        $trip = Trip::findOrFail($id);

        if (in_array($trip->status, ['Delivered', 'Closed'], true)) {
            return redirect('/trips')->with(
                'error',
                'Delivered and Closed trips cannot be edited.'
            );
        }

        $pendingRequest = ApprovalRequest::where(
            'requestable_type',
            Trip::class
        )
            ->where('requestable_id', $trip->id)
            ->where('status', 'Pending')
            ->exists();

        if ($pendingRequest) {
            return redirect('/trips')->with(
                'error',
                'This trip already has a pending approval request.'
            );
        }

        $assignments = Assignment::with([
            'client',
            'vehicle',
            'driver',
        ])
            ->whereIn('status', ['Planned', 'Assigned', 'Active'])
            ->latest()
            ->get();

        $clients = Client::where('status', 'Active')
            ->orderBy('client_name')
            ->get();

        $vehicles = Vehicle::whereNotIn('status', [
            'Maintenance',
            'Inactive',
            'Archived',
        ])
            ->orderBy('plate_number')
            ->get();

        $drivers = Driver::whereNotIn('employment_status', [
            'Inactive',
            'Archived',
        ])
            ->orderBy('driver_name')
            ->get();

        return view('trips.edit', compact(
            'trip',
            'assignments',
            'clients',
            'vehicles',
            'drivers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Update Trip
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, string $id)
    {
        $trip = Trip::findOrFail($id);

        if (in_array($trip->status, ['Delivered', 'Closed'], true)) {
            return redirect('/trips')->with(
                'error',
                'Delivered and Closed trips cannot be updated.'
            );
        }

        $pendingRequest = ApprovalRequest::where(
            'requestable_type',
            Trip::class
        )
            ->where('requestable_id', $trip->id)
            ->where('status',
                'Pending'
            )
            ->exists();

        if ($pendingRequest) {
            return redirect('/trips')->with(
                'error',
                'This trip already has a pending approval request.'
            );
        }

        $requestedStatus = $request->input('status');

        /*
        |--------------------------------------------------------------------------
        | Cancelled / Suspended - Admin Approval Required
        |--------------------------------------------------------------------------
        */

        if (in_array($requestedStatus, ['Cancelled', 'Suspended'], true)) {
            $validated = $request->validate([
                'status' => [
                    'required',
                    Rule::in(['Cancelled', 'Suspended']),
                ],
                'reason' => [
                    'required',
                    'string',
                    'max:2000',
                ],
            ]);

            ApprovalRequest::create([
                'request_type' => 'Trip',
                'requestable_id' => $trip->id,
                'requestable_type' => Trip::class,
                'requested_by' => Auth::id(),
                'reason' => $validated['reason'],
                'changes' => [
                    'status' => $validated['status'],
                ],
                'status' => 'Pending',
            ]);

            return redirect('/trips')->with(
                'success',
                'Trip status change submitted for Admin approval.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Delivered - POD and Admin Approval Required
        |--------------------------------------------------------------------------
        */

        if ($requestedStatus === 'Delivered') {
            $validated = $request->validate([
                'status' => [
                    'required',
                    Rule::in(['Delivered']),
                ],
                'pod_file' => [
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png',
                    'max:5120',
                ],
                'reason' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]);

            $path = $request->file('pod_file')
                ->store('trips/pod', 'public');

            try {
                ApprovalRequest::create([
                    'request_type' => 'Trip',
                    'requestable_id' => $trip->id,
                    'requestable_type' => Trip::class,
                    'requested_by' => Auth::id(),
                    'reason' => $validated['reason']
                        ?? 'Proof of Delivery submitted for approval.',
                    'changes' => [
                        'status' => 'Delivered',
                        'pod_file' => $path,
                    ],
                    'status' => 'Pending',
                ]);
            } catch (\Throwable $e) {
                Storage::disk('public')->delete($path);
                throw $e;
            }

            return redirect('/trips')->with(
                'success',
                'Proof of Delivery submitted. Trip will be marked Delivered after Admin approval.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Normal Updates - No Approval Required
        |--------------------------------------------------------------------------
        */

        // Prevent direct status changes through ordinary edits.
        $request->request->remove('status');

        $validated = $request->validate(
            $this->tripValidationRules(),
            $this->tripValidationMessages()
        );

        $licenseWarning = null;

        if (!empty($validated['driver_id'])) {
            $licenseWarning = app(DriverLicenseValidationService::class)
                ->check(
                    $validated['driver_id'],
                    Carbon::parse($validated['trip_start'])->toDateString()
                );
        }

        $this->validateTripResourceConflicts(
            $validated,
            (int) $trip->id
        );

        $newPodPath = null;

        if ($request->hasFile('pod_file')) {
            $newPodPath = $request->file('pod_file')
                ->store('trips/pod', 'public');

            $validated['pod_file'] = $newPodPath;
        } else {
            unset($validated['pod_file']);
        }

        /*
         * Only Planned and Assigned can switch automatically
         * when Driver and Vehicle are selected or removed.
         * Other existing statuses remain unchanged.
         */
        if (in_array($trip->status, ['Planned', 'Assigned'], true)) {
            $validated['status'] = (
                !empty($validated['driver_id'])
                && !empty($validated['vehicle_id'])
            ) ? 'Assigned' : 'Planned';
        } else {
            $validated['status'] = $trip->status;
        }

        $oldValues = $trip->getAttributes();

        try {
            $trip->update($validated);
        } catch (\Throwable $e) {
            if ($newPodPath) {
                Storage::disk('public')->delete($newPodPath);
            }

            throw $e;
        }

        if (
            $newPodPath
            && !empty($oldValues['pod_file'])
        ) {
            Storage::disk('public')->delete($oldValues['pod_file']);
        }

        $this->activityLogService->updated(
            module: 'Trips',
            subject: $trip,
            oldValues: $oldValues,
            newValues: $trip->getAttributes(),
            description: "Updated trip {$trip->trip_no}."
        );

        $redirect = redirect('/trips')->with(
            'success',
            'Trip updated successfully.'
        );

        if ($licenseWarning) {
            $redirect->with('warning', $licenseWarning);
        }

        return $redirect;
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Trip
    |--------------------------------------------------------------------------
    */

    public function destroy(string $id)
    {
        $trip = Trip::findOrFail($id);

        if (in_array($trip->status, [
            'In Transit',
            'Delivered',
            'Closed',
            'Cancelled',
            'Suspended',
        ], true)) {
            return redirect('/trips')->with(
                'error',
                "Trips with status {$trip->status} cannot be deleted."
            );
        }

        $hasPendingRequest = ApprovalRequest::where(
            'requestable_type',
            Trip::class
        )
            ->where('requestable_id', $trip->id)
            ->where('status', 'Pending')
            ->exists();

        if ($hasPendingRequest) {
            return redirect('/trips')->with(
                'error',
                'This trip has a pending approval request and cannot be deleted.'
            );
        }

        $oldValues = $trip->getAttributes();
        $tripNo = $trip->trip_no;

        $this->activityLogService->deleted(
            module: 'Trips',
            subject: $trip,
            oldValues: $oldValues,
            description: "Deleted trip {$tripNo}."
        );

        if ($trip->pod_file) {
            Storage::disk('public')->delete($trip->pod_file);
        }

        $trip->delete();

        return redirect('/trips')->with(
            'success',
            'Trip Deleted Successfully!'
        );
    }
}