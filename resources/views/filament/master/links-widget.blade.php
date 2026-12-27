<x-filament-widgets::widget>
    <x-filament::section
        heading="Ссылки для записи клиентов"
        description="Отправьте ссылку клиентам в мессенджер или разместите в профиле — они сразу увидят ваши услуги и свободные окна."
    >
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            {{-- Ссылка на сайт --}}
            <div
                x-data="{ copied: false }"
                style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem; padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(128, 128, 128, 0.2); background: rgba(128, 128, 128, 0.05);"
            >
                <div>
                    <p style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.65;">
                        Веб-страница записи
                    </p>
                    <p style="margin-top: 0.35rem; word-break: break-all; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.875rem;">
                        {{ $this->getSiteUrl() }}
                    </p>
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <x-filament::button
                        size="sm"
                        color="primary"
                        x-on:click="navigator.clipboard?.writeText(@js($this->getSiteUrl())); copied = true; setTimeout(() => copied = false, 2000)"
                    >
                        <span x-show="!copied">Скопировать ссылку</span>
                        <span x-show="copied" x-cloak>Скопировано ✓</span>
                    </x-filament::button>

                    <x-filament::button
                        size="sm"
                        color="gray"
                        tag="a"
                        href="{{ $this->getSiteUrl() }}"
                        target="_blank"
                    >
                        Открыть
                    </x-filament::button>
                </div>
            </div>

            {{-- Ссылка на Telegram Mini App --}}
            <div
                x-data="{ copied: false }"
                style="display: flex; flex-direction: column; justify-content: space-between; gap: 0.75rem; padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(128, 128, 128, 0.2); background: rgba(128, 128, 128, 0.05);"
            >
                <div>
                    <p style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.65;">
                        Telegram Mini App
                    </p>
                    @if ($this->getTelegramUrl())
                        <p style="margin-top: 0.35rem; word-break: break-all; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.875rem;">
                            {{ $this->getTelegramUrl() }}
                        </p>
                    @else
                        <p style="margin-top: 0.35rem; font-size: 0.875rem; opacity: 0.7;">
                            Чтобы появилась ссылка на Mini App, задайте <code style="font-family: ui-monospace, monospace; font-size: 0.8rem;">TELEGRAM_BOT_USERNAME</code> в настройках окружения.
                        </p>
                    @endif
                </div>

                @if ($this->getTelegramUrl())
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                        <x-filament::button
                            size="sm"
                            color="primary"
                            x-on:click="navigator.clipboard?.writeText(@js($this->getTelegramUrl())); copied = true; setTimeout(() => copied = false, 2000)"
                        >
                            <span x-show="!copied">Скопировать ссылку</span>
                            <span x-show="copied" x-cloak>Скопировано ✓</span>
                        </x-filament::button>

                        <x-filament::button
                            size="sm"
                            color="gray"
                            tag="a"
                            href="{{ $this->getTelegramUrl() }}"
                            target="_blank"
                        >
                            Открыть
                        </x-filament::button>
                    </div>
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
