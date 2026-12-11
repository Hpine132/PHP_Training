<?php

namespace App\Exceptions;

class TicketClosedException extends BusinessException
{
    public function __construct(string $action = 'perform this action on')
    {
        parent::__construct(
            message: sprintf('Cannot %s a closed ticket.', $action),
            errorCode: 'TICKET_CLOSED',
            statusCode: 422,
        );
    }
}
