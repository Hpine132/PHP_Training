<?php

namespace App\Exceptions;

class InvalidCredentialsException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Invalid credentials.', 'INVALID_CREDENTIALS', 401);
    }
}
