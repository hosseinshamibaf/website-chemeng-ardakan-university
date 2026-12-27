<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| KIMIA AI - Conversation History API
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/helpers/JsonResponse.php';
require_once __DIR__ . '/helpers/JsonRequest.php';
require_once __DIR__ . '/helpers/GuestIdentity.php';
require_once __DIR__ . '/helpers/RateLimiter.php';
require_once __DIR__ . '/helpers/RequestSecurity.php';

kimia_enforce_same_origin();
require_once __DIR__ . '/services/ConversationService.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

/*
|--------------------------------------------------------------------------
| OPTIONS Request
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/*
|--------------------------------------------------------------------------
| Method Validation
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kimia_json_response([
        'success' => false,
        'message' => 'Method not allowed.'
    ], 405);
}

$guestToken = kimia_guest_token();
kimia_enforce_rate_limit($pdo, $guestToken, 'api:history:minute', 60, 60);

/*
|--------------------------------------------------------------------------
| Read Request
|--------------------------------------------------------------------------
*/

$input = kimia_read_json_request();

$sessionToken = $input['session_token'] ?? null;
$limit = $input['limit'] ?? 50;
/*
|--------------------------------------------------------------------------
| Input Validation
|--------------------------------------------------------------------------
*/

if (!is_string($sessionToken)) {
    kimia_json_response([
        'success' => false,
        'message' => 'A valid session token is required.'
    ], 422);
}

if (!is_int($limit)) {
    kimia_json_response([
        'success' => false,
        'message' => 'Limit must be an integer.'
    ], 422);
}

/*
|--------------------------------------------------------------------------
| Retrieve History
|--------------------------------------------------------------------------
*/

try {
    $conversationService = new ConversationService($pdo);

    $history = $conversationService->getHistory(
        $sessionToken,
        $guestToken,
        $limit
    );

    kimia_json_response([
        'success' => true,
        'message' => 'Conversation history retrieved successfully.',
        'data' => $history
    ]);

} catch (InvalidArgumentException $e) {

    kimia_json_response([
        'success' => false,
        'message' => $e->getMessage()
    ], 422);

} catch (DomainException $e) {

    kimia_json_response([
        'success' => false,
        'message' => 'Conversation not found.'
    ], 404);

} catch (Throwable $e) {

    error_log(
        'KIMIA HISTORY API ERROR: ' .
        get_class($e) . ': ' .
        $e->getMessage()
    );

    kimia_json_response([
        'success' => false,
        'message' => 'An internal server error occurred.'
    ], 500);
}
