<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\HttpRequestLogResource\Pages;
use App\Models\HttpRequestLog;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HttpRequestLogResource extends Resource
{
    protected static ?string $model = HttpRequestLog::class;

    protected static ?string $navigationLabel = 'HTTP-логи';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->dateTime()->label('Когда')->sortable(),
            TextColumn::make('method')->label('Метод'),
            TextColumn::make('path')->label('Путь')->limit(40),
            TextColumn::make('status_code')->label('HTTP'),
            TextColumn::make('ip_address')->label('IP'),
            TextColumn::make('duration_ms')->label('мс'),
        ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHttpRequestLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
