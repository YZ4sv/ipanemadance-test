<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AllBookingResource\Pages;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Src\Booking\Application\CancelBookingAction;
use Src\Booking\Application\ConfirmBookingAction;
use Src\Booking\Domain\Enum\BookingStatus;

class AllBookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $navigationLabel = 'Все записи';

    protected static ?string $slug = 'bookings';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('starts_at')->dateTime('d.m.Y H:i')->label('Начало')->sortable(),
            TextColumn::make('master.phone')->label('Мастер'),
            TextColumn::make('service.name')->label('Услуга'),
            TextColumn::make('client_phone')->label('Клиент'),
            TextColumn::make('status')->badge()->label('Статус'),
        ])->filters([
            SelectFilter::make('status')->options([
                BookingStatus::Pending->value => 'Ожидает',
                BookingStatus::Confirmed->value => 'Подтверждена',
                BookingStatus::Cancelled->value => 'Отменена',
            ]),
            SelectFilter::make('master_id')->relationship('master', 'phone')->label('Мастер'),
        ])->recordActions([
            Action::make('confirm')->label('Подтвердить')
                ->visible(fn (Booking $record) => $record->status === BookingStatus::Pending)
                ->action(fn (Booking $record) => app(ConfirmBookingAction::class)->execute($record, auth()->user())),
            Action::make('cancel')->label('Отменить')->color('danger')
                ->visible(fn (Booking $record) => $record->status !== BookingStatus::Cancelled)
                ->action(fn (Booking $record) => app(CancelBookingAction::class)->execute($record, auth()->user())),
        ]);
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
