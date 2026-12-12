<?php

namespace App\Models;

use App\Models\Client;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Assignment extends Model
{
    protected $fillable = [

        // Assignment
        'assignment_no',

        // References
        'client_id',
        'vehicle_id',
        'driver_id',

        // Date Range
        'start_date',
        'end_date',

        // Rate
        'rate',
        'rate_basis',

        // Fuel
        'fuel_rule',

        // Existing fields
        'pickup_location',
        'drop_location',
        'loading_date',
        'delivery_date',
        'freight_amount',
        'pod_file',

        // Workflow timestamp
        'delivered_at',

        // Status
        'status',

        // Notes / Remarks
        'notes',
        'remarks',
    ];

    protected $casts = [
        'loading_date' => 'datetime',
        'delivery_date' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(
            Invoice::class,
            'invoice_assignments'
        )->withTimestamps();
    }
}