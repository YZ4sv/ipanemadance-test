<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AdminWebhookDeliveryResource\Pages;
use App\Models\WebhookDelivery;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AdminWebhookDeliveryResource extends Resource
{
    protected static ?string $model = WebhookDelivery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static string|UnitEnum|null $navigationGroup = 'Мониторинг и логи';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Webhook-доставки';

    protected static ?string $modelLabel = 'доставку';

    protected static ?string $pluralModelLabel = 'Webhook-доставки';

    protected static ?string $slug = 'webhook-deliveries';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime('d.m.Y H:i:s')->label('Когда')->sortable(),
                TextColumn::make('endpoint.master.phone')->label('Мастер')->placeholder('—'),
                TextColumn::make('event')->label('Событие')->badge()->color('info'),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'delivered', 'sent', 'success' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('response_status')->label('HTTP')->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Доставок пока нет');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAdminWebhookDeliveries::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
