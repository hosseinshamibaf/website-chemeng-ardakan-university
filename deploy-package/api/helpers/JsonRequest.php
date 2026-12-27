<?php

declare(strict_types=1);

/**
 * KIMIA AI - JSON Request Helper
 */

function kimia_read_json_request(): array
{
    $contentType = strtolower(
        trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])
    );

    if ($contentType !== 'application/json') {
        kimia_json_response([
            'success' => false,
            'message' => 'Content-Type must be application/json.'
        ], 415);
    }

    // Read at most one byte beyond the accepted limit so oversized bodies
    // are rejected without buffering an unbounded request into memory.
    $maxBodyBytes = 16384;
    $rawBody = file_get_contents('php://input', false, null, 0, $maxBodyBytes + 1);

    if ($rawBody === false || trim($rawBody) === '') {
        kimia_json_response([
            'success' => false,
            'message' => 'Request body is empty.'
        ], 400);
    }

    if (strlen($rawBody) > $maxBodyBytes) {
        kimia_json_response([
            'success' => false,
            'message' => 'Request body is too large.'
        ], 413);
    }

    try {
        $data = json_decode(
            $rawBody,
            false,
            512,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException $e) {
        kimia_json_response([
            'success' => false,
            'message' => 'Invalid JSON format.'
        ], 400);
    }

    if (!is_object($data)) {
        kimia_json_response([
            'success' => false,
            'message' => 'JSON body must be an object.'
        ], 400);
    }

    return get_object_vars($data);
}
