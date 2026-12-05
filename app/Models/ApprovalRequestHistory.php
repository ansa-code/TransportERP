<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalRequestHistory extends Model
{
    protected $fillable = [
        'approval_request_id',
        'action',
        'previous_status',
        'new_status',
        'acted_by',
        'notes',
        'changes',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(
            ApprovalRequest::class,
            'approval_request_id'
        );
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'acted_by'
        );
    }
}