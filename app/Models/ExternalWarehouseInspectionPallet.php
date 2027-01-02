<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalWarehouseInspectionPallet extends Model
{
    protected $fillable = [
        'inspection_session_id',
        'pallet_number',
        'capacity_kg',
        'current_weight_kg',
        'status',
        'created_by',
        'finished_by',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'capacity_kg' => 'decimal:2',
            'current_weight_kg' => 'decimal:2',
            'finished_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExternalWarehouseInspectionSession::class, 'inspection_session_id');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(ExternalWarehouseInspectionScan::class, 'pallet_id');
    }
}
