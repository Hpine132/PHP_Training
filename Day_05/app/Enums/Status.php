<?php

declare(strict_types=1);

namespace App\Enums;

enum Status: string
{
    case OPEN = 'OPEN';
    case IN_PROGRESS = 'IN_PROGRESS';
    case RESOLVED = 'RESOLVED';
    case CLOSED = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'OPEN',
            self::IN_PROGRESS => 'IN_PROGRESS',
            self::RESOLVED => 'RESOLVED',
            self::CLOSED => 'CLOSED',
        };
    }
}
