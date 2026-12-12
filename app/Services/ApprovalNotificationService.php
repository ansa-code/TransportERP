<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\ApprovalRequest;
use App\Models\User;
use Carbon\Carbon;

class ApprovalNotificationService
{
    /**
     * Notify reviewers when a new approval request is created.
     */
    public function notifyReviewers(ApprovalRequest $request): void
    {
        $requestType = strtolower(trim($request->request_type));

        $changes = $request->changes;

        $requestedStatus = is_array($changes)
            ? ($changes['status'] ?? null)
            : null;

        // Special Assignment / Trip workflow requests
        // must be reviewed only by Admin or Super Admin.
        $isSpecialWorkflowRequest =
            in_array($requestType, ['assignment', 'trip', 'trips'], true)
            && in_array(
                $requestedStatus,
                ['Delivered', 'Cancelled', 'Suspended'],
                true
            );

        if ($isSpecialWorkflowRequest) {
            $reviewRoles = [];
        } else {
            $reviewRoles = match ($requestType) {
                'driver advance' => [
                    'accounts',
                    'finance-manager',
                    'finance_manager',
                ],

                'trip', 'trips', 'assignment', 'document',
                'document upload', 'leave' => [
                    'operations',
                    'operations-manager',
                    'operations_manager',
                ],

                default => [],
            };
        }

        // Admin and Super Admin can review every request.
        $roles = array_unique(array_merge(
            ['admin', 'super-admin'],
            $reviewRoles
        ));

        $recipients = User::query()
            ->whereHas('roles', function ($query) use ($roles) {
                $query->whereIn('name', $roles)
                    ->where('is_active', true);
            })
            ->get();

        foreach ($recipients as $recipient) {
            $this->createAlert(
                userId: $recipient->id,
                request: $request,
                title: 'New Approval Request',
                message: "A new {$request->request_type} approval request (ID: {$request->id}) requires your review.",
                type: 'info'
            );
        }
    }

    /**
     * Notify the requester when the request status changes.
     */
    public function notifyRequester(
        ApprovalRequest $request,
        string $status
    ): void {
        if (! $request->requested_by) {
            return;
        }

        $details = match (strtolower($status)) {
            'approved' => [
                'Approval Request Approved',
                "Your {$request->request_type} request (ID: {$request->id}) has been approved.",
                'success',
            ],

            'returned for correction' => [
                'Request Returned for Correction',
                "Your {$request->request_type} request (ID: {$request->id}) has been returned for correction.",
                'warning',
            ],

            'rejected' => [
                'Approval Request Rejected',
                "Your {$request->request_type} request (ID: {$request->id}) has been rejected.",
                'danger',
            ],

            default => null,
        };

        if (! $details) {
            return;
        }

        [$title, $message, $type] = $details;

        $this->createAlert(
            userId: $request->requested_by,
            request: $request,
            title: $title,
            message: $message,
            type: $type
        );
    }

    /**
     * Create or refresh an individual user's alert.
     */
    private function createAlert(
        int $userId,
        ApprovalRequest $request,
        string $title,
        string $message,
        string $type
    ): void {
        Alert::updateOrCreate(
            [
                'user_id' => $userId,
                'module' => 'Approval Requests',
                'record_id' => $request->id,
                'title' => $title,
            ],
            [
                'message' => $message,
                'type' => $type,
                'status' => 'unread',
                'alert_date' => Carbon::today(),
                'read_at' => null,
            ]
        );
    }
}