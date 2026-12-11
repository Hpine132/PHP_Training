<?php

namespace App\Exceptions;

class InvalidAssigneeException extends BusinessException
{
    public function __construct()
    {
        parent::__construct(
            'The assignee must be an active user in the ticket department.',
            'INVALID_ASSIGNEE',
            422,
        );
    }
}
