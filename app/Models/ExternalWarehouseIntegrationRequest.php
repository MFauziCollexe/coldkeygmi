<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalWarehouseIntegrationRequest extends Model
{
    protected $fillable = [
        'contract_type',
        'request_id',
        'document_number',
        'validation_status',
        'http_status',
        'error_code',
        'error_message',
        'payload',
        'response_payload',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'response_payload' => 'array',
            'received_at' => 'datetime',
        ];
    }
}
