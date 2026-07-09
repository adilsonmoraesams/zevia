<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class TaskController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    public function index(): void
    {
        $params = $_GET;
        $where = ['1=1'];
        $bindings = [];

        $groupId = $params['group_id'] ?? '';
        if ($groupId === 'null') {
            $where[] = 't.group_id IS NULL';
        } elseif ($groupId !== '' && is_numeric($groupId)) {
            $where[] = 't.group_id = ?';
            $bindings[] = (int) $groupId;
        }

        $status = $params['status'] ?? 'all';
        if ($status === 'pending') {
            $where[] = 't.is_completed = 0';
        } elseif ($status === 'completed') {
            $where[] = 't.is_completed = 1';
        }

        $priority = $params['priority'] ?? 'all';
        if (in_array($priority, ['low', 'medium', 'high'], true)) {
            $where[] = 't.priority = ?';
            $bindings[] = $priority;
        }

        $dueFilter = $params['due_filter'] ?? 'all';
        $today = date('Y-m-d');
        if ($dueFilter === 'overdue') {
            $where[] = 't.due_date < ? AND t.is_completed = 0';
            $bindings[] = $today;
        } elseif ($dueFilter === 'today') {
            $where[] = 't.due_date = ?';
            $bindings[] = $today;
        } elseif ($dueFilter === 'week') {
            $weekEnd = date('Y-m-d', strtotime('+7 days'));
            $where[] = 't.due_date BETWEEN ? AND ?';
            $bindings[] = $today;
            $bindings[] = $weekEnd;
        } elseif ($dueFilter === 'none') {
            $where[] = 't.due_date IS NULL';
        }

        $search = $params['search'] ?? '';
        if ($search !== '') {
            $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
            $bindings[] = '%' . $search . '%';
            $bindings[] = '%' . $search . '%';
        }

        $whereClause = implode(' AND ', $where);

        $priorityOrder = "CASE t.priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 END";
        $dueOrder = "CASE WHEN t.due_date IS NULL THEN 9999 ELSE 0 END, t.due_date";

        $orderBy = "t.is_pinned DESC, {$priorityOrder} ASC, {$dueOrder} ASC, t.created_at DESC";

        $sql = "SELECT t.*, g.name AS group_name, g.color AS group_color
                FROM tasks t
                LEFT JOIN groups g ON t.group_id = g.id
                WHERE {$whereClause}
                ORDER BY {$orderBy}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        $tasks = $stmt->fetchAll();

        json_response(200, ['success' => true, 'data' => $tasks]);
    }

    public function show(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, g.name AS group_name, g.color AS group_color
             FROM tasks t
             LEFT JOIN groups g ON t.group_id = g.id
             WHERE t.id = ?'
        );
        $stmt->execute([$id]);
        $task = $stmt->fetch();

        if (!$task) {
            json_response(404, ['success' => false, 'message' => 'Tarefa não encontrada.']);
        }

        json_response(200, ['success' => true, 'data' => $task]);
    }

    public function store(): void
    {
        $data = get_json_body();

        $title = trim($data['title'] ?? '');
        $description = trim($data['description'] ?? '');
        $groupId = $data['group_id'] ?? null;
        $priority = $data['priority'] ?? 'medium';
        $dueDate = $data['due_date'] ?? null;

        $errors = [];
        if ($title === '' || strlen($title) > 100) {
            $errors['title'] = 'Título é obrigatório (máx 100 caracteres).';
        }
        if (strlen($description) > 500) {
            $errors['description'] = 'Descrição máx 500 caracteres.';
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $errors['priority'] = 'Prioridade inválida.';
        }
        if ($dueDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            $errors['due_date'] = 'Data inválida (YYYY-MM-DD).';
        }

        if (!empty($errors)) {
            json_response(422, ['success' => false, 'errors' => $errors, 'message' => 'Dados inválidos.']);
        }

        if ($groupId !== null && $groupId !== '') {
            $stmt = $this->pdo->prepare('SELECT id FROM groups WHERE id = ?');
            $stmt->execute([(int) $groupId]);
            if (!$stmt->fetch()) {
                json_response(422, ['success' => false, 'errors' => ['group_id' => 'Grupo não encontrado.'], 'message' => 'Grupo inválido.']);
            }
            $groupId = (int) $groupId;
        } else {
            $groupId = null;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO tasks (group_id, title, description, priority, due_date) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$groupId, $title, $description ?: null, $priority, $dueDate ?: null]);
        $id = (int) $this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare(
            'SELECT t.*, g.name AS group_name, g.color AS group_color
             FROM tasks t
             LEFT JOIN groups g ON t.group_id = g.id
             WHERE t.id = ?'
        );
        $stmt->execute([$id]);
        $task = $stmt->fetch();

        json_response(201, ['success' => true, 'data' => $task, 'message' => 'Tarefa criada com sucesso.']);
    }

    public function update(int $id): void
    {
        $data = get_json_body();

        $stmt = $this->pdo->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            json_response(404, ['success' => false, 'message' => 'Tarefa não encontrada.']);
        }

        $title = trim($data['title'] ?? $existing['title']);
        $description = trim($data['description'] ?? $existing['description']);
        $groupId = $data['group_id'] ?? $existing['group_id'];
        $priority = $data['priority'] ?? $existing['priority'];
        $dueDate = $data['due_date'] ?? $existing['due_date'];

        $errors = [];
        if ($title === '' || strlen($title) > 100) {
            $errors['title'] = 'Título é obrigatório (máx 100 caracteres).';
        }
        if (strlen($description) > 500) {
            $errors['description'] = 'Descrição máx 500 caracteres.';
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $errors['priority'] = 'Prioridade inválida.';
        }

        if (!empty($errors)) {
            json_response(422, ['success' => false, 'errors' => $errors, 'message' => 'Dados inválidos.']);
        }

        if ($groupId !== null && $groupId !== '' && $groupId !== 'null') {
            $stmt = $this->pdo->prepare('SELECT id FROM groups WHERE id = ?');
            $stmt->execute([(int) $groupId]);
            if (!$stmt->fetch()) {
                json_response(422, ['success' => false, 'errors' => ['group_id' => 'Grupo não encontrado.'], 'message' => 'Grupo inválido.']);
            }
            $groupId = (int) $groupId;
        } elseif ($groupId === 'null' || $groupId === '') {
            $groupId = null;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE tasks SET group_id = ?, title = ?, description = ?, priority = ?, due_date = ? WHERE id = ?'
        );
        $stmt->execute([$groupId, $title, $description ?: null, $priority, $dueDate ?: null, $id]);

        $stmt = $this->pdo->prepare(
            'SELECT t.*, g.name AS group_name, g.color AS group_color
             FROM tasks t
             LEFT JOIN groups g ON t.group_id = g.id
             WHERE t.id = ?'
        );
        $stmt->execute([$id]);
        $task = $stmt->fetch();

        json_response(200, ['success' => true, 'data' => $task, 'message' => 'Tarefa atualizada com sucesso.']);
    }

    public function toggle(int $id): void
    {
        $data = get_json_body();

        $stmt = $this->pdo->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            json_response(404, ['success' => false, 'message' => 'Tarefa não encontrada.']);
        }

        if (isset($data['completed'])) {
            $isCompleted = (bool) $data['completed'];
            $completedAt = $isCompleted ? date('Y-m-d H:i:s') : null;

            $stmt = $this->pdo->prepare('UPDATE tasks SET is_completed = ?, completed_at = ? WHERE id = ?');
            $stmt->execute([$isCompleted ? 1 : 0, $completedAt, $id]);
        }

        if (isset($data['pinned'])) {
            $isPinned = (bool) $data['pinned'];

            if ($isPinned && $existing['group_id'] !== null) {
                $stmt = $this->pdo->prepare(
                    'SELECT COUNT(*) FROM tasks WHERE group_id = ? AND is_pinned = 1 AND id != ?'
                );
                $stmt->execute([$existing['group_id'], $id]);
                $pinnedCount = (int) $stmt->fetchColumn();

                if ($pinnedCount >= 5) {
                    json_response(422, ['success' => false, 'message' => 'Máximo de 5 tarefas fixadas por grupo.']);
                }
            }

            $stmt = $this->pdo->prepare('UPDATE tasks SET is_pinned = ? WHERE id = ?');
            $stmt->execute([$isPinned ? 1 : 0, $id]);
        }

        $stmt = $this->pdo->prepare(
            'SELECT t.*, g.name AS group_name, g.color AS group_color
             FROM tasks t
             LEFT JOIN groups g ON t.group_id = g.id
             WHERE t.id = ?'
        );
        $stmt->execute([$id]);
        $task = $stmt->fetch();

        json_response(200, ['success' => true, 'data' => $task, 'message' => 'Tarefa atualizada.']);
    }

    public function destroy(int $id): void
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$id]);
        $task = $stmt->fetch();

        if (!$task) {
            json_response(404, ['success' => false, 'message' => 'Tarefa não encontrada.']);
        }

        $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->execute([$id]);

        json_response(200, ['success' => true, 'message' => 'Tarefa excluída com sucesso.']);
    }
}
