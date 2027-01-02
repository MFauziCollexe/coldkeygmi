<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalWarehouseInspectionSession extends Model
{
    protected $fillable = [
        'integration_request_id',
        'document_number',
        'instruction_payload',
        'status',
        'created_by',
        'completed_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'instruction_payload' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function pallets(): HasMany
    {
        return $this->hasMany(ExternalWarehouseInspectionPallet::class, 'inspection_session_id');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(ExternalWarehouseInspectionScan::class, 'inspection_session_id');
    }
}
