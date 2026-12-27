<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\BookingResource\Pages;
use App\Models\Booking;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Src\Booking\Application\CancelBookingAction;
use Src\Booking\Application\ConfirmBookingAction;
use Src\Booking\Domain\Enum\BookingStatus;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Мои записи';

    protected static ?string $modelLabel = 'запись';

    protected static ?string $pluralModelLabel = 'Записи клиентов';

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getEloquentQuery()
            ->where('status', BookingStatus::Pending)
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('master_id', auth()->id())->with(['service', 'client']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('starts_at')
                    ->dateTime('d.m.Y H:i')
                    ->label('Дата и время')
                    ->sortable(),
                TextColumn::make('service.name')
                    ->label('Услуга')
                    ->description(fn (Booking $record) => $record->service ? $record->service->duration_minutes.' мин' : null)
                    ->searchable(),
                TextColumn::make('client_first_name')
                    ->label('Клиент')
                    ->formatStateUsing(fn (Booking $record) => trim($record->client_first_name.' '.$record->client_last_name))
                    ->description(fn (Booking $record) => $record->client_phone)
                    ->searchable(['client_first_name', 'client_last_name', 'client_phone']),
                TextColumn::make('status')
                    ->badge()
                    ->label('Статус'),
            ])
            ->defaultSort('starts_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        BookingStatus::Pending->value => 'Ожидает',
                        BookingStatus::Confirmed->value => 'Подтверждена',
                        BookingStatus::Cancelled->value => 'Отменена',
                    ]),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Подтвердить')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Booking $record) => $record->status === BookingStatus::Pending)
                    ->action(function (Booking $record) {
                        app(ConfirmBookingAction::class)->execute($record, auth()->user());
                        Notification::make()->title('Запись подтверждена')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Отменить')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Отменить запись?')
                    ->modalDescription('Слот снова станет доступен другим клиентам.')
                    ->visible(fn (Booking $record) => $record->status !== BookingStatus::Cancelled)
                    ->action(function (Booking $record) {
                        app(CancelBookingAction::class)->execute($record, auth()->user());
                        Notification::make()->title('Запись отменена')->success()->send();
                    }),
            ])
            ->emptyStateHeading('Пока нет записей')
            ->emptyStateDescription('Поделитесь вашей ссылкой с дашборда, чтобы клиенты могли записаться онлайн.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
