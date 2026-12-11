<?php

namespace App\Exceptions;

use Exception;

abstract class BusinessException extends Exception
{
    public function __construct(
        string $message,
        private readonly string $errorCode,
        private readonly int $statusCode = 422,
    ) {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
