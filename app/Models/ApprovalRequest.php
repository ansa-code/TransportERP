<?php

namespace App\Models;

use App\Services\ApprovalNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalRequest extends Model
{
    protected $fillable = [
        'request_type',
        'requestable_id',
        'requestable_type',
        'requested_by',
        'reviewed_by',
        'reason',
        'review_notes',
        'changes',
        'status',
        'reviewed_at',
    ];

    protected $casts = [
        'changes' => 'array',
        'reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // New approval request submitted.
        static::created(function (ApprovalRequest $request) {
            if (strtolower($request->status) === 'pending') {
                app(ApprovalNotificationService::class)
                    ->notifyReviewers($request);
            }
        });

        // Approval status changed.
        static::updated(function (ApprovalRequest $request) {
            if (! $request->wasChanged('status')) {
                return;
            }

            $oldStatus = strtolower(
                (string) $request->getOriginal('status')
            );

            $newStatus = strtolower(
                (string) $request->status
            );

            $notificationService = app(
                ApprovalNotificationService::class
            );

            // Request returned for correction and resubmitted.
            if (
                $oldStatus === 'returned for correction'
                && $newStatus === 'pending'
            ) {
                $notificationService->notifyReviewers($request);
                return;
            }

            // Notify requester about review outcome.
            if (in_array($newStatus, [
                'approved',
                'returned for correction',
                'rejected',
            ], true)) {
                $notificationService->notifyRequester(
                    $request,
                    $request->status
                );
            }
        });
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function requestable(): MorphTo
    {
        return $this->morphTo();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(
            ApprovalRequestHistory::class,
            'approval_request_id'
        )->latest();
    }
}