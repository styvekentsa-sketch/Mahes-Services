<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../classes/Review.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

if (mahe_is_spam_submission()) {
    echo json_encode(['ok' => true]);
    exit;
}

$name = mahe_post_string('name', 150);
$service = mahe_post_string('service', 100);
$ratingRaw = $_POST['rating'] ?? '';
$reviewText = mahe_post_text('review', 2000);

// Server-side rating validation — a client-side <select> can be edited
// or bypassed entirely by a direct POST, so this is the only check that
// actually matters.
$rating = filter_var($ratingRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);

if ($name === '' || $reviewText === '' || $rating === false) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please provide your name, a rating from 1–5, and a review.']);
    exit;
}

try {
    Review::create([
        'name' => $name,
        'email' => null, // the current review form doesn't collect email — add a field if you want it
        'service_slug' => $service !== '' ? $service : null,
        'rating' => $rating,
        'review_text' => $reviewText,
        'ip' => mahe_client_ip(),
    ]);

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    error_log('[MAHE review.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please try again.']);
}
