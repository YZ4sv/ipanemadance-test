<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\ServiceResource\Pages;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Src\Catalog\Domain\Enum\ServiceFormat;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Услуги';

    protected static ?string $modelLabel = 'услугу';

    protected static ?string $pluralModelLabel = 'Услуги';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('master_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Параметры услуги')
                ->description('Услуга сразу появится на вашей странице записи, если включён переключатель «Активна».')
                ->schema([
                    TextInput::make('name')
                        ->label('Название услуги')
                        ->placeholder('Например, Консультация или Групповая тренировка')
                        ->required(),
                    TextInput::make('duration_minutes')
                        ->label('Длительность, мин')
                        ->numeric()
                        ->required()
                        ->minValue(5)
                        ->default(60)
                        ->suffix('мин'),
                    Select::make('format')
                        ->label('Формат проведения')
                        ->options([
                            ServiceFormat::Individual->value => 'Индивидуальная (1 клиент на слот)',
                            ServiceFormat::Group->value => 'Групповая (несколько клиентов на один слот)',
                        ])
                        ->default(ServiceFormat::Individual->value)
                        ->required()
                        ->live(),
                    TextInput::make('max_participants')
                        ->label('Максимум участников')
                        ->numeric()
                        ->minValue(2)
                        ->default(8)
                        ->helperText('Сколько человек может записаться на одно и то же время')
                        ->visible(fn ($get) => $get('format') === ServiceFormat::Group->value),
                    Toggle::make('is_active')
                        ->label('Активна и видна клиентам')
                        ->default(true),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('duration_minutes')
                    ->label('Длительность')
                    ->suffix(' мин')
                    ->sortable(),
                TextColumn::make('format')
                    ->label('Формат')
                    ->badge(),
                TextColumn::make('max_participants')
                    ->label('Мест')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Активна'),
            ])
            ->recordActions([
                EditAction::make()->label('Изменить'),
                DeleteAction::make()->label('Удалить'),
            ])
            ->emptyStateHeading('Услуги пока не созданы')
            ->emptyStateDescription('Добавьте первую услугу, чтобы клиенты смогли выбирать её при записи.');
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
