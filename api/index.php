<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| KIMIA AI - API Entry Point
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

// General endpoint protection plus stricter AI-generation limits per guest.
$guestToken = kimia_guest_token();
kimia_enforce_rate_limit($pdo, $guestToken, 'api:index:minute', 12, 60);
kimia_enforce_rate_limit($pdo, $guestToken, 'ai:generate:minute', 8, 60);
kimia_enforce_rate_limit($pdo, $guestToken, 'ai:generate:day', 80, 86400);

/*
|--------------------------------------------------------------------------
| Read JSON Request
|--------------------------------------------------------------------------
*/

$input = kimia_read_json_request();

$message = $input['message'] ?? null;
$sessionToken = $input['session_token'] ?? null;
/*
|--------------------------------------------------------------------------
| Message Validation
|--------------------------------------------------------------------------
*/

if (!is_string($message) || trim($message) === '') {
    kimia_json_response([
        'success' => false,
        'message' => 'A valid message is required.'
    ], 422);
}

$message = trim($message);

if (mb_strlen($message, 'UTF-8') > 4000) {
    kimia_json_response([
        'success' => false,
        'message' => 'Message is too long.'
    ], 422);
}

/*
|--------------------------------------------------------------------------
| Session Token Validation
|--------------------------------------------------------------------------
*/

if ($sessionToken !== null && !is_string($sessionToken)) {
    kimia_json_response([
        'success' => false,
        'message' => 'Invalid session token.'
    ], 422);
}

/*
|--------------------------------------------------------------------------
| Process Message
|--------------------------------------------------------------------------
*/

try {
    $conversationService = new ConversationService($pdo);

    // Step 1: Save user message
    $userResult = $conversationService->receiveMessage(
        $message,
        $sessionToken,
        $guestToken
    );

    // Step 2: Generate AI reply
    $assistantResult = $conversationService->generateReply(
        $userResult['conversation_id'],
        $guestToken
    );

    // Step 3: Return both messages
    kimia_json_response([
        'success' => true,
        'message' => 'AI response generated successfully.',
        'data' => [
            'conversation_id' => $userResult['conversation_id'],
            'session_token' => $userResult['session_token'],
            'user_message' => [
                'message_id' => $userResult['message_id'],
                'role' => 'user',
                'content' => $userResult['content']
            ],
            'assistant_message' => $assistantResult
        ]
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
        'KIMIA API ERROR: ' .
        get_class($e) . ': ' .
        $e->getMessage()
    );

    kimia_json_response([
        'success' => false,
        'message' => 'Message was received, but AI response generation failed.'
    ], 500);
}
