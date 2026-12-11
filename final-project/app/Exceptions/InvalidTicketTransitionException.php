<?php

namespace App\Exceptions;

class InvalidTicketTransitionException extends BusinessException
{
    public function __construct(string $from, string $to)
    {
        parent::__construct(
            sprintf('Cannot change ticket status from "%s" to "%s".', $from, $to),
            'INVALID_TRANSITION',
            422,
        );
    }
}
