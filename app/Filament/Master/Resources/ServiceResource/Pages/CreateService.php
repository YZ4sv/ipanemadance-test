<?php

namespace App\Filament\Master\Resources\ServiceResource\Pages;

use App\Filament\Master\Resources\ServiceResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Src\Catalog\Domain\Enum\ServiceFormat;
use Src\Telemetry\Application\AuditLogger;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['master_id'] = auth()->id();
        $data['uuid'] = (string) Str::uuid();
        if (($data['format'] ?? null) !== ServiceFormat::Group->value) {
            $data['max_participants'] = 1;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AuditLogger::class)->log('service.created', auth()->user(), $this->record::class, $this->record->id);
    }
}
