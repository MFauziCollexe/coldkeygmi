<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItAsset extends Model
{
    protected $fillable = [
        'asset_code',
        'category_id',
        'name',
        'specification',
        'serial_number',
        'acquired_at',
        'warranty_until',
        'location_id',
        'employee_id',
        'ip_address',
        'vlan_id',
        'condition',
        'status',
        'reachability_status',
        'ping_latency_ms',
        'last_checked_at',
        'last_seen_at',
    ];

    protected $casts = [
        'acquired_at' => 'date',
        'warranty_until' => 'date',
        'ping_latency_ms' => 'integer',
        'last_checked_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItAssetCategory::class, 'category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(ItAssetLocation::class, 'location_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function vlan(): BelongsTo
    {
        return $this->belongsTo(ItAssetVlan::class);
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(ItAssetMutation::class, 'asset_id');
    }
}
