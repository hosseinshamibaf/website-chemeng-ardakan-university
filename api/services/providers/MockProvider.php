<?php

declare(strict_types=1);

require_once __DIR__ . '/../AIProviderInterface.php';

/**
 * KIMIA AI
 * Mock AI Provider
 *
 * Development and testing only.
 */

final class MockProvider implements AIProviderInterface
{
    public function generate(array $messages): string
    {
        if (empty($messages)) {
            throw new InvalidArgumentException(
                'Messages cannot be empty.'
            );
        }

        $lastMessage = end($messages);

        if (
            !is_array($lastMessage) ||
            !isset($lastMessage['content']) ||
            !is_string($lastMessage['content'])
        ) {
            throw new InvalidArgumentException(
                'Invalid message structure.'
            );
        }

        return 'این یک پاسخ آزمایشی از KIMIA AI است. '
            . 'پیام شما دریافت شد: '
            . $lastMessage['content'];
    }
}
