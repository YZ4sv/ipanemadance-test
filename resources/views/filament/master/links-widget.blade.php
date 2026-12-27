<x-filament-widgets::widget>
    <x-filament::section>
        <h2 class="text-lg font-semibold">Ссылки для клиентов</h2>
        <div class="mt-3 space-y-2 text-sm">
            <p>Сайт: <a class="text-primary-600 underline" href="{{ $this->getSiteUrl() }}" target="_blank">{{ $this->getSiteUrl() }}</a></p>
            @if ($this->getTelegramUrl())
                <p>Telegram Mini App: <a class="text-primary-600 underline" href="{{ $this->getTelegramUrl() }}" target="_blank">{{ $this->getTelegramUrl() }}</a></p>
            @else
                <p>Укажите TELEGRAM_BOT_USERNAME, чтобы получить ссылку на Mini App.</p>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
