<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\Status;
use App\Exceptions\DatabaseException;
use App\Exceptions\InvalidTicketStatusTransitionException;
use App\Exceptions\TicketNotFoundException;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use PDO;
use PDOException;

class PdoTicketRepository implements TicketRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?Ticket
    {
        $sql = '
            SELECT
                t.id, t.department_id, t.requester_id, t.assignee_id,
                t.title, t.description, t.status, t.priority, t.created_at, t.updated_at,
                d.name AS department_name,
                d.description AS department_description,
                req.full_name AS requester_name,
                req.department_id AS requester_department_id,
                ass.full_name AS assignee_name,
                ass.department_id AS assignee_department_id
            FROM tickets t
            INNER JOIN departments d ON t.department_id = d.id
            INNER JOIN users req ON t.requester_id = req.id
            LEFT JOIN users ass ON t.assignee_id = ass.id
            WHERE t.id = :id
            LIMIT 1
        ';

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch();

            return $row !== false ? $this->hydrate($row) : null;
        } catch (PDOException $e) {
            throw new DatabaseException('Failed to fetch ticket by ID.', 500, $e);
        }
    }

    public function findAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $conditions = [];
        $params = [];

        if (isset($filters['status']) && $filters['status'] !== '') {
            $conditions[] = 't.status = :status';
            $params[':status'] = [$filters['status'], PDO::PARAM_STR];
        }

        if (isset($filters['priority']) && $filters['priority'] !== '') {
            $conditions[] = 't.priority = :priority';
            $params[':priority'] = [$filters['priority'], PDO::PARAM_STR];
        }

        if (isset($filters['department_id']) && $filters['department_id'] !== '') {
            $conditions[] = 't.department_id = :department_id';
            $params[':department_id'] = [(int) $filters['department_id'], PDO::PARAM_INT];
        }

        if (isset($filters['assignee_id']) && $filters['assignee_id'] !== '') {
            $conditions[] = 't.assignee_id = :assignee_id';
            $params[':assignee_id'] = [(int) $filters['assignee_id'], PDO::PARAM_INT];
        }

        if (isset($filters['search']) && $filters['search'] !== '') {
            $conditions[] = '(t.title LIKE :search_title OR t.description LIKE :search_desc)';
            $term = '%' . $filters['search'] . '%';
            $params[':search_title'] = [$term, PDO::PARAM_STR];
            $params[':search_desc'] = [$term, PDO::PARAM_STR];
        }

        $whereClause = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sql = "
            SELECT
                t.id, t.department_id, t.requester_id, t.assignee_id,
                t.title, t.description, t.status, t.priority, t.created_at, t.updated_at,
                d.name AS department_name,
                d.description AS department_description,
                req.full_name AS requester_name,
                req.department_id AS requester_department_id,
                ass.full_name AS assignee_name,
                ass.department_id AS assignee_department_id
            FROM tickets t
            INNER JOIN departments d ON t.department_id = d.id
            INNER JOIN users req ON t.requester_id = req.id
            LEFT JOIN users ass ON t.assignee_id = ass.id
            {$whereClause}
            ORDER BY t.created_at DESC, t.id DESC
            LIMIT :limit OFFSET :offset
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $placeholder => [$value, $type]) {
                $stmt->bindValue($placeholder, $value, $type);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll();

            return array_map(fn (array $row): Ticket => $this->hydrate($row), $rows);
        } catch (PDOException $e) {
            throw new DatabaseException('Failed to query tickets.', 500, $e);
        }
    }

    public function create(Ticket $ticket): Ticket
    {
        $sql = '
            INSERT INTO tickets (department_id, requester_id, assignee_id, title, description, status, priority)
            VALUES (:department_id, :requester_id, :assignee_id, :title, :description, :status, :priority)
        ';

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':department_id', $ticket->getDepartmentId(), PDO::PARAM_INT);
            $stmt->bindValue(':requester_id', $ticket->getCreatorId(), PDO::PARAM_INT);
            $stmt->bindValue(
                ':assignee_id',
                $ticket->getAssignedId(),
                $ticket->getAssignedId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT
            );
            $stmt->bindValue(':title', $ticket->getTitle(), PDO::PARAM_STR);
            $stmt->bindValue(
                ':description',
                $ticket->getDescription(),
                $ticket->getDescription() === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':status', $ticket->getStatus()->value, PDO::PARAM_STR);
            $stmt->bindValue(':priority', $ticket->getPriority()->value, PDO::PARAM_STR);
            $stmt->execute();

            $id = (int) $this->pdo->lastInsertId();

            return $this->findById($id) ?? $ticket;
        } catch (PDOException $e) {
            throw new DatabaseException('Failed to create ticket.', 500, $e);
        }
    }

    public function updateStatus(int $ticketId, Status $oldStatus, Status $newStatus, int $changedBy): Ticket
    {
        try {
            $this->pdo->beginTransaction();

            $updateStmt = $this->pdo->prepare(
                'UPDATE tickets SET status = :status WHERE id = :id AND status = :old_status'
            );
            $updateStmt->bindValue(':status', $newStatus->value, PDO::PARAM_STR);
            $updateStmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
            $updateStmt->bindValue(':old_status', $oldStatus->value, PDO::PARAM_STR);
            $updateStmt->execute();

            if ($updateStmt->rowCount() === 0) {
                $this->pdo->rollBack();

                $current = $this->findById($ticketId);
                if ($current === null) {
                    throw TicketNotFoundException::withId($ticketId);
                }

                throw InvalidTicketStatusTransitionException::create($current->getStatus(), $newStatus);
            }

            $historyStmt = $this->pdo->prepare('
                INSERT INTO ticket_histories (ticket_id, changed_by, field_name, old_value, new_value)
                VALUES (:ticket_id, :changed_by, :field_name, :old_value, :new_value)
            ');
            $historyStmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
            $historyStmt->bindValue(':changed_by', $changedBy, PDO::PARAM_INT);
            $historyStmt->bindValue(':field_name', 'status', PDO::PARAM_STR);
            $historyStmt->bindValue(':old_value', $oldStatus->value, PDO::PARAM_STR);
            $historyStmt->bindValue(':new_value', $newStatus->value, PDO::PARAM_STR);
            $historyStmt->execute();

            $this->pdo->commit();

            return $this->findById($ticketId);
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new DatabaseException('Failed to update ticket status.', 500, $e);
        }
    }

    public function assign(int $ticketId, ?int $oldAssigneeId, int $newAssigneeId, int $changedBy): Ticket
    {
        try {
            $this->pdo->beginTransaction();

            $updateStmt = $this->pdo->prepare('UPDATE tickets SET assignee_id = :assignee_id WHERE id = :id');
            $updateStmt->bindValue(':assignee_id', $newAssigneeId, PDO::PARAM_INT);
            $updateStmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
            $updateStmt->execute();

            $historyStmt = $this->pdo->prepare('
                INSERT INTO ticket_histories (ticket_id, changed_by, field_name, old_value, new_value)
                VALUES (:ticket_id, :changed_by, :field_name, :old_value, :new_value)
            ');
            $historyStmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
            $historyStmt->bindValue(':changed_by', $changedBy, PDO::PARAM_INT);
            $historyStmt->bindValue(':field_name', 'assignee_id', PDO::PARAM_STR);
            $historyStmt->bindValue(
                ':old_value',
                $oldAssigneeId !== null ? (string) $oldAssigneeId : null,
                $oldAssigneeId === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $historyStmt->bindValue(':new_value', (string) $newAssigneeId, PDO::PARAM_STR);
            $historyStmt->execute();

            $this->pdo->commit();

            return $this->findById($ticketId);
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new DatabaseException('Failed to assign ticket.', 500, $e);
        }
    }

    public function updateDetails(Ticket $ticket): Ticket
    {
        $sql = 'UPDATE tickets SET title = :title, description = :description, priority = :priority WHERE id = :id';

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':title', $ticket->getTitle(), PDO::PARAM_STR);
            $stmt->bindValue(
                ':description',
                $ticket->getDescription(),
                $ticket->getDescription() === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':priority', $ticket->getPriority()->value, PDO::PARAM_STR);
            $stmt->bindValue(':id', $ticket->getId(), PDO::PARAM_INT);
            $stmt->execute();

            return $this->findById((int) $ticket->getId());
        } catch (PDOException $e) {
            throw new DatabaseException('Failed to update ticket details.', 500, $e);
        }
    }

    public function departmentExists(int $id): bool
    {
        try {
            $stmt = $this->pdo->prepare('SELECT 1 FROM departments WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            throw new DatabaseException('Failed to check department existence.', 500, $e);
        }
    }

    public function userExists(int $id): bool
    {
        try {
            $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            throw new DatabaseException('Failed to check user existence.', 500, $e);
        }
    }

    private function hydrate(array $row): Ticket
    {
        $ticket = Ticket::fromArray($row);

        $department = new Department(
            (string) $row['department_id'],
            (string) $row['department_name']
        );

        $creator = new User(
            (string) $row['requester_id'],
            (string) $row['requester_name'],
            isset($row['requester_department_id']) ? (string) $row['requester_department_id'] : ''
        );

        $assignee = isset($row['assignee_id'])
            ? new User(
                (string) $row['assignee_id'],
                (string) $row['assignee_name'],
                isset($row['assignee_department_id']) ? (string) $row['assignee_department_id'] : ''
            )
            : null;

        $ticket->setRelations($department, $creator, $assignee);

        return $ticket;
    }
}