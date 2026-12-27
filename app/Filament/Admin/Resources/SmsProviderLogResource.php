<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SmsProviderLogResource\Pages;
use App\Models\SmsProviderLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SmsProviderLogResource extends Resource
{
    protected static ?string $model = SmsProviderLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Мониторинг и логи';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'SMS-логи';

    protected static ?string $modelLabel = 'SMS-лог';

    protected static ?string $pluralModelLabel = 'SMS-логи';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime('d.m.Y H:i:s')->label('Когда')->sortable(),
                TextColumn::make('phone')->label('Телефон')->searchable(),
                TextColumn::make('ip_address')->label('IP')->placeholder('—'),
                TextColumn::make('provider')->label('Провайдер')->badge()->color('gray'),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'sent', 'delivered', 'success' => 'success',
                        'failed', 'rate_limited', 'error' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('http_status')->label('HTTP')->placeholder('—'),
                TextColumn::make('error_message')->label('Ошибка')->limit(40)->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('SMS-логов пока нет');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsProviderLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
