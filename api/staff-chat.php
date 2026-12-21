<?php

declare(strict_types=1);

/**
 * JSON endpoint for the private admin <-> operator chat.
 *
 *   GET  action=summary                      unread total + one row per person
 *   GET  action=poll&with=<user id>&after=<last message id>&read=1
 *   POST action=send&with=<user id>&body=...&csrf_token=...
 *
 * Signed-in staff only. An admin can only talk to operators and an operator
 * only to admins; each thread is visible to its two people and nobody else.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/StaffChat.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function sc_out(array $payload, int $status = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$user = mahe_current_user();
if ($user === null || !in_array((string) $user['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN, User::ROLE_OPERATOR], true)) {
    sc_out(['ok' => false, 'error' => 'Please sign in again.'], 401);
}
if (!StaffChat::available()) {
    sc_out(['ok' => false, 'error' => 'Team chat is not set up yet (run the staff chat SQL).'], 503);
}

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = $method === 'POST' ? $_POST : $_GET;
$action = (string) ($input['action'] ?? 'poll');

if ($action === 'summary') {
    $people = [];
    foreach (StaffChat::partners($user) as $p) {
        $people[] = [
            'id' => (int) $p['id'],
            'unread' => (int) $p['unread'],
            'last' => $p['last_body'] === '' ? '' : (($p['last_mine'] ? 'You: ' : '') . mb_strimwidth($p['last_body'], 0, 60, '…')),
        ];
    }
    sc_out(['ok' => true, 'total' => StaffChat::unreadTotal($user), 'people' => $people]);
}

$partner = StaffChat::partnerFor($user, (int) ($input['with'] ?? 0));
if (!$partner) {
    sc_out(['ok' => false, 'error' => 'You cannot message this person.'], 403);
}

if ($action === 'send') {
    if ($method !== 'POST') {
        sc_out(['ok' => false, 'error' => 'Invalid request.'], 405);
    }
    mahe_require_csrf();
    try {
        StaffChat::post($user, $partner, (string) ($input['body'] ?? ''));
    } catch (InvalidArgumentException $e) {
        sc_out(['ok' => false, 'error' => $e->getMessage()], 422);
    } catch (RuntimeException $e) {
        sc_out(['ok' => false, 'error' => $e->getMessage()], 429);
    }
}

$after = max(0, (int) ($input['after'] ?? 0));
$mineRole = StaffChat::isAdminRole((string) $user['role']) ? 'admin' : 'operator';

$messages = [];
foreach (StaffChat::since($user, $partner, $after) as $m) {
    $messages[] = [
        'id' => (int) $m['id'],
        'mine' => (string) $m['sender_role'] === $mineRole,
        'body' => (string) $m['body'],
        'time' => StaffChat::whenLabel((string) $m['created_at']),
    ];
}

// Opening the thread (or sending into it) counts as reading it.
if ($action === 'send' || (string) ($input['read'] ?? '') === '1') {
    StaffChat::markRead($user, $partner);
}

sc_out(['ok' => true, 'messages' => $messages, 'can_send' => (int) $partner['active'] === 1]);
