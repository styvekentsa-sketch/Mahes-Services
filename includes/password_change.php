<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../classes/User.php';

/** Wrong "current password" tries allowed per session before the user is signed out. */
const MAHE_PW_CHANGE_MAX_TRIES = 5;

/**
 * "Change my password" for whoever is signed in (admin, super admin or
 * operator). Shared by admin/change-password.php and operator/password.php
 * so the rules are identical on both sides. Call it on POST only; returns
 * [message, 'ok'|'err'].
 *
 * Rules: the current password is required (a stolen, still-open session
 * cannot lock the owner out), the new one is 10–72 characters (bcrypt
 * ignores anything past 72 bytes), must be typed twice and must differ from
 * the current one. After MAHE_PW_CHANGE_MAX_TRIES wrong current passwords
 * the session is closed and the user is sent back to the login page.
 */
function mahe_handle_password_change(array $user, string $loginUrl): array
{
    mahe_require_csrf();

    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($current === '' || $new === '' || $confirm === '') {
        return ['Please fill in all three fields.', 'err'];
    }

    if (!User::verifyPassword((int) $user['id'], $current)) {
        $_SESSION['mahe_pw_fail'] = (int) ($_SESSION['mahe_pw_fail'] ?? 0) + 1;
        error_log('[MAHE password change] wrong current password for user #' . (int) $user['id'] . ' from ' . mahe_client_ip());

        if ($_SESSION['mahe_pw_fail'] >= MAHE_PW_CHANGE_MAX_TRIES) {
            mahe_logout();
            header('Location: ' . $loginUrl);
            exit;
        }

        $left = MAHE_PW_CHANGE_MAX_TRIES - $_SESSION['mahe_pw_fail'];
        return ['Your current password is not correct. ' . $left . ' attempt' . ($left > 1 ? 's' : '') . ' left before you are signed out.', 'err'];
    }

    if (strlen($new) < 10) {
        return ['The new password must be at least 10 characters.', 'err'];
    }
    if (strlen($new) > 72) {
        return ['The new password must be at most 72 characters.', 'err'];
    }
    if (!hash_equals($new, $confirm)) {
        return ['The two new passwords do not match.', 'err'];
    }
    if (hash_equals($current, $new)) {
        return ['The new password must be different from the current one.', 'err'];
    }

    User::resetPassword((int) $user['id'], $new);
    unset($_SESSION['mahe_pw_fail']);
    session_regenerate_id(true);
    error_log('[MAHE password change] user #' . (int) $user['id'] . ' changed their password');

    return ['Your password has been changed. Use the new one next time you sign in.', 'ok'];
}

/** The three password fields, shared by both pages (styling comes from each page). */
function mahe_password_change_fields(): void
{
    ?>
    <?= mahe_csrf_field() ?>
    <label class="pw-label" for="pw-current">Current password</label>
    <input class="pw-input" type="password" id="pw-current" name="current_password" autocomplete="current-password" required>

    <label class="pw-label" for="pw-new">New password</label>
    <input class="pw-input" type="password" id="pw-new" name="new_password" autocomplete="new-password" minlength="10" maxlength="72" required>
    <div class="pw-hint">At least 10 characters. A short sentence or several words is easier to remember and harder to guess.</div>

    <label class="pw-label" for="pw-confirm">Type the new password again</label>
    <input class="pw-input" type="password" id="pw-confirm" name="confirm_password" autocomplete="new-password" minlength="10" maxlength="72" required>

    <label class="pw-show"><input type="checkbox" onclick="document.querySelectorAll('.pw-input').forEach(function (i) { i.type = this.checked ? 'text' : 'password'; }, this);"> Show passwords</label>
    <?php
}
