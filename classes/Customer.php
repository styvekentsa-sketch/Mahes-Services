<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Customer
{
    /** Find or create a customer by email, updating name/phone if given. Returns the customer id. */
    public static function upsert(string $name, string $email, string $phone): int
    {
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT id FROM customers WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $existing = $stmt->fetchColumn();

        if ($existing) {
            $update = $pdo->prepare('UPDATE customers SET name = :name, phone = :phone WHERE id = :id');
            $update->execute(['name' => $name, 'phone' => $phone, 'id' => $existing]);
            return (int) $existing;
        }

        $insert = $pdo->prepare('INSERT INTO customers (name, email, phone) VALUES (:name, :email, :phone)');
        $insert->execute(['name' => $name, 'email' => $email, 'phone' => $phone]);
        return (int) $pdo->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $customer = $stmt->fetch();
        return $customer ?: null;
    }

    /** Every booking this customer has made, newest first — for the customer-details page. */
    public static function getBookings(int $customerId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT b.*, op.name AS operator_name, v.identifier AS vehicle_identifier
             FROM bookings b
             LEFT JOIN users op ON op.id = b.assigned_operator_id
             LEFT JOIN vehicles v ON v.id = b.assigned_vehicle_id
             WHERE b.customer_id = :id ORDER BY b.created_at DESC'
        );
        $stmt->execute(['id' => $customerId]);
        return $stmt->fetchAll();
    }

    /**
     * Customers with their booking count and most recent booking date, for
     * the admin Customers list — searchable by name/email/phone, paginated.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function listWithStats(string $q, int $page, int $perPage): array
    {
        $pdo = Database::pdo();
        $where = '';
        $params = [];

        $q = trim($q);
        if ($q !== '') {
            // One placeholder per use: MySQL rejects a repeated named parameter with native prepares (HY093).
            $where = 'WHERE c.name LIKE :q_name OR c.email LIKE :q_email OR c.phone LIKE :q_phone';
            $like = '%' . $q . '%';
            $params = ['q_name' => $like, 'q_email' => $like, 'q_phone' => $like];
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min($perPage, 100));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            "SELECT c.*, COUNT(b.id) AS total_bookings, MAX(b.created_at) AS last_booking_at
             FROM customers c
             LEFT JOIN bookings b ON b.customer_id = c.id
             {$where}
             GROUP BY c.id
             ORDER BY MAX(b.created_at) IS NULL, MAX(b.created_at) DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }
}
