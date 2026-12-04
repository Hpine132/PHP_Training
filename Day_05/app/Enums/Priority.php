<?php

declare(strict_types=1);

namespace App\Enums;

enum Priority : string
{   case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'low',
            self::MEDIUM => 'medium',
            self::HIGH => 'high',
        };
    }
}