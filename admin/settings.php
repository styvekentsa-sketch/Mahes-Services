<?php

declare(strict_types=1);

/**
 * Settings: my profile (every admin), then the site configuration and the
 * system status (super admin). Server settings live in the private .env file
 * outside the web folder: they are shown here, never their secret values.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/User.php';

$user = mahe_require_admin();
$isSuper = ($user['role'] ?? '') === 'super_admin';
$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    try {
        if (($_POST['action'] ?? '') === 'update_profile') {
            $name = mahe_post_string('name', 150);
            $email = mahe_post_string('email', 190);
            $phone = mahe_post_string('phone', 40) ?: null;
            User::updateProfile((int) $user['id'], $name, $email, $phone);
            $_SESSION['mahe_user']['name'] = $name;
            $_SESSION['mahe_user']['email'] = $email;
            $_SESSION['mahe_user']['phone'] = $phone;
            $user = $_SESSION['mahe_user'];
            $flash = 'Your profile has been updated.';
        }
    } catch (Throwable $e) {
        $flash = $e instanceof InvalidArgumentException ? $e->getMessage() : 'This email may already be used by another account.';
        $flashType = 'err';
    }
}

$me = User::findById((int) $user['id']) ?? $user;
$app = require __DIR__ . '/../config/app.php';

/** One configuration line: label, value (or "Not set"), and where it is used. */
function mahe_setting_row(string $label, string $value, string $help, bool $secret = false): void
{
    $set = $value !== '';
    $shown = !$set ? 'Not set' : ($secret ? 'Configured' : $value);
    echo '<tr><th style="width:220px;">' . mahe_e($label) . '</th><td>'
        . ($set && !$secret ? '<strong style="overflow-wrap:anywhere;">' . mahe_e($shown) . '</strong>' : '<span class="badge ' . ($set ? 'active' : 'inactive') . '">' . mahe_e($shown) . '</span>')
        . '<div style="margin-top:4px;color:var(--text-muted);font-size:0.8125rem;">' . mahe_e($help) . '</div></td></tr>';
}

function mahe_duration(int $seconds): string
{
    if ($seconds % 3600 === 0) {
        return ($seconds / 3600) . ' h';
    }
    return $seconds % 60 === 0 ? ($seconds / 60) . ' min' : $seconds . ' s';
}

// System status (super admin)
$dbOk = false;
$dbVersion = '';
$counts = [];
if ($isSuper) {
    try {
        $pdo = Database::pdo();
        $dbVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $dbOk = true;
        foreach (['users' => 'Accounts', 'customers' => 'Customers', 'bookings' => 'Bookings', 'vehicles' => 'Vehicles'] as $table => $label) {
            $counts[$label] = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        }
    } catch (Throwable $e) {
        $dbOk = false;
    }
}
$version = '';
$head = __DIR__ . '/../.git/HEAD';
if (is_file($head)) {
    $ref = trim((string) file_get_contents($head));
    if (strncmp($ref, 'ref: ', 5) === 0) {
        $refFile = __DIR__ . '/../.git/' . substr($ref, 5);
        $ref = is_file($refFile) ? trim((string) file_get_contents($refFile)) : '';
    }
    $version = substr($ref, 0, 7);
}

mahe_admin_head('Settings', 'settings', $user);
?>
<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="two-col">
  <div>
    <div class="card">
      <h3>My profile</h3>
      <form method="post">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <label style="display:block;font-size:0.8125rem;font-weight:600;margin-bottom:4px;">Full name</label>
        <input type="text" name="name" value="<?= mahe_e((string) ($me['name'] ?? '')) ?>" maxlength="150" required style="width:100%;margin-bottom:12px;">
        <label style="display:block;font-size:0.8125rem;font-weight:600;margin-bottom:4px;">Email (used to sign in)</label>
        <input type="email" name="email" value="<?= mahe_e((string) ($me['email'] ?? '')) ?>" maxlength="190" required style="width:100%;margin-bottom:12px;">
        <label style="display:block;font-size:0.8125rem;font-weight:600;margin-bottom:4px;">Phone</label>
        <input type="text" name="phone" value="<?= mahe_e((string) ($me['phone'] ?? '')) ?>" maxlength="40" style="width:100%;margin-bottom:14px;">
        <button type="submit">Save my profile</button>
      </form>
    </div>

<?php if ($isSuper): ?>
    <div class="card">
      <h3>Notifications &amp; contact</h3>
      <div class="table-scroll"><table>
        <?php
        mahe_setting_row('Booking notifications to', mahe_env('MAHE_NOTIFY_EMAIL', mahe_env('CONTACT_RECEIVER_EMAIL', '')), 'Receives an email for every new booking.');
        mahe_setting_row('Contact form messages to', mahe_env('CONTACT_RECEIVER_EMAIL', ''), 'Receives the messages sent from the Contact page.');
        mahe_setting_row('Emails sent from', mahe_env('MAHE_MAIL_FROM', ''), 'Sender address of the emails the site sends.');
        mahe_setting_row('Dispatch phone', mahe_env('MAHE_DISPATCH_PHONE', ''), 'Number shown to operators in their portal.');
        mahe_setting_row('Website address', mahe_env('MAHE_PUBLIC_URL', ''), 'Used in the links of emails and tracking pages.');
        ?>
      </table></div>
    </div>

    <div class="card">
      <h3>Security</h3>
      <div class="table-scroll"><table>
        <?php
        mahe_setting_row('Session length', mahe_duration((int) $app['session_lifetime']), 'An inactive admin or operator is signed out after this time.');
        mahe_setting_row('Failed logins before lockout', (string) $app['login_max_attempts'], 'Then sign-in is blocked for this address for the lockout time.');
        mahe_setting_row('Lockout time', mahe_duration((int) $app['login_lockout_seconds']), 'Wait time after too many failed logins.');
        mahe_setting_row('Tracking lookups per IP', $app['tracking_max_attempts'] . ' per ' . mahe_duration((int) $app['tracking_window_seconds']), 'Protects the public tracking pages from guessing.');
        ?>
      </table></div>
    </div>

    <div class="card">
      <h3>GPS tracking (Traccar)</h3>
      <div class="table-scroll"><table>
        <?php
        mahe_setting_row('Server address', mahe_env('TRACCAR_SERVER_URL', ''), 'Traccar server the vehicle positions come from.');
        mahe_setting_row('Credentials', mahe_env('TRACCAR_API_TOKEN', '') !== '' || mahe_env('TRACCAR_PASSWORD', '') !== '' ? 'yes' : '', 'API token or account password (never shown).', true);
        ?>
      </table></div>
      <p style="margin:14px 0 0;"><a class="link" href="traccar-test.php">Test the Traccar connection &rarr;</a></p>
    </div>
<?php endif; ?>
  </div>

  <div>
    <div class="card">
      <h3>Security of my account</h3>
      <p style="margin:0 0 12px;color:var(--text-muted);font-size:0.875rem;">Signed in as <strong><?= mahe_e((string) ($me['email'] ?? '')) ?></strong> (<?= mahe_e(mahe_role_label((string) ($user['role'] ?? ''))) ?>).</p>
      <p style="margin:0 0 8px;"><a class="link" href="change-password.php">Change my password &rarr;</a></p>
      <p style="margin:0;"><a class="link" href="logout.php">Log out &rarr;</a></p>
    </div>

<?php if ($isSuper): ?>
    <div class="card">
      <h3>System</h3>
      <table class="compact">
        <tr><th>Database</th><td><span class="badge <?= $dbOk ? 'active' : 'inactive' ?>"><?= $dbOk ? 'Connected' : 'Error' ?></span></td></tr>
        <?php if ($dbVersion !== ''): ?><tr><th>Database version</th><td><?= mahe_e($dbVersion) ?></td></tr><?php endif; ?>
        <tr><th>PHP version</th><td><?= mahe_e(PHP_VERSION) ?></td></tr>
        <?php if ($version !== ''): ?><tr><th>Site version</th><td><?= mahe_e($version) ?></td></tr><?php endif; ?>
        <tr><th>Email sending</th><td><span class="badge <?= function_exists('mail') ? 'active' : 'inactive' ?>"><?= function_exists('mail') ? 'Available' : 'Unavailable' ?></span></td></tr>
        <?php foreach ($counts as $label => $n): ?><tr><th><?= mahe_e($label) ?></th><td><?= (int) $n ?></td></tr><?php endforeach; ?>
      </table>
    </div>

    <div class="card">
      <h3>How to change these settings</h3>
      <p style="margin:0;color:var(--text-muted);font-size:0.875rem;">The addresses, security limits and Traccar access are stored in the private configuration file of the server (outside the website folder), so that no password can ever leak through the site. Ask your developer to change them.</p>
    </div>
<?php endif; ?>
  </div>
</div>
<?php
mahe_admin_foot();
