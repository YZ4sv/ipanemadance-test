<?php

namespace Src\Booking\Domain\Service;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Src\Booking\Domain\Enum\BookingStatus;
use Src\Catalog\Domain\Enum\ServiceFormat;
use Src\Schedule\Domain\Service\ScheduleResolver;
use Src\Shared\Domain\Clock\ClockInterface;
use Src\Shared\Domain\ValueObject\TimeRange;

final class SlotAvailabilityService
{
    public function __construct(
        private ScheduleResolver $scheduleResolver,
        private ClockInterface $clock,
    ) {}

    /**
     * @return list<array{starts_at: string, ends_at: string, spots_left: int, max_participants: int}>
     */
    public function slotsFor(User $master, Service $service, string $date): array
    {
        $intervals = $this->scheduleResolver->workingIntervals($master, $date);
        if ($intervals === []) {
            return [];
        }

        $step = max(5, (int) ($master->masterProfile?->slot_step_minutes ?: 30));
        $duration = $service->duration_minutes;
        $now = $this->clock->now();
        $bookings = $this->activeBookings($master, $date);
        $slots = [];

        foreach ($intervals as $interval) {
            $cursor = $interval['start'];
            while ($cursor->modify('+'.$duration.' minutes') <= $interval['end']) {
                $slotEnd = $cursor->modify('+'.$duration.' minutes');
                if ($cursor > $now) {
                    $availability = $this->availability($service, $cursor, $slotEnd, $bookings);
                    if ($availability['available']) {
                        $slots[] = [
                            'starts_at' => $cursor->format(DateTimeImmutable::ATOM),
                            'ends_at' => $slotEnd->format(DateTimeImmutable::ATOM),
                            'spots_left' => $availability['spots_left'],
                            'max_participants' => $service->format === ServiceFormat::Group ? $service->max_participants : 1,
                        ];
                    }
                }
                $cursor = $cursor->modify('+'.$step.' minutes');
            }
        }

        return $slots;
    }

    /**
     * @return list<string>
     */
    public function availableDates(User $master, string $month): array
    {
        $start = new DateTimeImmutable($month.'-01');
        $end = $start->modify('last day of this month');
        $dates = [];
        for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            if ($this->scheduleResolver->isWorkingDay($master, $date)) {
                $dates[] = $date;
            }
        }

        return $dates;
    }

    public function assertSlotAvailable(User $master, Service $service, DateTimeImmutable $startsAt): DateTimeImmutable
    {
        $tz = new DateTimeZone($master->masterProfile?->timezone ?: 'Europe/Moscow');
        $localStart = $startsAt->setTimezone($tz);
        $endsAt = $localStart->modify('+'.$service->duration_minutes.' minutes');
        $date = $localStart->format('Y-m-d');
        $intervals = $this->scheduleResolver->workingIntervals($master, $date);
        $range = new TimeRange($localStart, $endsAt);

        $inside = false;
        foreach ($intervals as $interval) {
            $work = new TimeRange($interval['start'], $interval['end']);
            if ($work->contains($range)) {
                $inside = true;
                break;
            }
        }

        if (! $inside) {
            throw new \Src\Booking\Domain\Exception\BookingException('Выбранное время недоступно.');
        }

        $availability = $this->availability($service, $localStart, $endsAt, $this->activeBookings($master, $date));
        if (! $availability['available']) {
            throw new \Src\Booking\Domain\Exception\BookingException('На это время нет свободных мест.');
        }

        return $endsAt;
    }

    /**
     * @return list<Booking>
     */
    private function activeBookings(User $master, string $date): array
    {
        $tz = new DateTimeZone($master->masterProfile?->timezone ?: 'Europe/Moscow');
        $utc = new DateTimeZone('UTC');
        $dayStartUtc = (new DateTimeImmutable($date.' 00:00:00', $tz))->setTimezone($utc);
        $dayEndUtc = $dayStartUtc->modify('+1 day');

        return Booking::query()
            ->where('master_id', $master->id)
            ->where('starts_at', '<', $dayEndUtc)
            ->where('ends_at', '>', $dayStartUtc)
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
            ->get()
            ->all();
    }

    /**
     * @param  list<Booking>  $bookings
     * @return array{available: bool, spots_left: int}
     */
    private function availability(Service $service, DateTimeImmutable $start, DateTimeImmutable $end, array $bookings): array
    {
        $slot = new TimeRange($start, $end);
        $sameSlotCount = 0;

        foreach ($bookings as $booking) {
            $existing = new TimeRange(
                $booking->starts_at->toDateTimeImmutable(),
                $booking->ends_at->toDateTimeImmutable(),
            );

            if (! $slot->overlaps($existing)) {
                continue;
            }

            $sameServiceSameTime = $booking->service_id === $service->id
                && $booking->starts_at->equalTo($start)
                && $booking->ends_at->equalTo($end);

            if ($service->format === ServiceFormat::Group && $sameServiceSameTime) {
                $sameSlotCount++;
                continue;
            }

            return ['available' => false, 'spots_left' => 0];
        }

        if ($service->format === ServiceFormat::Group) {
            $left = max(0, $service->max_participants - $sameSlotCount);

            return ['available' => $left > 0, 'spots_left' => $left];
        }

        return ['available' => true, 'spots_left' => 1];
    }
}
