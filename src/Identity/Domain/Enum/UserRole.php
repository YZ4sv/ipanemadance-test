<?php

namespace Src\Identity\Domain\Enum;

enum UserRole: string
{
    case Admin = 'admin';
    case Master = 'master';
    case Client = 'client';
}
