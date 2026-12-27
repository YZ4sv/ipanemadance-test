<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\ScheduleOverrideResource\Pages;
use App\Models\ScheduleOverride;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScheduleOverrideResource extends Resource
{
    protected static ?string $model = ScheduleOverride::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Исключения дат';

    protected static ?string $modelLabel = 'исключение';

    protected static ?string $pluralModelLabel = 'Исключения дат';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('master_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Особый день в календаре')
                ->description('Переопределите стандартный график для конкретной даты: сделайте выходной или сокращённый день.')
                ->schema([
                    DatePicker::make('date')
                        ->label('Дата')
                        ->displayFormat('d.m.Y')
                        ->required(),
                    Toggle::make('is_day_off')
                        ->label('Полностью выходной день')
                        ->inline(false)
                        ->live(),
                    TimePicker::make('start_time')
                        ->label('Начало работы')
                        ->seconds(false)
                        ->visible(fn ($get) => ! $get('is_day_off')),
                    TimePicker::make('end_time')
                        ->label('Окончание работы')
                        ->seconds(false)
                        ->visible(fn ($get) => ! $get('is_day_off')),
                    TimePicker::make('break_start')
                        ->label('Перерыв с')
                        ->seconds(false)
                        ->visible(fn ($get) => ! $get('is_day_off')),
                    TimePicker::make('break_end')
                        ->label('Перерыв до')
                        ->seconds(false)
                        ->visible(fn ($get) => ! $get('is_day_off')),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date('d.m.Y')->label('Дата')->sortable(),
                IconColumn::make('is_day_off')->boolean()->label('Выходной'),
                TextColumn::make('start_time')->label('Начало')->placeholder('—'),
                TextColumn::make('end_time')->label('Окончание')->placeholder('—'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([
                EditAction::make()->label('Изменить'),
                DeleteAction::make()->label('Удалить'),
            ])
            ->emptyStateHeading('Исключений пока нет')
            ->emptyStateDescription('Добавьте отпуск, выходной или особые часы работы для конкретной даты.');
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
