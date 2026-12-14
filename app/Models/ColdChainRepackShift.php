<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColdChainRepackShift extends Model
{
    protected $fillable = [
        'shift_date',
        'customer_id',
        'customer_name',
        'approval_subject',
        'job',
        'item',
        'shift_number',
        'start_time',
        'end_time',
        'pic',
        'status',
        'doc_scan_status',
        'created_by',
    ];

    protected $casts = [
        'shift_date' => 'date:Y-m-d',
        'shift_number' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
