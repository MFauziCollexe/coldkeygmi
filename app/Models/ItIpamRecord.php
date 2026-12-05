<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItIpamRecord extends Model
{
    protected $fillable = [
        'vlan_id',
        'ip_address',
        'status',
        'category_id',
        'asset_id',
        'hostname',
        'pic',
        'mac_address',
        'notes',
    ];

    public function vlan(): BelongsTo
    {
        return $this->belongsTo(ItAssetVlan::class, 'vlan_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItAssetCategory::class, 'category_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(ItAsset::class, 'asset_id');
    }
}
