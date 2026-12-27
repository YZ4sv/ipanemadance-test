<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Мониторинг и логи';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Журнал действий';

    protected static ?string $modelLabel = 'запись журнала';

    protected static ?string $pluralModelLabel = 'Журнал действий';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime('d.m.Y H:i:s')->label('Когда')->sortable(),
                TextColumn::make('actor_role')->label('Роль')->badge()->color('gray'),
                TextColumn::make('actor.phone')->label('Пользователь')->placeholder('Система')->searchable(),
                TextColumn::make('action')->label('Действие')->badge()->color('info')->searchable(),
                TextColumn::make('subject_type')
                    ->label('Объект')
                    ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '—'),
                TextColumn::make('ip_address')->label('IP')->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Событий пока нет');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
