<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\HttpRequestLogResource\Pages;
use App\Models\HttpRequestLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class HttpRequestLogResource extends Resource
{
    protected static ?string $model = HttpRequestLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Мониторинг и логи';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'HTTP-логи';

    protected static ?string $modelLabel = 'HTTP-лог';

    protected static ?string $pluralModelLabel = 'HTTP-логи';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime('d.m.Y H:i:s')->label('Когда')->sortable(),
                TextColumn::make('method')
                    ->label('Метод')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'GET' => 'info',
                        'POST' => 'success',
                        'DELETE' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('path')->label('Путь')->limit(45)->searchable(),
                TextColumn::make('status_code')
                    ->label('HTTP')
                    ->badge()
                    ->color(fn (?int $state) => match (true) {
                        $state >= 500 => 'danger',
                        $state >= 400 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('ip_address')->label('IP')->placeholder('—'),
                TextColumn::make('duration_ms')->label('Время')->suffix(' мс')->alignRight(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('HTTP-логов пока нет');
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
