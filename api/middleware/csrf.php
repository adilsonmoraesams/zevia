<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class CsrfMiddleware
{
    private static string $secret;

    public static function init(): void
    {
        $config = require __DIR__ . '/../../config/config.php';
        self::$secret = $config['app']['csrf_secret'];
    }

    public static function generate(): string
    {
        self::init();
        $timestamp = time();
        $hash = hash_hmac('sha256', (string) $timestamp, self::$secret);
        return base64_encode($timestamp . ':' . $hash);
    }

    public static function validate(?string $token): bool
    {
        self::init();
        if ($token === null || $token === '') {
            return false;
        }

        $decoded = base64_decode($token, true);
        if ($decoded === false) {
            return false;
        }

        $parts = explode(':', $decoded, 2);
        if (count($parts) !== 2) {
            return false;
        }

        $timestamp = (int) $parts[0];
        $hash = $parts[1];

        if (abs(time() - $timestamp) > 3600) {
            return false;
        }

        $expected = hash_hmac('sha256', (string) $timestamp, self::$secret);
        return hash_equals($expected, $hash);
    }

    public static function check(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        if (in_array($method, ['GET', 'OPTIONS'], true)) {
            return;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;

        if (!self::validate($token)) {
            http_response_code(419);
            echo json_encode([
                'success' => false,
                'message' => 'Token CSRF inválido ou expirado.',
            ]);
            exit;
        }
    }
}
