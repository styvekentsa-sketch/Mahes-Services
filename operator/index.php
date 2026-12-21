<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../includes/attachments.php';
require_once __DIR__ . '/../includes/chat_widget.php';
require_once __DIR__ . '/../classes/JobTimer.php';
require_once __DIR__ . '/../classes/NemtTrackingToken.php';
require_once __DIR__ . '/../classes/StaffChat.php';

$user = mahe_require_operator('../admin/login.php');
$flash = '';
$flashType = 'ok';

// Operators only ever act on bookings assigned to THEM — never take a
// booking_id from the form and trust it belongs to this operator without
// checking. Two actions exist: start the job (with an ETA, which starts the
// clock and opens the chat) and mark it completed.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    $mine = Booking::listForOperatorMasked((int) $user['id']);
    $match = array_filter($mine, static fn($b) => (int) $b['id'] === $bookingId);

    if (!$match) {
        $flash = 'That booking is not assigned to you.';
        $flashType = 'err';
    } else {
        $booking = array_shift($match);

        try {
            if ($action === 'start' && $booking['status'] === 'assigned') {
                JobTimer::start($bookingId, (int) $user['id'], (int) ($_POST['eta_minutes'] ?? 0));
                $flash = 'Job started. The timer is running and the chat with the client is open.';
            } elseif ($action === 'complete' && $booking['status'] === 'in_progress') {
                Booking::updateStatus($bookingId, 'completed', (int) $user['id']);
                if ($booking['service_slug'] === 'nemt') {
                    NemtTrackingToken::revokeForBooking($bookingId);
                }
                $flash = 'Job marked as completed. Thank you!';
            } else {
                $flash = 'That job cannot be changed from here.';
                $flashType = 'err';
            }
        } catch (Throwable $e) {
            error_log('[MAHE operator action] ' . $e->getMessage());
            $flash = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Something went wrong. Please try again.';
            $flashType = 'err';
        }
    }
}

$assignments = Booking::listForOperatorMasked((int) $user['id']);

// The one number an operator may call. Clients' own numbers are never shown.
$dispatchPhone = trim(mahe_env('MAHE_DISPATCH_PHONE', '+1 (506) 269-8433'));
$staffUnread = StaffChat::unreadTotal($user);
$dispatchTel = preg_replace('/[^\d+]/', '', $dispatchPhone);

$serviceLabels = [
    'cleaning' => 'Professional Cleaning',
    'medical_courier' => 'Medical Courier',
    'nemt' => 'Patient Transport',
];

$statusLabels = ['assigned' => 'Ready to start', 'in_progress' => 'In progress'];

$cntReady = $cntRunning = $cntToday = 0;
foreach ($assignments as $a) {
    if ($a['status'] === 'assigned') { $cntReady++; }
    if ($a['status'] === 'in_progress') { $cntRunning++; }
    if (!empty($a['preferred_date']) && $a['preferred_date'] === date('Y-m-d')) { $cntToday++; }
}
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) $user['name']))[0] ?: 'there';
$serviceIcons = ['cleaning' => 'bi-house-heart-fill', 'medical_courier' => 'bi-heart-pulse-fill', 'nemt' => 'bi-truck'];

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#1A2B48">
<title>My Assignments — MAHE'S SERVICES</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700&display=swap" rel="stylesheet">
<link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="../assets/css/admin-select.css?v=1797848104" rel="stylesheet">
<style>:root{--cs-accent:#1A2B48;--cs-ring:rgba(26,43,72,.14);--cs-border:#d9dde4;--cs-radius:10px;--cs-selected:#E7EDF6;--cs-hover:#F1F5FA;} .startbox .cselect{margin:0 0 10px;font-size:15px;} .startbox .cselect__trigger{min-height:48px;}</style>
<style>
  :root{--navy:#1A2B48;--navy-d:#0F1B33;--gold:#C5A048;--bg:#f2f4f8;--line:#e6e8ec;--muted:#6b7280;}
  *{box-sizing:border-box;}
  body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--bg);margin:0;color:#1D2733;-webkit-text-size-adjust:100%;}
  .hero{background:linear-gradient(145deg,var(--navy),var(--navy-d));color:#fff;padding:16px 16px 70px;}
  .hero-in{max-width:720px;margin:0 auto;}
  .bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
  .brand{display:flex;align-items:center;gap:10px;font-family:'Montserrat',sans-serif;font-weight:700;font-size:14px;line-height:1.2;}
  .brand img{width:36px;height:36px;border-radius:50%;border:2px solid var(--gold);object-fit:cover;background:#fff;}
  .brand small{display:block;font-weight:500;font-size:11px;color:rgba(255,255,255,.6);}
  a.logout{color:#fff;text-decoration:none;font-size:13px;font-weight:600;background:rgba(255,255,255,.12);border-radius:100px;padding:8px 14px;display:inline-flex;align-items:center;gap:6px;}
  a.logout:hover{background:rgba(255,255,255,.2);}
  .hero-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
  a.msgs{position:relative;color:#fff;text-decoration:none;font-size:13px;font-weight:600;background:var(--gold);color:var(--navy);border-radius:100px;padding:8px 14px;display:inline-flex;align-items:center;gap:6px;}
  a.msgs .dot{display:none;background:#d92d20;color:#fff;border-radius:100px;font-size:11px;font-weight:700;padding:1px 7px;}
  a.msgs .dot.show{display:inline-block;}
  .hello{margin:26px 0 0;font-family:'Montserrat',sans-serif;}
  .hello small{display:block;font-size:13px;color:var(--gold);font-weight:600;letter-spacing:.5px;}
  .hello h1{margin:2px 0 0;font-size:25px;font-weight:700;}
  .wrap{max-width:720px;margin:-48px auto 0;padding:0 16px 48px;}
  .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px;}
  .stat{background:#fff;border-radius:14px;padding:14px 12px;text-align:center;box-shadow:0 6px 18px rgba(26,43,72,.10);}
  .stat b{display:block;font-family:'Montserrat',sans-serif;font-size:24px;color:var(--navy);line-height:1.1;}
  .stat span{font-size:11.5px;color:var(--muted);font-weight:600;}
  .privacy{display:flex;gap:10px;align-items:flex-start;background:#fff;border:1px solid #d6e2f5;border-left:4px solid var(--gold);color:#3a4a63;border-radius:12px;padding:11px 14px;font-size:12.5px;line-height:1.5;margin-bottom:16px;}
  .privacy i{color:var(--navy);font-size:16px;margin-top:1px;}
  .privacy b{color:var(--navy);}
  .section-t{font-family:'Montserrat',sans-serif;font-size:13px;font-weight:700;color:var(--navy);text-transform:uppercase;letter-spacing:1px;margin:6px 2px 10px;}
  .card{background:#fff;border:1px solid var(--line);border-left:5px solid #cfd5df;border-radius:16px;padding:18px;box-shadow:0 2px 12px rgba(26,43,72,.06);margin-bottom:16px;min-width:0;}
  .card.st-assigned{border-left-color:var(--gold);}
  .card.st-in_progress{border-left-color:#1f9d6b;}
  .card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;}
  .svc-wrap{display:flex;gap:12px;align-items:center;min-width:0;}
  .svc-ico{width:44px;height:44px;border-radius:12px;background:rgba(26,43,72,.08);color:var(--navy);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
  .ref{font-size:11.5px;letter-spacing:.06em;color:var(--muted);font-weight:700;text-transform:uppercase;}
  .svc{font-family:'Montserrat',sans-serif;font-size:17px;font-weight:700;color:var(--navy);margin:1px 0 0;}
  .badge{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;padding:5px 12px;border-radius:100px;font-weight:700;background:#fdf3d8;color:#8a6a14;white-space:nowrap;}
  .badge::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor;}
  .badge.in_progress{background:#d9f2e6;color:#0f5132;}
  .facts{display:grid;grid-template-columns:1fr 1fr;gap:14px 16px;margin:18px 0 4px;padding-top:16px;border-top:1px solid #f0f1f4;}
  .fact{min-width:0;}
  .fact.full{grid-column:1 / -1;}
  .fact dt{font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#8b93a1;margin:0 0 4px;}
  .fact dt i{color:var(--gold);margin-right:3px;}
  .fact dd{margin:0;font-size:14.5px;color:#1D2733;overflow-wrap:anywhere;}
  .notes{background:#f8f9fb;border-radius:10px;padding:11px 13px;font-size:14px;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere;}
  .maplink{display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:13px;font-weight:700;color:var(--navy);text-decoration:none;background:rgba(197,160,72,.16);border-radius:100px;padding:6px 13px;}
  .actions{display:flex;gap:10px;margin-top:18px;flex-wrap:wrap;}
  .actions form{flex:1 1 200px;margin:0;}
  .btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:48px;border-radius:12px;border:0;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;padding:0 16px;font-family:inherit;margin:0;}
  .btn-primary{background:linear-gradient(135deg,var(--navy),#2d4a7c);color:#fff;box-shadow:0 6px 14px rgba(26,43,72,.25);}
  .btn-done{background:#1f9d6b;color:#fff;box-shadow:0 6px 14px rgba(31,157,107,.28);}
  .btn-call{flex:1 1 200px;background:#fff;color:var(--navy);border:1.5px solid var(--navy);}
  .btn-call.off{color:#9aa1ad;border-color:#dfe2e8;cursor:not-allowed;font-size:13px;font-weight:600;text-align:center;}
  .timerbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:16px 0 0;padding:13px 15px;background:#f4f7fb;border:1px solid #e1e8f3;border-radius:12px;}
  .timerbar small{display:block;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#8b93a1;margin-bottom:3px;}
  .startbox{margin-top:16px;padding:15px;background:#faf6ea;border:1px solid #efe3bf;border-radius:12px;}
  .startbox label{display:block;font-size:12.5px;font-weight:700;color:#4b5563;margin-bottom:6px;}
  .startbox select{width:100%;min-height:48px;border:1px solid #d9dde4;border-radius:10px;padding:0 12px;font:inherit;font-size:15px;background:#fff;margin:0 0 10px;}
  .startbox p{margin:9px 0 0;font-size:12px;color:var(--muted);line-height:1.45;}
  .empty{color:#899;font-size:14px;text-align:center;padding:30px 10px;}
  .empty i{display:block;font-size:34px;color:var(--gold);margin-bottom:8px;}
  .msg{padding:11px 14px;border-radius:12px;font-size:13px;margin-bottom:14px;box-shadow:0 2px 8px rgba(0,0,0,.05);}
  .msg.ok{background:#d1f2ea;color:#0f5132;}
  .msg.err{background:#f8d7da;color:#842029;}
  @media (max-width:480px){
    .hello h1{font-size:22px;}
    .facts{grid-template-columns:1fr;}
    .actions{flex-direction:column;}
    .actions form,.btn-call{flex:1 1 auto;width:100%;}
    .card{padding:15px;}
    .brand small{display:none;}
  }
</style>
</head>
<body>
<header class="hero">
  <div class="hero-in">
    <div class="bar">
      <div class="brand"><img src="../assets/img/logo-mahe.jpeg" alt=""><div>MAHE'S SERVICES<small>Operator portal</small></div></div>
      <div class="hero-actions">
        <a class="msgs" href="messages.php"><i class="bi bi-chat-dots-fill"></i> Messages <span class="dot<?= $staffUnread > 0 ? ' show' : '' ?>" id="staffDot"><?= (int) $staffUnread ?></span></a>
        <a class="logout" href="password.php" title="Change my password" aria-label="Change my password"><i class="bi bi-key"></i></a>
        <a class="logout" href="../admin/logout.php"><i class="bi bi-box-arrow-right"></i> Log out</a>
      </div>
    </div>
    <div class="hello"><small><?= mahe_e($greeting) ?></small><h1><?= mahe_e($firstName) ?></h1></div>
  </div>
</header>

<div class="wrap">
  <div class="stats">
    <div class="stat"><b><?= (int) $cntReady ?></b><span>Ready to start</span></div>
    <div class="stat"><b><?= (int) $cntRunning ?></b><span>In progress</span></div>
    <div class="stat"><b><?= (int) $cntToday ?></b><span>Scheduled today</span></div>
  </div>

  <div class="privacy">
    <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
    <div><b>Client privacy.</b> Client names and phone numbers are never shown here. To reach the client or ask about a job, use <b>Call dispatch</b> or <a href="messages.php" style="color:var(--navy);font-weight:700;">message the office</a> and our team will help.</div>
  </div>

  <?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

  <div class="section-t">My assignments</div>

  <?php if (!$assignments): ?>
    <div class="card"><div class="empty"><i class="bi bi-inbox"></i>No active assignments right now.<br>New jobs will appear here as soon as dispatch assigns them.</div></div>
  <?php endif; ?>

  <?php foreach ($assignments as $b):
      $service = $serviceLabels[$b['service_slug']] ?? ucwords(str_replace('_', ' ', (string) $b['service_slug']));
      $cleaningType = $b['cleaning_type_slug'] ? ucwords(str_replace(['_', '-'], ' ', (string) $b['cleaning_type_slug'])) : '';
      $place = trim(implode(' — ', array_filter([(string) ($b['address'] ?? ''), (string) ($b['area'] ?? '')])));
      $when = $b['preferred_date'] ? date('D, M j, Y', strtotime((string) $b['preferred_date'])) : 'Not specified';
      ?>
    <div class="card st-<?= mahe_e($b['status']) ?>">
      <div class="card-head">
        <div class="svc-wrap">
          <span class="svc-ico"><i class="bi <?= mahe_e($serviceIcons[$b['service_slug']] ?? 'bi-briefcase-fill') ?>"></i></span>
          <div>
            <div class="ref"><?= mahe_e($b['reference']) ?></div>
            <h2 class="svc"><?= mahe_e($service) ?></h2>
          </div>
        </div>
        <span class="badge <?= mahe_e($b['status']) ?>"><?= mahe_e($statusLabels[$b['status']] ?? str_replace('_', ' ', $b['status'])) ?></span>
      </div>

      <dl class="facts">
        <div class="fact"><dt><i class="bi bi-calendar3"></i> Date</dt><dd><?= mahe_e($when) ?></dd></div>
        <div class="fact"><dt><i class="bi bi-truck-front"></i> Vehicle</dt><dd><?= mahe_e($b['vehicle_identifier'] ?: 'Not set') ?></dd></div>
        <?php if ($cleaningType): ?><div class="fact full"><dt><i class="bi bi-building"></i> Type of space</dt><dd><?= mahe_e($cleaningType) ?></dd></div><?php endif; ?>
        <div class="fact full">
          <dt><i class="bi bi-geo-alt"></i> Location</dt>
          <dd><?= $place !== '' ? mahe_e($place) : 'Not provided — ask dispatch' ?></dd>
          <?php if (!empty($b['address'])): ?>
            <a class="maplink" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode(trim((string) $b['address'] . ' ' . (string) ($b['area'] ?? '') . ' BC Canada')) ?>" target="_blank" rel="noopener"><i class="bi bi-cursor-fill"></i> Open in Maps</a>
          <?php endif; ?>
        </div>
        <?php if (trim((string) $b['details']) !== ''): ?>
          <div class="fact full"><dt><i class="bi bi-journal-text"></i> Job notes</dt><dd><div class="notes"><?= mahe_e($b['details']) ?></div></dd></div>
        <?php endif; ?>
      </dl>

      <?php mahe_render_attachments(Booking::getAttachments((int) $b['id']), '../admin/download.php', true); ?>

      <?php if ($b['status'] === 'assigned'): ?>
        <form method="post" class="startbox">
          <?= mahe_csrf_field() ?>
          <input type="hidden" name="action" value="start">
          <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
          <label for="eta-<?= (int) $b['id'] ?>">How long will this job take?</label>
          <select id="eta-<?= (int) $b['id'] ?>" name="eta_minutes">
            <?php $defaultEta = JobTimer::defaultEta((string) $b['service_slug']); ?>
            <?php foreach (JobTimer::etaOptions() as $mins): ?>
              <option value="<?= (int) $mins ?>" <?= $mins === $defaultEta ? 'selected' : '' ?>><?= mahe_e(JobTimer::formatMinutes($mins)) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary"><i class="bi bi-play-fill"></i> Start job</button>
          <p>The timer starts now and a chat opens so you and the client can stay in touch. Dispatch can see the timer.</p>
        </form>
      <?php else: ?>
        <div class="timerbar">
          <div><small><i class="bi bi-stopwatch"></i> Time on this job</small><?php mahe_job_timer($b['seconds_left'] !== null ? (int) $b['seconds_left'] : null); ?></div>
          <?php if ($b['eta_minutes']): ?><div style="font-size:12px;color:#6b7280;">Estimated: <?= mahe_e(JobTimer::formatMinutes((int) $b['eta_minutes'])) ?></div><?php endif; ?>
        </div>

        <?php mahe_chat_widget((int) $b['id'], '../api/chat.php', ["I'm on my way", "I've arrived", 'Running a little late', 'Job is going well'], true, 'Chat with client'); ?>
      <?php endif; ?>

      <div class="actions">
        <?php if ($dispatchTel !== ''): ?>
          <a class="btn btn-call" href="tel:<?= mahe_e($dispatchTel) ?>"><i class="bi bi-telephone-fill"></i> Call dispatch</a>
        <?php else: ?>
          <span class="btn btn-call off">Dispatch number not set yet</span>
        <?php endif; ?>
        <?php if ($b['status'] === 'in_progress'): ?>
          <form method="post" onsubmit="return confirm('Mark this job as completed? The chat will close.');">
            <?= mahe_csrf_field() ?>
            <input type="hidden" name="action" value="complete">
            <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
            <button type="submit" class="btn btn-done"><i class="bi bi-check2-circle"></i> Mark as completed</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<script>
/* Keep the red unread count on the Messages button up to date. */
(function () {
  var dot = document.getElementById('staffDot');
  if (!dot) return;
  function tick() {
    if (document.hidden) return;
    fetch('../api/staff-chat.php?action=summary&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.ok) return;
        dot.textContent = String(d.total);
        dot.classList.toggle('show', d.total > 0);
      })
      .catch(function () {});
  }
  setInterval(tick, 20000);
})();
</script>
<script src="../assets/js/admin-select.js?v=1797848104" defer></script>
</body>
</html>
