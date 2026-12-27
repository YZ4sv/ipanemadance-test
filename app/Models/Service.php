<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Src\Catalog\Domain\Enum\ServiceFormat;

class Service extends Model
{
    protected $fillable = [
        'uuid',
        'master_id',
        'name',
        'duration_minutes',
        'format',
        'max_participants',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'format' => ServiceFormat::class,
            'is_active' => 'boolean',
            'duration_minutes' => 'integer',
            'max_participants' => 'integer',
        ];
    }

    public function master(): BelongsTo
    {
        return $this->belongsTo(User::class, 'master_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
