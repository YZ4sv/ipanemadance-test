<?php

namespace App\Filament\Master\Resources\ServiceResource\Pages;

use App\Filament\Master\Resources\ServiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Src\Catalog\Domain\Enum\ServiceFormat;
use Src\Telemetry\Application\AuditLogger;

class EditService extends EditRecord
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['format'] ?? null) !== ServiceFormat::Group->value) {
            $data['max_participants'] = 1;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        app(AuditLogger::class)->log('service.updated', auth()->user(), $this->record::class, $this->record->id);
    }
}
