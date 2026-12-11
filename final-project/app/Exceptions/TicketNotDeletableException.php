<?php

namespace App\Exceptions;

class TicketNotDeletableException extends BusinessException
{
    public function __construct()
    {
        parent::__construct(
            'Only open tickets can be deleted.',
            'TICKET_NOT_DELETABLE',
            422,
        );
    }
}
