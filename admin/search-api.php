<?php
/**
 * JSON API of the global search (Ctrl + K window on every admin page, Hub search bar).
 *   GET ?q=jean  ->  { query, total, categories: [ { key, label, icon, count, more, items: [...] } ], scopes }
 * Admins only (operators and visitors get 401).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_search.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

$reply = static function (int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

$user = mahe_current_user();
if ($user === null || !in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
    $reply(401, ['error' => 'Session expired: sign in again.']);
}
session_write_close(); // read only: other requests of the session are not blocked while typing

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    $reply(405, ['error' => 'Method not allowed.']);
}
$q = (string) ($_GET['q'] ?? '');
if (!mb_check_encoding($q, 'UTF-8')) {
    $reply(400, ['error' => 'Invalid search.']);
}

try {
    $reply(200, mahe_gs_search($q, $user));
} catch (Throwable $e) {
    error_log('[MAHE search] ' . $e->getMessage());
    $reply(500, ['error' => 'Search unavailable.']);
}
