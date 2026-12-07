<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumableStockUsage extends Model
{
    protected $fillable = [
        'item_id',
        'used_at',
        'quantity',
        'note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'date',
            'quantity' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ConsumableStockItem::class, 'item_id');
    }
}
