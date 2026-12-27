<?php

namespace App\Filament\Master\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Кабинет мастера';

    public function getWidgets(): array
    {
        return [
            \App\Filament\Master\Widgets\MasterLinksWidget::class,
            \App\Filament\Master\Widgets\MasterStatsWidget::class,
        ];
    }
}
