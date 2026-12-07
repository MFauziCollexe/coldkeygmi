<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumableStockOrder extends Model
{
    protected $fillable = [
        'name',
        'order_type',
        'order_date',
        'label_qty',
        'ribbon_qty',
        'note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'label_qty' => 'integer',
            'ribbon_qty' => 'integer',
        ];
    }
}
