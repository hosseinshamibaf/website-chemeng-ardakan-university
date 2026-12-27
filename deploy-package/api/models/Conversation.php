<?php

declare(strict_types=1);

/**
 * KIMIA AI
 * Conversation Model
 */

final class Conversation
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Create a new conversation.
     */
    public function create(?string $title = null, ?string $guestToken = null): array
    {
        $sessionToken = bin2hex(random_bytes(32));
        if ($guestToken === null || !preg_match('/\A[a-f0-9]{64}\z/', $guestToken)) {
            throw new InvalidArgumentException('Invalid guest token.');
        }

        $sql = "
            INSERT INTO conversations (session_token, guest_token, title)
            VALUES (:session_token, :guest_token, :title)
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'session_token' => $sessionToken,
            'guest_token' => $guestToken,
            'title' => $title,
        ]);

        $conversation = $this->findBySessionToken($sessionToken);

        if ($conversation === null) {
            throw new RuntimeException(
                'Failed to retrieve the created conversation.'
            );
        }

        return $conversation;
    }

    /**
     * Find conversation by session token.
     */
    public function findBySessionToken(string $token): ?array
    {
        $sql = "
            SELECT
                id,
                session_token,
                title,
                created_at,
                updated_at
            FROM conversations
            WHERE session_token = :session_token
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'session_token' => $token,
        ]);

        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        return $conversation ?: null;
    }

    /**
     * Find conversation by ID.
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                id,
                session_token,
                title,
                created_at,
                updated_at
            FROM conversations
            WHERE id = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id,
        ]);

        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

        return $conversation ?: null;
    }

    /** List a guest's conversations; session tokens are returned for that guest's UI. */
    public function listByGuestToken(string $guestToken): array
    {
        $stmt = $this->db->prepare("SELECT id, session_token, title, created_at, updated_at FROM conversations WHERE guest_token = :guest_token ORDER BY updated_at DESC, id DESC LIMIT 100");
        $stmt->execute(['guest_token' => $guestToken]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findOwnedBySessionToken(string $sessionToken, string $guestToken): ?array
    {
        $stmt = $this->db->prepare("SELECT id, session_token, guest_token, title, created_at, updated_at FROM conversations WHERE session_token = :session_token AND guest_token = :guest_token LIMIT 1");
        $stmt->execute(['session_token' => $sessionToken, 'guest_token' => $guestToken]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findOwnedById(int $id, string $guestToken): ?array
    {
        $stmt = $this->db->prepare("SELECT id, session_token, guest_token, title, created_at, updated_at FROM conversations WHERE id = :id AND guest_token = :guest_token LIMIT 1");
        $stmt->execute(['id' => $id, 'guest_token' => $guestToken]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function renameOwned(int $id, string $guestToken, string $title): bool
    {
        $stmt = $this->db->prepare("UPDATE conversations SET title = :title WHERE id = :id AND guest_token = :guest_token");
        $stmt->execute(['title' => $title, 'id' => $id, 'guest_token' => $guestToken]);
        return $stmt->rowCount() > 0 || $this->findOwnedById($id, $guestToken) !== null;
    }

    public function deleteOwned(int $id, string $guestToken): bool
    {
        $this->db->beginTransaction();
        try {
            $exists = $this->findOwnedById($id, $guestToken);
            if ($exists === null) {
                $this->db->rollBack();
                return false;
            }
            // feedback has no FK in the current schema, so remove it explicitly.
            $feedback = $this->db->prepare('DELETE FROM feedback WHERE conversation_id = :id');
            $feedback->execute(['id' => $id]);
            $stmt = $this->db->prepare("DELETE FROM conversations WHERE id = :id AND guest_token = :guest_token");
            $stmt->execute(['id' => $id, 'guest_token' => $guestToken]);
            $this->db->commit();
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

}
