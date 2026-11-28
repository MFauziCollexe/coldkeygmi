<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItAssetMutation extends Model
{
    protected $fillable = [
        'document_number',
        'asset_id',
        'mutation_type',
        'mutation_date',
        'source_location_id',
        'source_location_name',
        'source_employee_id',
        'source_pic_name',
        'target_location_id',
        'target_location_name',
        'target_employee_id',
        'target_pic_name',
        'condition',
        'previous_status',
        'new_status',
        'reason',
        'recorded_by',
    ];

    protected $casts = [
        'mutation_date' => 'date',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(ItAsset::class);
    }

    public function sourceLocation(): BelongsTo
    {
        return $this->belongsTo(ItAssetLocation::class, 'source_location_id');
    }

    public function targetLocation(): BelongsTo
    {
        return $this->belongsTo(ItAssetLocation::class, 'target_location_id');
    }

    public function sourceEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'source_employee_id');
    }

    public function targetEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'target_employee_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
