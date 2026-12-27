<?php

namespace App\Filament\Master\Resources\BookingResource\Pages;

use App\Filament\Master\Resources\BookingResource;
use Filament\Resources\Pages\ListRecords;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;
}
