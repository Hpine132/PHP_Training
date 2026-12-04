<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::InProgress],
            self::InProgress => [self::Resolved, self::Closed],
            self::Resolved => [self::Closed],
            self::Closed => [],
        };
    }

    public function canTransitionTo(self $nextStatus): bool
    {
        if ($this === $nextStatus) {
            return true;
        }

        return in_array($nextStatus, $this->allowedTransitions(), true);
    }

    public function transitionErrorMessage(self $nextStatus): string
    {
        $allowed = array_map(
            static fn (self $status): string => $status->value,
            $this->allowedTransitions(),
        );

        if ($allowed === []) {
            return "Cannot transition status from '{$this->value}' to '{$nextStatus->value}'. No further transitions are allowed.";
        }

        return "Cannot transition status from '{$this->value}' to '{$nextStatus->value}'. Allowed next status: ".implode(', ', $allowed).'.';
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
