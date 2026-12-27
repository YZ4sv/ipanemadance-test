<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\WebhookDeliveryResource\Pages;
use App\Models\WebhookDelivery;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WebhookDeliveryResource extends Resource
{
    protected static ?string $model = WebhookDelivery::class;

    protected static ?string $navigationLabel = 'Webhook-доставки';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('endpoint', fn ($q) => $q->where('master_id', auth()->id()));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('event')->label('Событие'),
            TextColumn::make('status')->label('Статус'),
            TextColumn::make('response_status')->label('HTTP'),
            TextColumn::make('attempts')->label('Попытки'),
            TextColumn::make('created_at')->dateTime()->label('Когда'),
        ]);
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
