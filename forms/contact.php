<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../classes/ContactMessage.php';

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
$email = mahe_post_string('email', 190);
$phone = mahe_post_string('phone', 40);
$requestType = mahe_key(mahe_post_string('request_type', 40)) ?: 'general';
$message = mahe_post_text('message', 3000);

if ($name === '' || $email === '' || $message === '' || !mahe_valid_email($email)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please provide a valid name, email and message.']);
    exit;
}

$attachment = null;
if (!empty($_FILES['attachment']['name'])) {
    $attachment = mahe_clean((string) $_FILES['attachment']['name'], 255);
}

try {
    ContactMessage::create([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'request_type' => $requestType,
        'message' => $message . ($attachment ? "\n\n[Attachment: {$attachment}]" : ''),
        'source_url' => mahe_source_url(),
        'ip' => mahe_client_ip(),
    ]);

    mahe_notify_team([
        'type' => 'contact',
        'name' => $name,
        'email' => $email,
        'request_type' => $requestType,
        'message' => $message,
    ]);

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    error_log('[MAHE contact.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please try again or contact us directly.']);
}
