<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class ContactMessage
{
    public static function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO contact_messages (name, email, phone, request_type, message, source_url, ip)
             VALUES (:name, :email, :phone, :request_type, :message, :source_url, :ip)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'request_type' => $data['request_type'] ?: 'general',
            'message' => $data['message'],
            'source_url' => $data['source_url'] ?: null,
            'ip' => $data['ip'] ?: null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM contact_messages WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function listAll(?string $statusFilter = null, int $limit = 100): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT * FROM contact_messages';
        $params = [];

        if ($statusFilter !== null) {
            $sql .= ' WHERE status = :status';
            $params['status'] = $statusFilter;
        }

        $sql .= ' ORDER BY created_at DESC LIMIT ' . (int) $limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countUnread(): int
    {
        $stmt = Database::pdo()->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");
        return (int) $stmt->fetchColumn();
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['unread', 'read', 'archived'], true)) {
            throw new InvalidArgumentException('Invalid message status.');
        }

        $stmt = Database::pdo()->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }
}
