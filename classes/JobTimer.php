<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Booking.php';
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/BookingChat.php';

/**
 * The job clock. The operator starts a job with an estimated time; the
 * deadline (due_at) is stored in MySQL, and "time left" is always computed
 * by MySQL (TIMESTAMPDIFF against NOW()) so every screen agrees no matter
 * what the browser's clock or time zone says.
 */
final class JobTimer
{
    public const SERVICE_LABELS = [
        'cleaning' => 'cleaning service',
        'medical_courier' => 'medical delivery',
        'nemt' => 'patient transport',
    ];

    public static function config(): array
    {
        static $config = null;
        if ($config === null) {
            $config = require __DIR__ . '/../config/app.php';
        }
        return $config;
    }

    public static function defaultEta(string $serviceSlug): int
    {
        return (int) (self::config()['job_default_eta'][$serviceSlug] ?? 60);
    }

    /** @return int[] */
    public static function etaOptions(): array
    {
        return array_map('intval', self::config()['job_eta_options'] ?? [30, 60, 120]);
    }

    public static function formatMinutes(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return $h . ' h' . ($m ? ' ' . $m . ' min' : '');
    }

    /**
     * The operator taps "Start job": the clock starts, the job moves to
     * in progress, the chat opens and the client gets their chat link.
     */
    public static function start(int $bookingId, int $operatorId, int $etaMinutes): void
    {
        $booking = Booking::find($bookingId);

        if (!$booking || (int) ($booking['assigned_operator_id'] ?? 0) !== $operatorId) {
            throw new InvalidArgumentException('That job is not assigned to you.');
        }
        if ($booking['status'] !== 'assigned') {
            throw new InvalidArgumentException('This job cannot be started right now.');
        }

        $etaMinutes = max(5, min($etaMinutes, 720));

        $stmt = Database::pdo()->prepare(
            'UPDATE bookings
             SET started_at = NOW(), eta_minutes = :m, due_at = DATE_ADD(NOW(), INTERVAL :m2 MINUTE)
             WHERE id = :id'
        );
        $stmt->execute(['m' => $etaMinutes, 'm2' => $etaMinutes, 'id' => $bookingId]);

        Booking::updateStatus($bookingId, 'in_progress', $operatorId);

        $token = BookingChat::ensureToken($bookingId);
        $label = self::SERVICE_LABELS[$booking['service_slug']] ?? 'service';

        BookingChat::post(
            $bookingId,
            'system',
            null,
            'text',
            "Your MAHE'S SERVICES team member has started your {$label}. Estimated time: " . self::formatMinutes($etaMinutes)
            . '. You can message them here at any time.'
            . (in_array($booking['service_slug'], ['medical_courier', 'nemt'], true) ? ' Your vehicle\'s live location will show on the map at the top of this page.' : '')
        );

        $email = (string) ($booking['customer_email'] ?? '');
        if ($email !== '') {
            try {
                mahe_notify_customer(
                    $email,
                    "MAHE'S SERVICES — your {$label} has started ({$booking['reference']})",
                    "Your {$label} ({$booking['reference']}) has started.\n\n"
                    . 'Estimated time: ' . self::formatMinutes($etaMinutes) . ".\n\n"
                    . (in_array($booking['service_slug'], ['medical_courier', 'nemt'], true) ? "Follow your vehicle live on a map, and chat with your team member, here:\n" : "You can chat with your team member, and see updates, here:\n") . BookingChat::chatUrl($token) . "\n\n"
                    . 'This private link is for you only and stops working once the job is complete.'
                );
            } catch (Throwable $e) {
                error_log('[MAHE chat email] ' . $e->getMessage());
            }
        }
    }

    /** Admin starts the clock on a job that was moved to "in progress" by hand (no operator start). */
    public static function startManual(int $bookingId, int $minutes): void
    {
        $minutes = max(5, min($minutes, 720));

        $stmt = Database::pdo()->prepare(
            "UPDATE bookings
             SET started_at = COALESCE(started_at, NOW()), eta_minutes = :m, due_at = DATE_ADD(NOW(), INTERVAL :m2 MINUTE)
             WHERE id = :id AND status = 'in_progress'"
        );
        $stmt->execute(['m' => $minutes, 'm2' => $minutes, 'id' => $bookingId]);

        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Only a job that is in progress can have a timer.');
        }
    }

    /** Admin gives the operator more time. If the job is already overdue, the extra time counts from now. */
    public static function extend(int $bookingId, int $minutes): void
    {
        $minutes = max(5, min($minutes, 240));

        $stmt = Database::pdo()->prepare(
            "UPDATE bookings
             SET due_at = DATE_ADD(GREATEST(due_at, NOW()), INTERVAL :m MINUTE),
                 eta_minutes = COALESCE(eta_minutes, 0) + :m2
             WHERE id = :id AND status = 'in_progress' AND due_at IS NOT NULL"
        );
        $stmt->execute(['m' => $minutes, 'm2' => $minutes, 'id' => $bookingId]);

        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Only a job that is in progress can be extended.');
        }
    }

    /**
     * Hand the job to another operator. The timer resets (the new operator
     * starts it themselves), the old operator loses access, and the client
     * gets a reassuring message in the chat.
     */
    public static function reassign(int $bookingId, int $newOperatorId, ?int $vehicleId, int $adminId, string $clientMessage): void
    {
        $booking = Booking::find($bookingId);

        if (!$booking || !in_array($booking['status'], ['assigned', 'in_progress'], true)) {
            throw new InvalidArgumentException('Only an assigned or in-progress job can be reassigned.');
        }
        if ((int) ($booking['assigned_operator_id'] ?? 0) === $newOperatorId) {
            throw new InvalidArgumentException('Choose a different operator.');
        }

        $operators = User::listActiveByRole(User::ROLE_OPERATOR);
        if (!array_filter($operators, static fn($o) => (int) $o['id'] === $newOperatorId)) {
            throw new InvalidArgumentException('That operator is not available.');
        }

        // Keep the current vehicle unless the admin picked another one.
        if ($vehicleId === null && $booking['assigned_vehicle_id']) {
            $vehicleId = (int) $booking['assigned_vehicle_id'];
        }
        if ($vehicleId === null && $booking['service_slug'] !== 'cleaning') {
            throw new InvalidArgumentException('Choose a vehicle for the new operator.');
        }

        Booking::assignOperatorAndVehicle($bookingId, $newOperatorId, $vehicleId);

        if ($booking['status'] === 'in_progress') {
            Booking::updateStatus($bookingId, 'assigned', $adminId);
        }

        $clientMessage = trim($clientMessage);
        if ($clientMessage !== '') {
            BookingChat::ensureToken($bookingId);
            BookingChat::post($bookingId, 'admin', $adminId, 'text', $clientMessage);
        }
    }

    /** Jobs running right now, most urgent (least time left) first — for the admin Live Jobs board. */
    public static function liveJobs(): array
    {
        return Database::pdo()->query(
            "SELECT b.id, b.reference, b.service_slug, b.area, b.address, b.started_at, b.eta_minutes, b.due_at,
                    TIMESTAMPDIFF(SECOND, NOW(), b.due_at) AS seconds_left,
                    b.chat_token,
                    c.name AS customer_name, c.phone AS customer_phone,
                    u.id AS operator_id, u.name AS operator_name, u.phone AS operator_phone,
                    v.identifier AS vehicle_identifier,
                    (SELECT COUNT(*) FROM booking_messages m WHERE m.booking_id = b.id) AS message_count
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             LEFT JOIN users u ON u.id = b.assigned_operator_id
             LEFT JOIN vehicles v ON v.id = b.assigned_vehicle_id
             WHERE b.status = 'in_progress'
             ORDER BY (b.due_at IS NULL), TIMESTAMPDIFF(SECOND, NOW(), b.due_at) ASC"
        )->fetchAll();
    }

    /** Number of in-progress jobs past their deadline. Never throws: a missing column must not break every admin page. */
    public static function overdueCount(): int
    {
        try {
            return (int) Database::pdo()->query(
                "SELECT COUNT(*) FROM bookings WHERE status = 'in_progress' AND due_at IS NOT NULL AND due_at < NOW()"
            )->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
