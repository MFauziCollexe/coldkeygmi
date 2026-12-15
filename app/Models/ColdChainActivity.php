<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColdChainActivity extends Model
{
    protected $fillable = [
        'activity_date',
        'activity_type',
        'customer_id',
        'customer_name',
        'vehicle_number',
        'container_number',
        'driver',
        'loading_start',
        'loading_finish',
        'arrival_time',
        'destination',
        'remarks',
        'approval_subject',
        'change_plan',
        'loading_status',
        'doc_scan_status',
        'pallet_count',
        'net_weight_kg',
        'created_by',
    ];

    protected $casts = [
        'activity_date' => 'date:Y-m-d',
        'arrival_time' => 'datetime',
        'start_process' => 'datetime',
        'end_process' => 'datetime',
        'pallet_count' => 'integer',
        'net_weight_kg' => 'decimal:3',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
