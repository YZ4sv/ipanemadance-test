<?php

namespace Src\Schedule\Domain\Service;

use App\Models\ScheduleOverride;
use App\Models\User;
use App\Models\WorkSchedule;
use DateTimeImmutable;
use DateTimeZone;
use Src\Schedule\Domain\Enum\ScheduleMode;

final class ScheduleResolver
{
    /**
     * @return list<array{start: DateTimeImmutable, end: DateTimeImmutable}>
     */
    public function workingIntervals(User $master, string $date): array
    {
        $timezone = $master->masterProfile?->timezone ?: 'Europe/Moscow';
        $tz = new DateTimeZone($timezone);
        $day = new DateTimeImmutable($date.' 00:00:00', $tz);

        $override = ScheduleOverride::query()
            ->where('master_id', $master->id)
            ->whereDate('date', $date)
            ->first();

        if ($override) {
            if ($override->is_day_off) {
                return [];
            }

            return $this->splitBreak(
                $day,
                $override->start_time,
                $override->end_time,
                $override->break_start,
                $override->break_end,
                $tz,
            );
        }

        $schedule = WorkSchedule::query()->where('master_id', $master->id)->first();
        if (! $schedule) {
            return [];
        }

        if ($schedule->mode === ScheduleMode::Shift) {
            return $this->shiftIntervals($schedule, $day, $tz);
        }

        return $this->weeklyIntervals($schedule, $day, $tz);
    }

    public function isWorkingDay(User $master, string $date): bool
    {
        return $this->workingIntervals($master, $date) !== [];
    }

    /**
     * @return list<array{start: DateTimeImmutable, end: DateTimeImmutable}>
     */
    private function weeklyIntervals(WorkSchedule $schedule, DateTimeImmutable $day, DateTimeZone $tz): array
    {
        $isoDay = (int) $day->format('N');
        $rules = $schedule->weekly_rules ?? [];
        $rule = null;
        foreach ($rules as $item) {
            if ((int) ($item['day'] ?? 0) === $isoDay) {
                $rule = $item;
                break;
            }
        }

        if (! $rule || empty($rule['is_working'])) {
            return [];
        }

        return $this->splitBreak(
            $day,
            $rule['start'] ?? null,
            $rule['end'] ?? null,
            $rule['break_start'] ?? null,
            $rule['break_end'] ?? null,
            $tz,
        );
    }

    /**
     * @return list<array{start: DateTimeImmutable, end: DateTimeImmutable}>
     */
    private function shiftIntervals(WorkSchedule $schedule, DateTimeImmutable $day, DateTimeZone $tz): array
    {
        if (! $schedule->cycle_start_date || ! $schedule->work_days || $schedule->off_days === null) {
            return [];
        }

        $start = DateTimeImmutable::createFromInterface($schedule->cycle_start_date)->setTimezone($tz)->setTime(0, 0);
        $daysSince = (int) $start->diff($day)->format('%r%a');
        if ($daysSince < 0) {
            return [];
        }

        $cycle = $schedule->work_days + $schedule->off_days;
        if ($cycle <= 0) {
            return [];
        }

        if (($daysSince % $cycle) >= $schedule->work_days) {
            return [];
        }

        return $this->splitBreak(
            $day,
            $schedule->shift_start,
            $schedule->shift_end,
            $schedule->shift_break_start,
            $schedule->shift_break_end,
            $tz,
        );
    }

    /**
     * @return list<array{start: DateTimeImmutable, end: DateTimeImmutable}>
     */
    private function splitBreak(
        DateTimeImmutable $day,
        ?string $start,
        ?string $end,
        ?string $breakStart,
        ?string $breakEnd,
        DateTimeZone $tz,
    ): array {
        if (! $start || ! $end) {
            return [];
        }

        $workStart = $this->atTime($day, $start, $tz);
        $workEnd = $this->atTime($day, $end, $tz);
        if ($workEnd <= $workStart) {
            return [];
        }

        if ($breakStart && $breakEnd) {
            $bStart = $this->atTime($day, $breakStart, $tz);
            $bEnd = $this->atTime($day, $breakEnd, $tz);
            if ($bStart > $workStart && $bEnd < $workEnd && $bEnd > $bStart) {
                return [
                    ['start' => $workStart, 'end' => $bStart],
                    ['start' => $bEnd, 'end' => $workEnd],
                ];
            }
        }

        return [['start' => $workStart, 'end' => $workEnd]];
    }

    private function atTime(DateTimeImmutable $day, string $time, DateTimeZone $tz): DateTimeImmutable
    {
        $time = substr($time, 0, 5);

        return new DateTimeImmutable($day->format('Y-m-d').' '.$time.':00', $tz);
    }
}
