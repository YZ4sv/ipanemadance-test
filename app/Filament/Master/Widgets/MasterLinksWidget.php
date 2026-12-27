<?php

namespace App\Filament\Master\Widgets;

use Filament\Widgets\Widget;

class MasterLinksWidget extends Widget
{
    protected string $view = 'filament.master.links-widget';

    protected int|string|array $columnSpan = 'full';

    public function getSiteUrl(): string
    {
        $slug = auth()->user()?->masterProfile?->slug;

        return $slug ? url('/b/'.$slug) : '';
    }

    public function getTelegramUrl(): string
    {
        $slug = auth()->user()?->masterProfile?->slug;
        $bot = config('booking.telegram.bot_username');
        if (! $slug || ! $bot) {
            return '';
        }

        return 'https://t.me/'.$bot.'?startapp='.$slug;
    }
}
