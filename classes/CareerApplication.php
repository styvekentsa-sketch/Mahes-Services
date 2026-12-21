<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class CareerApplication
{
    public static function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO career_applications (name, email, phone, division, job_id, position, message, resume_filename, resume_path, ip)
             VALUES (:name, :email, :phone, :division, :job_id, :position, :message, :resume, :resume_path, :ip)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'division' => $data['division'] ?: 'general',
            'job_id' => !empty($data['job_id']) ? (int) $data['job_id'] : null,
            'position' => $data['position'] ?: null,
            'message' => $data['message'],
            'resume' => $data['resume_filename'] ?: null,
            'resume_path' => $data['resume_path'] ?: null,
            'ip' => $data['ip'] ?: null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM career_applications WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string,int> counts per status, e.g. ['new'=>3,'reviewed'=>1] */
    public static function countsByStatus(): array
    {
        $out = ['new' => 0, 'reviewed' => 0, 'archived' => 0];
        foreach (Database::pdo()->query('SELECT status, COUNT(*) c FROM career_applications GROUP BY status')->fetchAll() as $r) {
            $out[$r['status']] = (int) $r['c'];
        }
        return $out;
    }

    public static function listAll(?string $statusFilter = null): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT * FROM career_applications';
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
        if (!in_array($status, ['new', 'reviewed', 'archived'], true)) {
            throw new InvalidArgumentException('Invalid application status.');
        }

        $stmt = Database::pdo()->prepare('UPDATE career_applications SET status = :status WHERE id = :id');
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }
}
