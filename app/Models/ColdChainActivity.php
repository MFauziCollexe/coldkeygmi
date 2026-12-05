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
        'driver',
        'loading_start',
        'loading_finish',
        'destination',
        'remarks',
        'loading_status',
        'doc_scan_status',
        'pallet_count',
        'net_weight_kg',
        'created_by',
    ];

    protected $casts = [
        'activity_date' => 'date:Y-m-d',
        'pallet_count' => 'integer',
        'net_weight_kg' => 'decimal:3',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
