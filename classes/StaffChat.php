<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/User.php';

/**
 * Private chat between ONE admin and ONE operator.
 *
 * Every thread is identified by the pair (operator_id, admin_id). Only those
 * two people can read it — other admins cannot, and clients never see it.
 * It is completely separate from the job chat with the client (BookingChat).
 */
final class StaffChat
{
    public const MAX_LENGTH = 1000;
    private const MAX_PER_30_SECONDS = 15;

    /** False until database/migrations/2026-10-16_staff_chat.sql has been run. */
    public static function available(): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                Database::pdo()->query('SELECT 1 FROM staff_messages LIMIT 1');
                $ok = true;
            } catch (Throwable $e) {
                $ok = false;
            }
        }
        return $ok;
    }

    public static function isAdminRole(string $role): bool
    {
        return in_array($role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true);
    }

    /**
     * The person $user is allowed to talk to, or null: admins talk to operators,
     * operators talk to admins (the super admin counts as an admin).
     */
    public static function partnerFor(array $user, int $partnerId): ?array
    {
        $partner = User::findById($partnerId);
        if (!$partner) {
            return null;
        }
        $mineIsAdmin = self::isAdminRole((string) $user['role']);
        $theirIsAdmin = self::isAdminRole((string) $partner['role']);
        if ($mineIsAdmin && (string) $partner['role'] === User::ROLE_OPERATOR) {
            return $partner;
        }
        if ((string) $user['role'] === User::ROLE_OPERATOR && $theirIsAdmin) {
            return $partner;
        }
        return null;
    }

    /** Resolve (operator_id, admin_id) from the signed-in user and the partner. */
    public static function pair(array $user, array $partner): array
    {
        return self::isAdminRole((string) $user['role'])
            ? ['operator_id' => (int) $partner['id'], 'admin_id' => (int) $user['id']]
            : ['operator_id' => (int) $user['id'], 'admin_id' => (int) $partner['id']];
    }

    public static function post(array $user, array $partner, string $body): int
    {
        $body = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $body) ?? '');
        if ($body === '') {
            throw new InvalidArgumentException('Please type a message.');
        }
        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('That message is too long (max ' . self::MAX_LENGTH . ' characters).');
        }
        if ((int) $partner['active'] !== 1) {
            throw new InvalidArgumentException('That account is turned off, so it cannot receive messages.');
        }

        $pair = self::pair($user, $partner);
        $role = self::isAdminRole((string) $user['role']) ? 'admin' : 'operator';
        $pdo = Database::pdo();

        $recent = $pdo->prepare(
            'SELECT COUNT(*) FROM staff_messages
             WHERE sender_role = :r AND created_at > (NOW() - INTERVAL 30 SECOND)
               AND ' . ($role === 'admin' ? 'admin_id' : 'operator_id') . ' = :me'
        );
        $recent->execute(['r' => $role, 'me' => (int) $user['id']]);
        if ((int) $recent->fetchColumn() >= self::MAX_PER_30_SECONDS) {
            throw new RuntimeException('You are sending messages too fast. Please wait a moment.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO staff_messages (operator_id, admin_id, sender_role, body)
             VALUES (:o, :a, :r, :b)'
        );
        $stmt->execute(['o' => $pair['operator_id'], 'a' => $pair['admin_id'], 'r' => $role, 'b' => $body]);
        return (int) $pdo->lastInsertId();
    }

    public static function since(array $user, array $partner, int $afterId): array
    {
        $pair = self::pair($user, $partner);
        $stmt = Database::pdo()->prepare(
            'SELECT id, sender_role, body, created_at FROM staff_messages
             WHERE operator_id = :o AND admin_id = :a AND id > :after
             ORDER BY id ASC LIMIT 200'
        );
        $stmt->execute(['o' => $pair['operator_id'], 'a' => $pair['admin_id'], 'after' => $afterId]);
        return $stmt->fetchAll();
    }

    /** Mark the other person's messages in this thread as read. */
    public static function markRead(array $user, array $partner): void
    {
        $pair = self::pair($user, $partner);
        $other = self::isAdminRole((string) $user['role']) ? 'operator' : 'admin';
        $stmt = Database::pdo()->prepare(
            'UPDATE staff_messages SET read_at = NOW()
             WHERE operator_id = :o AND admin_id = :a AND sender_role = :s AND read_at IS NULL'
        );
        $stmt->execute(['o' => $pair['operator_id'], 'a' => $pair['admin_id'], 's' => $other]);
    }

    /** Unread messages waiting for this user, across all their threads. */
    public static function unreadTotal(array $user): int
    {
        if (!self::available()) {
            return 0;
        }
        if (self::isAdminRole((string) $user['role'])) {
            $stmt = Database::pdo()->prepare(
                "SELECT COUNT(*) FROM staff_messages WHERE admin_id = :me AND sender_role = 'operator' AND read_at IS NULL"
            );
        } else {
            $stmt = Database::pdo()->prepare(
                "SELECT COUNT(*) FROM staff_messages WHERE operator_id = :me AND sender_role = 'admin' AND read_at IS NULL"
            );
        }
        $stmt->execute(['me' => (int) $user['id']]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Everyone this user can talk to, with unread count and the last message.
     * Admins see active operators; operators see active admins and the super admin.
     */
    public static function partners(array $user): array
    {
        $pdo = Database::pdo();
        $isAdmin = self::isAdminRole((string) $user['role']);
        $me = (int) $user['id'];

        if ($isAdmin) {
            $people = $pdo->query(
                "SELECT id, name, email, phone, role, active FROM users WHERE role = 'operator' AND active = 1 ORDER BY name"
            )->fetchAll();
        } else {
            $people = $pdo->query(
                "SELECT id, name, email, phone, role, active FROM users WHERE role IN ('admin','super_admin') AND active = 1 ORDER BY (role = 'super_admin') DESC, name"
            )->fetchAll();
        }

        $out = [];
        foreach ($people as $p) {
            $pid = (int) $p['id'];
            $opId = $isAdmin ? $pid : $me;
            $adId = $isAdmin ? $me : $pid;
            $other = $isAdmin ? 'operator' : 'admin';

            $unread = $pdo->prepare(
                'SELECT COUNT(*) FROM staff_messages WHERE operator_id = :o AND admin_id = :a AND sender_role = :s AND read_at IS NULL'
            );
            $unread->execute(['o' => $opId, 'a' => $adId, 's' => $other]);

            $last = $pdo->prepare(
                'SELECT sender_role, body, created_at FROM staff_messages WHERE operator_id = :o AND admin_id = :a ORDER BY id DESC LIMIT 1'
            );
            $last->execute(['o' => $opId, 'a' => $adId]);
            $lm = $last->fetch() ?: null;

            $p['unread'] = (int) $unread->fetchColumn();
            $p['last_body'] = $lm ? (string) $lm['body'] : '';
            $p['last_mine'] = $lm ? ((string) $lm['sender_role'] !== $other) : false;
            $p['last_at'] = $lm ? (string) $lm['created_at'] : '';
            $out[] = $p;
        }

        // Newest conversation first, then alphabetical.
        usort($out, static function (array $a, array $b): int {
            return [$b['last_at'], $a['name']] <=> [$a['last_at'], $b['name']];
        });
        return $out;
    }

    /** "tel:" number: digits and a leading +, or '' if there is nothing to dial. */
    public static function telNumber(?string $phone): string
    {
        $n = preg_replace('/[^\d+]/', '', (string) $phone) ?? '';
        $n = (string) preg_replace('/(?!^)\+/', '', $n);
        return strlen(preg_replace('/\D/', '', $n) ?? '') >= 7 ? $n : '';
    }

    /** wa.me number: international digits only. Ten digits are taken as Canada/US (+1). */
    public static function whatsappNumber(?string $phone): string
    {
        $tel = self::telNumber($phone);
        if ($tel === '') {
            return '';
        }
        $digits = preg_replace('/\D/', '', $tel) ?? '';
        if ($tel[0] !== '+' && strlen($digits) === 10) {
            $digits = '1' . $digits;
        }
        return $digits;
    }

    public static function whenLabel(string $createdAt): string
    {
        $t = strtotime($createdAt);
        return date('Y-m-d', $t) === date('Y-m-d') ? date('g:i A', $t) : date('M j, g:i A', $t);
    }
}
