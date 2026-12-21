<?php

declare(strict_types=1);

/**
 * Settings: my profile (every admin), then the site settings and the system
 * status (super admin). Site settings are saved in the app_settings table and
 * win over the .env file (see MAHE_EDITABLE_SETTINGS in includes/bootstrap.php).
 * An empty field goes back to the value of the server's .env file.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/User.php';

$user = mahe_require_admin();
$isSuper = ($user['role'] ?? '') === 'super_admin';
$flash = '';
$flashType = 'ok';

/**
 * Editable fields, by section. type: email | text | url | int | secret.
 * For int: unit shown, factor = seconds per unit (stored in seconds), min/max in units.
 */
const MAHE_SETTINGS_FORM = [
    'notify' => ['title' => 'Notifications & contact', 'fields' => [
        'MAHE_NOTIFY_EMAIL'      => ['label' => 'Booking notifications to', 'type' => 'email', 'help' => 'Receives an email for every new booking.'],
        'CONTACT_RECEIVER_EMAIL' => ['label' => 'Contact form messages to', 'type' => 'email', 'help' => 'Receives the messages sent from the Contact page.'],
        'MAHE_MAIL_FROM'         => ['label' => 'Emails sent from', 'type' => 'email', 'help' => 'Sender address of the emails the site sends (an address of the mahesservices.com domain).'],
        'MAHE_DISPATCH_PHONE'    => ['label' => 'Dispatch phone', 'type' => 'text', 'help' => 'Number shown to operators in their portal.', 'max' => 40],
    ]],
    'security' => ['title' => 'Security', 'fields' => [
        'SESSION_LIFETIME'        => ['label' => 'Session length', 'type' => 'int', 'unit' => 'minutes', 'factor' => 60, 'min' => 15, 'max' => 10080, 'default' => 28800, 'help' => 'An inactive admin or operator is signed out after this time.'],
        'LOGIN_MAX_ATTEMPTS'      => ['label' => 'Failed logins before lockout', 'type' => 'int', 'unit' => 'attempts', 'factor' => 1, 'min' => 3, 'max' => 20, 'default' => 5, 'help' => 'Then sign-in is blocked for this address.'],
        'LOGIN_LOCKOUT_SECONDS'   => ['label' => 'Lockout time', 'type' => 'int', 'unit' => 'minutes', 'factor' => 60, 'min' => 1, 'max' => 1440, 'default' => 300, 'help' => 'Wait time after too many failed logins.'],
        'TRACKING_MAX_ATTEMPTS'   => ['label' => 'Tracking lookups allowed', 'type' => 'int', 'unit' => 'per IP', 'factor' => 1, 'min' => 3, 'max' => 100, 'default' => 10, 'help' => 'Protects the public tracking pages from guessing.'],
        'TRACKING_WINDOW_SECONDS' => ['label' => 'Tracking lookup window', 'type' => 'int', 'unit' => 'seconds', 'factor' => 1, 'min' => 10, 'max' => 3600, 'default' => 60, 'help' => 'Time window for the number of lookups above.'],
        'NEMT_TOKEN_LIFETIME_HOURS' => ['label' => 'NEMT tracking link valid for', 'type' => 'int', 'unit' => 'hours', 'factor' => 1, 'min' => 1, 'max' => 72, 'default' => 6, 'help' => 'How long a patient tracking link keeps working.'],
    ]],
    'invoices' => ['title' => 'Invoices & receipts', 'fields' => [
        'INVOICE_DUE_DAYS'         => ['label' => 'Payment term', 'type' => 'int', 'unit' => 'days', 'factor' => 1, 'min' => 0, 'max' => 120, 'default' => 14, 'help' => 'Due date proposed on a new invoice (0 = payable upon receipt).'],
        'INVOICE_INTERAC_EMAIL'    => ['label' => 'Interac e-Transfer to', 'type' => 'email', 'help' => 'Email printed on invoices for e-Transfers.'],
        'INVOICE_CHEQUE_PAYABLE'   => ['label' => 'Cheques payable to', 'type' => 'text', 'help' => "Name printed on invoices (e.g. MAHE'S SERVICES).", 'max' => 120],
        'INVOICE_BUSINESS_ADDRESS' => ['label' => 'Business address', 'type' => 'text', 'help' => 'Printed at the bottom of invoices and receipts.', 'max' => 200],
        'INVOICE_PHONE'            => ['label' => 'Phone on documents', 'type' => 'text', 'help' => 'Printed on invoices and receipts.', 'max' => 40],
        'INVOICE_EMAIL'            => ['label' => 'Email on documents', 'type' => 'email', 'help' => 'Printed on invoices and receipts.'],
        'INVOICE_TAX_RATE'         => ['label' => 'Tax rate', 'type' => 'int', 'unit' => '%', 'factor' => 1, 'min' => 0, 'max' => 20, 'default' => 0, 'help' => '0 = no tax. Once registered for GST, enter 5. Applies to new invoices only.'],
        'INVOICE_TAX_LABEL'        => ['label' => 'Tax name', 'type' => 'text', 'help' => 'e.g. GST', 'max' => 20],
        'INVOICE_TAX_NUMBER'       => ['label' => 'Tax registration number', 'type' => 'text', 'help' => 'e.g. 123456789 RT0001, printed when a tax applies.', 'max' => 40],
    ]],
    'traccar' => ['title' => 'GPS tracking (Traccar)', 'fields' => [
        'TRACCAR_SERVER_URL' => ['label' => 'Server address', 'type' => 'url', 'help' => 'e.g. https://traccar.mahesservices.com'],
        'TRACCAR_USERNAME'   => ['label' => 'Username', 'type' => 'text', 'help' => 'Traccar account used by the site.', 'max' => 190],
        'TRACCAR_PASSWORD'   => ['label' => 'Password', 'type' => 'secret', 'help' => 'Never shown. Leave empty to keep the current one.'],
        'TRACCAR_API_TOKEN'  => ['label' => 'API token', 'type' => 'secret', 'help' => 'Used instead of the password when set. Never shown.'],
        'TRACCAR_TIMEOUT'    => ['label' => 'Timeout', 'type' => 'int', 'unit' => 'seconds', 'factor' => 1, 'min' => 1, 'max' => 30, 'default' => 5, 'help' => 'How long the site waits for the Traccar server.'],
    ]],
];

function mahe_settings_table(): void
{
    Database::pdo()->exec("CREATE TABLE IF NOT EXISTS app_settings (
        name VARCHAR(64) NOT NULL PRIMARY KEY,
        value TEXT NOT NULL,
        updated_by INT UNSIGNED NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/** Check one posted value. Returns the value to save ('' = back to the .env value) or throws. */
function mahe_settings_clean(string $key, array $f, string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    switch ($f['type']) {
        case 'email':
            if (!mahe_valid_email($raw)) {
                throw new InvalidArgumentException($f['label'] . ': please enter a valid email address.');
            }
            return strtolower($raw);
        case 'url':
            if (!preg_match('~^https?://[^\s/$.?#][^\s]*$~i', $raw) || filter_var($raw, FILTER_VALIDATE_URL) === false) {
                throw new InvalidArgumentException($f['label'] . ': please enter an address starting with https://');
            }
            return rtrim($raw, '/');
        case 'int':
            if (!preg_match('/^\d+$/', $raw) || (int) $raw < $f['min'] || (int) $raw > $f['max']) {
                throw new InvalidArgumentException($f['label'] . ': enter a number between ' . $f['min'] . ' and ' . $f['max'] . ' ' . $f['unit'] . '.');
            }
            return (string) ((int) $raw * $f['factor']);
        default:
            return mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $raw) ?? '', 0, (int) ($f['max'] ?? 500));
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'update_profile') {
            $name = mahe_post_string('name', 150);
            $email = mahe_post_string('email', 190);
            $phone = mahe_post_string('phone', 40) ?: null;
            try {
                User::updateProfile((int) $user['id'], $name, $email, $phone);
            } catch (PDOException $e) {
                throw new InvalidArgumentException('This email is already used by another account.');
            }
            $_SESSION['mahe_user']['name'] = $name;
            $_SESSION['mahe_user']['email'] = $email;
            $_SESSION['mahe_user']['phone'] = $phone;
            $user = $_SESSION['mahe_user'];
            $flash = 'Your profile has been updated.';
        } elseif ($isSuper && $action === 'save_settings' && isset(MAHE_SETTINGS_FORM[$_POST['section'] ?? ''])) {
            $section = MAHE_SETTINGS_FORM[$_POST['section']];
            $values = [];
            foreach ($section['fields'] as $key => $f) {
                $raw = (string) ($_POST['s'][$key] ?? '');
                if ($f['type'] === 'secret') {
                    if (!empty($_POST['clear'][$key])) {
                        $values[$key] = '';
                    } elseif (trim($raw) !== '') {
                        $values[$key] = mahe_settings_clean($key, $f, $raw);
                    }
                    continue; // empty and not cleared: keep the current secret
                }
                $clean = mahe_settings_clean($key, $f, $raw);
                // Same as the server default: nothing to keep here
                $fileValue = mahe_env_file($key, isset($f['default']) ? (string) $f['default'] : '');
                $values[$key] = ($clean === $fileValue || ($f['type'] === 'email' && $clean === strtolower($fileValue))) ? '' : $clean;
            }
            mahe_settings_table();
            $pdo = Database::pdo();
            $save = $pdo->prepare('INSERT INTO app_settings (name, value, updated_by) VALUES (:name, :value, :uid)
                                   ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by)');
            $drop = $pdo->prepare('DELETE FROM app_settings WHERE name = :name');
            foreach ($values as $key => $value) {
                if ($value === '') {
                    $drop->execute(['name' => $key]);
                } else {
                    $save->execute(['name' => $key, 'value' => $value, 'uid' => (int) $user['id']]);
                }
            }
            mahe_saved_settings(true);
            $flash = $section['title'] . ' saved.';
        }
    } catch (InvalidArgumentException $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    } catch (Throwable $e) {
        error_log('[MAHE settings] ' . $e->getMessage());
        $flash = 'The settings could not be saved. Please try again.';
        $flashType = 'err';
    }
}

$me = User::findById((int) $user['id']) ?? $user;
$saved = $isSuper ? mahe_saved_settings() : [];

/** Value shown in a field (in the unit of the form), and where it comes from. */
function mahe_settings_value(string $key, array $f, array $saved): array
{
    $custom = isset($saved[$key]) && trim($saved[$key]) !== '';
    $value = $custom ? $saved[$key] : mahe_env_file($key, isset($f['default']) ? (string) $f['default'] : '');
    if ($f['type'] === 'int' && $value !== '' && ctype_digit($value)) {
        $value = (string) intdiv((int) $value, (int) $f['factor']);
    }
    return [$value, $custom];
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
<style>
  .set-form { display: grid; gap: 1rem; }
  .set-field label { display: block; margin-bottom: 4px; font-size: 0.8125rem; font-weight: 600; color: var(--anthracite); }
  .set-field input[type="text"], .set-field input[type="email"], .set-field input[type="url"], .set-field input[type="password"], .set-field input[type="number"] { width: 100%; }
  .set-unit { display: flex; align-items: center; gap: 0.5rem; }
  .set-unit input { max-width: 160px; }
  .set-unit span { font-size: 0.8125rem; color: var(--text-muted); }
  .set-help { margin-top: 4px; font-size: 0.75rem; color: var(--text-muted); }
  .set-src { margin-left: 6px; padding: 1px 7px; border-radius: 999px; font-size: 0.6875rem; font-weight: 700; vertical-align: 1px; }
  .set-src--custom { background: var(--gold-soft); color: var(--gold-ink); }
  .set-src--file { background: var(--surface-hi); color: var(--text-muted); }
  .set-clear { display: inline-flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 0.75rem; color: var(--text-muted); }
  .set-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; }
  .set-note { font-size: 0.75rem; color: var(--text-muted); }
</style>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="two-col">
  <div>
    <div class="card">
      <h3>My profile</h3>
      <form method="post" class="set-form">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="set-field"><label for="p-name">Full name</label>
          <input id="p-name" type="text" name="name" value="<?= mahe_e((string) ($me['name'] ?? '')) ?>" maxlength="150" required></div>
        <div class="set-field"><label for="p-email">Email (used to sign in)</label>
          <input id="p-email" type="email" name="email" value="<?= mahe_e((string) ($me['email'] ?? '')) ?>" maxlength="190" required></div>
        <div class="set-field"><label for="p-phone">Phone</label>
          <input id="p-phone" type="text" name="phone" value="<?= mahe_e((string) ($me['phone'] ?? '')) ?>" maxlength="40"></div>
        <div class="set-actions"><button type="submit">Save my profile</button></div>
      </form>
    </div>

<?php if ($isSuper): ?>
<?php foreach (MAHE_SETTINGS_FORM as $sectionKey => $section): ?>
    <div class="card" id="set-<?= mahe_e($sectionKey) ?>">
      <h3><?= mahe_e($section['title']) ?></h3>
      <form method="post" class="set-form" action="settings.php#set-<?= mahe_e($sectionKey) ?>">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="save_settings">
        <input type="hidden" name="section" value="<?= mahe_e($sectionKey) ?>">
        <?php foreach ($section['fields'] as $key => $f):
            [$value, $custom] = mahe_settings_value($key, $f, $saved);
            $id = 'f-' . strtolower($key); ?>
        <div class="set-field">
          <label for="<?= $id ?>"><?= mahe_e($f['label']) ?>
            <?php if ($custom): ?><span class="set-src set-src--custom">Set here</span><?php elseif ($value !== ''): ?><span class="set-src set-src--file">Server default</span><?php endif; ?>
          </label>
          <?php if ($f['type'] === 'secret'): ?>
            <input id="<?= $id ?>" type="password" name="s[<?= $key ?>]" value="" autocomplete="new-password" placeholder="<?= mahe_env($key) !== '' ? 'Configured (hidden)' : 'Not set' ?>">
            <?php if ($custom): ?><label class="set-clear" style="font-weight:400;"><input type="checkbox" name="clear[<?= $key ?>]" value="1"> Remove the value set here (use the server default)</label><?php endif; ?>
          <?php elseif ($f['type'] === 'int'): ?>
            <div class="set-unit"><input id="<?= $id ?>" type="number" name="s[<?= $key ?>]" value="<?= mahe_e($value) ?>" min="<?= (int) $f['min'] ?>" max="<?= (int) $f['max'] ?>" step="1"><span><?= mahe_e($f['unit']) ?></span></div>
          <?php else: ?>
            <input id="<?= $id ?>" type="<?= $f['type'] === 'email' ? 'email' : ($f['type'] === 'url' ? 'url' : 'text') ?>" name="s[<?= $key ?>]" value="<?= mahe_e($value) ?>" maxlength="<?= (int) ($f['max'] ?? 300) ?>">
          <?php endif; ?>
          <div class="set-help"><?= mahe_e($f['help']) ?></div>
        </div>
        <?php endforeach; ?>
        <div class="set-actions">
          <button type="submit">Save</button>
          <span class="set-note">Empty a field to go back to the server default.</span>
          <?php if ($sectionKey === 'traccar'): ?><a class="link" href="traccar-test.php">Test the Traccar connection &rarr;</a><?php endif; ?>
        </div>
      </form>
    </div>
<?php endforeach; ?>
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
        <tr><th>Website address</th><td style="overflow-wrap:anywhere;"><?= mahe_e(mahe_env('MAHE_PUBLIC_URL', '—')) ?></td></tr>
        <tr><th>Email sending</th><td><span class="badge <?= function_exists('mail') ? 'active' : 'inactive' ?>"><?= function_exists('mail') ? 'Available' : 'Unavailable' ?></span></td></tr>
        <?php foreach ($counts as $label => $n): ?><tr><th><?= mahe_e($label) ?></th><td><?= (int) $n ?></td></tr><?php endforeach; ?>
      </table>
    </div>

    <div class="card">
      <h3>Good to know</h3>
      <p style="margin:0 0 8px;color:var(--text-muted);font-size:0.875rem;">A value saved here replaces the server default straight away, for the whole site.</p>
      <p style="margin:0;color:var(--text-muted);font-size:0.875rem;">The database access and the website address stay in the private configuration file of the server, so that the site can always start.</p>
    </div>
<?php endif; ?>
  </div>
</div>
<?php
mahe_admin_foot();
