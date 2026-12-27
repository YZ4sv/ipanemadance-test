<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ClientResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Src\Identity\Domain\Enum\UserRole;
use UnitEnum;

class ClientResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Бизнес';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Клиенты';

    protected static ?string $modelLabel = 'клиента';

    protected static ?string $pluralModelLabel = 'Клиенты';

    protected static ?string $slug = 'clients';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', UserRole::Client);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('first_name')
                    ->label('Клиент')
                    ->formatStateUsing(fn (User $record) => $record->fullName() ?: '—')
                    ->description(fn (User $record) => $record->phone)
                    ->searchable(['first_name', 'last_name', 'phone']),
                TextColumn::make('telegram_username')
                    ->label('Telegram')
                    ->formatStateUsing(fn (?string $state) => $state ? '@'.ltrim($state, '@') : null)
                    ->placeholder('Не привязан'),
                TextColumn::make('clientBookings_count')->counts('clientBookings')->label('Записей')->alignCenter()->sortable(),
            ])
            ->emptyStateHeading('Клиентов пока нет');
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
