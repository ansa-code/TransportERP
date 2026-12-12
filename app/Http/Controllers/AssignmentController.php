<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Client;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Leave;
use App\Models\ApprovalRequest;
use App\Services\ActivityLogService;
use App\Services\DriverLicenseValidationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $clientId = $request->client;
        $vehicleType = $request->vehicle_type;
        $rateBasis = $request->rate_type;

        $baseQuery = Assignment::with(['client', 'vehicle', 'driver']);

        if ($search) {
            $baseQuery->where(function ($query) use ($search) {
                $query->where('assignment_no', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($q) use ($search) {
                        $q->where('client_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('vehicle', function ($q) use ($search) {
                        $q->where(function ($vehicleQuery) use ($search) {
                            $vehicleQuery->where('plate_number', 'like', "%{$search}%")
                                ->orWhere('vehicle_number', 'like', "%{$search}%");
                        });
                    })
                    ->orWhereHas('driver', function ($q) use ($search) {
                        $q->where('driver_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($clientId) {
            $baseQuery->where('client_id', $clientId);
        }

        if ($vehicleType) {
            $baseQuery->whereHas('vehicle', function ($query) use ($vehicleType) {
                $query->where('vehicle_type', $vehicleType);
            });
        }

        if ($rateBasis) {
            $baseQuery->where('rate_basis', $rateBasis);
        }

        $assignments = (clone $baseQuery)->latest()->get();

        $plannedAssignments = (clone $baseQuery)->where('status', 'Planned')->latest()->get();
        $assignedAssignments = (clone $baseQuery)->where('status', 'Assigned')->latest()->get();
        $inTransitAssignments = (clone $baseQuery)->where('status', 'In Transit')->latest()->get();
        $deliveredAssignments = (clone $baseQuery)->where('status', 'Delivered')->latest()->get();
        $closedAssignments = (clone $baseQuery)->where('status', 'Closed')->latest()->get();
        $cancelledAssignments = (clone $baseQuery)->where('status', 'Cancelled')->latest()->get();
        $suspendedAssignments = (clone $baseQuery)->where('status', 'Suspended')->latest()->get();

        $clients = Client::where('status', 'Active')
            ->orderBy('client_name')
            ->get();

        $vehicleTypes = Vehicle::query()
            ->whereNotNull('vehicle_type')
            ->where('vehicle_type', '!=', '')
            ->select('vehicle_type')
            ->distinct()
            ->orderBy('vehicle_type')
            ->pluck('vehicle_type');

        $rateBases = Assignment::query()
            ->whereNotNull('rate_basis')
            ->where('rate_basis', '!=', '')
            ->select('rate_basis')
            ->distinct()
            ->orderBy('rate_basis')
            ->pluck('rate_basis');

        return view('assignments.index', compact(
            'assignments',
            'search',
            'clientId',
            'vehicleType',
            'rateBasis',
            'clients',
            'vehicleTypes',
            'rateBases',
            'plannedAssignments',
            'assignedAssignments',
            'inTransitAssignments',
            'deliveredAssignments',
            'closedAssignments',
            'cancelledAssignments',
            'suspendedAssignments'
        ));
    }

    public function create()
    {
        $clients = Client::where('status', 'Active')
            ->orderBy('client_name')
            ->get();

        $vehicles = Vehicle::whereNotIn('status', [
            'Maintenance',
            'Inactive',
            'Archived',
        ])->orderBy('plate_number')->get();

        $drivers = Driver::whereNotIn('employment_status', [
            'Inactive',
            'Archived',
        ])->orderBy('driver_name')->get();

        return view('assignments.create', compact(
            'clients',
            'vehicles',
            'drivers'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->assignmentValidationRules(false),
            $this->assignmentValidationMessages()
        );

        // A new request is Planned unless both resources are selected.
        $validated['status'] = (
            !empty($validated['driver_id'])
            && !empty($validated['vehicle_id'])
        ) ? 'Assigned' : 'Planned';

        $replacementNotice = $this->resolveApprovedLeaveReplacement($validated);

        // Validate licence only when a driver has been selected.
        $licenseWarning = null;

        if (!empty($validated['driver_id'])) {
            $licenseWarning = app(DriverLicenseValidationService::class)
                ->check(
                    $validated['driver_id'],
                    $validated['start_date']
                );
        }

        $pendingLeaves = $this->checkLeaveConflicts(
            $validated,
            $request,
            'create'
        );

        if ($pendingLeaves instanceof RedirectResponse) {
            return $pendingLeaves;
        }

        $this->validateAssignmentConflicts($validated);

        $validated['assignment_no'] = $this->generateAssignmentNumber();

        $assignment = Assignment::create($validated);

        session()->forget('pending_sick_leave_confirmation');

        $description = "Created assignment {$assignment->assignment_no} with status {$assignment->status}.";

        if ($replacementNotice !== null) {
            $description .= ' ' . $replacementNotice;
        }

        if ($pendingLeaves->isNotEmpty()) {
            $leaveTypes = $pendingLeaves->pluck('leave_type')
                ->unique()
                ->implode(', ');

            $description .= " Admin confirmed assignment despite pending leave conflict(s): {$leaveTypes}.";
        }

        $this->activityLogService->created(
            module: 'Assignments',
            subject: $assignment,
            description: $description
        );

        $successMessage = $assignment->status === 'Assigned'
            ? 'Assignment created and automatically marked as Assigned.'
            : 'Assignment created successfully in Planned status.';

        if ($replacementNotice !== null) {
            $successMessage .= ' ' . $replacementNotice;
        }

        $redirect = redirect('/assignments')->with('success', $successMessage);

        if ($licenseWarning) {
            $redirect->with('warning', $licenseWarning);
        }

        return $redirect;
    }

    /**
     * Resolve an approved leave and automatically transfer the assignment
     * to its designated replacement driver when available.
     */
    private function resolveApprovedLeaveReplacement(array &$data): ?string
    {
        if (empty($data['driver_id'])) {
            return null;
        }

        $status = $data['status'] ?? 'Planned';

        if (in_array($status, ['Closed', 'Cancelled', 'Suspended'], true)) {
            return null;
        }

        $originalDriverId = (int) $data['driver_id'];

        $approvedLeaves = Leave::with('replacementDriver')
            ->where('driver_id', $originalDriverId)
            ->where('approval_status', 'Approved')
            ->whereDate('start_date', '<=', $data['delivery_date'])
            ->whereDate('end_date', '>=', $data['loading_date'])
            ->orderBy('start_date')
            ->get();

        if ($approvedLeaves->isEmpty()) {
            return null;
        }

        $replacementIds = $approvedLeaves
            ->pluck('replacement_driver_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if (
            $approvedLeaves->contains(fn ($leave) => empty($leave->replacement_driver_id))
            || $replacementIds->count() !== 1
        ) {
            throw ValidationException::withMessages([
                'driver_id' =>
                    'The selected driver is on approved leave during the operational period, but a single designated replacement driver is not available. Please select another driver.',
            ]);
        }

        $replacementDriverId = (int) $replacementIds->first();

        if ($replacementDriverId === $originalDriverId) {
            throw ValidationException::withMessages([
                'driver_id' =>
                    'The selected driver is on approved leave and cannot be used as their own replacement. Please select another driver.',
            ]);
        }

        $replacementDriver = Driver::where('status', 'Active')
            ->find($replacementDriverId);

        if (!$replacementDriver) {
            throw ValidationException::withMessages([
                'driver_id' =>
                    'The designated replacement driver is not active. Please select another available driver.',
            ]);
        }

        $replacementOnLeave = Leave::query()
            ->where('driver_id', $replacementDriverId)
            ->where('approval_status', 'Approved')
            ->whereDate('start_date', '<=', $data['delivery_date'])
            ->whereDate('end_date', '>=', $data['loading_date'])
            ->exists();

        if ($replacementOnLeave) {
            throw ValidationException::withMessages([
                'driver_id' =>
                    'The replacement driver is also on leave during the operational period. Please select another driver.',
            ]);
        }

        $replacementAssignmentConflict = Assignment::query()
            ->where('driver_id', $replacementDriverId)
            ->whereIn('status', [
                'Planned',
                'Assigned',
                'In Transit',
                'Delivered',
                'Suspended',
            ])
            ->whereNotNull('loading_date')
            ->whereNotNull('delivery_date')
            ->where('loading_date', '<=', $data['delivery_date'])
            ->where('delivery_date', '>=', $data['loading_date'])
            ->exists();

        if ($replacementAssignmentConflict) {
            throw ValidationException::withMessages([
                'driver_id' =>
                    'The replacement driver already has an assignment during the selected operational period. Please select another driver.',
            ]);
        }

        $replacementDriverName = $replacementDriver->driver_name;
        $data['driver_id'] = $replacementDriverId;

        return "The selected driver is on leave during this period. This assignment will be transferred to the designated replacement driver: {$replacementDriverName}.";
    }

    private function assignmentValidationRules(bool $isUpdate): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'driver_id' => ['nullable', 'exists:drivers,id'],

            'start_date' => ['required', 'date'],
            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
                'after_or_equal:today',
            ],

            'rate' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
                'regex:/^\d{1,8}(\.\d{1,2})?$/',
            ],

            'rate_basis' => [
                'required',
                Rule::in([
                    'Per Day',
                    'Per Month',
                    'Per Trip',
                    'Fixed',
                    'Custom',
                ]),
            ],

            'fuel_rule' => [
                'nullable',
                Rule::in([
                    'Included',
                    'AL SHAQRA Cost',
                    'Client Reimbursable',
                    'Client Direct',
                ]),
            ],

            // Accept the form value, but the controller controls the actual status.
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

            'remarks' => ['nullable', 'string'],
            'pickup_location' => ['nullable', 'string'],
            'drop_location' => ['nullable', 'string'],

            'loading_date' => [
                'required',
                'date_format:Y-m-d H:i',
            ],

            'delivery_date' => [
                'required',
                'date_format:Y-m-d H:i',
                'after_or_equal:loading_date',
            ],

            'freight_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
                'regex:/^\d{1,8}(\.\d{1,2})?$/',
            ],

            'notes' => ['nullable', 'string'],
        ];
    }

    private function assignmentValidationMessages(): array
    {
        return [
            'client_id.required' => 'Please select a client.',
            'client_id.exists' => 'The selected client is invalid or no longer exists.',
            'vehicle_id.exists' => 'The selected vehicle is invalid or no longer exists.',
            'driver_id.exists' => 'The selected driver is invalid or no longer exists.',

            'start_date.required' => 'Please select the assignment start date.',
            'start_date.date' => 'Please enter a valid start date.',
            'end_date.required' => 'Please select the assignment end date.',
            'end_date.date' => 'Please enter a valid end date.',
            'end_date.after_or_equal' => 'Assignment End Date must be today or later and cannot be before the Start Date.',

            'rate.required' => 'Please enter the assignment rate.',
            'rate.numeric' => 'The rate must be a valid number.',
            'rate.min' => 'The rate cannot be negative.',
            'rate.max' => 'The rate cannot exceed 99,999,999.99.',
            'rate.regex' => 'The rate can have up to 8 digits before the decimal and 2 decimal places.',

            'rate_basis.required' => 'Please select a rate basis.',
            'rate_basis.in' => 'Please select a valid rate basis.',
            'fuel_rule.in' => 'Please select a valid fuel rule.',

            'loading_date.required' => 'Please select the Loading Date and Time.',
            'loading_date.date_format' => 'Please enter a valid Loading Date and Time.',
            'delivery_date.required' => 'Please select the Delivery Date and Time.',
            'delivery_date.date_format' => 'Please enter a valid Delivery Date and Time.',
            'delivery_date.after_or_equal' => 'Delivery Date and Time cannot be before the Loading Date and Time.',

            'freight_amount.numeric' => 'Freight amount must be a valid number.',
            'freight_amount.min' => 'Freight amount cannot be negative.',
            'freight_amount.max' => 'Freight amount cannot exceed 99,999,999.99.',
            'freight_amount.regex' => 'Freight amount can have up to 8 digits before the decimal and 2 decimal places.',
        ];
    }
/**
     * Validate leave conflicts against the operational assignment period.
     */
    private function checkLeaveConflicts(
        array $data,
        Request $request,
        string $context
    ) {
        if (empty($data['driver_id'])) {
            session()->forget('pending_sick_leave_confirmation');
            return collect();
        }

        $overlappingLeaves = Leave::query()
            ->where('driver_id', $data['driver_id'])
            ->whereIn('leave_type', [
                'Annual',
                'Sick',
                'Emergency',
                'Unpaid',
                'Other',
            ])
            ->whereIn('approval_status', [
                'Pending',
                'Approved',
                'Rejected',
                'Cancelled',
            ])
            ->whereDate('start_date', '<=', $data['delivery_date'])
            ->whereDate('end_date', '>=', $data['loading_date'])
            ->orderBy('start_date')
            ->get();

        $approvedLeaves = $overlappingLeaves
            ->where('approval_status', 'Approved');

        if ($approvedLeaves->isNotEmpty()) {
            session()->forget('pending_sick_leave_confirmation');

            $leaveDetails = $approvedLeaves->map(function ($leave) {
                return $leave->leave_type . ' Leave ('
                    . $leave->start_date->format('d M Y')
                    . ' to '
                    . $leave->end_date->format('d M Y')
                    . ')';
            })->implode('; ');

            throw ValidationException::withMessages([
                'driver_id' => 'This driver has Approved Leave covering the selected operational dates: '
                    . $leaveDetails
                    . '. Please choose another driver or change the operational dates.',
            ]);
        }

        $pendingLeaves = $overlappingLeaves
            ->where('approval_status', 'Pending')
            ->values();

        if ($pendingLeaves->isEmpty()) {
            session()->forget('pending_sick_leave_confirmation');
            return collect();
        }

        $currentLeaveIds = $pendingLeaves->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $confirmation = session('pending_sick_leave_confirmation');

        $confirmationMatches =
            is_array($confirmation)
            && ($confirmation['context'] ?? null) === $context
            && (int) ($confirmation['driver_id'] ?? 0) === (int) $data['driver_id']
            && ($confirmation['loading_date'] ?? null) === $data['loading_date']
            && ($confirmation['delivery_date'] ?? null) === $data['delivery_date']
            && ($confirmation['leave_ids'] ?? []) === $currentLeaveIds;

        $adminConfirmed = $request->boolean('confirm_pending_sick_leave');

        if (!$adminConfirmed || !$confirmationMatches) {
            $warningDetails = $pendingLeaves->map(function ($leave) {
                return [
                    'leave_type' => $leave->leave_type,
                    'start_date' => $leave->start_date->format('d M Y'),
                    'end_date' => $leave->end_date->format('d M Y'),
                ];
            })->values()->all();

            session()->put('pending_sick_leave_confirmation', [
                'context' => $context,
                'driver_id' => (int) $data['driver_id'],
                'loading_date' => $data['loading_date'],
                'delivery_date' => $data['delivery_date'],
                'leave_ids' => $currentLeaveIds,
            ]);

            return redirect()->back()
                ->withInput()
                ->with('pending_sick_leave_warning', $warningDetails);
        }

        return $pendingLeaves;
    }

    /**
     * Validate duplicate and overlapping driver/vehicle allocations.
     */
    private function validateAssignmentConflicts(
        array $data,
        ?int $ignoreId = null
    ): void {
        $duplicateQuery = Assignment::query()
            ->where('client_id', $data['client_id'])
            ->where('loading_date', $data['loading_date'])
            ->where('delivery_date', $data['delivery_date'])
            ->where(function ($query) use ($data) {
                if (!empty($data['driver_id'])) {
                    $query->where('driver_id', $data['driver_id']);
                }

                if (!empty($data['vehicle_id'])) {
                    if (!empty($data['driver_id'])) {
                        $query->orWhere('vehicle_id', $data['vehicle_id']);
                    } else {
                        $query->where('vehicle_id', $data['vehicle_id']);
                    }
                }
            })
            ->whereNotIn('status', ['Cancelled']);

        if ($ignoreId !== null) {
            $duplicateQuery->where('id', '!=', $ignoreId);
        }

        if (
    (!empty($data['driver_id']) || !empty($data['vehicle_id']))
    && $duplicateQuery->exists()
) {
    $errorField = !empty($data['driver_id'])
        ? 'driver_id'
        : 'vehicle_id';

    throw ValidationException::withMessages([
        $errorField => 'An assignment already exists for the selected resource and operational dates.',
    ]);
}

        $overlapQuery = Assignment::query()
            ->whereIn('status', [
                'Planned',
                'Assigned',
                'In Transit',
                'Delivered',
                'Suspended',
            ])
            ->whereNotNull('loading_date')
            ->whereNotNull('delivery_date')
            ->where('loading_date', '<=', $data['delivery_date'])
            ->where('delivery_date', '>=', $data['loading_date']);

        if ($ignoreId !== null) {
            $overlapQuery->where('id', '!=', $ignoreId);
        }

        if (!empty($data['driver_id'])) {
            $driverConflict = (clone $overlapQuery)
                ->where('driver_id', $data['driver_id'])
                ->exists();

            if ($driverConflict) {
                throw ValidationException::withMessages([
                    'driver_id' => 'This driver already has an assignment during the selected operational period.',
                ]);
            }
        }

        if (!empty($data['vehicle_id'])) {
            $vehicleConflict = (clone $overlapQuery)
                ->where('vehicle_id', $data['vehicle_id'])
                ->exists();

            if ($vehicleConflict) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'This vehicle is already allocated during the selected operational period.',
                ]);
            }
        }
    }

    private function generateAssignmentNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "AST-ASG-{$year}-";

        $lastAssignment = Assignment::where(
            'assignment_no',
            'like',
            "{$prefix}%"
        )->orderByDesc('id')->first();

        $nextNumber = $lastAssignment
            ? (int) substr($lastAssignment->assignment_no, -5) + 1
            : 1;

        return $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }

    public function show(string $id)
    {
        $assignment = Assignment::with(['client', 'vehicle', 'driver'])
            ->findOrFail($id);

        return view('assignments.show', compact('assignment'));
    }

    public function edit(string $id)
    {
        $assignment = Assignment::findOrFail($id);

        if (in_array($assignment->status, ['Delivered', 'Closed'], true)) {
            return redirect('/assignments')->with(
                'error',
                'Delivered and Closed assignments cannot be edited.'
            );
        }

        $hasPendingRequest = ApprovalRequest::where(
            'requestable_type',
            Assignment::class
        )
            ->where('requestable_id', $assignment->id)
            ->where('status', 'Pending')
            ->exists();

        if ($hasPendingRequest) {
            return redirect('/assignments')->with(
                'error',
                'This assignment already has a pending approval request.'
            );
        }

        $clients = Client::where('status', 'Active')
            ->orderBy('client_name')
            ->get();

        $vehicles = Vehicle::whereNotIn('status', [
            'Maintenance',
            'Inactive',
            'Archived',
        ])->orderBy('plate_number')->get();

        $drivers = Driver::whereNotIn('employment_status', [
            'Inactive',
            'Archived',
        ])->orderBy('driver_name')->get();

        return view('assignments.edit', compact(
            'assignment',
            'clients',
            'vehicles',
            'drivers'
        ));
    }

    public function update(Request $request, string $id)
    {
        $assignment = Assignment::findOrFail($id);

        if (in_array($assignment->status, ['Delivered', 'Closed'], true)) {
            return redirect('/assignments')->with(
                'error',
                'Delivered and Closed assignments cannot be updated.'
            );
        }

        $hasPendingRequest = ApprovalRequest::where(
            'requestable_type',
            Assignment::class
        )
            ->where('requestable_id', $assignment->id)
            ->where('status', 'Pending')
            ->exists();

        if ($hasPendingRequest) {
            return redirect('/assignments')->with(
                'error',
                'This assignment already has a pending approval request.'
            );
        }

        $requestedStatus = $request->input('status');

        /*
         * Special status transitions require approval.
         */
        if (in_array($requestedStatus, ['Cancelled', 'Suspended'], true)) {
            $validated = $request->validate([
                'status' => ['required', Rule::in(['Cancelled', 'Suspended'])],
                'reason' => ['required', 'string', 'max:2000'],
            ]);

            ApprovalRequest::create([
                'request_type' => 'Assignment',
                'requestable_id' => $assignment->id,
                'requestable_type' => Assignment::class,
                'requested_by' => auth()->id(),
                'reason' => $validated['reason'],
                'changes' => [
                    'status' => $validated['status'],
                ],
                'status' => 'Pending',
            ]);

            return redirect('/assignments')->with(
                'success',
                'Status change submitted for Admin approval.'
            );
        }

        /*
         * Delivered status requires a POD file and Admin approval.
         */
        if ($requestedStatus === 'Delivered') {
            $validated = $request->validate([
                'status' => ['required', Rule::in(['Delivered'])],
                'pod_file' => [
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png',
                    'max:5120',
                ],
                'reason' => ['nullable', 'string', 'max:2000'],
            ]);

            $path = $request->file('pod_file')
                ->store('assignments/pod', 'public');

            try {
                ApprovalRequest::create([
                    'request_type' => 'Assignment',
                    'requestable_id' => $assignment->id,
                    'requestable_type' => Assignment::class,
                    'requested_by' => auth()->id(),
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

            return redirect('/assignments')->with(
                'success',
                'Proof of Delivery submitted. Assignment will be marked Delivered after Admin approval.'
            );
        }

        /*
         * Normal edits are saved directly.
         * Status is controlled by the workflow.
         */
        $request->request->remove('status');

        $validated = $request->validate(
            $this->assignmentValidationRules(true),
            $this->assignmentValidationMessages()
        );

        $licenseWarning = null;

        if (!empty($validated['driver_id'])) {
            $licenseWarning = app(DriverLicenseValidationService::class)
                ->check(
                    $validated['driver_id'],
                    $validated['start_date']
                );
        }

        $pendingLeaves = $this->checkLeaveConflicts(
            $validated,
            $request,
            'update:' . $assignment->id
        );

        if ($pendingLeaves instanceof RedirectResponse) {
            return $pendingLeaves;
        }

        $this->validateAssignmentConflicts(
            $validated,
            (int) $assignment->id
        );

        /*
 * Only Planned and Assigned assignments can automatically
 * switch between these two statuses when resources change.
 * In Transit and other statuses must remain unchanged.
 */
if (in_array($assignment->status, ['Planned', 'Assigned'], true)) {
    $validated['status'] = (
        !empty($validated['driver_id'])
        && !empty($validated['vehicle_id'])
    ) ? 'Assigned' : 'Planned';
} else {
    $validated['status'] = $assignment->status;
}

        $oldValues = $assignment->getOriginal();

        $assignment->update($validated);

        session()->forget('pending_sick_leave_confirmation');

        $this->activityLogService->updated(
            module: 'Assignments',
            subject: $assignment,
            oldValues: $oldValues,
            newValues: $assignment->getAttributes(),
            description: "Updated assignment {$assignment->assignment_no}."
        );

        $redirect = redirect('/assignments')->with(
            'success',
            'Assignment updated successfully.'
        );

        if ($licenseWarning) {
            $redirect->with('warning', $licenseWarning);
        }

        return $redirect;
    }

    public function destroy(string $id)
    {
        $assignment = Assignment::findOrFail($id);

        $restrictedDeleteStatuses = [
            'In Transit',
            'Delivered',
            'Closed',
            'Cancelled',
            'Suspended',
        ];

        if (in_array($assignment->status, $restrictedDeleteStatuses, true)) {
            return redirect('/assignments')->with(
                'error',
                "Assignments with status {$assignment->status} cannot be deleted."
            );
        }

        $hasPendingRequest = ApprovalRequest::where(
            'requestable_type',
            Assignment::class
        )
            ->where('requestable_id', $assignment->id)
            ->where('status', 'Pending')
            ->exists();

        if ($hasPendingRequest) {
            return redirect('/assignments')->with(
                'error',
                'This assignment has a pending approval request and cannot be deleted.'
            );
        }

        $oldValues = $assignment->getAttributes();
        $assignmentNo = $assignment->assignment_no;

        $this->activityLogService->deleted(
            module: 'Assignments',
            subject: $assignment,
            oldValues: $oldValues,
            description: "Deleted assignment {$assignmentNo}."
        );

        if ($assignment->pod_file) {
            Storage::disk('public')->delete($assignment->pod_file);
        }

        $assignment->delete();

        return redirect('/assignments')->with(
            'success',
            'Assignment Deleted Successfully!'
        );
    }
}