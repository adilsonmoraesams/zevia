<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/middleware/cors.php';
require_once __DIR__ . '/middleware/csrf.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/controllers/GroupController.php';
require_once __DIR__ . '/controllers/TaskController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/ObservationController.php';

function json_response(int $code, array $data): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_path_segments(): array
{
    $route = $_GET['route'] ?? '';
    $route = trim($route, '/');
    return explode('/', $route);
}

function get_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function router(): void
{
    $segments = get_path_segments();
    $method = $_SERVER['REQUEST_METHOD'];

    if (count($segments) < 2 || $segments[0] !== 'api') {
        json_response(404, ['success' => false, 'message' => 'Rota não encontrada.']);
    }

    $resource = $segments[1];
    $id = isset($segments[2]) && is_numeric($segments[2]) ? (int) $segments[2] : null;
    $subAction = isset($segments[3]) ? $segments[3] : null;

    CsrfMiddleware::check();

    switch ($resource) {
        case 'groups':
            $controller = new GroupController();
            if ($id === null) {
                if ($method === 'GET') {
                    $controller->index();
                } elseif ($method === 'POST') {
                    $controller->store();
                } else {
                    json_response(405, ['success' => false, 'message' => 'Método não permitido.']);
                }
            } else {
                if ($method === 'GET') {
                    $controller->show($id);
                } elseif ($method === 'PATCH') {
                    $controller->update($id);
                } elseif ($method === 'DELETE') {
                    $controller->destroy($id);
                } else {
                    json_response(405, ['success' => false, 'message' => 'Método não permitido.']);
                }
            }
            break;

        case 'tasks':
            $controller = new TaskController();
            if ($id === null) {
                if ($method === 'GET') {
                    $controller->index();
                } elseif ($method === 'POST') {
                    $controller->store();
                } else {
                    json_response(405, ['success' => false, 'message' => 'Método não permitido.']);
                }
            } elseif ($subAction === 'toggle') {
                if ($method === 'PATCH') {
                    $controller->toggle($id);
                } else {
                    json_response(405, ['success' => false, 'message' => 'Método não permitido.']);
                }
            } elseif ($subAction === 'observations') {
                $obsController = new ObservationController();
                if ($method === 'GET') {
                    $obsController->index($id);
                } elseif ($method === 'POST') {
                    $obsController->store($id);
                } else {
                    json_response(405, ['success' => false, 'message' => 'Método não permitido.']);
                }
            } else {
                if ($method === 'GET') {
                    $controller->show($id);
                } elseif ($method === 'PATCH') {
                    $controller->update($id);
                } elseif ($method === 'DELETE') {
                    $controller->destroy($id);
                } else {
                    json_response(405, ['success' => false, 'message' => 'Método não permitido.']);
                }
            }
            break;

        case 'dashboard':
            if ($segments[2] === 'stats' && $method === 'GET') {
                $controller = new DashboardController();
                $controller->stats();
            } else {
                json_response(404, ['success' => false, 'message' => 'Rota não encontrada.']);
            }
            break;

        default:
            json_response(404, ['success' => false, 'message' => 'Rota não encontrada.']);
    }
}

router();
