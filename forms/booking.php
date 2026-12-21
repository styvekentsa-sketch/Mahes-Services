<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

// Where the website lives, so redirects also work when it is installed in a
// sub-folder (e.g. http://localhost/MAHES_SERVICES/) and not only at the domain root.
$appBase = rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/forms/x.php')))), '/');
if ($appBase === '.') {
    $appBase = '';
}
require_once __DIR__ . '/../classes/Customer.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/FileUpload.php';
require_once __DIR__ . '/../classes/Service.php';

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

$services = mahe_services(); // includes/services.php — still the source of truth for valid slugs
$service = mahe_key(mahe_post_string('service', 40));
$name = mahe_post_string('name', 150);
$email = mahe_post_string('email', 190);
$phone = mahe_post_string('phone', 40);
$preferredDate = mahe_post_string('preferred_date', 20);
$cleaningType = mahe_key(mahe_post_string('cleaning_type', 40));
$area = mahe_post_string('area', 60);
$address = mahe_post_string('address', 255);
$details = mahe_post_text('details', 3000);

if (!isset($services[$service])) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please select a valid service.']);
    exit;
}

if (!Service::isActive($service)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => "We're not currently accepting new bookings for this service. Please contact us directly or choose another service."]);
    exit;
}

if ($name === '' || $email === '' || $phone === '' || $details === '' || !mahe_valid_email($email)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please complete all required fields with a valid email.']);
    exit;
}

// cleaning_type only means anything for the cleaning service — drop it
// for anything else so a tampered request can't smuggle it in elsewhere.
if ($service !== 'cleaning') {
    $cleaningType = '';
}

// Optional multi-file attachments (site photos, RFPs, reference documents).
// Validated and saved to /data/uploads/bookings/ by FileUpload — throws
// on a genuinely bad file, so an invalid attachment fails the whole
// submission loudly instead of silently vanishing.
try {
    $attachments = FileUpload::storeMany($_FILES['attachment'] ?? [], 'bookings');
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    exit;
}
$attachmentNames = array_map(static fn(array $a) => $a['original_name'], $attachments);

try {
    $customerId = Customer::upsert($name, $email, $phone);

    $booking = Booking::create([
        'customer_id' => $customerId,
        'service_slug' => $service,
        'cleaning_type_slug' => $cleaningType !== '' ? $cleaningType : null,
        'preferred_date' => $preferredDate !== '' ? $preferredDate : null,
        'area' => $area !== '' ? $area : null,
        'address' => $address !== '' ? $address : null,
        'details' => $details . (empty($attachmentNames) ? '' : "\n\n[Attachments: " . implode(', ', $attachmentNames) . ']'),
        'source_url' => mahe_source_url(),
        'ip' => mahe_client_ip(),
    ]);

    if (!empty($attachments)) {
        Booking::addAttachments((int) $booking['id'], $attachments);
    }

    mahe_notify_team([
        'type' => 'booking',
        'reference' => $booking['reference'],
        'service' => $services[$service]['name'],
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'details' => $details,
    ]);

    mahe_notify_customer(
        $email,
        "MAHE'S SERVICES — Booking Received ({$booking['reference']})",
        "Hi {$name},\n\n"
        . "We've received your request for {$services[$service]['name']} — reference {$booking['reference']}.\n\n"
        . "A team member will review your request and follow up by phone or email to confirm scope and scheduling. "
        . "This is a confirmation of receipt, not a confirmed appointment yet.\n\n"
        . "MAHE'S SERVICES"
    );

    echo json_encode([
        'ok' => true,
        'redirect' => $appBase . '/booking-success.html?ref=' . urlencode($booking['reference']) . '&service=' . urlencode($service),
        'reference' => $booking['reference'],
    ]);
} catch (Throwable $e) {
    error_log('[MAHE booking.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please try again or contact us directly.']);
}
