<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Src\Schedule\Domain\Enum\ScheduleMode;

class WorkSchedule extends Model
{
    protected $fillable = [
        'master_id',
        'mode',
        'weekly_rules',
        'work_days',
        'off_days',
        'cycle_start_date',
        'shift_start',
        'shift_end',
        'shift_break_start',
        'shift_break_end',
    ];

    protected function casts(): array
    {
        return [
            'mode' => ScheduleMode::class,
            'weekly_rules' => 'array',
            'cycle_start_date' => 'date',
        ];
    }

    public function master(): BelongsTo
    {
        return $this->belongsTo(User::class, 'master_id');
    }
}
