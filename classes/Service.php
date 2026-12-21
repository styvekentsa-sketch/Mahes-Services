<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class Service
{
    public static function listAll(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM services ORDER BY id');
        return $stmt->fetchAll();
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM services WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** True if the service is missing from the table entirely (treated as available — see note below) OR explicitly active. */
    public static function isActive(string $slug): bool
    {
        $row = self::findBySlug($slug);
        return $row === null || (int) $row['active'] === 1;
    }

    public static function update(string $slug, string $name, string $summary, bool $active): bool
    {
        if ($name === '' || $summary === '') {
            throw new InvalidArgumentException('Name and summary are required.');
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE services SET name = :name, summary = :summary, active = :active WHERE slug = :slug'
        );
        return $stmt->execute(['name' => $name, 'summary' => $summary, 'active' => $active ? 1 : 0, 'slug' => $slug]);
    }
}
