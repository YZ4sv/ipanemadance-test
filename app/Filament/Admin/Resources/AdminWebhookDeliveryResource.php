<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AdminWebhookDeliveryResource\Pages;
use App\Models\WebhookDelivery;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AdminWebhookDeliveryResource extends Resource
{
    protected static ?string $model = WebhookDelivery::class;

    protected static ?string $navigationLabel = 'Webhook-доставки';

    protected static ?string $slug = 'webhook-deliveries';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('endpoint.master.phone')->label('Мастер'),
            TextColumn::make('event')->label('Событие'),
            TextColumn::make('status')->label('Статус'),
            TextColumn::make('response_status')->label('HTTP'),
            TextColumn::make('created_at')->dateTime()->label('Когда'),
        ])->defaultSort('id', 'desc');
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
