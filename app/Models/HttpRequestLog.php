<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HttpRequestLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'method',
        'path',
        'query_params',
        'request_headers',
        'request_body',
        'status_code',
        'duration_ms',
        'ip_address',
        'user_id',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'query_params' => 'array',
            'request_headers' => 'array',
            'request_body' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
