<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItAssetLocation extends Model
{
    protected $fillable = [
        'code',
        'name',
        'floor_zone',
        'pic_area_label',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(ItAsset::class, 'location_id');
    }
}
