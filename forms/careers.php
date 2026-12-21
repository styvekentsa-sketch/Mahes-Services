<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

// Where the website lives, so redirects also work when it is installed in a
// sub-folder (e.g. http://localhost/MAHES_SERVICES/) and not only at the domain root.
$appBase = rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/forms/x.php')))), '/');
if ($appBase === '.') {
    $appBase = '';
}
require_once __DIR__ . '/../classes/CareerApplication.php';
require_once __DIR__ . '/../classes/CareerJob.php';
require_once __DIR__ . '/../classes/FileUpload.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

if (mahe_is_spam_submission()) {
    echo json_encode(['ok' => true, 'redirect' => $appBase . '/booking-success.html']);
    exit;
}

$name = mahe_post_string('name', 150);
$email = mahe_post_string('email', 190);
$phone = mahe_post_string('phone', 40);
$position = mahe_post_string('position', 150);
$division = mahe_key(mahe_post_string('division', 40)) ?: 'general';
$message = mahe_post_text('message', 3000);
$jobId = (int) ($_POST['job_id'] ?? 0);

// Applying to a published posting: take the title and category from the
// posting itself so the team always knows exactly which gig it was for.
if ($jobId > 0) {
    $job = null;
    try {
        $job = CareerJob::findPublic($jobId);
    } catch (Throwable $e) {
        error_log('[MAHE careers.php] ' . $e->getMessage());
    }
    if ($job === null) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Sorry, this position is no longer open. Please refresh the page to see current openings.']);
        exit;
    }
    $position = (string) $job['title'];
    $division = (string) $job['category'];
}

if ($name === '' || $email === '' || $message === '' || !mahe_valid_email($email)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please provide a valid name, email and a short message about your interest.']);
    exit;
}

try {
    $resumeUpload = FileUpload::store($_FILES['resume'] ?? [], 'careers');
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    exit;
}

try {
    CareerApplication::create([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'division' => $division,
        'job_id' => $jobId > 0 ? $jobId : null,
        'position' => $position,
        'message' => $message,
        'resume_filename' => $resumeUpload['original_name'] ?? null,
        'resume_path' => $resumeUpload['stored_path'] ?? null,
        'ip' => mahe_client_ip(),
    ]);

    mahe_notify_team([
        'type' => 'career_application',
        'name' => $name,
        'email' => $email,
        'division' => $division,
        'position' => $position !== '' ? $position : 'General application',
    ]);

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    error_log('[MAHE careers.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please try again.']);
}
