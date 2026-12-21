<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class NemtTrackingToken
{
    /**
     * Issue a new token for a booking. Uses random_bytes (CSPRNG), NOT
     * uniqid() or anything derived from the booking id/reference — the
     * token must be unguessable and uncorrelated to the booking
     * sequence. Call this when the booking's status moves to
     * 'confirmed', then send the resulting link only to the contact
     * info already on file — never generate on request.
     */
    public static function issue(int $bookingId, string $issuedToContact, int $lifetimeHours): string
    {
        $token = bin2hex(random_bytes(32)); // 64 hex chars

        $stmt = Database::pdo()->prepare(
            'INSERT INTO nemt_tracking_tokens (booking_id, token, issued_to_contact, expires_at)
             VALUES (:booking, :token, :contact, DATE_ADD(NOW(), INTERVAL :hours HOUR))'
        );
        $stmt->bindValue('booking', $bookingId, PDO::PARAM_INT);
        $stmt->bindValue('token', $token);
        $stmt->bindValue('contact', $issuedToContact);
        $stmt->bindValue('hours', $lifetimeHours, PDO::PARAM_INT);
        $stmt->execute();

        return $token;
    }

    /**
     * Validate a token and return the associated booking, or null if
     * missing/expired/revoked. The caller must NOT reveal which of
     * those three reasons applied — always show the same generic
     * "link expired or invalid" message, to avoid leaking an
     * enumeration signal.
     */
    public static function validate(string $token): ?array
    {
        // CHAR(64) hex only — reject anything else before it ever
        // touches a query.
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $stmt = Database::pdo()->prepare(
            "SELECT t.*, b.reference, b.status AS booking_status, b.service_slug
             FROM nemt_tracking_tokens t
             JOIN bookings b ON b.id = t.booking_id
             WHERE t.token = :token AND t.revoked = 0 AND t.expires_at > NOW()
             LIMIT 1"
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $increment = Database::pdo()->prepare(
            'UPDATE nemt_tracking_tokens SET used_count = used_count + 1 WHERE id = :id'
        );
        $increment->execute(['id' => $row['id']]);

        return $row;
    }

    /**
     * For the admin booking-details page: whether a NEMT booking currently
     * has an active/expired/revoked tracking link, without ever exposing
     * the token itself (spec: "without exposing sensitive internal tokens
     * unnecessarily"). Returns the most recently issued token's metadata.
     */
    public static function stateForBooking(int $bookingId): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT revoked, expires_at, used_count, created_at
             FROM nemt_tracking_tokens WHERE booking_id = :booking
             ORDER BY created_at DESC LIMIT 1'
        );
        $stmt->execute(['booking' => $bookingId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        if ((int) $row['revoked'] === 1) {
            $state = 'revoked';
        } elseif (strtotime($row['expires_at']) < time()) {
            $state = 'expired';
        } else {
            $state = 'active';
        }

        return [
            'state' => $state,
            'expires_at' => $row['expires_at'],
            'used_count' => (int) $row['used_count'],
            'created_at' => $row['created_at'],
        ];
    }

    /** Extend an active token once if the trip is still running when it would otherwise expire. */
    public static function extend(int $tokenId, int $hours): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE nemt_tracking_tokens SET expires_at = DATE_ADD(NOW(), INTERVAL :hours HOUR) WHERE id = :id'
        );
        $stmt->bindValue('hours', $hours, PDO::PARAM_INT);
        $stmt->bindValue('id', $tokenId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public static function revoke(int $tokenId): void
    {
        $stmt = Database::pdo()->prepare('UPDATE nemt_tracking_tokens SET revoked = 1 WHERE id = :id');
        $stmt->execute(['id' => $tokenId]);
    }

    /** Revoke all tokens for a booking — call this shortly after the trip is marked completed. */
    public static function revokeForBooking(int $bookingId): void
    {
        $stmt = Database::pdo()->prepare('UPDATE nemt_tracking_tokens SET revoked = 1 WHERE booking_id = :booking');
        $stmt->execute(['booking' => $bookingId]);
    }
}
