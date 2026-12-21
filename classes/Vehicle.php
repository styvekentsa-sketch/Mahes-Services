<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Vehicle
{
    public static function create(string $identifier, ?string $plate, ?string $type, ?string $traccarDeviceId): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO vehicles (identifier, license_plate, vehicle_type, traccar_device_id)
             VALUES (:id, :plate, :type, :device)'
        );
        $stmt->execute([
            'id' => $identifier,
            'plate' => $plate,
            'type' => $type,
            'device' => $traccarDeviceId,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function listAll(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM vehicles ORDER BY identifier');
        return $stmt->fetchAll();
    }

    public static function listActive(): array
    {
        $stmt = Database::pdo()->query("SELECT * FROM vehicles WHERE status = 'active' ORDER BY identifier");
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM vehicles WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $vehicle = $stmt->fetch();
        return $vehicle ?: null;
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'maintenance', 'inactive'], true)) {
            throw new InvalidArgumentException('Invalid vehicle status.');
        }

        $stmt = Database::pdo()->prepare('UPDATE vehicles SET status = :status WHERE id = :id');
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    /** Edit identifier/plate/type/Traccar device id — not status, which has its own dedicated action. */
    public static function update(int $id, string $identifier, ?string $plate, ?string $type, ?string $traccarDeviceId): bool
    {
        if ($identifier === '') {
            throw new InvalidArgumentException('Vehicle identifier is required.');
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE vehicles SET identifier = :identifier, license_plate = :plate, vehicle_type = :type, traccar_device_id = :device WHERE id = :id'
        );
        return $stmt->execute([
            'identifier' => $identifier,
            'plate' => $plate ?: null,
            'type' => $type ?: null,
            'device' => $traccarDeviceId ?: null,
            'id' => $id,
        ]);
    }

    /** The booking this vehicle is currently tied to (assigned/in_progress), if any — for the vehicle details page. */
    public static function currentAssignment(int $vehicleId): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT b.id, b.reference, b.status, c.name AS customer_name, u.name AS operator_name
             FROM bookings b
             JOIN customers c ON c.id = b.customer_id
             LEFT JOIN users u ON u.id = b.assigned_operator_id
             WHERE b.assigned_vehicle_id = :id AND b.status IN ('assigned', 'in_progress')
             ORDER BY b.created_at DESC LIMIT 1"
        );
        $stmt->execute(['id' => $vehicleId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** This vehicle's full assignment history, newest first. */
    public static function assignmentHistory(int $vehicleId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT a.assigned_at, a.unassigned_at, u.name AS operator_name,
                    b.reference AS booking_reference, b.status AS booking_status
             FROM operator_vehicle_assignments a
             JOIN users u ON u.id = a.operator_id
             JOIN bookings b ON b.id = a.booking_id
             WHERE a.vehicle_id = :id ORDER BY a.assigned_at DESC'
        );
        $stmt->execute(['id' => $vehicleId]);
        return $stmt->fetchAll();
    }
}
