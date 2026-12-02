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
     * Allow only Admin and Super Admin.
     */
    private function ensureAdmin(): void
    {
        abort_unless(
            Auth::user()?->hasAnyRole(['admin', 'super-admin']),
            403
        );
    }

    /**
     * Display all approval requests.
     */
    public function index()
    {
        $this->ensureAdmin();

        $requests = ApprovalRequest::with([
            'requester',
            'reviewer',
        ])
            ->latest()
            ->paginate(15);

        return view('approval-requests.index', compact('requests'));
    }

    /**
     * Display a single approval request.
     */
    public function show(ApprovalRequest $approvalRequest)
    {
        $this->ensureAdmin();

        $approvalRequest->load([
            'requester',
            'reviewer',
            'requestable',
        ]);

        return view('approval-requests.show', compact('approvalRequest'));
    }

    /**
     * Approve an approval request.
     */
    public function approve(Request $request, ApprovalRequest $approvalRequest)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $approvalRequest) {

            $approvalRequest = ApprovalRequest::whereKey($approvalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approvalRequest->status !== 'Pending') {
                abort(422, 'This request has already been reviewed.');
            }

            $this->applyApproval($approvalRequest);

            $approvalRequest->update([
                'status' => 'Approved',
                'reviewed_by' => Auth::id(),
                'review_notes' => $validated['review_notes'] ?? null,
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('approval-requests.index')
            ->with('success', 'Approval request approved successfully.');
    }

    /**
     * Reject an approval request.
     */
    public function reject(Request $request, ApprovalRequest $approvalRequest)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $approvalRequest) {

            $approvalRequest = ApprovalRequest::whereKey($approvalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approvalRequest->status !== 'Pending') {
                abort(422, 'This request has already been reviewed.');
            }

            $this->applyRejection($approvalRequest);

            $approvalRequest->update([
                'status' => 'Rejected',
                'reviewed_by' => Auth::id(),
                'review_notes' => $validated['review_notes'],
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('approval-requests.index')
            ->with('success', 'Approval request rejected successfully.');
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
                    'status' => 'Approved',
                    'approved_by' => Auth::id(),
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

                } else {

                    if ($record->approval_status !== 'Pending') {
                        abort(422, 'The linked Leave is no longer pending.');
                    }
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

                // Synchronize Vehicle/Driver expiry after approval.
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

        $visaTypes = [
            'visa',
        ];

        /*
         * VEHICLE REGISTRATION
         */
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
                'Registration expiry date is missing. Please correct the document before approval.'
            );

            $vehicle->update([
                'registration_expiry' => $expiryDate->toDateString(),
            ]);
        }

        /*
         * VEHICLE INSURANCE
         */
        elseif (in_array($type, $insuranceTypes, true)) {

            $vehicle = $document->related;

            abort_unless(
                $vehicle instanceof Vehicle,
                422,
                'Insurance document must be linked to a valid vehicle.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Insurance expiry date is missing. Please correct the document before approval.'
            );

            $vehicle->update([
                'insurance_expiry' => $expiryDate->toDateString(),
            ]);
        }

        /*
         * DRIVER LICENSE
         */
        elseif (in_array($type, $licenseTypes, true)) {

            $driver = $document->related;

            abort_unless(
                $driver instanceof Driver,
                422,
                'License document must be linked to a valid driver.'
            );

            abort_unless(
                $expiryDate,
                422,
                'License expiry date is missing. Please correct the document before approval.'
            );

            $driver->update([
                'license_expiry' => $expiryDate->toDateString(),
            ]);
        }

        /*
         * DRIVER VISA
         */
        elseif (in_array($type, $visaTypes, true)) {

            $driver = $document->related;

            abort_unless(
                $driver instanceof Driver,
                422,
                'Visa document must be linked to a valid driver.'
            );

            abort_unless(
                $expiryDate,
                422,
                'Visa expiry date is missing. Please correct the document before approval.'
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

        /*
         * Rejected edit requests do not modify
         * the original approved record.
         */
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

                $record->update([
                    'status' => 'Cancelled',
                ]);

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

                $record->update([
                    'status' => 'Cancelled',
                ]);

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