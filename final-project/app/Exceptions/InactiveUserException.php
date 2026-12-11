<?php

namespace App\Exceptions;

class InactiveUserException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Your account is inactive.', 'USER_INACTIVE', 403);
    }
}
