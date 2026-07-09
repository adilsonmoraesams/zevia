<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'Zevia',
        'url' => 'http://localhost:8000',
        'debug' => true,
        'csrf_secret' => 'zevia_csrf_secret_change_this_32chars',
    ],
    'db' => [
        'host' => '10.0.0.100',
        'port' => 3306,
        'name' => 'zevia',
        'user' => 'root',
        'pass' => 'asd123',
        'charset' => 'utf8mb4',
    ],
];
