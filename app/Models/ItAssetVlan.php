<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItAssetVlan extends Model
{
    protected $fillable = [
        'vlan_id',
        'segment_name',
        'subnet_cidr',
        'gateway_ip',
        'dhcp_start_ip',
        'dhcp_end_ip',
        'purpose',
        'is_active',
    ];

    protected $casts = [
        'vlan_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(ItAsset::class, 'vlan_id');
    }
}
