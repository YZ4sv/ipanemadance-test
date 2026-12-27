<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MockWebhookReceipt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'headers',
        'payload',
        'signature_valid',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'payload' => 'array',
            'signature_valid' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
