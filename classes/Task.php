<?php
declare(strict_types=1);

final class Task
{
    public function __construct(private PDO $db) {}

    public function all(array $filters = []): array
    {
        $sql = "SELECT t.id, t.title, t.description, t.due_date,
                       t.created_at, t.updated_at, t.is_archived,
                       t.priority_id, t.status_id, t.category_id,
                       c.name AS category, p.name AS priority,
                       s.name AS status
                FROM tasks t
                JOIN categories c ON c.id=t.category_id
                JOIN priorities p ON p.id=t.priority_id
                JOIN statuses s ON s.id=t.status_id
                WHERE 1=1";

        $params = [];

        foreach ([
            'status' => 't.status_id',
            'category' => 't.category_id',
            'priority' => 't.priority_id'
        ] as $key => $column) {
            if (!empty($filters[$key])) {
                $sql .= " AND {$column} = :{$key}";
                $params[$key] = (int)$filters[$key];
            }
        }

        // Search in both title and description.
        if (!empty($filters['search'])) {
            $sql .= " AND (
                t.title LIKE :search_title
                OR t.description LIKE :search_description
            )";

            $params['search_title'] =
                '%' . $filters['search'] . '%';

            $params['search_description'] =
                '%' . $filters['search'] . '%';
        }

        // Due date filters.
        if (!empty($filters['date_from'])) {
            $sql .= " AND t.due_date >= :date_from";
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND t.due_date <= :date_to";
            $params['date_to'] = $filters['date_to'];
        }

        // Archive filter.
        $archived = ($filters['archived'] ?? '0') === '1';

        $sql .= " AND t.is_archived = :archived";
        $params['archived'] = $archived ? 1 : 0;

        // Whitelisted sorting options.
        $sortMap = [
            'created_desc' => 't.created_at DESC',
            'created_asc' => 't.created_at ASC',
            'due_asc' => 't.due_date IS NULL, t.due_date ASC',
            'due_desc' => 't.due_date DESC',
            'priority_desc' => 't.priority_id DESC, t.created_at DESC',
            'title_asc' => 't.title ASC'
        ];

        $sort = $filters['sort'] ?? 'created_desc';

        $sql .= ' ORDER BY ' .
            ($sortMap[$sort] ?? $sortMap['created_desc']);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $tasks = $stmt->fetchAll();

        // Retrieve tags for each task.
        $tagStmt = $this->db->prepare(
            'SELECT tg.id, tg.name
             FROM tags tg
             JOIN task_tags tt ON tt.tag_id=tg.id
             WHERE tt.task_id=:task_id
             ORDER BY tg.name'
        );

        foreach ($tasks as &$task) {
            $tagStmt->execute([
                'task_id' => $task['id']
            ]);

            $task['tags'] = $tagStmt->fetchAll();
        }

        unset($task);

        return $tasks;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM tasks WHERE id=:id'
        );

        $stmt->execute(['id' => $id]);
        $task = $stmt->fetch();

        if (!$task) {
            return null;
        }

        $tags = $this->db->prepare(
            'SELECT tag_id FROM task_tags WHERE task_id=:id'
        );

        $tags->execute(['id' => $id]);

        $task['tags'] = array_map(
            'intval',
            $tags->fetchAll(PDO::FETCH_COLUMN)
        );

        return $task;
    }

    public function save(array $data, ?int $id = null): int
    {
        $this->db->beginTransaction();

        try {
            if ($id === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO tasks
                     (title, description, due_date,
                      priority_id, status_id, category_id)
                     VALUES
                     (:title, :description, :due_date,
                      :priority_id, :status_id, :category_id)'
                );
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE tasks
                     SET title=:title,
                         description=:description,
                         due_date=:due_date,
                         priority_id=:priority_id,
                         status_id=:status_id,
                         category_id=:category_id
                     WHERE id=:id'
                );
            }

            $params = [
                'title' => $data['title'],
                'description' => $data['description'],
                'due_date' => $data['due_date'],
                'priority_id' => $data['priority_id'],
                'status_id' => $data['status_id'],
                'category_id' => $data['category_id']
            ];

            if ($id !== null) {
                $params['id'] = $id;
            }

            $stmt->execute($params);

            $taskId = $id ?? (int)$this->db->lastInsertId();

            // Update many-to-many task/tag relationships.
            $delete = $this->db->prepare(
                'DELETE FROM task_tags WHERE task_id=:id'
            );

            $delete->execute(['id' => $taskId]);

            $insert = $this->db->prepare(
                'INSERT INTO task_tags (task_id, tag_id)
                 VALUES (:task_id, :tag_id)'
            );

            foreach ($data['tags'] as $tagId) {
                $insert->execute([
                    'task_id' => $taskId,
                    'tag_id' => $tagId
                ]);
            }

            $this->db->commit();

            return $taskId;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function updateStatus(int $id, int $statusId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tasks SET status_id=:status WHERE id=:id'
        );

        $stmt->execute([
            'status' => $statusId,
            'id' => $id
        ]);

        return $stmt->rowCount() > 0
            || $this->find($id) !== null;
    }

    public function archive(int $id, bool $archived): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tasks SET is_archived=:archived WHERE id=:id'
        );

        $stmt->execute([
            'archived' => $archived ? 1 : 0,
            'id' => $id
        ]);

        return $this->find($id) !== null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM tasks WHERE id=:id'
        );

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function statistics(array $filters = []): array
    {
        // Use the same filters as the task dashboard.
        $tasks = $this->all($filters);

        $today = $this->db->query(
            "SELECT CURDATE()"
        )->fetchColumn();

        $nextWeek = $this->db->query(
            "SELECT DATE_ADD(CURDATE(), INTERVAL 7 DAY)"
        )->fetchColumn();

        $summary = [
            'total' => count($tasks),
            'pending' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'overdue' => 0,
            'upcoming' => 0,
            'completion_rate' => 0
        ];

        $byStatus = $this->db->query(
            'SELECT id, name AS label FROM statuses ORDER BY id'
        )->fetchAll();

        $byPriority = $this->db->query(
            'SELECT id, name AS label FROM priorities ORDER BY id'
        )->fetchAll();

        $byCategory = $this->db->query(
            'SELECT id, name AS label FROM categories ORDER BY name'
        )->fetchAll();

        foreach ($byStatus as &$row) {
            $row['total'] = 0;
        }
        unset($row);

        foreach ($byPriority as &$row) {
            $row['total'] = 0;
        }
        unset($row);

        foreach ($byCategory as &$row) {
            $row['total'] = 0;
        }
        unset($row);

        foreach ($tasks as $task) {
            $statusId = (int)$task['status_id'];

            switch ($statusId) {
                case 1:
                    $summary['pending']++;
                    break;
                case 2:
                    $summary['in_progress']++;
                    break;
                case 3:
                    $summary['completed']++;
                    break;
                case 4:
                    $summary['cancelled']++;
                    break;
            }

            // Completed and cancelled tasks are not overdue.
            if (
                $task['due_date'] !== null &&
                !in_array($statusId, [3, 4], true)
            ) {
                if ($task['due_date'] < $today) {
                    $summary['overdue']++;
                } elseif ($task['due_date'] <= $nextWeek) {
                    $summary['upcoming']++;
                }
            }

            foreach ($byStatus as &$row) {
                if ((int)$row['id'] === $statusId) {
                    $row['total']++;
                }
            }
            unset($row);

            foreach ($byPriority as &$row) {
                if ((int)$row['id'] === (int)$task['priority_id']) {
                    $row['total']++;
                }
            }
            unset($row);

            foreach ($byCategory as &$row) {
                if ((int)$row['id'] === (int)$task['category_id']) {
                    $row['total']++;
                }
            }
            unset($row);
        }

        if ($summary['total'] > 0) {
            $summary['completion_rate'] = round(
                $summary['completed'] / $summary['total'] * 100,
                1
            );
        }

        return [
            'summary' => $summary,
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'by_category' => $byCategory
        ];
    }

    public function exportRows(array $filters = []): array
    {
        return $this->all($filters);
    }
}