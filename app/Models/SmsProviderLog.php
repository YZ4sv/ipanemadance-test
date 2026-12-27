<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsProviderLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'phone',
        'ip_address',
        'user_agent',
        'provider',
        'request_payload',
        'response_payload',
        'http_status',
        'status',
        'error_message',
        'duration_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
