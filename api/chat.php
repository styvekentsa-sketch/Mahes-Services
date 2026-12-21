<?php

declare(strict_types=1);

/**
 * JSON endpoint behind every chat window.
 *
 *   Client   : ?t=<private chat token>             (no login)
 *   Operator : ?booking_id=<id>   — signed in, and only for jobs assigned to them
 *   Admin    : ?booking_id=<id>   — signed in (admin / super admin), any job
 *
 *   GET  action=poll&after=<last message id>
 *   POST action=send&kind=text|location&body=...
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/BookingChat.php';
require_once __DIR__ . '/../classes/Vehicle.php';
require_once __DIR__ . '/../classes/TraccarClient.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function chat_out(array $payload, int $status = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function chat_first_name(?string $name, string $fallback): string
{
    $name = trim((string) $name);
    return $name === '' ? $fallback : (string) explode(' ', $name)[0];
}

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = $method === 'POST' ? $_POST : $_GET;
$action = (string) ($input['action'] ?? 'poll');

// ----- Who is asking, and which conversation? -----
$viewer = '';
$viewerId = null;
$booking = null;

$token = (string) ($input['t'] ?? '');

if ($token !== '') {
    $booking = BookingChat::findByToken($token);
    $viewer = 'client';
    if (!$booking) {
        chat_out(['ok' => false, 'error' => 'This chat link is not valid.'], 404);
    }
} else {
    $user = mahe_current_user();
    if ($user === null) {
        chat_out(['ok' => false, 'error' => 'Please sign in again.'], 401);
    }

    $booking = Booking::find((int) ($input['booking_id'] ?? 0));
    if (!$booking) {
        chat_out(['ok' => false, 'error' => 'Job not found.'], 404);
    }

    $role = (string) $user['role'];
    $viewerId = (int) $user['id'];

    if (in_array($role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
        $viewer = 'admin';
    } elseif ($role === User::ROLE_OPERATOR && (int) ($booking['assigned_operator_id'] ?? 0) === $viewerId) {
        $viewer = 'operator';
    } else {
        chat_out(['ok' => false, 'error' => 'This job is not assigned to you.'], 403);
    }

    if ($viewer === 'operator' && empty($booking['chat_token'])) {
        chat_out(['ok' => false, 'error' => 'Chat opens when you start the job.'], 409);
    }

    if ($viewer === 'admin') {
        BookingChat::ensureToken((int) $booking['id']);
    }
}

$bookingId = (int) $booking['id'];
$isOpen = BookingChat::isOpen($booking);

// ----- Vehicle position (client's live map) -----
// Only the client of a courier / patient-transport job that is under way, and
// only the vehicle's own position — nothing about the operator or other jobs.
if ($action === 'position') {
    if ($viewer !== 'client') {
        chat_out(['ok' => false, 'error' => 'Not available.'], 403);
    }
    $out = ['ok' => true, 'available' => false, 'position' => null];

    if (in_array($booking['service_slug'], ['medical_courier', 'nemt'], true)
        && $booking['status'] === 'in_progress'
        && !empty($booking['assigned_vehicle_id'])) {
        try {
            $vehicle = Vehicle::findById((int) $booking['assigned_vehicle_id']);
            $deviceId = $vehicle ? trim((string) ($vehicle['traccar_device_id'] ?? '')) : '';

            if ($deviceId !== '') {
                // Share one Traccar lookup between viewers for a few seconds.
                $cache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mahe_pos_' . md5($deviceId) . '.json';
                $pos = null;
                if (is_file($cache) && (time() - (int) filemtime($cache)) < 6) {
                    $pos = json_decode((string) file_get_contents($cache), true);
                }
                if (!is_array($pos)) {
                    $pos = (new TraccarClient())->getDevicePosition($deviceId);
                    if ($pos) {
                        @file_put_contents($cache, json_encode($pos));
                    }
                }
                if (is_array($pos)) {
                    $out['available'] = true;
                    $out['position'] = $pos;
                }
            }
        } catch (Throwable $e) {
            error_log('[MAHE chat position] ' . $e->getMessage());
        }
    }
    chat_out($out);
}

// ----- Send -----
if ($action === 'send') {
    if ($method !== 'POST') {
        chat_out(['ok' => false, 'error' => 'Invalid request.'], 405);
    }
    if ($viewer !== 'client') {
        mahe_require_csrf();
    }
    if (!$isOpen) {
        chat_out(['ok' => false, 'error' => 'This chat is closed.'], 409);
    }

    $kind = ($viewer !== 'client' && (string) ($input['kind'] ?? '') === 'location') ? 'location' : 'text';

    try {
        BookingChat::post($bookingId, $viewer, $viewerId, $kind, (string) ($input['body'] ?? ''));
    } catch (InvalidArgumentException $e) {
        chat_out(['ok' => false, 'error' => $e->getMessage()], 422);
    } catch (RuntimeException $e) {
        chat_out(['ok' => false, 'error' => $e->getMessage()], 429);
    }
}

// ----- Poll (also the reply to a successful send) -----
$after = max(0, (int) ($input['after'] ?? 0));
$rows = BookingChat::since($bookingId, $after);

$messages = [];
foreach ($rows as $m) {
    $type = (string) $m['sender_type'];
    $body = (string) $m['body'];
    $mine = false;

    switch ($viewer) {
        case 'client':
            $mine = $type === 'client';
            $who = match ($type) {
                'client' => 'You',
                'operator' => chat_first_name($m['sender_name'], 'Your team member'),
                default => "MAHE'S SERVICES",
            };
            break;

        case 'operator':
            $mine = $type === 'operator' && (int) $m['sender_user_id'] === $viewerId;
            $who = match ($type) {
                'client' => 'Client',
                'operator' => $mine ? 'You' : chat_first_name($m['sender_name'], 'Operator'),
                default => 'Dispatch',
            };
            // Same rule as the rest of the operator view: no client phone/email.
            if ($type === 'client' && $m['kind'] === 'text') {
                $body = Booking::redactContactInfo($body);
            }
            break;

        default: // admin
            $mine = $type === 'admin' && (int) $m['sender_user_id'] === $viewerId;
            $who = match ($type) {
                'client' => 'Client',
                'operator' => (string) ($m['sender_name'] ?: 'Operator'),
                'admin' => $mine ? 'You' : (string) ($m['sender_name'] ?: 'Dispatch'),
                default => 'System',
            };
    }

    $messages[] = [
        'id' => (int) $m['id'],
        'who' => $who,
        'mine' => $mine,
        'system' => $type === 'system',
        'kind' => (string) $m['kind'],
        'body' => $body,
        'time' => date('g:i A', strtotime((string) $m['created_at'])),
    ];
}

chat_out([
    'ok' => true,
    'open' => $isOpen,
    'status' => (string) $booking['status'],
    'messages' => $messages,
]);
