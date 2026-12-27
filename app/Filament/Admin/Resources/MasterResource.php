<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MasterResource\Pages;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Src\Identity\Domain\Enum\UserRole;

class MasterResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Мастера';

    protected static ?string $slug = 'masters';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', UserRole::Master)->with('masterProfile');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('first_name')->label('Имя'),
            TextColumn::make('last_name')->label('Фамилия'),
            TextColumn::make('phone')->label('Телефон'),
            TextColumn::make('masterProfile.business_name')->label('Бизнес'),
            TextColumn::make('masterProfile.slug')->label('Slug'),
            TextColumn::make('masterBookings_count')->counts('masterBookings')->label('Записей'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMasters::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
