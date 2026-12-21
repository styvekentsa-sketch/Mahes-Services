<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../classes/Review.php';

header('Content-Type: application/json');

try {
    $approved = Review::listApproved();
    $stats = Review::aggregateStats();

    // Only expose fields the public page needs — never leak IP/email/
    // internal status columns from the reviews table.
    $public = array_map(static function (array $r): array {
        return [
            'name' => $r['name'],
            'service' => $r['service_slug'] ?? '',
            'rating' => (int) $r['rating'],
            'review' => $r['review_text'],
            'created_at' => $r['created_at'],
        ];
    }, $approved);

    echo json_encode(['ok' => true, 'reviews' => $public, 'stats' => $stats]);
} catch (Throwable $e) {
    error_log('[MAHE api/reviews.php] ' . $e->getMessage());
    // A broken reviews feed shouldn't break the page that embeds it —
    // return an empty, well-formed response rather than a 500 the
    // frontend's fetch().catch() would otherwise have to guess about.
    echo json_encode(['ok' => true, 'reviews' => [], 'stats' => ['average' => 0, 'total' => 0]]);
}
