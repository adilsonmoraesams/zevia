<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class GroupController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    public function index(): void
    {
        $stmt = $this->pdo->query(
            'SELECT g.*, 
                COUNT(t.id) AS task_count,
                SUM(CASE WHEN t.is_completed = 0 THEN 1 ELSE 0 END) AS pending_count
             FROM groups g
             LEFT JOIN tasks t ON t.group_id = g.id
             GROUP BY g.id
             ORDER BY g.created_at DESC'
        );
        $groups = $stmt->fetchAll();

        json_response(200, ['success' => true, 'data' => $groups]);
    }

    public function show(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT g.*, 
                COUNT(t.id) AS task_count,
                SUM(CASE WHEN t.is_completed = 0 THEN 1 ELSE 0 END) AS pending_count
             FROM groups g
             LEFT JOIN tasks t ON t.group_id = g.id
             WHERE g.id = ?
             GROUP BY g.id'
        );
        $stmt->execute([$id]);
        $group = $stmt->fetch();

        if (!$group) {
            json_response(404, ['success' => false, 'message' => 'Grupo não encontrado.']);
        }

        json_response(200, ['success' => true, 'data' => $group]);
    }

    public function store(): void
    {
        $data = get_json_body();

        $name = trim($data['name'] ?? '');
        $color = trim($data['color'] ?? '#3B82F6');

        $errors = [];
        if ($name === '' || strlen($name) > 50) {
            $errors['name'] = 'Nome é obrigatório (máx 50 caracteres).';
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $errors['color'] = 'Cor deve ser hex #RRGGBB.';
        }

        if (!empty($errors)) {
            json_response(422, ['success' => false, 'errors' => $errors, 'message' => 'Dados inválidos.']);
        }

        try {
            $stmt = $this->pdo->prepare('INSERT INTO groups (name, color) VALUES (?, ?)');
            $stmt->execute([$name, $color]);
            $id = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                'SELECT g.*, 0 AS task_count, 0 AS pending_count FROM groups g WHERE g.id = ?'
            );
            $stmt->execute([$id]);
            $group = $stmt->fetch();

            json_response(201, ['success' => true, 'data' => $group, 'message' => 'Grupo criado com sucesso.']);
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000 || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                json_response(422, ['success' => false, 'errors' => ['name' => 'Nome de grupo já existe.'], 'message' => 'Nome duplicado.']);
            }
            json_response(500, ['success' => false, 'message' => 'Erro ao criar grupo.']);
        }
    }

    public function update(int $id): void
    {
        $data = get_json_body();

        $stmt = $this->pdo->prepare('SELECT * FROM groups WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            json_response(404, ['success' => false, 'message' => 'Grupo não encontrado.']);
        }

        $name = trim($data['name'] ?? $existing['name']);
        $color = trim($data['color'] ?? $existing['color']);

        $errors = [];
        if ($name === '' || strlen($name) > 50) {
            $errors['name'] = 'Nome é obrigatório (máx 50 caracteres).';
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $errors['color'] = 'Cor deve ser hex #RRGGBB.';
        }

        if (!empty($errors)) {
            json_response(422, ['success' => false, 'errors' => $errors, 'message' => 'Dados inválidos.']);
        }

        try {
            $stmt = $this->pdo->prepare('UPDATE groups SET name = ?, color = ? WHERE id = ?');
            $stmt->execute([$name, $color, $id]);

            $stmt = $this->pdo->prepare(
                'SELECT g.*, 
                    COUNT(t.id) AS task_count,
                    SUM(CASE WHEN t.is_completed = 0 THEN 1 ELSE 0 END) AS pending_count
                 FROM groups g
                 LEFT JOIN tasks t ON t.group_id = g.id
                 WHERE g.id = ?
                 GROUP BY g.id'
            );
            $stmt->execute([$id]);
            $group = $stmt->fetch();

            json_response(200, ['success' => true, 'data' => $group, 'message' => 'Grupo atualizado com sucesso.']);
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000 || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                json_response(422, ['success' => false, 'errors' => ['name' => 'Nome de grupo já existe.'], 'message' => 'Nome duplicado.']);
            }
            json_response(500, ['success' => false, 'message' => 'Erro ao atualizar grupo.']);
        }
    }

    public function destroy(int $id): void
    {
        $stmt = $this->pdo->prepare('SELECT * FROM groups WHERE id = ?');
        $stmt->execute([$id]);
        $group = $stmt->fetch();

        if (!$group) {
            json_response(404, ['success' => false, 'message' => 'Grupo não encontrado.']);
        }

        $data = get_json_body();
        $cascade = ($data['cascade'] ?? false) === true;

        if ($cascade) {
            $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE group_id = ?');
            $stmt->execute([$id]);

            $stmt = $this->pdo->prepare('DELETE FROM groups WHERE id = ?');
            $stmt->execute([$id]);

            json_response(200, ['success' => true, 'message' => 'Grupo e tarefas excluídos com sucesso.']);
        } else {
            $stmt = $this->pdo->prepare('DELETE FROM groups WHERE id = ?');
            $stmt->execute([$id]);

            json_response(200, ['success' => true, 'message' => 'Grupo excluído. Tarefas permanecem sem grupo.']);
        }
    }
}
