<?php

namespace App\Filament\Master\Resources\ScheduleOverrideResource\Pages;

use App\Filament\Master\Resources\ScheduleOverrideResource;
use Filament\Resources\Pages\CreateRecord;
use Src\Telemetry\Application\AuditLogger;

class CreateScheduleOverride extends CreateRecord
{
    protected static string $resource = ScheduleOverrideResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['master_id'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AuditLogger::class)->log('schedule.override.created', auth()->user(), $this->record::class, $this->record->id);
    }
}
