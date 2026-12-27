<?php

declare(strict_types=1);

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

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kimia_json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$guestToken = kimia_guest_token();
kimia_enforce_rate_limit($pdo, $guestToken, 'api:conversations:minute', 30, 60);

$input = kimia_read_json_request();
$action = $input['action'] ?? 'list';
try {
    $service = new ConversationService($pdo);
    switch ($action) {
        case 'list':
            $data = $service->listConversations($guestToken);
            break;
        case 'create':
            $title = $input['title'] ?? null;
            if ($title !== null && !is_string($title)) throw new InvalidArgumentException('عنوان گفتگو معتبر نیست.');
            $data = $service->createConversation($guestToken, $title);
            break;
        case 'rename':
            $id = $input['conversation_id'] ?? null;
            $title = $input['title'] ?? null;
            if (!is_int($id) || !is_string($title)) throw new InvalidArgumentException('شناسه و عنوان گفتگو الزامی است.');
            $service->renameConversation($guestToken, $id, $title);
            $data = ['conversation_id' => $id, 'title' => trim($title)];
            break;
        case 'delete':
            $id = $input['conversation_id'] ?? null;
            if (!is_int($id)) throw new InvalidArgumentException('شناسه گفتگو معتبر نیست.');
            $service->deleteConversation($guestToken, $id);
            $data = ['conversation_id' => $id, 'deleted' => true];
            break;
        default:
            throw new InvalidArgumentException('عملیات درخواستی معتبر نیست.');
    }

    kimia_json_response(['success' => true, 'data' => $data]);
} catch (InvalidArgumentException $e) {
    kimia_json_response(['success' => false, 'message' => $e->getMessage()], 422);
} catch (DomainException $e) {
    kimia_json_response(['success' => false, 'message' => 'گفتگوی موردنظر پیدا نشد.'], 404);
} catch (Throwable $e) {
    error_log('KIMIA CONVERSATIONS API ERROR: ' . get_class($e) . ': ' . $e->getMessage());
    kimia_json_response(['success' => false, 'message' => 'خطای داخلی سرور رخ داد.'], 500);
}
