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
            TextInput::make('first_name')->label('Имя')->required(),
            TextInput::make('last_name')->label('Фамилия')->required(),
            TextInput::make('phone')->label('Телефон')->required(),
            TextInput::make('business_name')->label('Название бизнеса'),
            TextInput::make('code')->label('Код из SMS')->visible(fn () => $this->codeSent),
        ])->statePath('data');
    }

    public function sendCode(SendOtpAction $action): void
    {
        try {
            $action->execute((string) ($this->data['phone'] ?? ''), 'master_register', (string) request()->ip(), request()->userAgent());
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
}
