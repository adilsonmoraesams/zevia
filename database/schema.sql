SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Grupos de tarefas
CREATE TABLE `groups` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    `color` VARCHAR(7) NOT NULL DEFAULT '#3B82F6',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_groups_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tarefas
CREATE TABLE `tasks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id` BIGINT UNSIGNED NULL,
    `title` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `priority` ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    `due_date` DATE NULL,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_tasks_group_id` (`group_id`),
    INDEX `idx_tasks_completed` (`is_completed`),
    INDEX `idx_tasks_pinned` (`is_pinned`),
    INDEX `idx_tasks_due_date` (`due_date`),
    INDEX `idx_tasks_priority` (`priority`),
    CONSTRAINT `fk_tasks_group` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Observações de tarefas
CREATE TABLE `task_observations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `task_id` BIGINT UNSIGNED NOT NULL,
    `content` VARCHAR(1000) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_observations_task_id` (`task_id`),
    CONSTRAINT `fk_observations_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Seeds iniciais
INSERT INTO `groups` (`name`, `color`) VALUES
    ('Trabalho', '#EF4444'),
    ('Pessoal', '#10B981'),
    ('Estudos', '#3B82F6')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO `tasks` (`group_id`, `title`, `description`, `priority`, `due_date`) VALUES
    (1, 'Revisar PR #242', 'Revisar PR do João sobre auth', 'high', DATE_ADD(CURDATE(), INTERVAL 1 DAY)),
    (1, 'Deploy em staging', 'Deploy da branch develop', 'medium', DATE_ADD(CURDATE(), INTERVAL 2 DAY)),
    (1, 'Fazer proposta comercial', 'Proposta para cliente novo', 'low', NULL),
    (2, 'Comprar presente aniversário mãe', 'Ela gosta de livros de mistério', 'high', DATE_ADD(CURDATE(), INTERVAL 5 DAY)),
    (2, 'Ler capítulo do livro', 'Capítulo 5 do livro de suspense', 'low', NULL),
    (3, 'Estudar PHP 8.3 features', 'Named arguments, readonly props', 'medium', NULL),
    (NULL, 'Tarefa sem grupo', 'Exemplo de tarefa sem grupo', 'low', NULL);
