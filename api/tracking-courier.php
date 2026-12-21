<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/Vehicle.php';
require_once __DIR__ . '/../classes/RateLimiter.php';
require_once __DIR__ . '/../classes/TraccarClient.php';

header('Content-Type: application/json');

$config = require __DIR__ . '/../config/app.php';
$ip = mahe_client_ip();

// Rate-limit regardless of whether the reference turns out to be valid
// — an attacker enumerating references shouldn't get more attempts just
// because none of their guesses were real yet (spec §7).
if (!RateLimiter::checkTrackingLookup($ip, 'courier', $config['tracking_max_attempts'], $config['tracking_window_seconds'])) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}
RateLimiter::recordTrackingLookup($ip, 'courier');

$reference = mahe_clean((string) ($_GET['reference'] ?? ''), 20);

if ($reference === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please enter a booking reference.']);
    exit;
}

try {
    $booking = Booking::findByReference($reference);

    // Only ever expose Medical Courier bookings on this endpoint — NEMT
    // has its own token-gated endpoint (api/tracking-nemt.php), and a
    // Cleaning booking has no vehicle to track at all.
    if (!$booking || $booking['service_slug'] !== 'medical_courier') {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'No delivery found for that reference.']);
        exit;
    }

    $response = [
        'ok' => true,
        'reference' => $booking['reference'],
        'service_name' => 'Medical Courier',
        'status' => $booking['status'],
        'position' => null,
    ];

    // Only fetch a live position while the delivery is actually moving
    // — no point calling Traccar for a pending/completed/cancelled
    // booking, and it keeps "no position" the honest default rather
    // than showing a stale last-known point after delivery.
    if (in_array($booking['status'], ['assigned', 'in_progress'], true) && $booking['assigned_vehicle_id']) {
        $vehicle = Vehicle::findById((int) $booking['assigned_vehicle_id']);

        if ($vehicle && $vehicle['traccar_device_id']) {
            try {
                $client = new TraccarClient();
                $position = $client->getDevicePosition($vehicle['traccar_device_id']);
                if ($position) {
                    $response['position'] = $position;
                }
            } catch (TraccarUnavailableException $e) {
                // Tracking server hiccup shouldn't break the status
                // lookup — just omit the position, log server-side.
                error_log('[MAHE tracking-courier] ' . $e->getMessage());
            }
        }
    }

    echo json_encode($response);
} catch (Throwable $e) {
    error_log('[MAHE api/tracking-courier.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please try again shortly.']);
}
