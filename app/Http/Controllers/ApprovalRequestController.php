<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAdvance;
use App\Models\Leave;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApprovalRequestController extends Controller
{
    /**
     * Check whether the logged-in user can review this request type.
     */
    private function canReview(ApprovalRequest $approvalRequest): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        $requestType = strtolower(trim($approvalRequest->request_type));

        $financialTypes = [
            'driver advance',
            'expense',
            'payroll',
            'invoice',
            'payment',
        ];

        $operationalTypes = [
            'assignment',
            'leave',
            'trip',
            'trips',
            'document',
            'document upload',
        ];

        if (
            in_array($requestType, $financialTypes, true) &&
            $user->hasAnyRole([
                'finance-manager',
                'finance_manager',
            ])
        ) {
            return true;
        }

        if (
            in_array($requestType, $operationalTypes, true) &&
            $user->hasAnyRole([
                'operations-manager',
                'operations_manager',
            ])
        ) {
            return true;
        }

        return false;
    }

    /**
     * Ensure the logged-in user is an authorized reviewer.
     */
    private function ensureCanReview(ApprovalRequest $approvalRequest): void
    {
        abort_unless(
            $this->canReview($approvalRequest),
            403,
            'You are not authorized to review this request.'
        );
    }

    /**
     * Display approval requests available to the logged-in user.
     */
    public function index()
    {
        $user = Auth::user();

        abort_unless($user, 403);

        $isAdmin = $user->hasAnyRole(['admin', 'super-admin']);

        $requests = ApprovalRequest::with([
            'requester',
            'reviewer',
        ])
            ->when(!$isAdmin, function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('requested_by', $user->id);

                    $q->orWhere(function ($reviewQuery) {
                        $reviewQuery->whereIn('request_type', [
                            'Assignment',
                            'Leave',
                            'Trip',
                            'Trips',
                            'Document',
                            'Document Upload',
                        ]);
                    });
                });
            })
            ->latest()
            ->paginate(15);

        if (!$isAdmin) {
            $requests->setCollection(
                $requests->getCollection()->filter(function ($item) use ($user) {
                    return (int) $item->requested_by === (int) $user->id
                        || $this->canReview($item);
                })->values()
            );
        }

        return view('approval-requests.index', compact('requests'));
    }

    /**
     * Display a single approval request.
     */
    public function show(ApprovalRequest $approvalRequest)
    {
        $user = Auth::user();

        abort_unless($user, 403);

        $isRequester = (int) $approvalRequest->requested_by === (int) $user->id;
        $isReviewer = $this->canReview($approvalRequest);

        abort_unless(
            $isRequester || $isReviewer,
            403,
            'You are not authorized to view this request.'
        );

        $approvalRequest->load([
            'requester',
            'reviewer',
            'requestable',
            'histories.actor',
        ]);

        return view('approval-requests.show', compact('approvalRequest'));
    }

    /**
     * Approve an approval request.
     */
    public function approve(Request $request, ApprovalRequest $approvalRequest)
    {
        $this->ensureCanReview($approvalRequest);

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $approvalRequest) {

            $lockedRequest = ApprovalRequest::whereKey($approvalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureCanReview($lockedRequest);

            if ($lockedRequest->status !== 'Pending') {
                abort(422, 'This request has already been reviewed.');
            }

            $previousStatus = $lockedRequest->status;

            $this->applyApproval($lockedRequest);

            $lockedRequest->update([
                'status' => 'Approved',
                'reviewed_by' => Auth::id(),
                'review_notes' => $validated['review_notes'] ?? null,
                'reviewed_at' => now(),
            ]);

            $lockedRequest->histories()->create([
                'action' => 'Approved',
                'previous_status' => $previousStatus,
                'new_status' => 'Approved',
                'acted_by' => Auth::id(),
                'notes' => $validated['review_notes'] ?? null,
                'changes' => $lockedRequest->changes,
            ]);
        });

        return redirect()
            ->route('approval-requests.index')
            ->with('success', 'Approval request approved successfully.');
    }

    /**
     * Return a request to its requester for correction.
     */
    public function reject(Request $request, ApprovalRequest $approvalRequest)
    {
        $this->ensureCanReview($approvalRequest);

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $approvalRequest) {

            $lockedRequest = ApprovalRequest::whereKey($approvalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureCanReview($lockedRequest);

            if ($lockedRequest->status !== 'Pending') {
                abort(422, 'This request has already been reviewed.');
            }

            $previousStatus = $lockedRequest->status;

            $this->applyRejection($lockedRequest);

           $newStatus = 'Returned for Correction';

            $lockedRequest->update([
                'status' => $newStatus,
                'reviewed_by' => Auth::id(),
                'review_notes' => $validated['review_notes'],
                'reviewed_at' => now(),
            ]);

            $lockedRequest->histories()->create([
                'action' => $newStatus,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'acted_by' => Auth::id(),
                'notes' => $validated['review_notes'],
                'changes' => $lockedRequest->changes,
            ]);
        });

        return redirect()
            ->route('approval-requests.index')
            ->with('success', 'Request returned for correction successfully.');
    }

    /**
     * Apply approval to the linked record.
     */
    private function applyApproval(ApprovalRequest $approvalRequest): void
    {
        $record = $approvalRequest->requestable;

        abort_unless(
            $record,
            422,
            'The linked record could not be found.'
        );

        $isEditRequest = $approvalRequest->changes !== null;

        switch ($approvalRequest->request_type) {

            /*
             * DRIVER ADVANCE
             * New and edit approval workflows.
             */
            case 'Driver Advance':

                abort_unless(
                    $record instanceof DriverAdvance,
                    422,
                    'The linked Driver Advance could not be found.'
                );

                if ($isEditRequest) {

                    // Apply only permitted business-field changes.
                    $changes = $approvalRequest->changes;

                    abort_unless(
                        is_array($changes) && !empty($changes),
                        422,
                        'No valid Driver Advance changes were provided.'
                    );

                    $allowedFields = [
                        'driver_id',
                        'advance_date',
                        'amount',
                        'reason',
                        'remarks',
                    ];

                    $safeChanges = array_intersect_key(
                        $changes,
                        array_flip($allowedFields)
                    );

                    abort_if(
                        empty($safeChanges),
                        422,
                        'No valid Driver Advance changes were provided.'
                    );

                    // Preserve existing payroll deductions.
                    $deductedAmount = (float) $record->deducted_amount;

                    $newAmount = array_key_exists('amount', $safeChanges)
                        ? (float) $safeChanges['amount']
                        : (float) $record->amount;

                    abort_if(
                        $newAmount <= 0,
                        422,
                        'Advance amount must be greater than zero.'
                    );

                    abort_if(
                        $newAmount < $deductedAmount,
                        422,
                        'Advance amount cannot be less than the amount already deducted.'
                    );

                    $remainingAmount = $newAmount - $deductedAmount;

                    $safeChanges['amount'] = number_format(
                        $newAmount,
                        2,
                        '.',
                        ''
                    );

                    $safeChanges['deducted_amount'] = $deductedAmount;

                    $safeChanges['remaining_amount'] = max(
                        $remainingAmount,
                        0
                    );

                    // Keep the advance status consistent with deductions.
                    if ($remainingAmount <= 0) {
                        $safeChanges['status'] = 'Fully Deducted';
                    } elseif ($deductedAmount > 0) {
                        $safeChanges['status'] = 'Partially Deducted';
                    } else {
                        $safeChanges['status'] = 'Approved';
                    }

                    // The approving user becomes the recorded approver.
                    $safeChanges['approved_by'] = Auth::id();

                    $record->update($safeChanges);

                } else {

                    // Existing new-advance approval behaviour.
                    if ($record->status !== 'Pending') {
                        abort(422, 'The linked Driver Advance is no longer pending.');
                    }

                    $record->update([
                        'status' => 'Approved',
                        'approved_by' => Auth::id(),
                    ]);
                }

                break;
                /*
             * ASSIGNMENT
             */
            case 'Assignment':

                abort_unless(
                    $record instanceof Assignment,
                    422,
                    'The linked Assignment could not be found.'
                );

                if ($isEditRequest) {
                    $this->applyChanges(
                        $record,
                        $approvalRequest->changes,
                        [
                            'client_id',
                            'vehicle_id',
                            'driver_id',
                            'start_date',
                            'end_date',
                            'rate',
                            'rate_basis',
                            'fuel_rule',
                            'status',
                            'remarks',
                            'pickup_location',
                            'drop_location',
                            'loading_date',
                            'delivery_date',
                            'freight_amount',
                            'notes',
                        ]
                    );
                } else {
                    if ($record->status !== 'Pending') {
                        abort(422, 'The linked Assignment is no longer pending.');
                    }

                    $record->update([
                        'status' => 'Planned',
                    ]);
                }

                break;

            /*
             * LEAVE
             */
            case 'Leave':

                abort_unless(
                    $record instanceof Leave,
                    422,
                    'The linked Leave could not be found.'
                );

                if ($isEditRequest) {
                    $this->applyChanges(
                        $record,
                        $approvalRequest->changes,
                        [
                            'driver_id',
                            'leave_type',
                            'start_date',
                            'end_date',
                            'replacement_driver_id',
                            'approval_notes',
                        ]
                    );
                } elseif ($record->approval_status !== 'Pending') {
                    abort(422, 'The linked Leave is no longer pending.');
                }

                $record->update([
                    'approval_status' => 'Approved',
                ]);

                break;

            /*
             * TRIP
             */
            case 'Trip':
            case 'Trips':

                abort_unless(
                    $record instanceof Trip,
                    422,
                    'The linked Trip could not be found.'
                );

                if ($isEditRequest) {
                    $this->applyChanges(
                        $record,
                        $approvalRequest->changes,
                        [
                            'assignment_id',
                            'client_id',
                            'vehicle_id',
                            'driver_id',
                            'trip_start',
                            'trip_end',
                            'loading_point',
                            'unloading_point',
                            'rate',
                            'freight_amount',
                            'pod_file',
                            'status',
                            'remarks',
                        ]
                    );
                } else {
                    if ($record->status !== 'Pending') {
                        abort(422, 'The linked Trip is no longer pending.');
                    }

                    $record->update([
                        'status' => 'Planned',
                    ]);
                }

                break;

            /*
             * DOCUMENT UPLOAD
             */
            case 'Document':
            case 'Document Upload':

                abort_unless(
                    $record instanceof Document,
                    422,
                    'The linked Document could not be found.'
                );

                if ($isEditRequest) {
                    $this->applyChanges(
                        $record,
                        $approvalRequest->changes,
                        [
                            'document_type',
                            'document_number',
                            'issue_date',
                            'expiry_date',
                            'related_type',
                            'related_id',
                            'notes',
                        ]
                    );
                } else {
                    if ($record->status !== 'pending') {
                        abort(422, 'The linked Document is no longer pending.');
                    }

                    $rootDocumentId = $record->parent_document_id
                        ?: $record->id;

                    Document::where(function ($query) use ($rootDocumentId) {
                        $query->where('id', $rootDocumentId)
                            ->orWhere('parent_document_id', $rootDocumentId);
                    })
                        ->where('id', '!=', $record->id)
                        ->where('is_current', true)
                        ->update([
                            'is_current' => false,
                            'status' => 'archived',
                        ]);

                    $record->update([
                        'status' => 'active',
                        'is_current' => true,
                    ]);
                }

                $this->syncRelatedExpiry($record);

                break;

            default:

                abort(
                    422,
                    'Unsupported approval request type: '
                    . $approvalRequest->request_type
                );
        }
    }

    /**
     * Synchronize approved document expiry with Vehicle or Driver.
     */
    private function syncRelatedExpiry(Document $document): void
    {
        $type = strtolower(trim($document->document_type));
        $expiryDate = $document->expiry_date;

        $registrationTypes = [
            'registration',
            'vehicle registration',
            'truck registration',
        ];

        $insuranceTypes = [
            'insurance',
            'vehicle insurance',
        ];

        $licenseTypes = [
            'license',
            'driver license',
            'driving license',
        ];

        $visaTypes = ['visa'];

        if (in_array($type, $registrationTypes, true)) {
            $vehicle = $document->related;

            abort_unless(
                $vehicle instanceof Vehicle,
                422,
                'Registration document must be linked to a valid vehicle.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Registration expiry date is missing.'
            );

            $vehicle->update([
                'registration_expiry' => $expiryDate->toDateString(),
            ]);
        } elseif (in_array($type, $insuranceTypes, true)) {
            $vehicle = $document->related;

            abort_unless(
                $vehicle instanceof Vehicle,
                422,
                'Insurance document must be linked to a valid vehicle.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Insurance expiry date is missing.'
            );

            $vehicle->update([
                'insurance_expiry' => $expiryDate->toDateString(),
            ]);
        } elseif (in_array($type, $licenseTypes, true)) {
            $driver = $document->related;

            abort_unless(
                $driver instanceof Driver,
                422,
                'License document must be linked to a valid driver.'
            );

            abort_unless(
                $expiryDate,
                422,
                'License expiry date is missing.'
            );

            $driver->update([
                'license_expiry' => $expiryDate->toDateString(),
            ]);
        } elseif (in_array($type, $visaTypes, true)) {
            $driver = $document->related;

            abort_unless(
                $driver instanceof Driver,
                422,
                'Visa document must be linked to a valid driver.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Visa expiry date is missing.'
            );

            $driver->update([
                'visa_expiry' => $expiryDate->toDateString(),
            ]);
        }
    }

    /**
     * Apply rejection to the linked record.
     */
    private function applyRejection(ApprovalRequest $approvalRequest): void
    {
        $record = $approvalRequest->requestable;

        abort_unless(
            $record,
            422,
            'The linked record could not be found.'
        );

        // Rejected edit requests must not change the original record.
        if ($approvalRequest->changes !== null) {
            return;
        }

        switch ($approvalRequest->request_type) {

            /*
             * DRIVER ADVANCE
             */
            case 'Driver Advance':

                abort_unless(
                    $record instanceof DriverAdvance,
                    422,
                    'The linked Driver Advance could not be found.'
                );

                if ($record->status !== 'Pending') {
                    abort(422, 'The linked Driver Advance is no longer pending.');
                }

                $record->update([
                    'status' => 'Rejected',
                    'approved_by' => null,
                ]);

                break;

            /*
             * ASSIGNMENT
             */
            case 'Assignment':

                abort_unless(
                    $record instanceof Assignment,
                    422,
                    'The linked Assignment could not be found.'
                );

                if ($record->status !== 'Pending') {
                    abort(422, 'The linked Assignment is no longer pending.');
                }

                break;

            /*
             * LEAVE
             */
            case 'Leave':

                abort_unless(
                    $record instanceof Leave,
                    422,
                    'The linked Leave could not be found.'
                );

                if ($record->approval_status !== 'Pending') {
                    abort(422, 'The linked Leave is no longer pending.');
                }

                $record->update([
                    'approval_status' => 'Rejected',
                ]);

                break;

            /*
             * TRIP
             */
            case 'Trip':
            case 'Trips':

                abort_unless(
                    $record instanceof Trip,
                    422,
                    'The linked Trip could not be found.'
                );

                if ($record->status !== 'Pending') {
                    abort(422, 'The linked Trip is no longer pending.');
                }

                break;

            /*
             * DOCUMENT
             */
            case 'Document':
            case 'Document Upload':

                abort_unless(
                    $record instanceof Document,
                    422,
                    'The linked Document could not be found.'
                );

                if ($record->status !== 'pending') {
                    abort(422, 'The linked Document is no longer pending.');
                }

                $record->update([
                    'status' => 'rejected',
                    'is_current' => false,
                ]);

                break;

            default:

                abort(
                    422,
                    'Unsupported approval request type: '
                    . $approvalRequest->request_type
                );
        }
    }

    /**
     * Safely apply approved edit-request changes.
     */
    private function applyChanges(
        $record,
        ?array $changes,
        array $allowedFields
    ): void {
        abort_unless(
            is_array($changes),
            422,
            'The proposed changes could not be read.'
        );

        $safeChanges = array_intersect_key(
            $changes,
            array_flip($allowedFields)
        );

        abort_if(
            empty($safeChanges),
            422,
            'No valid changes were provided for approval.'
        );

        $record->update($safeChanges);
    }
}