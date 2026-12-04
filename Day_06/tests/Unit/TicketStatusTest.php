<?php

namespace Tests\Unit;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    public function test_allowed_values_match_specification(): void
    {
        $this->assertSame(['open', 'in_progress', 'resolved', 'closed'], TicketStatus::values());
        $this->assertSame(['low', 'medium', 'high'], TicketPriority::values());
    }

    #[DataProvider('transitionMatrixProvider')]
    public function test_status_transition_matrix(TicketStatus $from, TicketStatus $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    /**
     * @return array<string, array{0: TicketStatus, 1: TicketStatus, 2: bool}>
     */
    public static function transitionMatrixProvider(): array
    {
        return [
            'open -> open'               => [TicketStatus::Open, TicketStatus::Open, true],
            'open -> in_progress'        => [TicketStatus::Open, TicketStatus::InProgress, true],
            'open -> resolved'           => [TicketStatus::Open, TicketStatus::Resolved, false],
            'open -> closed'             => [TicketStatus::Open, TicketStatus::Closed, false],
            'in_progress -> open'        => [TicketStatus::InProgress, TicketStatus::Open, false],
            'in_progress -> in_progress' => [TicketStatus::InProgress, TicketStatus::InProgress, true],
            'in_progress -> resolved'    => [TicketStatus::InProgress, TicketStatus::Resolved, true],
            'in_progress -> closed'      => [TicketStatus::InProgress, TicketStatus::Closed, true],
            'resolved -> open'           => [TicketStatus::Resolved, TicketStatus::Open, false],
            'resolved -> in_progress'    => [TicketStatus::Resolved, TicketStatus::InProgress, false],
            'resolved -> resolved'       => [TicketStatus::Resolved, TicketStatus::Resolved, true],
            'resolved -> closed'         => [TicketStatus::Resolved, TicketStatus::Closed, true],
            'closed -> open'             => [TicketStatus::Closed, TicketStatus::Open, false],
            'closed -> in_progress'      => [TicketStatus::Closed, TicketStatus::InProgress, false],
            'closed -> resolved'         => [TicketStatus::Closed, TicketStatus::Resolved, false],
            'closed -> closed'           => [TicketStatus::Closed, TicketStatus::Closed, true],
        ];
    }
}
