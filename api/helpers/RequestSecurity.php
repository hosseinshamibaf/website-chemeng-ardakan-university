<?php

declare(strict_types=1);

/**
 * Enforces environment-specific same-origin requests.
 */
function kimia_enforce_same_origin(): void
{
    if (!defined('KIMIA_ENV')) {
        throw new RuntimeException('KIMIA environment is not initialized.');
    }

    $allowedOrigins = KIMIA_ENV === 'development'
        ? [
            'http://localhost:8000',
            'http://127.0.0.1:8000',
        ]
        : [
            'https://chemeng-ard.ir',
        ];

    $origin = $_SERVER['HTTP_ORIGIN'] ?? null;

    if (!is_string($origin) || $origin === '') {
        kimia_json_response([
            'success' => false,
            'message' => 'Request origin is required.',
        ], 403);
    }

    if (!in_array($origin, $allowedOrigins, true)) {
        kimia_json_response([
            'success' => false,
            'message' => 'Request origin is not allowed.',
        ], 403);
    }
}