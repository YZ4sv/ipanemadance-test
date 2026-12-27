<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\ScheduleOverrideResource\Pages;
use App\Models\ScheduleOverride;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScheduleOverrideResource extends Resource
{
    protected static ?string $model = ScheduleOverride::class;

    protected static ?string $navigationLabel = 'Исключения дат';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('master_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('date')->label('Дата')->required(),
            Toggle::make('is_day_off')->label('Выходной')->live(),
            TimePicker::make('start_time')->label('Начало')->seconds(false)->visible(fn ($get) => ! $get('is_day_off')),
            TimePicker::make('end_time')->label('Конец')->seconds(false)->visible(fn ($get) => ! $get('is_day_off')),
            TimePicker::make('break_start')->label('Перерыв с')->seconds(false)->visible(fn ($get) => ! $get('is_day_off')),
            TimePicker::make('break_end')->label('Перерыв до')->seconds(false)->visible(fn ($get) => ! $get('is_day_off')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('date')->date()->label('Дата'),
            IconColumn::make('is_day_off')->boolean()->label('Выходной'),
            TextColumn::make('start_time')->label('Начало'),
            TextColumn::make('end_time')->label('Конец'),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListScheduleOverrides::route('/'),
            'create' => Pages\CreateScheduleOverride::route('/create'),
            'edit' => Pages\EditScheduleOverride::route('/{record}/edit'),
        ];
    }
}
