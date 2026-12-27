<?php

namespace Src\Catalog\Domain\Enum;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ServiceFormat: string implements HasColor, HasLabel
{
    case Individual = 'individual';
    case Group = 'group';

    public function getLabel(): string
    {
        return match ($this) {
            self::Individual => 'Индивидуальная',
            self::Group => 'Групповая',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Individual => 'gray',
            self::Group => 'info',
        };
    }
}
