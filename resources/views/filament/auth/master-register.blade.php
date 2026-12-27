<x-filament-panels::page.simple>
    <form wire:submit="register" class="space-y-4">
        {{ $this->form }}
        <div class="flex flex-col gap-3">
            <x-filament::button type="button" wire:click="sendCode" color="gray">Отправить код</x-filament::button>
            @if ($codeSent)
                <x-filament::button type="submit">Зарегистрироваться</x-filament::button>
            @endif
        </div>
    </form>
    <p class="mt-4 text-sm">
        Уже есть аккаунт?
        <a href="{{ url('/master/login') }}" class="text-primary-600 underline">Войти</a>
    </p>
</x-filament-panels::page.simple>
