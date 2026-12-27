<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MockWebhookReceiptResource\Pages;
use App\Models\MockWebhookReceipt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MockWebhookReceiptResource extends Resource
{
    protected static ?string $model = MockWebhookReceipt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Мониторинг и логи';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Mock webhook';

    protected static ?string $modelLabel = 'входящий webhook';

    protected static ?string $pluralModelLabel = 'Входящие Mock Webhook';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime('d.m.Y H:i:s')->label('Когда')->sortable(),
                IconColumn::make('signature_valid')->boolean()->label('Подпись HMAC'),
                TextColumn::make('payload.event')->label('Событие')->badge()->color('info'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Входящих webhook пока нет');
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
