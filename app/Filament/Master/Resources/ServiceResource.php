<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\ServiceResource\Pages;
use App\Models\Service;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Src\Catalog\Domain\Enum\ServiceFormat;
use Src\Telemetry\Application\AuditLogger;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $navigationLabel = 'Услуги';

    protected static ?string $modelLabel = 'услуга';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('master_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Название')->required(),
            TextInput::make('duration_minutes')->label('Длительность, мин')->numeric()->required()->minValue(5),
            Select::make('format')->label('Формат')->options([
                ServiceFormat::Individual->value => 'Индивидуальный',
                ServiceFormat::Group->value => 'Групповой',
            ])->required()->live(),
            TextInput::make('max_participants')->label('Макс. участников')->numeric()->default(1)
                ->visible(fn ($get) => $get('format') === ServiceFormat::Group->value),
            Toggle::make('is_active')->label('Активна')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Название'),
            TextColumn::make('duration_minutes')->label('Минуты'),
            TextColumn::make('format')->label('Формат'),
            TextColumn::make('max_participants')->label('Мест'),
            IconColumn::make('is_active')->boolean()->label('Активна'),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
