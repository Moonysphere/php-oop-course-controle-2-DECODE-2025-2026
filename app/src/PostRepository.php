<?php

final class PostRepository
{
    public function __construct(private PDO $db) {}

    public function findByUserId(int $userId): array
    {
        $sql = "
            SELECT id, title, created_at
            FROM posts
            WHERE user_id = :id
            ORDER BY created_at DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $userId]);

        return $stmt->fetchAll() ?: [];
    }
}
