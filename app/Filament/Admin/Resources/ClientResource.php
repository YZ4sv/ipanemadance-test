<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ClientResource\Pages;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Src\Identity\Domain\Enum\UserRole;

class ClientResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Клиенты';

    protected static ?string $slug = 'clients';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', UserRole::Client);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('first_name')->label('Имя'),
            TextColumn::make('last_name')->label('Фамилия'),
            TextColumn::make('phone')->label('Телефон'),
            TextColumn::make('telegram_username')->label('Telegram'),
            TextColumn::make('clientBookings_count')->counts('clientBookings')->label('Записей'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
