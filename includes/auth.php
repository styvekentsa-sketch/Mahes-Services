<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/RateLimiter.php';

/**
 * Every admin/operator page must require_once this file AND call
 * mahe_require_admin() or mahe_require_operator() near the top — never
 * rely on a menu simply not linking to a page. This is the one place
 * session handling lives so it stays consistent everywhere.
 */
function mahe_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $config = require __DIR__ . '/../config/app.php';

    session_set_cookie_params([
        'lifetime' => $config['session_lifetime'],
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        // 'secure' should be true once the site is served over HTTPS —
        // left false here so local HTTP development still works; set
        // it via the FORCE_SECURE_COOKIES env var in production.
        'secure' => mahe_env('FORCE_SECURE_COOKIES', '') === '1'
            || (($_SERVER['HTTPS'] ?? '') === 'on')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
    ]);

    session_start();

    // Idle timeout on top of the cookie lifetime — a stolen cookie that
    // sits unused past the session lifetime stops working even if the
    // browser kept it.
    if (!empty($_SESSION['mahe_last_activity']) && (time() - $_SESSION['mahe_last_activity']) > $config['session_lifetime']) {
        mahe_logout();
        return;
    }
    $_SESSION['mahe_last_activity'] = time();
}

function mahe_current_user(): ?array
{
    mahe_start_session();
    return $_SESSION['mahe_user'] ?? null;
}

function mahe_login(string $email, string $password): bool
{
    mahe_start_session();

    $config = require __DIR__ . '/../config/app.php';
    $ip = mahe_client_ip();

    if (!RateLimiter::checkLogin($ip, $config['login_max_attempts'], $config['login_lockout_seconds'])) {
        return false; // locked out — don't even attempt password_verify()
    }

    $user = User::attemptLogin($email, $password);
    RateLimiter::recordLoginAttempt($ip, $email, $user !== null);

    if ($user === null) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['mahe_user'] = $user;
    $_SESSION['mahe_last_activity'] = time();

    return true;
}

function mahe_logout(): void
{
    mahe_start_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

/**
 * Call at the top of any page admins (and the super admin) may see.
 * Redirects to login (or returns a 403 JSON response for API endpoints)
 * and exits — the rest of the page never executes for an unauthorized
 * visitor. The super admin can do everything a regular admin can, plus
 * the admin-account management pages gated by mahe_require_super_admin().
 */
function mahe_require_admin(string $loginUrl = 'login.php'): array
{
    $user = mahe_current_user();

    if ($user === null || !in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
        header('Location: ' . $loginUrl);
        exit;
    }

    return $user;
}

/**
 * Call at the top of the Admins management pages ONLY — creating,
 * editing, or deactivating an admin account is reserved for the single
 * super admin account (the site owner), never regular admins. A signed-in
 * user who isn't the super admin is bounced to their own dashboard
 * (they're authenticated, just not authorized for this one section) —
 * an anonymous visitor still goes to the login page like everywhere else.
 */
function mahe_require_super_admin(string $loginUrl = 'login.php'): array
{
    $user = mahe_current_user();

    if ($user === null) {
        header('Location: ' . $loginUrl);
        exit;
    }

    if ($user['role'] !== User::ROLE_SUPER_ADMIN) {
        header('Location: dashboard.php');
        exit;
    }

    return $user;
}

/** Operators AND admins (including the super admin) may access operator pages. */
function mahe_require_operator(string $loginUrl = 'login.php'): array
{
    $user = mahe_current_user();

    if ($user === null || !in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN, User::ROLE_OPERATOR], true)) {
        header('Location: ' . $loginUrl);
        exit;
    }

    return $user;
}

/** Same checks, for JSON API endpoints — no redirect, just a 401. */
function mahe_require_admin_api(): array
{
    $user = mahe_current_user();

    if ($user === null || !in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Not authorized.']);
        exit;
    }

    return $user;
}

function mahe_require_operator_api(): array
{
    $user = mahe_current_user();

    if ($user === null || !in_array($user['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN, User::ROLE_OPERATOR], true)) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Not authorized.']);
        exit;
    }

    return $user;
}

/** CSRF token for admin/operator forms — one per session, not per form (simpler, still effective). */
function mahe_csrf_token(): string
{
    mahe_start_session();

    if (empty($_SESSION['mahe_csrf'])) {
        $_SESSION['mahe_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['mahe_csrf'];
}

function mahe_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . mahe_e(mahe_csrf_token()) . '">';
}

/** Call at the top of every state-changing admin/operator POST handler. */
function mahe_require_csrf(): void
{
    mahe_start_session();
    $submitted = (string) ($_POST['csrf_token'] ?? '');

    if ($submitted === '' || !hash_equals($_SESSION['mahe_csrf'] ?? '', $submitted)) {
        http_response_code(403);
        exit('Invalid or expired form submission. Please go back and try again.');
    }
}
