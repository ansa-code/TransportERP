<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = [
        'user_id',
        'module',
        'record_id',
        'title',
        'message',
        'type',
        'status',
        'alert_date',
        'read_at',
    ];

    protected $casts = [
        'alert_date' => 'date',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}