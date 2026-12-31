<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalWarehouseOutboundRequest extends Model
{
    protected $fillable = [
        'contract_type',
        'request_id',
        'document_number',
        'target_url',
        'status',
        'http_status',
        'error_code',
        'error_message',
        'payload',
        'response_payload',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'response_payload' => 'array',
            'sent_at' => 'datetime',
        ];
    }
}
