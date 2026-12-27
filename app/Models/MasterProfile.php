<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterProfile extends Model
{
    protected $fillable = [
        'user_id',
        'slug',
        'business_name',
        'timezone',
        'slot_step_minutes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
