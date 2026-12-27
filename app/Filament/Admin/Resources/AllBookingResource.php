<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AllBookingResource\Pages;
use App\Models\Booking;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Src\Booking\Application\CancelBookingAction;
use Src\Booking\Application\ConfirmBookingAction;
use Src\Booking\Domain\Enum\BookingStatus;
use UnitEnum;

class AllBookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Бизнес';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Все записи';

    protected static ?string $modelLabel = 'запись';

    protected static ?string $pluralModelLabel = 'Все записи';

    protected static ?string $slug = 'bookings';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('starts_at')->dateTime('d.m.Y H:i')->label('Дата и время')->sortable(),
                TextColumn::make('master.phone')
                    ->label('Мастер')
                    ->formatStateUsing(fn (Booking $record) => $record->master?->masterProfile?->business_name ?: $record->master?->fullName() ?: $record->master?->phone)
                    ->description(fn (Booking $record) => $record->master?->phone)
                    ->searchable(),
                TextColumn::make('service.name')->label('Услуга')->searchable(),
                TextColumn::make('client_phone')
                    ->label('Клиент')
                    ->formatStateUsing(fn (Booking $record) => trim($record->client_first_name.' '.$record->client_last_name) ?: $record->client_phone)
                    ->description(fn (Booking $record) => $record->client_phone)
                    ->searchable(['client_first_name', 'client_last_name', 'client_phone']),
                TextColumn::make('status')->badge()->label('Статус'),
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
                SelectFilter::make('master_id')->relationship('master', 'phone')->label('Мастер'),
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
                    ->visible(fn (Booking $record) => $record->status !== BookingStatus::Cancelled)
                    ->action(function (Booking $record) {
                        app(CancelBookingAction::class)->execute($record, auth()->user());
                        Notification::make()->title('Запись отменена')->success()->send();
                    }),
            ])
            ->emptyStateHeading('Записей пока нет');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAllBookings::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
