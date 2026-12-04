<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidTicketDataException extends ExceptionManagement
{
    public static function emptyField(string $field): self
    {
        return new self(sprintf('Ticket %s cannot be empty.', $field));
    }

    public static function referencedRecordNotFound(string $field): self
    {
        return new self(sprintf('%s does not exist.', $field));
    }
}
