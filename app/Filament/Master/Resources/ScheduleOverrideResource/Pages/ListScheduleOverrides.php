<?php

namespace App\Filament\Master\Resources\ScheduleOverrideResource\Pages;

use App\Filament\Master\Resources\ScheduleOverrideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScheduleOverrides extends ListRecords
{
    protected static string $resource = ScheduleOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
