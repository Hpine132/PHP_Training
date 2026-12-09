<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HelpdeskSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tạo 8 Departments
        $departmentsData = [
            ['name' => 'IT Support', 'code' => 'IT', 'description' => 'Hỗ trợ kỹ thuật và hạ tầng'],
            ['name' => 'Human Resources', 'code' => 'HR', 'description' => 'Nhân sự và phúc lợi'],
            ['name' => 'Finance', 'code' => 'FIN', 'description' => 'Tài chính kế toán'],
            ['name' => 'Customer Service', 'code' => 'CSKH', 'description' => 'Chăm sóc khách hàng'],
            ['name' => 'Operations', 'code' => 'OPS', 'description' => 'Vận hành hệ thống'],
            ['name' => 'Engineering', 'code' => 'ENG', 'description' => 'Phát triển phần mềm'],
            ['name' => 'Sales', 'code' => 'SALE', 'description' => 'Kinh doanh'],
            ['name' => 'Security', 'code' => 'SEC', 'description' => 'An toàn thông tin'],
        ];

        $now = now();
        $departmentIds = [];
        foreach ($departmentsData as $dept) {
            $department = Department::create($dept);
            $departmentIds[] = $department->id;
        }

        // 2. Tạo 100 Users thuộc các Departments
        $userIds = [];
        for ($i = 0; $i < 100; $i++) {
            $user = User::factory()->create([
                'department_id' => $departmentIds[array_rand($departmentIds)],
            ]);
            $userIds[] = $user->id;
        }

        // 3. Tạo 10.000 Tickets theo batch (1.000 dòng/lần)
        $statuses = array_column(TicketStatus::cases(), 'value');
        $priorities = array_column(TicketPriority::cases(), 'value');
        $keywords = ['VPN', 'Database', 'Timeout', 'Login', 'Email', 'Printer', 'Server', 'Billing', 'Permission'];

        $totalTickets = 10000;
        $batchSize = 1000;

        for ($offset = 0; $offset < $totalTickets; $offset += $batchSize) {
            $tickets = [];
            for ($j = 0; $j < $batchSize; $j++) {
                $createdAt = now()->subMinutes(rand(1, 60 * 24 * 60)); // Rải đều 60 ngày gần đây
                $topic = $keywords[array_rand($keywords)];

                $tickets[] = [
                    'title' => "[{$topic}] ".fake()->sentence(5),
                    'description' => fake()->paragraph(2)." Issue related to {$topic}.",
                    'status' => $statuses[array_rand($statuses)],
                    'priority' => $priorities[array_rand($priorities)],
                    'creator_id' => $userIds[array_rand($userIds)],
                    'assignee_id' => rand(1, 100) <= 85 ? $userIds[array_rand($userIds)] : null,
                    'department_id' => $departmentIds[array_rand($departmentIds)],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];
            }

            DB::table('tickets')->insert($tickets);
        }

        // 4. Tạo Comments (10.000 dòng) & Histories (10.000 dòng) theo batch
        $ticketIds = DB::table('tickets')->pluck('id')->all();

        foreach (array_chunk($ticketIds, 1000) as $chunkIds) {
            $comments = [];
            $histories = [];

            foreach ($chunkIds as $ticketId) {
                $actorId = $userIds[array_rand($userIds)];

                $comments[] = [
                    'ticket_id' => $ticketId,
                    'user_id' => $actorId,
                    'content' => fake()->sentence(12),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $histories[] = [
                    'ticket_id' => $ticketId,
                    'user_id' => $actorId,
                    'action' => 'created',
                    'field' => 'status',
                    'old_value' => null,
                    'new_value' => 'open',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('comments')->insert($comments);
            DB::table('ticket_histories')->insert($histories);
        }
    }
}
