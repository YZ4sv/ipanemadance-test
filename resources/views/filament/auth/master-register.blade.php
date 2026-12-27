<x-filament-panels::page.simple>
    <form wire:submit="register" class="space-y-4">
        {{ $this->form }}

        <div class="flex flex-col gap-2.5" style="margin-top: 1.25rem;">
            @if ($codeSent)
                <x-filament::button type="submit" class="w-full">
                    Создать кабинет мастера
                </x-filament::button>
            @endif

            <x-filament::button
                type="button"
                wire:click="sendCode"
                :color="$codeSent ? 'gray' : 'primary'"
                class="w-full"
            >
                {{ $codeSent ? 'Отправить код повторно' : 'Получить SMS-код' }}
            </x-filament::button>
        </div>
    </form>

    <div class="mt-6 flex flex-col items-center gap-2 border-t border-gray-200 pt-4 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
        <p>
            Уже есть аккаунт?
            <a href="{{ url('/master/login') }}" class="font-medium text-primary-600 hover:underline dark:text-primary-400">
                Войти
            </a>
        </p>
        <a href="{{ url('/') }}" class="text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
            ← Вернуться на сайт
        </a>
    </div>
</x-filament-panels::page.simple>
