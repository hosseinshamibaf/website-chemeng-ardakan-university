<?php

declare(strict_types=1);

/**
 * KIMIA AI - JSON Response Helper
 */

function kimia_json_response(
    array $data,
    int $statusCode = 200
): never {
    http_response_code($statusCode);

    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    try {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
        );
    } catch (JsonException $e) {
        error_log('KIMIA JSON RESPONSE ENCODING ERROR: ' . $e->getMessage());
        http_response_code(500);
        $json = '{"success":false,"message":"An internal server error occurred."}';
    }

    echo $json;
    exit;
}
