<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItAssetCategory extends Model
{
    protected $fillable = [
        'code',
        'asset_code_prefix',
        'name',
        'depreciation_years',
        'is_active',
    ];

    protected $casts = [
        'depreciation_years' => 'integer',
        'is_active' => 'boolean',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(ItAsset::class, 'category_id');
    }
}
