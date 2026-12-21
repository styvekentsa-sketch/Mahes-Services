<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class User
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_OPERATOR = 'operator';

    /**
     * Verify email/password and return the user row (password_hash
     * stripped) on success, or null on failure. Deliberately returns
     * the same "invalid" outcome whether the email doesn't exist or the
     * password is wrong — don't let a login form reveal which one.
     */
    public static function attemptLogin(string $email, string $password): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, name, email, password_hash, role, active FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !$user['active'] || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, name, email, phone, role, active, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function listByRole(string $role): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, name, email, phone, role, active, created_at FROM users WHERE role = :role ORDER BY name'
        );
        $stmt->execute(['role' => $role]);
        return $stmt->fetchAll();
    }

    /** Active accounts only — the pool that's actually allowed to receive new booking assignments. */
    public static function listActiveByRole(string $role): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, name, email, phone, role, active, created_at FROM users WHERE role = :role AND active = 1 ORDER BY name'
        );
        $stmt->execute(['role' => $role]);
        return $stmt->fetchAll();
    }

    public static function create(string $name, string $email, string $password, string $role, ?string $phone = null): int
    {
        if (!in_array($role, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN, self::ROLE_OPERATOR], true)) {
            throw new InvalidArgumentException('Invalid role.');
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO users (name, email, phone, password_hash, role) VALUES (:name, :email, :phone, :hash, :role)'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'phone' => $phone ?: null,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function setActive(int $id, bool $active): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET active = :active WHERE id = :id');
        return $stmt->execute(['active' => $active ? 1 : 0, 'id' => $id]);
    }

    /** How many admin accounts are currently active — used to block deactivating the last one. */
    public static function countActiveAdmins(): int
    {
        $stmt = Database::pdo()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1");
        return (int) $stmt->fetchColumn();
    }

    /** Edit name/email/phone — not role or password, which have their own dedicated actions. */
    public static function updateProfile(int $id, string $name, string $email, ?string $phone): bool
    {
        if ($name === '' || !mahe_valid_email($email)) {
            throw new InvalidArgumentException('Please provide a name and a valid email.');
        }

        $stmt = Database::pdo()->prepare('UPDATE users SET name = :name, email = :email, phone = :phone WHERE id = :id');
        return $stmt->execute(['name' => $name, 'email' => $email, 'phone' => $phone ?: null, 'id' => $id]);
    }

    /** True if $password is this (active) user's current password — used by "Change my password". */
    public static function verifyPassword(int $id, string $password): bool
    {
        $stmt = Database::pdo()->prepare('SELECT password_hash, active FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row && $row['active'] && password_verify($password, $row['password_hash']);
    }

    /** Set a new password directly — used by the admin's "Reset Password" action instead of creating a new account. */
    public static function resetPassword(int $id, string $newPassword): bool
    {
        if (strlen($newPassword) < 10) {
            throw new InvalidArgumentException('New password must be at least 10 characters.');
        }

        $stmt = Database::pdo()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        return $stmt->execute(['hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $id]);
    }

    /** Completed-booking count and currently-active (assigned/in_progress) count, for the operator details page. */
    public static function workloadStats(int $operatorId): array
    {
        $pdo = Database::pdo();

        $active = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings WHERE assigned_operator_id = :id AND status IN ('assigned', 'in_progress')"
        );
        $active->execute(['id' => $operatorId]);

        $completed = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings WHERE assigned_operator_id = :id AND status = 'completed'"
        );
        $completed->execute(['id' => $operatorId]);

        return [
            'active' => (int) $active->fetchColumn(),
            'completed' => (int) $completed->fetchColumn(),
        ];
    }

    /** This operator's full assignment history (past and present), newest first. */
    public static function assignmentHistory(int $operatorId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT a.assigned_at, a.unassigned_at, v.identifier AS vehicle_identifier,
                    b.reference AS booking_reference, b.status AS booking_status
             FROM operator_vehicle_assignments a
             JOIN vehicles v ON v.id = a.vehicle_id
             JOIN bookings b ON b.id = a.booking_id
             WHERE a.operator_id = :id ORDER BY a.assigned_at DESC'
        );
        $stmt->execute(['id' => $operatorId]);
        return $stmt->fetchAll();
    }
}