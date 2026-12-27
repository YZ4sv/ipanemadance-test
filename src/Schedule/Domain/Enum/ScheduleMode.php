<?php

namespace Src\Schedule\Domain\Enum;

enum ScheduleMode: string
{
    case Weekly = 'weekly';
    case Shift = 'shift';
}
