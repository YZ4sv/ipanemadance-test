<?php

namespace App\Filament\Admin\Resources\HttpRequestLogResource\Pages;

use App\Filament\Admin\Resources\HttpRequestLogResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Src\Telemetry\Application\ExportHttpLogsToClickHouseAction;

class ListHttpRequestLogs extends ListRecords
{
    protected static string $resource = HttpRequestLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Выгрузить в ClickHouse')
                ->action(function () {
                    $count = app(ExportHttpLogsToClickHouseAction::class)->execute();
                    Notification::make()->title("Выгружено записей: {$count}")->success()->send();
                }),
        ];
    }
}
