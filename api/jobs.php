<?php

declare(strict_types=1);

/** Public JSON list of open job postings, read by careers.html. */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../classes/CareerJob.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $jobs = [];
    foreach (CareerJob::listPublic() as $j) {
        $jobs[] = [
            'id' => (int) $j['id'],
            'title' => $j['title'],
            'category' => $j['category'],
            'category_label' => CareerJob::CATEGORIES[$j['category']] ?? 'Other',
            'location' => $j['location'],
            'type_label' => CareerJob::TYPES[$j['job_type']] ?? '',
            'pay' => $j['pay'],
            'summary' => $j['summary'],
            'description' => $j['description'],
            'requirements' => $j['requirements'],
            'closes_on' => $j['closes_on'],
        ];
    }
    echo json_encode(['ok' => true, 'jobs' => $jobs]);
} catch (Throwable $e) {
    error_log('[MAHE jobs.php] ' . $e->getMessage());
    echo json_encode(['ok' => false, 'jobs' => []]);
}
