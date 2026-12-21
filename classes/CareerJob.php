<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Job postings the admin publishes on the public Careers page.
 */
final class CareerJob
{
    public const CATEGORIES = [
        'cleaning' => 'Cleaning',
        'medical_courier' => 'Medical Courier',
        'nemt' => 'NEMT Driver',
        'administration' => 'Administration / Dispatch',
        'other' => 'Other',
    ];

    public const TYPES = [
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'contract' => 'Contract',
        'casual' => 'Casual / On-call',
    ];

    private const PUBLIC_WHERE = 'is_published = 1 AND (closes_on IS NULL OR closes_on >= CURDATE())';

    /** Postings visitors can see (published, not past the closing date). */
    public static function listPublic(): array
    {
        $rows = Database::pdo()->query(
            'SELECT id, title, category, location, job_type, pay, summary, description, requirements, closes_on
             FROM career_jobs WHERE ' . self::PUBLIC_WHERE . ' ORDER BY created_at DESC, id DESC'
        )->fetchAll();
        return $rows ?: [];
    }

    public static function findPublic(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM career_jobs WHERE id = :id AND ' . self::PUBLIC_WHERE);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM career_jobs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Everything, for the admin list, with how many people applied. */
    public static function listAll(): array
    {
        return Database::pdo()->query(
            'SELECT j.*, (SELECT COUNT(*) FROM career_applications a WHERE a.job_id = j.id) AS applicants,
                    (j.is_published = 1 AND (j.closes_on IS NULL OR j.closes_on >= CURDATE())) AS is_live
             FROM career_jobs j ORDER BY j.created_at DESC, j.id DESC'
        )->fetchAll();
    }

    /** Validates and saves. Pass $id to update, null to create. Returns the id. */
    public static function save(?int $id, array $d): int
    {
        $title = trim((string) ($d['title'] ?? ''));
        $summary = trim((string) ($d['summary'] ?? ''));
        $description = trim((string) ($d['description'] ?? ''));
        $category = (string) ($d['category'] ?? 'other');
        $type = (string) ($d['job_type'] ?? 'full_time');
        $closes = trim((string) ($d['closes_on'] ?? ''));

        if ($title === '' || $summary === '' || $description === '') {
            throw new InvalidArgumentException('Title, short summary and description are required.');
        }
        if (!isset(self::CATEGORIES[$category])) {
            throw new InvalidArgumentException('Please choose a valid category.');
        }
        if (!isset(self::TYPES[$type])) {
            throw new InvalidArgumentException('Please choose a valid job type.');
        }
        if ($closes !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $closes);
            if (!$dt || $dt->format('Y-m-d') !== $closes) {
                throw new InvalidArgumentException('Closing date is not valid.');
            }
        }

        $params = [
            'title' => $title,
            'category' => $category,
            'location' => ($d['location'] ?? '') !== '' ? $d['location'] : null,
            'job_type' => $type,
            'pay' => ($d['pay'] ?? '') !== '' ? $d['pay'] : null,
            'summary' => $summary,
            'description' => $description,
            'requirements' => ($d['requirements'] ?? '') !== '' ? $d['requirements'] : null,
            'closes_on' => $closes !== '' ? $closes : null,
            'is_published' => !empty($d['is_published']) ? 1 : 0,
        ];

        $pdo = Database::pdo();
        if ($id === null) {
            $pdo->prepare(
                'INSERT INTO career_jobs (title, category, location, job_type, pay, summary, description, requirements, closes_on, is_published)
                 VALUES (:title, :category, :location, :job_type, :pay, :summary, :description, :requirements, :closes_on, :is_published)'
            )->execute($params);
            return (int) $pdo->lastInsertId();
        }

        $params['id'] = $id;
        $pdo->prepare(
            'UPDATE career_jobs SET title=:title, category=:category, location=:location, job_type=:job_type, pay=:pay,
                    summary=:summary, description=:description, requirements=:requirements, closes_on=:closes_on,
                    is_published=:is_published WHERE id=:id'
        )->execute($params);
        return $id;
    }

    public static function setPublished(int $id, bool $published): void
    {
        Database::pdo()->prepare('UPDATE career_jobs SET is_published = :p WHERE id = :id')
            ->execute(['p' => $published ? 1 : 0, 'id' => $id]);
    }

    /** Applications already received keep their saved position text. */
    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM career_jobs WHERE id = :id')->execute(['id' => $id]);
    }
}
