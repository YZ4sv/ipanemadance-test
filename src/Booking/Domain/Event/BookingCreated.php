<?php

namespace Src\Booking\Domain\Event;

use DateTimeImmutable;
use Src\Shared\Domain\Event\DomainEvent;

final readonly class BookingCreated implements DomainEvent
{
    public function __construct(public int $bookingId) {}

    public function occurredAt(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }

    public function eventName(): string
    {
        return 'booking.created';
    }
}
