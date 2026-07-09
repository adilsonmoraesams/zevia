<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class DashboardController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    public function stats(): void
    {
        $stmt = $this->pdo->query(
            'SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN is_completed = 0 THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN is_completed = 0 AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN is_pinned = 1 THEN 1 ELSE 0 END) AS pinned
             FROM tasks'
        );
        $stats = $stmt->fetch();

        json_response(200, ['success' => true, 'data' => $stats]);
    }
}
