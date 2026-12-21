<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Review
{
    public static function create(array $data): int
    {
        $rating = (int) $data['rating'];

        // Never trust a client-supplied rating — this is the one place
        // it's actually enforced, regardless of what the browser sent.
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Rating must be between 1 and 5.');
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO reviews (name, email, service_slug, rating, review_text, ip)
             VALUES (:name, :email, :service, :rating, :text, :ip)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'] ?: null,
            'service' => $data['service_slug'] ?: null,
            'rating' => $rating,
            'text' => $data['review_text'],
            'ip' => $data['ip'] ?: null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> Publicly visible — approved only. */
    public static function listApproved(int $limit = 50): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT id, name, service_slug, rating, review_text, created_at
             FROM reviews WHERE status = 'approved' ORDER BY created_at DESC LIMIT " . (int) $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> For the admin panel — all statuses. */
    public static function listAll(?string $statusFilter = null): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT * FROM reviews';
        $params = [];

        if ($statusFilter !== null) {
            $sql .= ' WHERE status = :status';
            $params['status'] = $statusFilter;
        }

        $sql .= ' ORDER BY created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Invalid review status.');
        }

        $stmt = Database::pdo()->prepare('UPDATE reviews SET status = :status WHERE id = :id');
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::pdo()->prepare('DELETE FROM reviews WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    /** @return array{average: float, total: int} Approved reviews only. */
    public static function aggregateStats(): array
    {
        $stmt = Database::pdo()->query(
            "SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM reviews WHERE status = 'approved'"
        );
        $row = $stmt->fetch();
        return [
            'average' => $row['total'] > 0 ? round((float) $row['avg_rating'], 1) : 0.0,
            'total' => (int) $row['total'],
        ];
    }
}
