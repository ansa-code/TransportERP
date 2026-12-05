<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\ApprovalRequest;
use App\Models\Driver;
use App\Models\Leave;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeaveController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /*
    |--------------------------------------------------------------------------
    | Display Leave Records
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = $request->search;
        $approvalStatus = $request->approval_status;
        $leaveType = $request->leave_type;

        $leaves = Leave::with(['driver', 'replacementDriver'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('leave_type', 'like', "%{$search}%")
                        ->orWhere('approval_status', 'like', "%{$search}%")
                        ->orWhereHas('driver', function ($driverQuery) use ($search) {
                            $driverQuery->where(
                                'driver_name',
                                'like',
                                "%{$search}%"
                            );
                        })
                        ->orWhereHas('replacementDriver', function ($replacementQuery) use ($search) {
                            $replacementQuery->where(
                                'driver_name',
                                'like',
                                "%{$search}%"
                            );
                        });
                });
            })
            ->when($approvalStatus, function ($query) use ($approvalStatus) {
                $query->where('approval_status', $approvalStatus);
            })
            ->when($leaveType, function ($query) use ($leaveType) {
                $query->where('leave_type', $leaveType);
            })
            ->latest('start_date')
            ->paginate(10)
            ->withQueryString();

        return view('leaves.index', compact(
            'leaves',
            'search',
            'approvalStatus',
            'leaveType'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Leave
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $drivers = Driver::where('status', 'Active')
            ->orderBy('driver_name')
            ->get();

        return view('leaves.create', compact('drivers'));
    }

    /*
    |--------------------------------------------------------------------------
    | Store Leave - Admin Approval Required
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'driver_id' => [
                'required',
                'exists:drivers,id',
                Rule::exists('drivers', 'id')->where(function ($query) {
                    $query->where('status', 'Active');
                }),
            ],

            'leave_type' => [
                'required',
                Rule::in([
                    'Annual',
                    'Sick',
                    'Emergency',
                    'Unpaid',
                    'Other',
                ]),
            ],

            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:today',
                'after_or_equal:start_date',
            ],

            'approval_status' => [
                'required',
                Rule::in([
                    'Pending',
                    'Approved',
                    'Rejected',
                    'Cancelled',
                ]),
            ],

            'replacement_driver_id' => [
                'nullable',
                'exists:drivers,id',
            ],

            'approval_notes' => [
                'nullable',
                'string',
            ],
        ], [
            'start_date.required' => 'Leave start date is required.',
            'start_date.date' => 'Please enter a valid leave start date.',
            'start_date.after_or_equal' => 'Leave start date must be today or a future date.',

            'end_date.required' => 'Leave end date is required.',
            'end_date.date' => 'Please enter a valid leave end date.',
            'end_date.after_or_equal' => 'Leave end date must be today or later than the start date.',
        ]);

        $this->validateAssignmentAndReplacement($validated);

        if (
            !empty($validated['replacement_driver_id']) &&
            (int) $validated['replacement_driver_id'] === (int) $validated['driver_id']
        ) {
            throw ValidationException::withMessages([
                'replacement_driver_id' =>
                    'Replacement Driver cannot be the same as the main driver.',
            ]);
        }

        // Requester cannot directly approve or reject a Leave.
        $validated['approval_status'] = 'Pending';

        $leave = DB::transaction(function () use ($validated) {

            $leave = Leave::create($validated);

            ApprovalRequest::create([
                'request_type' => 'Leave',
                'requestable_id' => $leave->id,
                'requestable_type' => Leave::class,
                'requested_by' => Auth::id(),
                'reason' => 'New Leave request requires admin approval.',
                'status' => 'Pending',
            ]);

            return $leave;
        });

        $this->activityLogService->created(
            module: 'Leave',
            subject: $leave,
            description: "Created leave record for driver ID {$leave->driver_id}. Awaiting admin approval.",
            newValues: $leave->toArray()
        );

        return redirect()
            ->route('leaves.index')
            ->with(
                'success',
                'Leave submitted successfully and is pending admin approval.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Show Leave
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {
        $leave = Leave::with([
            'driver',
            'replacementDriver',
        ])->findOrFail($id);

        return view('leaves.show', compact('leave'));
    }

    /*
    |--------------------------------------------------------------------------
    | Check Existing Approved Leave
    |--------------------------------------------------------------------------
    */

    private function driverHasApprovedLeave(
        int $driverId,
        string $startDate,
        string $endDate,
        ?int $ignoreLeaveId = null
    ): bool {
        return Leave::where('driver_id', $driverId)
            ->where('approval_status', 'Approved')
            ->where(function ($query) use ($startDate, $endDate) {
                $query
                    ->whereDate('start_date', '<=', $endDate)
                    ->whereDate('end_date', '>=', $startDate);
            })
            ->when($ignoreLeaveId, function ($query) use ($ignoreLeaveId) {
                $query->where('id', '!=', $ignoreLeaveId);
            })
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Leave
    |--------------------------------------------------------------------------
    */

    public function edit($id)
    {
        $leave = Leave::findOrFail($id);

        $returnedRequest = ApprovalRequest::where(
            'requestable_type',
            Leave::class
        )
            ->where('requestable_id', $leave->id)
            ->where('requested_by', Auth::id())
            ->where('status', 'Returned for Correction')
            ->latest()
            ->first();

        $formValues = array_merge(
            $leave->getAttributes(),
            $returnedRequest?->changes ?? []
        );

        $drivers = Driver::where('status', 'Active')
            ->orderBy('driver_name')
            ->get();

        return view('leaves.edit', compact(
            'leave',
            'drivers',
            'returnedRequest',
            'formValues'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Update Leave - Approval / Resubmission
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, $id)
    {
        $leave = Leave::findOrFail($id);

        $validated = $request->validate([
            'driver_id' => [
                'required',
                'exists:drivers,id',
                Rule::exists('drivers', 'id')->where(function ($query) {
                    $query->where('status', 'Active');
                }),
            ],

            'leave_type' => [
                'required',
                Rule::in([
                    'Annual',
                    'Sick',
                    'Emergency',
                    'Unpaid',
                    'Other',
                ]),
            ],

            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:today',
                'after_or_equal:start_date',
            ],

            'approval_status' => [
                'required',
                Rule::in([
                    'Pending',
                    'Approved',
                    'Rejected',
                    'Cancelled',
                ]),
            ],

            'replacement_driver_id' => [
                'nullable',
                'exists:drivers,id',
            ],

            'approval_notes' => [
                'nullable',
                'string',
            ],
        ], [
            'start_date.required' => 'Leave start date is required.',
            'start_date.date' => 'Please enter a valid leave start date.',
            'start_date.after_or_equal' => 'Leave start date must be today or a future date.',

            'end_date.required' => 'Leave end date is required.',
            'end_date.date' => 'Please enter a valid leave end date.',
            'end_date.after_or_equal' => 'Leave end date must be today or later than the start date.',
        ]);

        $this->validateAssignmentAndReplacement(
            $validated,
            $leave->id
        );

        if (
            !empty($validated['replacement_driver_id']) &&
            (int) $validated['replacement_driver_id'] === (int) $validated['driver_id']
        ) {
            throw ValidationException::withMessages([
                'replacement_driver_id' =>
                    'Replacement Driver cannot be the same as the main driver.',
            ]);
        }

        // Requester cannot change the approval status.
        unset($validated['approval_status']);

        $result = DB::transaction(function () use (
            $leave,
            $validated
        ) {
            $returnedRequest = ApprovalRequest::where(
                'requestable_type',
                Leave::class
            )
                ->where('requestable_id', $leave->id)
                ->where('requested_by', Auth::id())
                ->where('status', 'Returned for Correction')
                ->latest()
                ->lockForUpdate()
                ->first();

            $pendingRequest = ApprovalRequest::where(
                'requestable_type',
                Leave::class
            )
                ->where('requestable_id',
                    $leave->id
                )
                ->where('status', 'Pending')
                ->exists();

            if ($pendingRequest) {
                throw ValidationException::withMessages([
                    'leave' =>
                        'A pending approval request already exists for this leave.',
                ]);
            }

            $changes = [];

            foreach ($validated as $field => $value) {
                if ($leave->getAttribute($field) != $value) {
                    $changes[$field] = $value;
                }
            }

            if ($returnedRequest) {

                $isNewLeaveRequest = is_null($returnedRequest->changes);

                $oldValues = $leave->getAttributes();

                if ($isNewLeaveRequest) {

                    if (empty($changes)) {
                        throw ValidationException::withMessages([
                            'leave' =>
                                'Please make at least one correction before resubmitting.',
                        ]);
                    }

                    $leave->fill($validated);
                    $leave->approval_status = 'Pending';
                    $leave->save();

                    $returnedRequest->changes = null;

                } else {

                    if (empty($changes)) {
                        throw ValidationException::withMessages([
                            'leave' =>
                                'No changes were made. Please correct the requested details before resubmitting.',
                        ]);
                    }

                    $returnedRequest->changes = $changes;
                }

                $returnedRequest->status = 'Pending';
                $returnedRequest->reason =
                    'Corrected and resubmitted by the requester.';

                $returnedRequest->reviewed_by = null;
                $returnedRequest->reviewed_at = null;
                $returnedRequest->review_notes = null;

                $returnedRequest->save();

                $returnedRequest->histories()->create([
                    'action' => 'Resubmitted',
                    'previous_status' => 'Returned for Correction',
                    'new_status' => 'Pending',
                    'acted_by' => Auth::id(),
                    'notes' => 'Requester corrected and resubmitted the leave request.',
                    'changes' => $isNewLeaveRequest
                        ? $validated
                        : $changes,
                ]);

                return [
                    'type' => 'resubmitted',
                    'old_values' => $oldValues,
                    'changes' => $isNewLeaveRequest
                        ? $validated
                        : $changes,
                ];
            }

            if (empty($changes)) {
                return [
                    'type' => 'unchanged',
                    'old_values' => [],
                    'changes' => [],
                ];
            }

            ApprovalRequest::create([
                'request_type' => 'Leave',
                'requestable_id' => $leave->id,
                'requestable_type' => Leave::class,
                'requested_by' => Auth::id(),
                'reason' => 'Changes to an existing Leave require admin approval.',
                'changes' => $changes,
                'status' => 'Pending',
            ]);

            return [
                'type' => 'new_request',
                'old_values' => $leave->getAttributes(),
                'changes' => $changes,
            ];
        });

        if ($result['type'] === 'unchanged') {
            return redirect()
                ->route('leaves.index')
                ->with('info', 'No changes were made to this leave.');
        }

        $this->activityLogService->updated(
            module: 'Leave',
            subject: $leave,
            oldValues: $result['old_values'],
            newValues: $result['changes'],
            description: $result['type'] === 'resubmitted'
                ? "Resubmitted corrected leave request for driver ID {$leave->driver_id}."
                : "Submitted changes for leave record of driver ID {$leave->driver_id}. Awaiting admin approval."
        );

        return redirect()
            ->route('leaves.index')
            ->with(
                'success',
                $result['type'] === 'resubmitted'
                    ? 'Corrected Leave request resubmitted successfully. It is pending admin approval.'
                    : 'Leave changes submitted successfully and are pending admin approval.'
            );
    }
    /*
    |--------------------------------------------------------------------------
    | Assignment & Replacement Validation
    |--------------------------------------------------------------------------
    */

    private function validateAssignmentAndReplacement(
        array $data,
        ?int $ignoreLeaveId = null
    ): void {
        $activeAssignmentStatuses = [
            'Planned',
            'Assigned',
            'In Transit',
            'Delivered',
            'Suspended',
        ];

        $assignmentOverlap = function ($driverId) use (
            $data,
            $activeAssignmentStatuses
        ) {
            return Assignment::query()
                ->where('driver_id', $driverId)
                ->where(function ($query) use ($activeAssignmentStatuses) {
                    $query->whereNull('status')
                        ->orWhereIn('status', $activeAssignmentStatuses);
                })
                ->whereNotNull('loading_date')
                ->whereNotNull('delivery_date')
                ->whereDate('loading_date', '<=', $data['end_date'])
                ->whereDate('delivery_date', '>=', $data['start_date'])
                ->exists();
        };

        $mainDriverHasAssignment = $assignmentOverlap(
            (int) $data['driver_id']
        );

        $replacementDriverId = $data['replacement_driver_id'] ?? null;

        if ($mainDriverHasAssignment && empty($replacementDriverId)) {
            throw ValidationException::withMessages([
                'replacement_driver_id' =>
                    'The selected driver already has an assignment during the requested leave period. No replacement driver has been assigned. Please assign a replacement driver before proceeding.',
            ]);
        }

        if (empty($replacementDriverId)) {
            return;
        }

        if ((int) $replacementDriverId === (int) $data['driver_id']) {
            throw ValidationException::withMessages([
                'replacement_driver_id' =>
                    'Replacement Driver cannot be the same as the main driver.',
            ]);
        }

        $replacementDriver = Driver::where('status', 'Active')
            ->find($replacementDriverId);

        if (!$replacementDriver) {
            throw ValidationException::withMessages([
                'replacement_driver_id' =>
                    'Replacement Driver must be an active driver.',
            ]);
        }

        if ($assignmentOverlap((int) $replacementDriverId)) {
            throw ValidationException::withMessages([
                'replacement_driver_id' =>
                    'Replacement Driver already has an assignment during the requested leave period. Please select another available driver.',
            ]);
        }

        if (
            $this->driverHasApprovedLeave(
                (int) $replacementDriverId,
                $data['start_date'],
                $data['end_date'],
                $ignoreLeaveId
            )
        ) {
            throw ValidationException::withMessages([
                'replacement_driver_id' =>
                    'Replacement Driver is not available during the selected leave dates because they have an approved leave.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Leave
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $leave = Leave::findOrFail($id);

        $oldValues = $leave->getAttributes();
        $driverId = $leave->driver_id;

        $this->activityLogService->deleted(
            module: 'Leave',
            subject: $leave,
            oldValues: $oldValues,
            description: "Deleted leave record for driver ID {$driverId}."
        );

        $leave->delete();

        return redirect()
            ->route('leaves.index')
            ->with('success', 'Leave Deleted Successfully!');
    }
}