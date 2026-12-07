<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsumableStockItem extends Model
{
    protected $fillable = [
        'item_key',
        'name',
        'total_in',
        'total_out',
    ];

    protected function casts(): array
    {
        return [
            'total_in' => 'integer',
            'total_out' => 'integer',
        ];
    }

    public function usages(): HasMany
    {
        return $this->hasMany(ConsumableStockUsage::class, 'item_id');
    }
}
