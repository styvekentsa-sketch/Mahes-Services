<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Booking
{
    public const STATUSES = ['pending', 'confirmed', 'assigned', 'in_progress', 'completed', 'cancelled'];

    /** Generate a unique human-facing reference like MAH-2026-0001. Retries on the rare collision. */
    public static function generateReference(): string
    {
        $pdo = Database::pdo();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = 'MAH-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $pdo->prepare('SELECT 1 FROM bookings WHERE reference = :ref LIMIT 1');
            $stmt->execute(['ref' => $reference]);

            if (!$stmt->fetchColumn()) {
                return $reference;
            }
        }

        throw new RuntimeException('Could not generate a unique booking reference.');
    }

    /**
     * @param array{customer_id:int, service_slug:string, cleaning_type_slug:?string,
     *   preferred_date:?string, area:?string, address:?string, details:string,
     *   source_url:?string, ip:?string} $data
     */
    public static function create(array $data): array
    {
        $pdo = Database::pdo();
        $reference = self::generateReference();

        $stmt = $pdo->prepare(
            'INSERT INTO bookings
             (reference, customer_id, service_slug, cleaning_type_slug, preferred_date, area, address, details, source_url, ip)
             VALUES (:reference, :customer_id, :service_slug, :cleaning_type_slug, :preferred_date, :area, :address, :details, :source_url, :ip)'
        );
        $stmt->execute([
            'reference' => $reference,
            'customer_id' => $data['customer_id'],
            'service_slug' => $data['service_slug'],
            'cleaning_type_slug' => $data['cleaning_type_slug'] ?: null,
            'preferred_date' => $data['preferred_date'] ?: null,
            'area' => $data['area'] ?: null,
            'address' => $data['address'] ?: null,
            'details' => $data['details'],
            'source_url' => $data['source_url'] ?: null,
            'ip' => $data['ip'] ?: null,
        ]);

        $id = (int) $pdo->lastInsertId();

        // Log the initial status too, so the history table always has a
        // complete record from booking creation onward.
        self::logStatus($id, null, 'pending', null);

        return ['id' => $id, 'reference' => $reference];
    }

    /**
     * @param array<int, array{stored_path: string, original_name: string, size: int}> $attachments
     */
    public static function addAttachments(int $bookingId, array $attachments): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO booking_attachments (booking_id, original_name, stored_path, size_bytes)
             VALUES (:booking_id, :original_name, :stored_path, :size_bytes)'
        );

        foreach ($attachments as $file) {
            $stmt->execute([
                'booking_id' => $bookingId,
                'original_name' => $file['original_name'],
                'stored_path' => $file['stored_path'],
                'size_bytes' => $file['size'],
            ]);
        }
    }

    public static function getAttachments(int $bookingId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, original_name, stored_path, size_bytes, created_at
             FROM booking_attachments WHERE booking_id = :id ORDER BY id'
        );
        $stmt->execute(['id' => $bookingId]);

        return $stmt->fetchAll();
    }

    /** Single booking with customer + assigned operator/vehicle names, for the admin details page. */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT b.*, c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
                    op.name AS operator_name, v.identifier AS vehicle_identifier,
                    TIMESTAMPDIFF(SECOND, NOW(), b.due_at) AS seconds_left
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             LEFT JOIN users op ON op.id = b.assigned_operator_id
             LEFT JOIN vehicles v ON v.id = b.assigned_vehicle_id
             WHERE b.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $booking = $stmt->fetch();
        return $booking ?: null;
    }

    /** Chronological status timeline (oldest first) — booking_status_history has held this from booking #1 onward. */
    public static function getStatusHistory(int $bookingId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT h.old_status, h.new_status, h.created_at, u.name AS changed_by_name
             FROM booking_status_history h
             LEFT JOIN users u ON u.id = h.changed_by_user_id
             WHERE h.booking_id = :id ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute(['id' => $bookingId]);
        return $stmt->fetchAll();
    }

    /** Operator/vehicle assignment history (newest first) for this booking. */
    public static function getAssignmentHistory(int $bookingId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT a.assigned_at, a.unassigned_at, u.name AS operator_name, v.identifier AS vehicle_identifier
             FROM operator_vehicle_assignments a
             JOIN users u ON u.id = a.operator_id
             JOIN vehicles v ON v.id = a.vehicle_id
             WHERE a.booking_id = :id ORDER BY a.assigned_at DESC'
        );
        $stmt->execute(['id' => $bookingId]);
        return $stmt->fetchAll();
    }

    /**
     * Filtered, sorted, paginated booking list for the admin search screen.
     *
     * @param array{q?:string, status?:string, service?:string, operator_id?:int,
     *   vehicle_id?:int, date_from?:string, date_to?:string, sort?:string} $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function search(array $filters, int $page, int $perPage): array
    {
        $pdo = Database::pdo();
        $where = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            // One placeholder per use: with native prepares (EMULATE_PREPARES off),
            // MySQL rejects a named parameter repeated in the same query (HY093).
            $where[] = '(b.reference LIKE :q_ref OR c.name LIKE :q_name OR c.email LIKE :q_email OR c.phone LIKE :q_phone)';
            $like = '%' . $q . '%';
            $params['q_ref'] = $like;
            $params['q_name'] = $like;
            $params['q_email'] = $like;
            $params['q_phone'] = $like;
        }
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where[] = 'b.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['service']) && in_array($filters['service'], ['cleaning', 'medical_courier', 'nemt'], true)) {
            $where[] = 'b.service_slug = :service';
            $params['service'] = $filters['service'];
        }
        if (!empty($filters['operator_id'])) {
            $where[] = 'b.assigned_operator_id = :operator_id';
            $params['operator_id'] = (int) $filters['operator_id'];
        }
        if (!empty($filters['vehicle_id'])) {
            $where[] = 'b.assigned_vehicle_id = :vehicle_id';
            $params['vehicle_id'] = (int) $filters['vehicle_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'b.preferred_date >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'b.preferred_date <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $sortOptions = [
            'newest' => 'b.created_at DESC',
            'oldest' => 'b.created_at ASC',
            'status' => 'b.status ASC, b.created_at DESC',
            'scheduled' => 'b.preferred_date ASC',
        ];
        $orderBy = $sortOptions[$filters['sort'] ?? 'newest'] ?? $sortOptions['newest'];

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings b JOIN customers c ON c.id = b.customer_id {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min($perPage, 100));
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            "SELECT b.*, c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone,
                    op.name AS operator_name, v.identifier AS vehicle_identifier
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             LEFT JOIN users op ON op.id = b.assigned_operator_id
             LEFT JOIN vehicles v ON v.id = b.assigned_vehicle_id
             {$whereSql}
             ORDER BY {$orderBy}
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public static function findByReference(string $reference): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT b.*, c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone
             FROM bookings b JOIN customers c ON c.id = b.customer_id
             WHERE b.reference = :ref LIMIT 1'
        );
        $stmt->execute(['ref' => $reference]);
        $booking = $stmt->fetch();
        return $booking ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function listAll(?string $statusFilter = null, int $limit = 100): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT b.*, c.name AS customer_name, c.email AS customer_email
                FROM bookings b JOIN customers c ON c.id = b.customer_id';
        $params = [];

        if ($statusFilter !== null) {
            $sql .= ' WHERE b.status = :status';
            $params['status'] = $statusFilter;
        }

        $sql .= ' ORDER BY b.created_at DESC LIMIT ' . (int) $limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function counts(): array
    {
        $stmt = Database::pdo()->query(
            'SELECT status, COUNT(*) AS total FROM bookings GROUP BY status'
        );
        $rows = $stmt->fetchAll();
        $counts = array_fill_keys(self::STATUSES, 0);

        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * Update status, log the transition, and — for medical_courier/nemt
     * bookings — optionally record the operator/vehicle assignment.
     * Validates the new status is one of the known values and that the
     * booking exists; throws otherwise so a bad admin request fails
     * loudly instead of silently no-op'ing.
     */
    public static function updateStatus(int $bookingId, string $newStatus, ?int $changedByUserId): void
    {
        if (!in_array($newStatus, self::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid booking status.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT status FROM bookings WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $bookingId]);
            $current = $stmt->fetchColumn();

            if ($current === false) {
                throw new InvalidArgumentException('Booking not found.');
            }

            $update = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :id');
            $update->execute(['status' => $newStatus, 'id' => $bookingId]);

            self::logStatus($bookingId, (string) $current, $newStatus, $changedByUserId);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Assign (or re-assign) an operator and, where relevant, a vehicle.
     * Cleaning jobs have no vehicle, so $vehicleId may be null. Any running
     * job timer is reset, because a new operator has to start the job
     * themselves.
     */
    public static function assignOperatorAndVehicle(int $bookingId, int $operatorId, ?int $vehicleId): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $update = $pdo->prepare(
                'UPDATE bookings
                 SET assigned_operator_id = :op, assigned_vehicle_id = :veh,
                     started_at = NULL, eta_minutes = NULL, due_at = NULL
                 WHERE id = :id'
            );
            $update->execute(['op' => $operatorId, 'veh' => $vehicleId, 'id' => $bookingId]);

            if ($vehicleId !== null) {
                $insert = $pdo->prepare(
                    'INSERT INTO operator_vehicle_assignments (operator_id, vehicle_id, booking_id) VALUES (:op, :veh, :booking)'
                );
                $insert->execute(['op' => $operatorId, 'veh' => $vehicleId, 'booking' => $bookingId]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function logStatus(int $bookingId, ?string $oldStatus, string $newStatus, ?int $changedByUserId): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by_user_id)
             VALUES (:booking, :old, :new, :user)'
        );
        $stmt->execute([
            'booking' => $bookingId,
            'old' => $oldStatus,
            'new' => $newStatus,
            'user' => $changedByUserId,
        ]);
    }

    /**
     * Operator's currently assigned, not-yet-completed bookings, INCLUDING
     * the customer's name and phone. ADMIN PAGES ONLY (e.g. the operator
     * detail page an admin sees). The operator's own dashboard must use
     * listForOperatorMasked() instead.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForOperator(int $operatorId): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT b.*, c.name AS customer_name, c.phone AS customer_phone, v.identifier AS vehicle_identifier
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             LEFT JOIN vehicles v ON v.id = b.assigned_vehicle_id
             WHERE b.assigned_operator_id = :op AND b.status IN ('assigned', 'in_progress')
             ORDER BY b.preferred_date ASC, b.created_at ASC"
        );
        $stmt->execute(['op' => $operatorId]);
        return $stmt->fetchAll();
    }
    /**
     * What an OPERATOR is allowed to see about their jobs: everything needed
     * to do the work, and nothing that identifies or contacts the client.
     * The customers table is deliberately NOT joined, so the name, phone
     * and email never even reach the operator's page — hiding them in the
     * template alone would still leave them in the data.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForOperatorMasked(int $operatorId): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT b.id, b.reference, b.service_slug, b.cleaning_type_slug, b.preferred_date,
                    b.area, b.address, b.details, b.status, b.eta_minutes, b.due_at,
                    TIMESTAMPDIFF(SECOND, NOW(), b.due_at) AS seconds_left,
                    v.identifier AS vehicle_identifier
             FROM bookings b
             LEFT JOIN vehicles v ON v.id = b.assigned_vehicle_id
             WHERE b.assigned_operator_id = :op AND b.status IN ('assigned', 'in_progress')
             ORDER BY b.preferred_date ASC, b.created_at ASC"
        );
        $stmt->execute(['op' => $operatorId]);
        $rows = $stmt->fetchAll();

        // Clients sometimes type their own phone/email into the free-text
        // notes — strip those too before an operator sees them.
        foreach ($rows as &$row) {
            $row['details'] = self::redactContactInfo((string) ($row['details'] ?? ''));
        }
        unset($row);

        return $rows;
    }

    /** Replaces email addresses and phone-number-like strings with a neutral marker. */
    public static function redactContactInfo(string $text): string
    {
        $marker = '[contact hidden]';

        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $marker, $text) ?? $text;

        return preg_replace_callback(
            '/(?<![\w])\+?\d[\d\s().\-]{5,}\d(?![\w])/',
            static function (array $m) use ($marker): string {
                $digits = preg_replace('/\D/', '', $m[0]);
                $isDate = (bool) preg_match('/^\d{4}[-\/]\d{1,2}[-\/]\d{1,2}$/', trim($m[0]));
                return (strlen((string) $digits) >= 7 && !$isDate) ? $marker : $m[0];
            },
            $text
        ) ?? $text;
    }
}
