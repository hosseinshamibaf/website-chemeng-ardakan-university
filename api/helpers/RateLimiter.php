<?php

declare(strict_types=1);

/**
 * Database-backed fixed-window rate limiting for anonymous KIMIA API users.
 * The database stores only a SHA-256 bucket key, never the guest token itself.
 */
function kimia_enforce_rate_limit(
    PDO $db,
    string $guestToken,
    string $scope,
    int $limit,
    int $windowSeconds
): void {
    if (
        !preg_match('/\A[a-f0-9]{64}\z/', $guestToken)
        || !preg_match('/\A[a-z0-9:_-]{1,64}\z/', $scope)
        || $limit < 1
        || $windowSeconds < 1
    ) {
        kimia_json_response([
            'success' => false,
            'message' => 'Rate limit configuration is invalid.'
        ], 500);
    }

    $now = time();
    $windowStart = intdiv($now, $windowSeconds) * $windowSeconds;
    $bucketKey = hash(
        'sha256',
        "kimia-rate-v1\0" . $scope . "\0" . $guestToken . "\0" . $windowStart
    );

    try {
        $increment = $db->prepare(
            'INSERT INTO api_rate_limits (bucket_key, request_count, created_at)
             VALUES (:bucket_key, 1, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                request_count = LEAST(request_count + 1, 4294967295)'
        );
        $increment->execute(['bucket_key' => $bucketKey]);

        $read = $db->prepare(
            'SELECT request_count
             FROM api_rate_limits
             WHERE bucket_key = :bucket_key
             LIMIT 1'
        );
        $read->execute(['bucket_key' => $bucketKey]);
        $requestCount = (int) $read->fetchColumn();

        // Opportunistic bounded cleanup prevents expired buckets accumulating forever.
        if (random_int(1, 100) === 1) {
            try {
                $db->exec(
                    'DELETE FROM api_rate_limits
                     WHERE created_at < (UTC_TIMESTAMP() - INTERVAL 2 DAY)
                     ORDER BY created_at ASC
                     LIMIT 500'
                );
            } catch (Throwable $cleanupError) {
                error_log('KIMIA RATE LIMIT CLEANUP ERROR: ' . $cleanupError->getMessage());
            }
        }
    } catch (Throwable $e) {
        // Fail closed: do not allow AI requests when the limiter cannot be checked.
        error_log('KIMIA RATE LIMIT STORAGE ERROR: ' . get_class($e) . ': ' . $e->getMessage());
        kimia_json_response([
            'success' => false,
            'message' => 'The service is temporarily unavailable. Please try again later.'
        ], 503);
    }

    if ($requestCount > $limit) {
        $retryAfter = max(1, ($windowStart + $windowSeconds) - $now);
        header('Retry-After: ' . $retryAfter);
        header('Cache-Control: no-store');

        kimia_json_response([
            'success' => false,
            'message' => 'درخواست‌های شما بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید.',
            'error' => 'rate_limit_exceeded',
            'retry_after' => $retryAfter
        ], 429);
    }
}
