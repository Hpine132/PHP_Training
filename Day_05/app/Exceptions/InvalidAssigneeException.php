<?php
declare(strict_types= 1);
namespace App\Exceptions;

final class InvalidAssigneeException extends ExceptionManagement
{
    public static function emptyId(): self
    {
        return new self('Assignee ID cannot be empty.');
    }

    public static function emptyName(): self
    {
        return new self('Assignee name cannot be empty.');
    }
}