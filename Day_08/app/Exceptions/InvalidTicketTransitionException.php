<?php

namespace App\Exceptions;

use App\Enums\TicketStatus;

class InvalidTicketTransitionException extends BusinessException
{
    public function __construct(TicketStatus $from, TicketStatus $to)
    {
        parent::__construct(
            message: sprintf(
                'Cannot transition ticket status from [%s] to [%s].',
                $from->value,
                $to->value,
            ),
            errorCode: 'INVALID_STATUS_TRANSITION',
            statusCode: 422,
        );
    }
}
