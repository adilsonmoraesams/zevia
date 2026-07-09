<?php

declare(strict_types=1);

require_once __DIR__ . '/../api/middleware/csrf.php';
CsrfMiddleware::init();
$csrfToken = CsrfMiddleware::generate();

$appConfig = require __DIR__ . '/../config/config.php';
$appName = htmlspecialchars($appConfig['app']['name'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= $appName ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-7 h-7 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <h1 class="text-xl font-bold text-gray-800"><?= $appName ?></h1>
            </div>
            <!-- Dashboard Stats -->
            <div id="dashboard-stats" class="flex gap-3 text-sm">
                <div class="stat-card px-3 py-1 rounded-md bg-blue-50 text-blue-700 font-medium">
                    <span id="stat-total">0</span> Total
                </div>
                <div class="stat-card px-3 py-1 rounded-md bg-yellow-50 text-yellow-700 font-medium">
                    <span id="stat-pending">0</span> Pendentes
                </div>
                <div class="stat-card px-3 py-1 rounded-md bg-green-50 text-green-700 font-medium">
                    <span id="stat-completed">0</span> Concluídas
                </div>
                <div class="stat-card px-3 py-1 rounded-md bg-red-50 text-red-700 font-medium">
                    <span id="stat-overdue">0</span> Vencidas
                </div>
                <div class="stat-card px-3 py-1 rounded-md bg-amber-50 text-amber-700 font-medium">
                    <span id="stat-pinned">0</span> Fixadas
                </div>
            </div>
        </div>
    </header>

    <!-- Toast Container -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 flex flex-col gap-2" aria-live="polite"></div>
