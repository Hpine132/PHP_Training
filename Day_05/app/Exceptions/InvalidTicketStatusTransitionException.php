<?php
declare(strict_types= 1);
namespace App\Exceptions;

use App\Enums\Status;

final class InvalidTicketStatusTransitionException extends ExceptionManagement
{
   public static function create(Status $from, Status $to): self
    {
        return new self(
            sprintf('Cannot transition ticket status from %s to %s.', $from->value, $to->value),
            ['from' => $from->value, 'to' => $to->value]
        );
    }
}