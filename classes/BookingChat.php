<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Chat between the operator on a job, the client, and the admin/dispatch.
 *
 * The client has no account — they reach the chat through a private link
 * containing a random 128-bit token (bookings.chat_token), created when
 * the operator starts the job. The token is the key: without it nobody can
 * read or write the conversation.
 */
final class BookingChat
{
    public const MAX_LENGTH = 1000;
    private const SENDERS = ['client', 'operator', 'admin', 'system'];
    private const MAX_MESSAGES_PER_MINUTE = 20;

    /** Returns the booking's chat token, creating it the first time it is needed. */
    public static function ensureToken(int $bookingId): string
    {
        $pdo = Database::pdo();
        $get = $pdo->prepare('SELECT chat_token FROM bookings WHERE id = :id');
        $get->execute(['id' => $bookingId]);
        $token = $get->fetchColumn();

        if (is_string($token) && $token !== '') {
            return $token;
        }

        $set = $pdo->prepare('UPDATE bookings SET chat_token = :t WHERE id = :id AND chat_token IS NULL');
        $set->execute(['t' => bin2hex(random_bytes(16)), 'id' => $bookingId]);

        $get->execute(['id' => $bookingId]);
        return (string) $get->fetchColumn();
    }

    /** Booking summary for a client's chat link, or null if the token is not valid. */
    public static function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }

        $stmt = Database::pdo()->prepare(
            'SELECT b.id, b.reference, b.service_slug, b.status, b.assigned_operator_id, b.assigned_vehicle_id, b.chat_token,
                    op.name AS operator_name
             FROM bookings b
             LEFT JOIN users op ON op.id = b.assigned_operator_id
             WHERE b.chat_token = :t LIMIT 1'
        );
        $stmt->execute(['t' => $token]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** The conversation stays open while the job is active; afterwards it is read-only. */
    public static function isOpen(array $booking): bool
    {
        return in_array((string) ($booking['status'] ?? ''), ['assigned', 'in_progress'], true);
    }

    public static function post(int $bookingId, string $senderType, ?int $userId, string $kind, string $body): int
    {
        if (!in_array($senderType, self::SENDERS, true)) {
            throw new InvalidArgumentException('Unknown sender.');
        }

        $body = trim(str_replace("\r", '', $body));
        $kind = $kind === 'location' ? 'location' : 'text';

        if ($kind === 'location') {
            if (!preg_match('/^-?\d{1,3}(\.\d{1,7})?,-?\d{1,3}(\.\d{1,7})?$/', $body)) {
                throw new InvalidArgumentException('Invalid location.');
            }
        } else {
            $body = mb_substr($body, 0, self::MAX_LENGTH);
            // Collapse long runs of blank lines so one message can't fill the screen.
            $body = preg_replace("/\n{3,}/", "\n\n", $body) ?? $body;
        }

        if ($body === '') {
            throw new InvalidArgumentException('Please type a message first.');
        }

        $pdo = Database::pdo();

        if ($senderType !== 'system') {
            $recent = $pdo->prepare(
                'SELECT COUNT(*) FROM booking_messages
                 WHERE booking_id = :b AND sender_type = :s AND created_at > (NOW() - INTERVAL 60 SECOND)'
            );
            $recent->execute(['b' => $bookingId, 's' => $senderType]);
            if ((int) $recent->fetchColumn() >= self::MAX_MESSAGES_PER_MINUTE) {
                throw new RuntimeException('You are sending messages too quickly. Please wait a moment.');
            }
        }

        $insert = $pdo->prepare(
            'INSERT INTO booking_messages (booking_id, sender_type, sender_user_id, kind, body)
             VALUES (:b, :s, :u, :k, :body)'
        );
        $insert->execute(['b' => $bookingId, 's' => $senderType, 'u' => $userId, 'k' => $kind, 'body' => $body]);

        return (int) $pdo->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> messages newer than $afterId, oldest first */
    public static function since(int $bookingId, int $afterId, int $limit = 200): array
    {
        $limit = max(1, min($limit, 500));
        $stmt = Database::pdo()->prepare(
            "SELECT m.id, m.sender_type, m.sender_user_id, m.kind, m.body, m.created_at, u.name AS sender_name
             FROM booking_messages m
             LEFT JOIN users u ON u.id = m.sender_user_id
             WHERE m.booking_id = :b AND m.id > :after
             ORDER BY m.id ASC
             LIMIT {$limit}"
        );
        $stmt->execute(['b' => $bookingId, 'after' => $afterId]);

        return $stmt->fetchAll();
    }

    /** Public address of the site, for links in emails. Set MAHE_PUBLIC_URL when hosted. */
    public static function baseUrl(): string
    {
        $fromEnv = rtrim(mahe_env('MAHE_PUBLIC_URL'), '/');
        if ($fromEnv !== '') {
            return $fromEnv;
        }

        $https = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = mahe_clean((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'), 120);
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

        $dir = preg_replace('#/(admin|operator|api)/[^/]*$#', '', $script) ?? $script;
        if ($dir === $script) {
            $dir = rtrim(dirname($script), '/');
        }
        if ($dir === '.' || $dir === '/') {
            $dir = '';
        }

        return ($https ? 'https' : 'http') . '://' . $host . $dir;
    }

    public static function chatUrl(string $token): string
    {
        return self::baseUrl() . '/chat.php?t=' . $token;
    }
}
