<?php

namespace App\Filament\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Src\Identity\Application\LoginWithOtpAction;
use Src\Identity\Application\SendOtpAction;
use Src\Identity\Domain\Enum\UserRole;
use Src\Identity\Domain\Exception\OtpException;
use Src\Identity\Domain\Exception\SmsRateLimitException;

class PhoneOtpLogin extends SimplePage
{
    protected static bool $isDiscovered = false;

    protected static string $layout = 'filament-panels::components.layout.simple';

    protected string $view = 'filament.auth.phone-otp-login';

    public ?array $data = [];

    public bool $codeSent = false;

    public int $retryAfter = 0;

    public string $purpose = 'login';

    public ?UserRole $expectedRole = null;

    public function mount(): void
    {
        if (Filament::auth()->check()) {
            redirect()->intended(Filament::getUrl());
        }

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('phone')
                    ->label('Номер телефона')
                    ->required()
                    ->tel()
                    ->placeholder('+79991111111')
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
            ])
            ->statePath('data');
    }

    public function sendCode(SendOtpAction $action): void
    {
        $phone = (string) ($this->data['phone'] ?? '');
        if (! preg_match('/^\+7\d{10}$/', $phone)) {
            Notification::make()->title('Введите телефон в формате +7XXXXXXXXXX')->danger()->send();

            return;
        }

        try {
            $action->execute($phone, $this->purpose, (string) request()->ip(), request()->userAgent());
            $this->codeSent = true;
            $this->retryAfter = 0;
            Notification::make()->title('Код отправлен. Для теста используйте 0000.')->success()->send();
        } catch (SmsRateLimitException $e) {
            $this->retryAfter = $e->retryAfter;
            Notification::make()->title($e->getMessage().' Повтор через '.$e->retryAfter.' сек.')->danger()->send();
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function authenticate(LoginWithOtpAction $action): ?LoginResponse
    {
        try {
            $user = $action->execute(
                (string) ($this->data['phone'] ?? ''),
                (string) ($this->data['code'] ?? ''),
                $this->expectedRole,
                $this->purpose,
            );
        } catch (OtpException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return null;
        }

        Auth::login($user, true);
        session()->regenerate();

        return app(LoginResponse::class);
    }

    public function getTitle(): string
    {
        return match (filament()->getId()) {
            'master' => 'Вход в кабинет мастера',
            'admin' => 'Вход для администратора',
            default => 'Вход по телефону',
        };
    }

    public function getSubheading(): ?string
    {
        return match (filament()->getId()) {
            'master' => 'Управляйте услугами, графиком и записями клиентов',
            'admin' => 'Системное управление мастерами, записями и логами',
            default => 'Введите номер телефона для получения SMS-кода',
        };
    }
}
