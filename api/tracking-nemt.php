<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../classes/NemtTrackingToken.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/Vehicle.php';
require_once __DIR__ . '/../classes/RateLimiter.php';
require_once __DIR__ . '/../classes/TraccarClient.php';

header('Content-Type: application/json');

$config = require __DIR__ . '/../config/app.php';
$ip = mahe_client_ip();

if (!RateLimiter::checkTrackingLookup($ip, 'nemt', $config['tracking_max_attempts'], $config['tracking_window_seconds'])) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many attempts. Please wait a minute and try again.']);
    exit;
}
RateLimiter::recordTrackingLookup($ip, 'nemt');

$token = (string) ($_GET['token'] ?? '');

try {
    $row = NemtTrackingToken::validate($token);

    // Same generic message whether the token is missing, malformed,
    // expired, or revoked — don't leak which reason applied (spec §7).
    if (!$row) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'This link has expired or is invalid.']);
        exit;
    }

    $response = [
        'ok' => true,
        'reference' => $row['reference'],
        'status' => $row['booking_status'],
        'position' => null,
    ];

    // Live position only while the trip is actually in progress — see
    // spec §7 on why this isn't a continuously-public live map.
    if ($row['booking_status'] === 'in_progress') {
        $booking = Booking::listAll(null, 1);
        $bookingRow = Booking::findByReference($row['reference']);

        if ($bookingRow && $bookingRow['assigned_vehicle_id']) {
            $vehicle = Vehicle::findById((int) $bookingRow['assigned_vehicle_id']);

            if ($vehicle && $vehicle['traccar_device_id']) {
                try {
                    $client = new TraccarClient();
                    $position = $client->getDevicePosition($vehicle['traccar_device_id']);
                    if ($position) {
                        $response['position'] = $position;
                    }
                } catch (TraccarUnavailableException $e) {
                    error_log('[MAHE tracking-nemt] ' . $e->getMessage());
                }
            }
        }
    }

    echo json_encode($response);
} catch (Throwable $e) {
    error_log('[MAHE api/tracking-nemt.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please try again shortly.']);
}
