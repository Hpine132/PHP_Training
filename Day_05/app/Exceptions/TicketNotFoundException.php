<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class TicketNotFoundException extends RuntimeException
{
    public function __construct(string $message = 'Ticket not found.', int $code = 404)
    {
        parent::__construct($message, $code);
    }

    public static function withId(int $id): self
    {
        return new self("Ticket #{$id} not found.");
    }
}