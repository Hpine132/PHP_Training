<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function getTickets(array $filters, int $perPage = 15): Paginator
    {
        return Ticket::query()
            ->with([
                'creator:id,name',
                'department:id,name,code',
            ])
            ->filter($filters)
            ->latest('created_at')
            ->latest('id')
            ->simplePaginate($perPage);
    }

    public function getDashboardStats(): array
    {
        $byStatus = DB::table('tickets')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $byPriority = DB::table('tickets')
            ->select('priority', DB::raw('COUNT(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->toArray();

        // Chuẩn hóa để đủ mọi case trong Enum (nếu case nào chưa có data vẫn trả về 0)
        $statusStats = [];
        foreach (TicketStatus::cases() as $status) {
            $statusStats[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }

        $priorityStats = [];
        foreach (TicketPriority::cases() as $priority) {
            $priorityStats[$priority->value] = (int) ($byPriority[$priority->value] ?? 0);
        }

        return [
            'total_tickets' => array_sum($statusStats), // Cộng luôn từ kết quả GROUP BY, đỡ tốn thêm 1 query COUNT(*)
            'by_status' => $statusStats,
            'by_priority' => $priorityStats,
        ];
    }
}
