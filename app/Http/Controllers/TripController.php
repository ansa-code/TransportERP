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

        $trips = $query
            ->latest()
            ->get();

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
            ->whereIn('status', ['Planned', 'Active'])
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
    | Store Trip - Approval Required
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->tripValidationRules(),
            $this->tripValidationMessages()
        );

        // Check the selected driver's licence against the trip start date.
        $licenseWarning = app(DriverLicenseValidationService::class)
            ->check(
                $validated['driver_id'],
                Carbon::parse($validated['trip_start'])->toDateString()
            );

        $this->validateTripResourceConflicts($validated);

        /*
        |--------------------------------------------------------------------------
        | Trip Number
        |--------------------------------------------------------------------------
        */

        $validated['trip_no'] = $this->generateTripNumber();

        /*
        |--------------------------------------------------------------------------
        | POD Upload
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('pod_file')) {
            $validated['pod_file'] = $request->file('pod_file')
                ->store('trips/pod', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | Create Pending Trip + Approval Request
        |--------------------------------------------------------------------------
        */

        // The requester cannot directly choose or apply the Trip status.
        $validated['status'] = 'Pending';

        $trip = DB::transaction(function () use ($validated) {
            $trip = Trip::create($validated);

            ApprovalRequest::create([
                'request_type' => 'Trip',
                'requestable_id' => $trip->id,
                'requestable_type' => Trip::class,
                'requested_by' => Auth::id(),
                'reason' => 'New Trip requires admin approval.',
                'status' => 'Pending',
            ]);

            return $trip;
        });

        $this->activityLogService->created(
            module: 'Trips',
            subject: $trip,
            description: "Created trip {$trip->trip_no}. Awaiting admin approval."
        );

        $redirect = redirect('/trips')
            ->with('success', 'Trip submitted successfully and is pending admin approval.');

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

    private function generateTripNumber()
    {
        $year = now()->format('Y');
        $prefix = "AST-TRP-{$year}-";

        $lastTrip = Trip::where('trip_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->first();

        if ($lastTrip) {
            $lastNumber = (int) substr($lastTrip->trip_no, -5);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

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
                'required',
                'exists:vehicles,id',
            ],

            'driver_id' => [
                'required',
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

            'status' => [
                'required',
                Rule::in([
                    'Planned',
                    'Assigned',
                    'In Transit',
                    'Delivered',
                    'Closed',
                    'Cancelled',
                ]),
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

            'vehicle_id.required' =>
                'Please select a vehicle.',

            'vehicle_id.exists' =>
                'The selected vehicle is invalid or no longer exists.',

            'driver_id.required' =>
                'Please select a driver.',

            'driver_id.exists' =>
                'The selected driver is invalid or no longer exists.',

            'trip_start.required' =>
                'Trip start date and time is required.',

            'trip_start.date' =>
                'Please enter a valid trip start date and time.',

            'trip_end.date' =>
                'Please enter a valid trip end date and time.',

            'trip_end.after_or_equal' =>
                'Trip end date and time cannot be earlier than the trip start date and time. Please select the same date or a later date.',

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
            $existingTripQuery->where(
                'id',
                '!=',
                $ignoreTripId
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Driver Conflict
        |--------------------------------------------------------------------------
        */

        $driverAssignmentConflict = (clone $assignmentQuery)
            ->where('driver_id', $data['driver_id'])
            ->exists();

        $driverTripConflict = (clone $existingTripQuery)
            ->where('driver_id', $data['driver_id'])
            ->exists();

        /*
        |--------------------------------------------------------------------------
        | Vehicle Conflict
        |--------------------------------------------------------------------------
        */

        $vehicleAssignmentConflict = (clone $assignmentQuery)
            ->where('vehicle_id', $data['vehicle_id'])
            ->exists();

        $vehicleTripConflict = (clone $existingTripQuery)
            ->where('vehicle_id', $data['vehicle_id'])
            ->exists();

        /*
        |--------------------------------------------------------------------------
        | Collect All Errors Independently
        |--------------------------------------------------------------------------
        */

        $errors = [];

        if (
            $driverAssignmentConflict ||
            $driverTripConflict
        ) {
            $errors['driver_id'] =
                'This driver is already assigned to another trip/assignment on the selected date. Please select another driver or change the date.';
        }

        if (
            $vehicleAssignmentConflict ||
            $vehicleTripConflict
        ) {
            $errors['vehicle_id'] =
                'This vehicle is already allocated to another trip/assignment on the selected date. Please select another vehicle or change the date.';
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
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

        $assignments = Assignment::with([
            'client',
            'vehicle',
            'driver',
        ])
            ->whereIn('status', ['Planned', 'Active'])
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
    | Update Trip - Approval Required For Existing Trips
    |--------------------------------------------------------------------------
    */

     public function update(Request $request, string $id)
{
    $trip = Trip::findOrFail($id);

    /*
    |--------------------------------------------------------------------------
    | Closed Trip Protection
    |--------------------------------------------------------------------------
    */

    if (
        $trip->status === 'Closed' &&
        !$request->boolean('reopen')
    ) {
        return back()->with(
            'error',
            'Closed trips cannot be edited without reopen permission.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Prevent Duplicate Pending Edit Requests
    |--------------------------------------------------------------------------
    */

    $pendingRequest = ApprovalRequest::where(
        'requestable_type',
        Trip::class
    )
        ->where('requestable_id', $trip->id)
        ->where('status', 'Pending')
        ->exists();

    if ($pendingRequest) {
        return back()->with(
            'error',
            'A pending approval request already exists for this trip. Please wait for admin review.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Trip Data
    |--------------------------------------------------------------------------
    */

    $validated = $request->validate(
        $this->tripValidationRules(),
        $this->tripValidationMessages()
    );

    // Check the selected driver's licence against the trip start date.
    $licenseWarning = app(DriverLicenseValidationService::class)
        ->check(
            $validated['driver_id'],
            Carbon::parse($validated['trip_start'])->toDateString()
        );

    /*
    |--------------------------------------------------------------------------
    | Driver & Vehicle Conflict Validation
    |--------------------------------------------------------------------------
    */

    $this->validateTripResourceConflicts(
        $validated,
        (int) $trip->id
    );

    /*
    |--------------------------------------------------------------------------
    | Prepare Changes For Approval
    |--------------------------------------------------------------------------
    */

    // Status is included in changes and will only update after admin approval.
    if ($request->hasFile('pod_file')) {
        $validated['pod_file'] = $request->file('pod_file')
            ->store('trips/pod', 'public');
    } else {
        unset($validated['pod_file']);
    }

    $changes = [];

    foreach ($validated as $field => $value) {
        if ($trip->getAttribute($field) != $value) {
            $changes[$field] = $value;
        }
    }

    if (empty($changes)) {
        return redirect('/trips')
            ->with('info', 'No changes were made to this trip.');
    }

    /*
    |--------------------------------------------------------------------------
    | Create Edit Approval Request
    |--------------------------------------------------------------------------
    */

    DB::transaction(function () use ($trip, $changes) {
        ApprovalRequest::create([
            'request_type' => 'Trip',
            'requestable_id' => $trip->id,
            'requestable_type' => Trip::class,
            'requested_by' => Auth::id(),
            'reason' => 'Changes to an existing Trip require admin approval.',
            'changes' => $changes,
            'status' => 'Pending',
        ]);
    });

    $this->activityLogService->updated(
        module: 'Trips',
        subject: $trip,
        oldValues: $trip->getAttributes(),
        newValues: $changes,
        description: "Submitted changes for trip {$trip->trip_no}. Awaiting admin approval."
    );

    $redirect = redirect('/trips')
        ->with(
            'success',
            'Trip changes submitted successfully and are pending admin approval.'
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

        $oldValues = $trip->getAttributes();
        $tripNo = $trip->trip_no;

        $this->activityLogService->deleted(
            module: 'Trips',
            subject: $trip,
            oldValues: $oldValues,
            description: "Deleted trip {$tripNo}."
        );

        $trip->delete();

        return redirect('/trips')
            ->with('success', 'Trip Deleted Successfully!');
    }
}