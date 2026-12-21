<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../includes/chat_widget.php';
require_once __DIR__ . '/../classes/JobTimer.php';
require_once __DIR__ . '/../classes/BookingChat.php';
require_once __DIR__ . '/../classes/Vehicle.php';


if (isset($_GET['status'])) {
    // Same login rule as the page, but answer with JSON instead of a redirect
    // so the page can tell the user their session changed.
    $current = mahe_current_user();
    if ($current === null || !in_array($current['role'], [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'session']);
        exit;
    }
}

// Lightweight JSON used by this page to stay in sync without reloading:
// which of the listed jobs are still running (and their time left), and
// what happened to the ones that are not (completed, cancelled, reassigned).
if (isset($_GET['status'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $ids = array_values(array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? ''))), static fn($i) => $i > 0));
    $running = [];
    $ended = [];

    foreach (JobTimer::liveJobs() as $row) {
        $running[(int) $row['id']] = $row['seconds_left'] === null ? null : (int) $row['seconds_left'];
    }

    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::pdo()->prepare("SELECT id, status FROM bookings WHERE id IN ({$in})");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            if (!array_key_exists((int) $row['id'], $running)) {
                $ended[(int) $row['id']] = (string) $row['status'];
            }
        }
    }

    echo json_encode(['ok' => true, 'running' => (object) $running, 'ended' => (object) $ended, 'count' => count($running)]);
    exit;
}
$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    try {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'start_timer') {
            JobTimer::startManual($bookingId, (int) ($_POST['minutes'] ?? 0));
            $flash = 'Timer started.';
        } elseif ($action === 'extend') {
            JobTimer::extend($bookingId, (int) ($_POST['minutes'] ?? 0));
            $flash = 'Time extended.';
        } elseif ($action === 'reassign') {
            $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
            JobTimer::reassign(
                $bookingId,
                (int) ($_POST['operator_id'] ?? 0),
                $vehicleId > 0 ? $vehicleId : null,
                (int) $user['id'],
                mahe_post_text('message', 1000)
            );
            $flash = 'Job reassigned. The new operator can now start it, and the client has been messaged.';
        }
    } catch (Throwable $e) {
        error_log('[MAHE live jobs] ' . $e->getMessage());
        $flash = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Something went wrong. Please try again.';
        $flashType = 'err';
    }
}

$jobs = JobTimer::liveJobs();
$operators = User::listActiveByRole(User::ROLE_OPERATOR);
$vehicles = Vehicle::listActive();
$templates = JobTimer::config()['reassure_templates'] ?? [];

$overdue = 0;
$soon = 0;
foreach ($jobs as $j) {
    if ($j['seconds_left'] === null) {
        continue;
    }
    if ((int) $j['seconds_left'] < 0) {
        $overdue++;
    } elseif ((int) $j['seconds_left'] < 600) {
        $soon++;
    }
}

$serviceNames = ['cleaning' => 'Professional Cleaning', 'medical_courier' => 'Medical Courier', 'nemt' => 'Patient Transport'];

mahe_admin_head('Live Jobs', 'live_jobs', $user);
?>
<style>
  .lj-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,430px),1fr));gap:18px;align-items:start;}
  .lj-card{margin:0;}
  .lj-card.is-ended{opacity:.78;}
  .lj-card.is-ended .lj-actions form,.lj-card.is-ended .lj-reassign,.lj-card.is-ended .btn-call-op{display:none;}
  .lj-endnote{margin:12px 0 0;padding:10px 14px;border-radius:10px;background:#d1f2ea;color:#0f5132;font-size:13px;font-weight:600;}
  .lj-card.is-over{border-color:#f1a9a0;box-shadow:0 0 0 3px rgba(217,45,32,.08);}
  .lj-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;}
  .lj-ref{font-size:11.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);text-decoration:none;}
  .lj-svc{font-size:16px;font-weight:700;color:var(--navy);margin:2px 0 0;font-family:'Montserrat',sans-serif;}
  .lj-facts{display:grid;grid-template-columns:1fr 1fr;gap:10px 16px;margin:14px 0 0;}
  .lj-facts div{min-width:0;}
  .lj-facts dt{font-size:10.5px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#8b93a1;margin:0 0 2px;}
  .lj-facts dd{margin:0;font-size:13.5px;overflow-wrap:anywhere;}
  .lj-facts .full{grid-column:1 / -1;}
  .lj-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;align-items:center;}
  .lj-actions form{margin:0;}
  .lj-actions .btn,.lj-actions button{padding:8px 13px;font-size:12.5px;}
  .btn-call-op{background:#fff;color:var(--navy);border:1.5px solid var(--navy);}
  .btn-call-op:hover{background:#eef1f6;}
  .is-over .btn-call-op{background:#d92d20;border-color:#d92d20;color:#fff;}
  .is-over .btn-call-op:hover{background:#b42318;}
  .btn-ghost{background:#eef1f6;color:var(--navy);}
  .btn-ghost:hover{background:#e1e6ef;}
  .lj-reassign{margin-top:12px;border:1px solid var(--border);border-radius:10px;background:#fafbfc;}
  .lj-reassign summary{cursor:pointer;padding:10px 14px;font-size:13px;font-weight:700;color:var(--navy);list-style:none;}
  .lj-reassign summary::-webkit-details-marker{display:none;}
  .lj-reassign form{padding:0 14px 14px;display:grid;gap:8px;}
  .lj-reassign select,.lj-reassign textarea{width:100%;}
  .lj-reassign label{font-size:11.5px;font-weight:700;color:#4b5563;}
  .lj-note{font-size:12px;color:var(--muted);margin:0;}
  .lj-banner{display:flex;gap:10px;align-items:center;background:#fde2e4;color:#8f1d14;border:1px solid #f5b5ae;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:13.5px;font-weight:600;}
  @media (max-width:480px){.lj-facts{grid-template-columns:1fr;}}
</style>

<div class="page-head">
  <h1>Live Jobs</h1>
  <span id="lj-live" style="font-size:12.5px;color:var(--muted);" title="Live Jobs sync v3">&#9679; Connecting&hellip;</span>
</div>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<?php if ($overdue > 0): ?>
  <div class="lj-banner" id="lj-banner"><i class="bi bi-exclamation-triangle-fill"></i>
    <span id="lj-banner-text"><?= (int) $overdue ?> job<?= $overdue === 1 ? ' is' : 's are' ?> past the estimated time.</span> Call the operator to check in, extend the time, or reassign the job.
  </div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat"><div class="icon"><i class="bi bi-stopwatch"></i></div><div><div class="num" id="stat-running"><?= count($jobs) ?></div><div class="label">Jobs in progress</div></div></div>
  <div class="stat"><div class="icon" style="background:#fde2e4;color:#b42318;"><i class="bi bi-exclamation-octagon"></i></div><div><div class="num" id="stat-overdue"><?= (int) $overdue ?></div><div class="label">Overdue</div></div></div>
  <div class="stat"><div class="icon" style="background:#fff1d6;color:#8a5a00;"><i class="bi bi-hourglass-split"></i></div><div><div class="num" id="stat-soon"><?= (int) $soon ?></div><div class="label">Due in under 10 min</div></div></div>
</div>

<?php if (!$jobs): ?>
  <div class="card"><div class="empty">No jobs are running right now. When an operator taps <strong>Start job</strong>, it appears here with a live timer.</div></div>
<?php endif; ?>

<div class="lj-grid">
<?php foreach ($jobs as $j):
    $left = $j['seconds_left'] === null ? null : (int) $j['seconds_left'];
    $isOver = $left !== null && $left < 0;
    $opTel = preg_replace('/[^\d+]/', '', (string) ($j['operator_phone'] ?? ''));
    $clientTel = preg_replace('/[^\d+]/', '', (string) ($j['customer_phone'] ?? ''));
    $chatLink = $j['chat_token'] ? BookingChat::chatUrl((string) $j['chat_token']) : '';
    $place = trim(implode(' — ', array_filter([(string) ($j['address'] ?? ''), (string) ($j['area'] ?? '')])));
    ?>
  <div class="card lj-card <?= $isOver ? 'is-over' : '' ?>" data-job-id="<?= (int) $j['id'] ?>">
    <div class="lj-head">
      <div>
        <a class="lj-ref" href="booking-details.php?id=<?= (int) $j['id'] ?>"><?= mahe_e($j['reference']) ?> &rarr;</a>
        <div class="lj-svc"><?= mahe_e($serviceNames[$j['service_slug']] ?? $j['service_slug']) ?></div>
      </div>
      <?php mahe_job_timer($left); ?>
    </div>

    <dl class="lj-facts">
      <div><dt>Operator</dt><dd><?= mahe_e($j['operator_name'] ?: 'Unassigned') ?><?= $j['operator_phone'] ? '<br><span style="color:var(--muted);font-size:12px;">' . mahe_e($j['operator_phone']) . '</span>' : '' ?></dd></div>
      <div><dt>Client</dt><dd><?= mahe_e($j['customer_name']) ?><?= $j['customer_phone'] ? '<br><span style="color:var(--muted);font-size:12px;">' . mahe_e($j['customer_phone']) . '</span>' : '' ?></dd></div>
      <div><dt>Started</dt><dd><?= $j['started_at'] ? mahe_e(date('g:i A', strtotime((string) $j['started_at']))) : '—' ?></dd></div>
      <div><dt>Estimated</dt><dd><?= $j['eta_minutes'] ? mahe_e(JobTimer::formatMinutes((int) $j['eta_minutes'])) : '—' ?></dd></div>
      <?php if ($j['vehicle_identifier']): ?><div><dt>Vehicle</dt><dd><?= mahe_e($j['vehicle_identifier']) ?></dd></div><?php endif; ?>
      <?php if ($place !== ''): ?><div class="full"><dt>Location</dt><dd><?= mahe_e($place) ?></dd></div><?php endif; ?>
    </dl>

    <div class="lj-actions">
      <?php if ($opTel !== ''): ?>
        <a class="btn btn-call-op" href="tel:<?= mahe_e($opTel) ?>"><i class="bi bi-telephone-fill"></i> Call operator</a>
      <?php else: ?>
        <span class="lj-note">No phone saved for this operator &mdash; add one on the Operators page.</span>
      <?php endif; ?>
      <?php if ($clientTel !== ''): ?><a class="btn btn-ghost" href="tel:<?= mahe_e($clientTel) ?>"><i class="bi bi-person-lines-fill"></i> Call client</a><?php endif; ?>
      <?php if ($left === null): ?>
        <form method="post" style="display:flex;gap:6px;align-items:center;">
          <?= mahe_csrf_field() ?>
          <input type="hidden" name="action" value="start_timer">
          <input type="hidden" name="booking_id" value="<?= (int) $j['id'] ?>">
          <select name="minutes" aria-label="Minutes allowed" style="padding:7px 8px;">
            <?php foreach ([15, 30, 45, 60, 90, 120, 180] as $mins): ?>
              <option value="<?= $mins ?>" <?= $mins === 60 ? 'selected' : '' ?>><?= mahe_e(JobTimer::formatMinutes($mins)) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn-ghost"><i class="bi bi-stopwatch"></i> Start timer</button>
        </form>
      <?php else: ?>
        <?php foreach ([15, 30] as $mins): ?>
          <form method="post">
            <?= mahe_csrf_field() ?>
            <input type="hidden" name="action" value="extend">
            <input type="hidden" name="booking_id" value="<?= (int) $j['id'] ?>">
            <input type="hidden" name="minutes" value="<?= $mins ?>">
            <button type="submit" class="btn-ghost">+<?= $mins ?> min</button>
          </form>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if ($chatLink !== ''): ?>
        <button type="button" class="btn-ghost" data-copy="<?= mahe_e($chatLink) ?>"><i class="bi bi-link-45deg"></i> Copy client chat link</button>
      <?php endif; ?>
      <?php if ($j['service_slug'] === 'medical_courier'): ?>
        <a class="btn-ghost" style="text-decoration:none;" target="_blank" rel="noopener" href="<?= mahe_e(BookingChat::baseUrl() . '/tracking-courier.php?ref=' . rawurlencode((string) $j['reference'])) ?>"><i class="bi bi-geo-alt-fill"></i> Track on map</a>
      <?php elseif ($j['service_slug'] === 'nemt'): ?>
        <a class="btn-ghost" style="text-decoration:none;" href="booking-details.php?id=<?= (int) $j['id'] ?>#tracking"><i class="bi bi-geo-alt-fill"></i> Tracking link</a>
      <?php endif; ?>
    </div>

    <?php mahe_chat_widget((int) $j['id'], '../api/chat.php', ['Checking in — how is the job going?', 'Please confirm your estimated time', 'Please share your location'], false, 'Chat (client + operator)'); ?>

    <details class="lj-reassign">
      <summary><i class="bi bi-arrow-left-right"></i> Reassign to another operator</summary>
      <form method="post" onsubmit="return confirm('Reassign this job? The current operator will lose access and the client will receive the message below.');">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="reassign">
        <input type="hidden" name="booking_id" value="<?= (int) $j['id'] ?>">
        <label>New operator</label>
        <select name="operator_id" required>
          <option value="">Choose operator&hellip;</option>
          <?php foreach ($operators as $op): if ((int) $op['id'] === (int) $j['operator_id']) continue; ?>
            <option value="<?= (int) $op['id'] ?>"><?= mahe_e($op['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($j['service_slug'] !== 'cleaning'): ?>
          <label>Vehicle <span style="font-weight:400;">(blank = keep <?= mahe_e($j['vehicle_identifier'] ?: 'current') ?>)</span></label>
          <select name="vehicle_id">
            <option value="">Keep current vehicle</option>
            <?php foreach ($vehicles as $v): ?>
              <option value="<?= (int) $v['id'] ?>"><?= mahe_e($v['identifier']) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <label>Message to the client</label>
        <select class="lj-tpl" aria-label="Message template">
          <option value="">Choose a ready-made message&hellip;</option>
          <?php foreach ($templates as $key => $text): ?>
            <option value="<?= mahe_e($text) ?>"><?= mahe_e(ucfirst((string) $key)) ?></option>
          <?php endforeach; ?>
        </select>
        <textarea name="message" rows="4" maxlength="1000" placeholder="This message appears in the client's chat. Leave empty to send nothing."></textarea>
        <button type="submit">Reassign job</button>
      </form>
    </details>
  </div>
<?php endforeach; ?>
</div>

<script>
(function () {
  // Template picker fills the message box.
  document.addEventListener('change', function (e) {
    if (!e.target.classList || !e.target.classList.contains('lj-tpl')) return;
    var box = e.target.closest('form').querySelector('textarea[name=message]');
    if (box && e.target.value) box.value = e.target.value;
  });

  // Copy the client's chat link.
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-copy]') : null;
    if (!b) return;
    var link = b.getAttribute('data-copy');
    var done = function () { var t = b.innerHTML; b.textContent = 'Copied!'; setTimeout(function () { b.innerHTML = t; }, 1500); };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(link).then(done, function () { window.prompt('Copy this link:', link); });
    } else {
      window.prompt('Copy this link:', link);
    }
  });

  // A short beep when a job crosses its deadline while this page is open.
  document.addEventListener('jt-overdue', function () {
    try {
      var C = window.AudioContext || window.webkitAudioContext;
      var ctx = new C(), o = ctx.createOscillator(), g = ctx.createGain();
      o.connect(g); g.connect(ctx.destination);
      o.frequency.value = 880; g.gain.value = 0.08;
      o.start(); setTimeout(function () { o.stop(); ctx.close(); }, 450);
    } catch (err) { /* sound is optional */ }
  });


  // Stay in step with the server every few seconds: re-sync running timers,
  // and stop the timer of any job that has been completed/cancelled/reassigned.
  var endedLabels = { completed: ['Completed', 'jt-done', 'This job was completed by the operator. The timer has stopped.'],
                      cancelled: ['Cancelled', 'jt-ended', 'This job was cancelled. The timer has stopped.'],
                      assigned: ['Reassigned', 'jt-ended', 'This job was handed to another operator and is waiting to be started again.'],
                      confirmed: ['Not running', 'jt-ended', 'This job is no longer in progress.'],
                      pending: ['Not running', 'jt-ended', 'This job is no longer in progress.'] };

  function recount() {
    var cards = document.querySelectorAll('.lj-card:not(.is-ended)');
    var over = 0, soon = 0;
    cards.forEach(function (c) {
      var t = c.querySelector('.jt');
      if (!t) return;
      if (t.classList.contains('jt-over')) over++;
      else if (t.classList.contains('jt-soon')) soon++;
      c.classList.toggle('is-over', t.classList.contains('jt-over'));
    });
    var set = function (id, v) { var e = document.getElementById(id); if (e) e.textContent = v; };
    set('stat-running', cards.length); set('stat-overdue', over); set('stat-soon', soon);
    var banner = document.getElementById('lj-banner');
    if (banner) {
      banner.style.display = over > 0 ? '' : 'none';
      var bt = document.getElementById('lj-banner-text');
      if (bt) bt.textContent = over + (over === 1 ? ' job is' : ' jobs are') + ' past the estimated time.';
    }
  }

  function syncJobs() {
    if (document.hidden) return;
    var cards = document.querySelectorAll('.lj-card[data-job-id]:not(.is-ended)');
    var ids = [];
    cards.forEach(function (c) { ids.push(c.getAttribute('data-job-id')); });

    setLive('', 'Syncing…');
    fetch('live-jobs.php?status=1&ids=' + ids.join(',') + '&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: r.status === 401 ? 'session' : 'server' }; }); })
      .then(function (d) {
        var warn = document.getElementById('lj-session');
        if (!d || !d.ok) {
          setLive('bad', d && d.error === 'session' ? 'Not signed in as admin — updates paused' : 'Server problem — updates paused');
          if (d && d.error === 'session' && !warn) {
            warn = document.createElement('div');
            warn.id = 'lj-session';
            warn.className = 'lj-banner';
            warn.style.background = '#fff1d6'; warn.style.color = '#8a5a00'; warn.style.borderColor = '#f0d49a';
            warn.innerHTML = 'Live updates are paused: you were signed out, or someone signed in on this same browser (for example as an operator). <a href="login.php" style="color:inherit;text-decoration:underline;">Sign in as admin again</a>. Tip: use two different browsers to test admin and operator at the same time.';
            document.querySelector('.topbar').insertAdjacentElement('afterend', warn);
          }
          return;
        }
        if (warn) warn.remove();
        setLive('ok', 'Live · synced ' + new Date().toLocaleTimeString());
        var newJob = false;
        Object.keys(d.running).forEach(function (id) {
          var card = document.querySelector('.lj-card[data-job-id="' + id + '"]');
          if (!card) { newJob = true; return; }
          var t = card.querySelector('.jt');
          if (t && d.running[id] !== null && window.MaheLive) window.MaheLive.setLeft(t, d.running[id]);
        });
        cards.forEach(function (card) {
          var id = card.getAttribute('data-job-id');
          if (Object.prototype.hasOwnProperty.call(d.running, id)) return;
          var info = endedLabels[d.ended[id]] || ['Finished', 'jt-ended', 'This job is no longer in progress.'];
          var t = card.querySelector('.jt');
          if (t && window.MaheLive) window.MaheLive.stopTimer(t, info[0], info[1]);
          card.classList.remove('is-over');
          card.classList.add('is-ended');
          if (!card.querySelector('.lj-endnote')) {
            var note = document.createElement('p');
            note.className = 'lj-endnote';
            note.textContent = info[2];
            card.querySelector('.lj-head').insertAdjacentElement('afterend', note);
          }
        });
        recount();
        if (newJob && !document.querySelector('.chat.open') && !document.querySelector('.lj-reassign[open]')) window.location.reload();
      })
      .catch(function () { setLive('bad', 'No connection to the server — updates paused'); });
  }

  function setLive(state, text) {
    var e = document.getElementById('lj-live');
    if (!e) return;
    e.textContent = '\u25CF ' + text;
    e.style.color = state === 'ok' ? '#0f7a4d' : (state === 'bad' ? '#b42318' : '');
    e.style.fontWeight = state === 'bad' ? '700' : '';
  }

  // Check straight away, then every 5 seconds, and again the moment the admin
  // comes back to this tab/window (browsers slow down hidden tabs).
  setTimeout(syncJobs, 800);
  setInterval(syncJobs, 5000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) syncJobs(); });
  window.addEventListener('focus', syncJobs);
  setInterval(recount, 1000);

  // Refresh the board every minute, but never while someone is typing or has a chat or form open.
  setTimeout(function refresh() {
    var busy = document.querySelector('.chat.open') || document.querySelector('.lj-reassign[open]') ||
      (document.activeElement && /^(TEXTAREA|INPUT|SELECT)$/.test(document.activeElement.tagName));
    if (busy) { setTimeout(refresh, 15000); return; }
    window.location.reload();
  }, 60000);
})();
</script>
<?php
mahe_admin_foot();
