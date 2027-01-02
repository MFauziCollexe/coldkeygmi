<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalWarehouseInspectionScan extends Model
{
    protected $fillable = [
        'inspection_session_id',
        'pallet_id',
        'barcode',
        'sku',
        'item_description',
        'batch_no',
        'expiry_date',
        'prod_date',
        'qty_pack',
        'weight_kg',
        'status',
        'scanned_by',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'prod_date' => 'date',
            'weight_kg' => 'decimal:2',
            'scanned_at' => 'datetime',
        ];
    }

    public function pallet(): BelongsTo
    {
        return $this->belongsTo(ExternalWarehouseInspectionPallet::class, 'pallet_id');
    }
}
