<?php

declare(strict_types=1);

/**
 * Entry point for staff: mahesservices.com/admin/ (linked as "Staff Login"
 * in every page footer; /login, /dashboard and /staff lead here too).
 * Already signed in -> straight to the right place; otherwise -> login.
 */
require_once __DIR__ . '/../includes/auth.php';

$user = mahe_current_user();

if ($user === null) {
    $target = 'login.php';
} elseif (in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
    $target = 'dashboard.php';
} else {
    $target = '../operator/index.php';
}

// Absolute path, so /admin and /admin/ both land on the right page.
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php')), '/');
header('Location: ' . $base . '/' . $target);
exit;
