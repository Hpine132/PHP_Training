<?php

namespace App\Exceptions;

class TicketClosedException extends BusinessException
{
    public function __construct(string $action)
    {
        parent::__construct(
            sprintf('Cannot %s a closed ticket.', $action),
            'TICKET_CLOSED',
            422,
        );
    }
}
