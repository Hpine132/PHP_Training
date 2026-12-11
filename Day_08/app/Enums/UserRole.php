<?php

namespace App\Enums;

enum UserRole: string
{
    case USER = 'user';
    case STAFF = 'staff';
    case ADMIN = 'admin';
}
