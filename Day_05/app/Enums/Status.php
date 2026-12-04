<?php

declare(strict_types=1);

namespace App\Enums;

enum Status: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'open',
            self::IN_PROGRESS => 'in_progress',
            self::RESOLVED => 'resolved',
            self::CLOSED => 'closed',
        };
    }
}
