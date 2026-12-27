<?php

namespace App\Filament\Master\Pages\Auth;

use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Src\Identity\Application\RegisterMasterAction;
use Src\Identity\Application\SendOtpAction;
use Src\Identity\Domain\Exception\OtpException;
use Src\Identity\Domain\Exception\SmsRateLimitException;

class Register extends SimplePage
{
    protected static bool $isDiscovered = false;

    protected static string $layout = 'filament-panels::components.layout.simple';

    protected string $view = 'filament.auth.master-register';

    protected static ?string $slug = 'register';

    public ?array $data = [];

    public bool $codeSent = false;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')->label('Имя')->placeholder('Анна')->required(),
            TextInput::make('last_name')->label('Фамилия')->placeholder('Иванова')->required(),
            TextInput::make('business_name')
                ->label('Название студии или бизнеса')
                ->placeholder('Например, Студия Анны')
                ->helperText('Будет показано клиентам на странице записи'),
            TextInput::make('phone')
                ->label('Номер телефона')
                ->required()
                ->tel()
                ->placeholder('+79991234567')
                ->helperText('Формат: +7 и 10 цифр')
                ->regex('/^\+7\d{10}$/')
                ->validationMessages(['regex' => 'Введите телефон в формате +7XXXXXXXXXX'])
                ->extraInputAttributes([
                    'maxlength' => 12,
                    'inputmode' => 'tel',
                    'pattern' => '\+7\d{10}',
                    'oninput' => "this.value = this.value.replace(/[^\d+]/g, '').replace(/(?!^)\+/g, '').slice(0, 12)",
                ]),
            TextInput::make('code')
                ->label('Код из SMS')
                ->placeholder('0000')
                ->helperText('В демо-режиме используйте код 0000')
                ->extraInputAttributes(['inputmode' => 'numeric', 'maxlength' => 6])
                ->visible(fn () => $this->codeSent)
                ->required(fn () => $this->codeSent),
        ])->statePath('data');
    }

    public function sendCode(SendOtpAction $action): void
    {
        $phone = (string) ($this->data['phone'] ?? '');
        if (! preg_match('/^\+7\d{10}$/', $phone)) {
            Notification::make()->title('Введите телефон в формате +7XXXXXXXXXX')->danger()->send();

            return;
        }

        try {
            $action->execute($phone, 'master_register', (string) request()->ip(), request()->userAgent());
            $this->codeSent = true;
            Notification::make()->title('Код отправлен. Для теста используйте 0000.')->success()->send();
        } catch (SmsRateLimitException $e) {
            Notification::make()->title($e->getMessage().' Повтор через '.$e->retryAfter.' сек.')->danger()->send();
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function register(RegisterMasterAction $action): void
    {
        try {
            $user = $action->execute(
                (string) ($this->data['first_name'] ?? ''),
                (string) ($this->data['last_name'] ?? ''),
                (string) ($this->data['phone'] ?? ''),
                (string) ($this->data['code'] ?? ''),
                $this->data['business_name'] ?? null,
            );
        } catch (OtpException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        Auth::login($user, true);
        session()->regenerate();
        redirect()->intended('/master');
    }

    public function getTitle(): string
    {
        return 'Регистрация мастера';
    }

    public function getSubheading(): ?string
    {
        return 'Создайте кабинет и получите персональную ссылку для онлайн-записи';
    }
}
