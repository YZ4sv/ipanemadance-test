<?php

namespace App\Filament\Master\Resources\ScheduleOverrideResource\Pages;

use App\Filament\Master\Resources\ScheduleOverrideResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditScheduleOverride extends EditRecord
{
    protected static string $resource = ScheduleOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
