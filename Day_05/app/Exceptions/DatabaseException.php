<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class DatabaseException extends RuntimeException
{
    public function __construct(string $message = 'Database operation failed.', int $code = 500,?Throwable $previous = null) 
    {
        parent::__construct($message, $code, $previous);
    }
}