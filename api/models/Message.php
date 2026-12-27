<?php

declare(strict_types=1);

/**
 * KIMIA AI
 * Message Model
 */

final class Message
{
    private PDO $db;

    private const ALLOWED_ROLES = [
        'user',
        'assistant',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Save a message.
     */
    public function create(
        int $conversationId,
        string $role,
        string $content
    ): int {
        if ($conversationId <= 0) {
            throw new InvalidArgumentException(
                'Invalid conversation ID.'
            );
        }

        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            throw new InvalidArgumentException(
                'Invalid message role.'
            );
        }

        if (trim($content) === '') {
            throw new InvalidArgumentException(
                'Message content cannot be empty.'
            );
        }

        $sql = "
            INSERT INTO messages (
                conversation_id,
                role,
                content
            )
            VALUES (
                :conversation_id,
                :role,
                :content
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation_id' => $conversationId,
            'role' => $role,
            'content' => $content,
        ]);

        $touch = $this->db->prepare('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $touch->execute(['id' => $conversationId]);

        return (int) $this->db->lastInsertId();
    }


    /**
     * Get the latest messages from a conversation
     * and return them in chronological order.
     */
    public function getByConversationId(
        int $conversationId,
        int $limit = 50
    ): array {
        if ($conversationId <= 0) {
            throw new InvalidArgumentException(
                'Invalid conversation ID.'
            );
        }

        $limit = max(1, min($limit, 100));

        $sql = "
            SELECT
                id,
                conversation_id,
                role,
                content,
                created_at
            FROM (
                SELECT
                    id,
                    conversation_id,
                    role,
                    content,
                    created_at
                FROM messages
                WHERE conversation_id = :conversation_id
                ORDER BY id DESC
                LIMIT {$limit}
            ) AS latest_messages
            ORDER BY id ASC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'conversation_id' => $conversationId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
