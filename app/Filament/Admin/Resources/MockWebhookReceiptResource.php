<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MockWebhookReceiptResource\Pages;
use App\Models\MockWebhookReceipt;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MockWebhookReceiptResource extends Resource
{
    protected static ?string $model = MockWebhookReceipt::class;

    protected static ?string $navigationLabel = 'Mock webhook';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->dateTime()->label('Когда'),
            IconColumn::make('signature_valid')->boolean()->label('Подпись'),
            TextColumn::make('payload.event')->label('Событие'),
        ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMockWebhookReceipts::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
