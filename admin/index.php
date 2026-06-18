<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

session_start();

$statuses = ['new', 'confirmed', 'in_progress', 'completed', 'cancelled', 'archived'];
$adminPassword = mahe_env('ADMIN_PASSWORD');
$adminPasswordHash = mahe_env('ADMIN_PASSWORD_HASH');
$remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$isLocal = in_array($remoteAddress, ['127.0.0.1', '::1'], true) || PHP_SAPI === 'cli-server';
$requiresLogin = $adminPassword !== '' || $adminPasswordHash !== '';
$isAuthorized = (!$requiresLogin && $isLocal) || !empty($_SESSION['mahe_admin']);
$error = '';
$notice = '';

function mahe_admin_verify_password(string $password, string $plain, string $hash): bool
{
    if ($hash !== '' && password_verify($password, $hash)) {
        return true;
    }

    return $plain !== '' && hash_equals($plain, $password);
}

function mahe_admin_date(string $value): string
{
    $time = strtotime($value);
    return $time ? date('M j, Y H:i', $time) : $value;
}

function mahe_admin_status_class(string $status): string
{
    return 'status-' . mahe_key($status);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $password = (string) ($_POST['password'] ?? '');

    if (mahe_admin_verify_password($password, $adminPassword, $adminPasswordHash)) {
        session_regenerate_id(true);
        $_SESSION['mahe_admin'] = true;
        header('Location: index.php');
        exit;
    }

    $error = 'The dashboard password is incorrect.';
}

if (!$requiresLogin && !$isLocal) {
    http_response_code(403);
    echo 'Dashboard locked. Set ADMIN_PASSWORD in .env to enable remote access.';
    exit;
}

if ($isAuthorized && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $collection = mahe_key((string) ($_POST['collection'] ?? ''));
    $id = mahe_clean((string) ($_POST['id'] ?? ''), 60);
    $status = mahe_key((string) ($_POST['status'] ?? ''));

    if (!in_array($collection, ['bookings', 'messages'], true) || !in_array($status, $statuses, true)) {
        $notice = 'Invalid status update.';
    } elseif (mahe_update_record_status($collection, $id, $status)) {
        header('Location: index.php?updated=1');
        exit;
    } else {
        $notice = 'Record not found.';
    }
}

if (!$isAuthorized):
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Operations Login - MAHE'S SERVICES</title>
  <link rel="icon" type="image/jpeg" href="../assets/img/favicon-mahe.jpeg">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { min-height: 100vh; display: grid; place-items: center; background: #111827; font-family: Inter, system-ui, sans-serif; }
    .login-card { width: min(440px, calc(100% - 32px)); background: #ffffff; border-radius: 8px; padding: 32px; box-shadow: 0 24px 60px rgba(0,0,0,.28); }
    .brand { color: #1A2B48; font-weight: 800; letter-spacing: 0; }
    .btn-primary { background: #1A2B48; border-color: #1A2B48; }
  </style>
</head>
<body>
  <main class="login-card">
    <h1 class="brand h3 mb-2">MAHE'S SERVICES</h1>
    <p class="text-muted mb-4">Operations dashboard login</p>
    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?= mahe_e($error) ?></div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="action" value="login">
      <label class="form-label" for="password">Dashboard password</label>
      <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="current-password" required>
      <button class="btn btn-primary w-100" type="submit"><i class="bi bi-lock me-2"></i>Sign in</button>
    </form>
  </main>
</body>
</html>
<?php
exit;
endif;

$bookings = mahe_read_records('bookings');
$messages = mahe_read_records('messages');
$services = mahe_services();
$newBookings = array_filter($bookings, fn ($item) => ($item['status'] ?? '') === 'new');
$newMessages = array_filter($messages, fn ($item) => ($item['status'] ?? '') === 'new');
$estimatedPipeline = array_reduce($bookings, fn ($sum, $item) => $sum + (int) ($item['base_price'] ?? 0), 0);
$updated = isset($_GET['updated']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Operations Dashboard - MAHE'S SERVICES</title>
  <link rel="icon" type="image/jpeg" href="../assets/img/favicon-mahe.jpeg">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root { --navy: #1A2B48; --gold: #C5A048; --ink: #111827; --muted: #6b7280; --line: #e5e7eb; --bg: #f6f7fb; }
    body { background: var(--bg); color: var(--ink); font-family: Inter, system-ui, -apple-system, sans-serif; }
    .shell { max-width: 1240px; margin: 0 auto; padding: 28px 18px 56px; }
    .topbar { display: flex; align-items: center; justify-content: space-between; gap: 18px; margin-bottom: 24px; }
    .brand { display: flex; align-items: center; gap: 12px; }
    .brand-mark { width: 44px; height: 44px; border-radius: 8px; background: var(--navy); color: var(--gold); display: grid; place-items: center; font-weight: 900; }
    .panel { background: #ffffff; border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 10px 30px rgba(26,43,72,.06); }
    .metric { padding: 20px; min-height: 120px; }
    .metric span { color: var(--muted); font-size: 13px; text-transform: uppercase; letter-spacing: .06em; }
    .metric strong { display: block; margin-top: 8px; font-size: clamp(28px, 4vw, 40px); color: var(--navy); }
    .section-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px; border-bottom: 1px solid var(--line); }
    .table { margin: 0; vertical-align: middle; }
    .table td, .table th { padding: 14px 16px; }
    .status-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 5px 10px; font-size: 12px; font-weight: 700; text-transform: capitalize; }
    .status-new { background: #fff7ed; color: #c2410c; }
    .status-confirmed { background: #ecfeff; color: #0e7490; }
    .status-in_progress { background: #eef2ff; color: #4338ca; }
    .status-completed { background: #ecfdf5; color: #047857; }
    .status-cancelled { background: #fef2f2; color: #b91c1c; }
    .status-archived { background: #f3f4f6; color: #4b5563; }
    .record-note { color: var(--muted); max-width: 420px; white-space: pre-wrap; }
    .service-card { padding: 18px; height: 100%; }
    .service-card i { color: var(--gold); font-size: 24px; }
    .empty { padding: 36px 20px; color: var(--muted); text-align: center; }
    .local-warning { background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa; border-radius: 8px; padding: 12px 14px; }
    @media (max-width: 780px) { .topbar, .section-head { align-items: flex-start; flex-direction: column; } .table-responsive { font-size: 14px; } }
  </style>
</head>
<body>
  <main class="shell">
    <header class="topbar">
      <div class="brand">
        <div class="brand-mark">MS</div>
        <div>
          <h1 class="h3 m-0">Operations Dashboard</h1>
          <p class="text-muted m-0">Bookings, client messages, and service catalog</p>
        </div>
      </div>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="../index.html"><i class="bi bi-house me-2"></i>Website</a>
        <?php if ($requiresLogin): ?>
          <a class="btn btn-outline-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
        <?php endif; ?>
      </div>
    </header>

    <?php if (!$requiresLogin): ?>
      <div class="local-warning mb-4">
        <strong>Local dashboard mode:</strong> set <code>ADMIN_PASSWORD</code> in <code>.env</code> before deploying this dashboard publicly.
      </div>
    <?php endif; ?>

    <?php if ($updated): ?>
      <div class="alert alert-success">Status updated.</div>
    <?php elseif ($notice !== ''): ?>
      <div class="alert alert-warning"><?= mahe_e($notice) ?></div>
    <?php endif; ?>

    <section class="row g-3 mb-4">
      <div class="col-md-3"><div class="panel metric"><span>Total bookings</span><strong><?= count($bookings) ?></strong></div></div>
      <div class="col-md-3"><div class="panel metric"><span>New bookings</span><strong><?= count($newBookings) ?></strong></div></div>
      <div class="col-md-3"><div class="panel metric"><span>New messages</span><strong><?= count($newMessages) ?></strong></div></div>
      <div class="col-md-3"><div class="panel metric"><span>Base pipeline</span><strong>$<?= number_format($estimatedPipeline) ?></strong></div></div>
    </section>

    <section class="panel mb-4">
      <div class="section-head">
        <div>
          <h2 class="h5 m-0">Bookings</h2>
          <p class="text-muted m-0 small">Requests submitted from the booking hub.</p>
        </div>
        <a class="btn btn-sm btn-primary" href="../booking.html"><i class="bi bi-plus-lg me-1"></i>New booking</a>
      </div>
      <?php if (!$bookings): ?>
        <div class="empty">No bookings yet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>ID</th><th>Client</th><th>Service</th><th>Schedule</th><th>Notes</th><th>Status</th><th></th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $booking): ?>
              <tr>
                <td><strong><?= mahe_e($booking['id'] ?? '') ?></strong><br><span class="text-muted small"><?= mahe_e(mahe_admin_date((string) ($booking['created_at'] ?? ''))) ?></span></td>
                <td><?= mahe_e($booking['name'] ?? '') ?><br><a class="small" href="mailto:<?= mahe_e($booking['email'] ?? '') ?>"><?= mahe_e($booking['email'] ?? '') ?></a><br><span class="small text-muted"><?= mahe_e($booking['phone'] ?? '') ?></span></td>
                <td><strong><?= mahe_e($booking['service_name'] ?? '') ?></strong><br><span class="text-muted small"><?= mahe_e($booking['specification'] ?? '') ?></span><br><span class="small">$<?= number_format((int) ($booking['base_price'] ?? 0)) ?> base</span></td>
                <td><?= mahe_e($booking['preferred_date'] ?? '') ?><br><span class="text-muted small"><?= mahe_e($booking['preferred_time'] ?? '') ?></span><br><span class="small"><?= mahe_e($booking['address'] ?? '') ?></span></td>
                <td><div class="record-note"><?= mahe_e($booking['message'] ?? '') ?></div></td>
                <td><span class="status-pill <?= mahe_e(mahe_admin_status_class((string) ($booking['status'] ?? 'new'))) ?>"><?= mahe_e(str_replace('_', ' ', (string) ($booking['status'] ?? 'new'))) ?></span></td>
                <td>
                  <form class="d-flex gap-2" method="post">
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="collection" value="bookings">
                    <input type="hidden" name="id" value="<?= mahe_e($booking['id'] ?? '') ?>">
                    <select class="form-select form-select-sm" name="status" aria-label="Booking status">
                      <?php foreach ($statuses as $status): ?>
                        <option value="<?= mahe_e($status) ?>" <?= (($booking['status'] ?? '') === $status) ? 'selected' : '' ?>><?= mahe_e(str_replace('_', ' ', $status)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="panel mb-4">
      <div class="section-head">
        <div>
          <h2 class="h5 m-0">Messages</h2>
          <p class="text-muted m-0 small">Contact requests and quotes from the website.</p>
        </div>
      </div>
      <?php if (!$messages): ?>
        <div class="empty">No messages yet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>ID</th><th>Client</th><th>Subject</th><th>Message</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($messages as $message): ?>
              <tr>
                <td><strong><?= mahe_e($message['id'] ?? '') ?></strong><br><span class="text-muted small"><?= mahe_e(mahe_admin_date((string) ($message['created_at'] ?? ''))) ?></span></td>
                <td><?= mahe_e($message['name'] ?? '') ?><br><a class="small" href="mailto:<?= mahe_e($message['email'] ?? '') ?>"><?= mahe_e($message['email'] ?? '') ?></a><br><span class="small text-muted"><?= mahe_e($message['phone'] ?? '') ?></span></td>
                <td><?= mahe_e($message['subject'] ?? '') ?></td>
                <td><div class="record-note"><?= mahe_e($message['message'] ?? '') ?></div></td>
                <td><span class="status-pill <?= mahe_e(mahe_admin_status_class((string) ($message['status'] ?? 'new'))) ?>"><?= mahe_e(str_replace('_', ' ', (string) ($message['status'] ?? 'new'))) ?></span></td>
                <td>
                  <form class="d-flex gap-2" method="post">
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="collection" value="messages">
                    <input type="hidden" name="id" value="<?= mahe_e($message['id'] ?? '') ?>">
                    <select class="form-select form-select-sm" name="status" aria-label="Message status">
                      <?php foreach ($statuses as $status): ?>
                        <option value="<?= mahe_e($status) ?>" <?= (($message['status'] ?? '') === $status) ? 'selected' : '' ?>><?= mahe_e(str_replace('_', ' ', $status)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="section-head">
        <div>
          <h2 class="h5 m-0">Service Catalog</h2>
          <p class="text-muted m-0 small">Centralized pricing used by the booking backend.</p>
        </div>
      </div>
      <div class="p-3">
        <div class="row g-3">
          <?php foreach ($services as $service): ?>
            <div class="col-md-6 col-xl-4">
              <div class="service-card panel">
                <i class="bi <?= mahe_e($service['icon']) ?>"></i>
                <h3 class="h6 mt-3 mb-1"><?= mahe_e($service['name']) ?></h3>
                <p class="text-muted small mb-2"><?= mahe_e($service['summary']) ?></p>
                <div class="d-flex justify-content-between align-items-center">
                  <strong>$<?= number_format((int) $service['base_price']) ?> base</strong>
                  <a class="small" href="../<?= mahe_e($service['page']) ?>">View page</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
