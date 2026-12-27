<?php

namespace App\Filament\Admin\Resources\MockWebhookReceiptResource\Pages;

use App\Filament\Admin\Resources\MockWebhookReceiptResource;
use Filament\Resources\Pages\ListRecords;

class ListMockWebhookReceipts extends ListRecords
{
    protected static string $resource = MockWebhookReceiptResource::class;
}
