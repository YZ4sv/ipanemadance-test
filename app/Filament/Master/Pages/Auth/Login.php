<?php

namespace App\Filament\Master\Pages\Auth;

use App\Filament\Auth\PhoneOtpLogin;
use Src\Identity\Domain\Enum\UserRole;

class Login extends PhoneOtpLogin
{
    public string $purpose = 'master_login';

    public ?UserRole $expectedRole = UserRole::Master;
}
