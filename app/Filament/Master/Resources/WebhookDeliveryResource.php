<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\WebhookDeliveryResource\Pages;
use App\Models\WebhookDelivery;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WebhookDeliveryResource extends Resource
{
    protected static ?string $model = WebhookDelivery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Webhook-доставки';

    protected static ?string $modelLabel = 'доставку';

    protected static ?string $pluralModelLabel = 'Webhook-доставки';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('endpoint', fn ($q) => $q->where('master_id', auth()->id()));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime('d.m.Y H:i:s')->label('Когда')->sortable(),
                TextColumn::make('event')
                    ->label('Событие')
                    ->badge()
                    ->color('info'),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'delivered', 'sent', 'success' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('response_status')->label('HTTP')->placeholder('—'),
                TextColumn::make('attempts')->label('Попыток')->alignCenter(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Доставок пока нет')
            ->emptyStateDescription('Здесь появится история отправленных webhook-уведомлений о новых записях.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWebhookDeliveries::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
