<x-filament-panels::page.simple>
    <form wire:submit="authenticate" class="space-y-4">
        {{ $this->form }}

        <div class="flex flex-col gap-3">
            <x-filament::button type="button" wire:click="sendCode" color="gray">
                Отправить код
            </x-filament::button>

            @if ($retryAfter > 0)
                <p class="text-sm text-danger-600">Повторная отправка через {{ $retryAfter }} сек.</p>
            @endif

            @if ($codeSent)
                <x-filament::button type="submit">
                    Войти
                </x-filament::button>
            @endif
        </div>
    </form>

    @if (filament()->getId() === 'master')
        <p class="mt-4 text-sm">
            Нет аккаунта?
            <a href="{{ url('/master/register') }}" class="text-primary-600 underline">Зарегистрироваться</a>
        </p>
    @endif
</x-filament-panels::page.simple>
