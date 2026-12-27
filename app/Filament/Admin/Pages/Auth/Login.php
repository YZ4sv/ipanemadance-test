<?php

namespace App\Filament\Admin\Pages\Auth;

use App\Filament\Auth\PhoneOtpLogin;
use Src\Identity\Domain\Enum\UserRole;

class Login extends PhoneOtpLogin
{
    public string $purpose = 'admin_login';

    public ?UserRole $expectedRole = UserRole::Admin;
}
