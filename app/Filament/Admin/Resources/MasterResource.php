<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MasterResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Src\Identity\Domain\Enum\UserRole;
use UnitEnum;

class MasterResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Бизнес';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Мастера';

    protected static ?string $modelLabel = 'мастера';

    protected static ?string $pluralModelLabel = 'Мастера';

    protected static ?string $slug = 'masters';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', UserRole::Master)->with('masterProfile');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('first_name')
                    ->label('Мастер')
                    ->formatStateUsing(fn (User $record) => $record->fullName())
                    ->description(fn (User $record) => $record->phone)
                    ->searchable(['first_name', 'last_name', 'phone']),
                TextColumn::make('masterProfile.business_name')->label('Студия / бизнес')->searchable()->placeholder('—'),
                TextColumn::make('masterProfile.slug')
                    ->label('Ссылка записи')
                    ->formatStateUsing(fn (?string $state) => $state ? '/b/'.$state : '—')
                    ->url(fn (User $record) => $record->masterProfile?->slug ? url('/b/'.$record->masterProfile->slug) : null, shouldOpenInNewTab: true)
                    ->color('primary'),
                TextColumn::make('masterBookings_count')->counts('masterBookings')->label('Записей')->alignCenter()->sortable(),
            ])
            ->emptyStateHeading('Мастеров пока нет');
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
