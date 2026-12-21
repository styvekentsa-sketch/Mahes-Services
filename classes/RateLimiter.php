<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class RateLimiter
{
    /**
     * Record a login attempt and return true if the IP is currently
     * allowed to try again (i.e. under the max-attempts threshold within
     * the lockout window). Call this BEFORE checking the password, and
     * check its return value before doing the password_verify() call —
     * that way a locked-out IP can't even burn CPU on hashing attempts.
     */
    public static function checkLogin(string $ip, int $maxAttempts, int $windowSeconds): bool
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip = :ip AND success = 0 AND created_at > (NOW() - INTERVAL :window SECOND)"
        );
        $stmt->bindValue('ip', $ip);
        $stmt->bindValue('window', $windowSeconds, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn() < $maxAttempts;
    }

    public static function recordLoginAttempt(string $ip, string $email, bool $success): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO login_attempts (ip, email, success) VALUES (:ip, :email, :success)'
        );
        $stmt->execute(['ip' => $ip, 'email' => $email, 'success' => $success ? 1 : 0]);

        // On success, clear this IP's recent failure count so a
        // legitimate user isn't stuck half-locked-out after typing
        // their password wrong once, then right.
        if ($success) {
            $clear = Database::pdo()->prepare('DELETE FROM login_attempts WHERE ip = :ip AND success = 0');
            $clear->execute(['ip' => $ip]);
        }
    }

    /**
     * Same idea for tracking lookups (courier reference / NEMT token).
     * Called regardless of whether the lookup value turns out to be
     * valid — an attacker enumerating references shouldn't get more
     * attempts just because none of their guesses were real yet.
     */
    public static function checkTrackingLookup(string $ip, string $kind, int $maxAttempts, int $windowSeconds): bool
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM tracking_lookup_attempts
             WHERE ip = :ip AND kind = :kind AND created_at > (NOW() - INTERVAL :window SECOND)"
        );
        $stmt->bindValue('ip', $ip);
        $stmt->bindValue('kind', $kind);
        $stmt->bindValue('window', $windowSeconds, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn() < $maxAttempts;
    }

    public static function recordTrackingLookup(string $ip, string $kind): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO tracking_lookup_attempts (ip, kind) VALUES (:ip, :kind)'
        );
        $stmt->execute(['ip' => $ip, 'kind' => $kind]);
    }
}
