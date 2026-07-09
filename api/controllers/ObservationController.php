<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class ObservationController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    public function index(int $taskId): void
    {
        $stmt = $this->pdo->prepare('SELECT id FROM tasks WHERE id = ?');
        $stmt->execute([$taskId]);
        if (!$stmt->fetch()) {
            json_response(404, ['success' => false, 'message' => 'Tarefa não encontrada.']);
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM task_observations WHERE task_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$taskId]);
        $observations = $stmt->fetchAll();

        json_response(200, ['success' => true, 'data' => $observations]);
    }

    public function store(int $taskId): void
    {
        $data = get_json_body();

        $stmt = $this->pdo->prepare('SELECT id FROM tasks WHERE id = ?');
        $stmt->execute([$taskId]);
        if (!$stmt->fetch()) {
            json_response(404, ['success' => false, 'message' => 'Tarefa não encontrada.']);
        }

        $content = trim($data['content'] ?? '');

        $errors = [];
        if ($content === '' || strlen($content) > 1000) {
            $errors['content'] = 'Observação é obrigatória (máx 1000 caracteres).';
        }

        if (!empty($errors)) {
            json_response(422, ['success' => false, 'errors' => $errors, 'message' => 'Dados inválidos.']);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO task_observations (task_id, content) VALUES (?, ?)'
        );
        $stmt->execute([$taskId, $content]);
        $id = (int) $this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare('SELECT * FROM task_observations WHERE id = ?');
        $stmt->execute([$id]);
        $observation = $stmt->fetch();

        json_response(201, ['success' => true, 'data' => $observation, 'message' => 'Observação adicionada.']);
    }
}
