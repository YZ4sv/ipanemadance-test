<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    protected $fillable = [
        'phone',
        'purpose',
        'code_hash',
        'attempts_count',
        'max_attempts',
        'expires_at',
        'verified_at',
        'invalidated_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'invalidated_at' => 'datetime',
            'attempts_count' => 'integer',
            'max_attempts' => 'integer',
        ];
    }
}
