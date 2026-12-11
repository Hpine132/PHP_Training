<?php

namespace App\Exceptions;

class TicketNotAssignedException extends BusinessException
{
    public function __construct()
    {
        parent::__construct(
            'The ticket must be assigned before work can start.',
            'TICKET_NOT_ASSIGNED',
            422,
        );
    }
}
