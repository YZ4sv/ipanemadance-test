<?php

namespace App\Filament\Master\Resources;

use App\Filament\Master\Resources\BookingResource\Pages;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Resources\Resource;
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

    protected static ?string $navigationLabel = 'Мои записи';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('master_id', auth()->id())->with(['service', 'client']);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('starts_at')->dateTime('d.m.Y H:i')->label('Начало')->sortable(),
            TextColumn::make('service.name')->label('Услуга'),
            TextColumn::make('client_first_name')->label('Имя'),
            TextColumn::make('client_last_name')->label('Фамилия'),
            TextColumn::make('client_phone')->label('Телефон'),
            TextColumn::make('status')->badge()->label('Статус'),
        ])->filters([
            SelectFilter::make('status')->options([
                BookingStatus::Pending->value => 'Ожидает',
                BookingStatus::Confirmed->value => 'Подтверждена',
                BookingStatus::Cancelled->value => 'Отменена',
            ]),
        ])->recordActions([
            Action::make('confirm')
                ->label('Подтвердить')
                ->visible(fn (Booking $record) => $record->status === BookingStatus::Pending)
                ->action(fn (Booking $record) => app(ConfirmBookingAction::class)->execute($record, auth()->user())),
            Action::make('cancel')
                ->label('Отменить')
                ->color('danger')
                ->visible(fn (Booking $record) => $record->status !== BookingStatus::Cancelled)
                ->action(fn (Booking $record) => app(CancelBookingAction::class)->execute($record, auth()->user())),
        ]);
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
