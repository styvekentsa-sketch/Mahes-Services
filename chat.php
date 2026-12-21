<?php

declare(strict_types=1);

/**
 * The client's private chat page — reached from the link emailed when the
 * job starts (chat.php?t=<token>). No account or password: the long random
 * token is the key. The page only ever shows the reference, the status and
 * the conversation.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/classes/BookingChat.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$token = (string) ($_GET['t'] ?? '');
$booking = null;

try {
    $booking = BookingChat::findByToken($token);
} catch (Throwable $e) {
    error_log('[MAHE chat page] ' . $e->getMessage());
}

$serviceNames = ['cleaning' => 'Professional Cleaning', 'medical_courier' => 'Medical Courier', 'nemt' => 'Patient Transport'];
$statusText = [
    'assigned' => 'Your team member has been assigned',
    'in_progress' => 'Your job is under way',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];
$open = $booking ? BookingChat::isOpen($booking) : false;
$hasMap = $booking && in_array($booking['service_slug'], ['medical_courier', 'nemt'], true);

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>Chat with your team — MAHE'S SERVICES</title>
<?php if ($hasMap): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""><?php endif; ?>
<style>
  @font-face{font-family:Inter;font-style:normal;font-weight:100 900;font-display:swap;src:url("assets/fonts/inter-latin.woff2") format("woff2");}
  *{box-sizing:border-box;}
  html,body{height:100%;margin:0;}
  body{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:#f3f4f7;color:#1D2733;-webkit-text-size-adjust:100%;}
  .app{display:flex;flex-direction:column;height:100%;max-width:640px;margin:0 auto;background:#fff;box-shadow:0 0 30px rgba(20,33,58,.08);}
  header{background:#14213A;color:#fff;padding:14px 16px;padding-top:max(14px,env(safe-area-inset-top));}
  .brand{font-weight:800;letter-spacing:.04em;font-size:15px;}
  .brand span{color:#A8843A;}
  .sub{display:flex;justify-content:space-between;gap:10px;align-items:center;margin-top:8px;flex-wrap:wrap;}
  .svc{font-size:13px;color:rgba(255,255,255,.8);}
  .pill{font-size:11.5px;font-weight:700;background:#A8843A;color:#14213A;padding:4px 11px;border-radius:100px;}
  .pill.done{background:#d1f2ea;color:#0f5132;}
  #mapBox{display:none;position:relative;flex:0 0 auto;height:34vh;min-height:190px;max-height:300px;background:#e8ecf3;border-bottom:1px solid #dfe3ea;}
  #mapBox.on{display:block;}
  #map{position:absolute;inset:0;}
  #mapMsg{position:absolute;left:10px;right:10px;bottom:10px;z-index:500;background:rgba(20,33,58,.92);color:#fff;font-size:12.5px;padding:7px 12px;border-radius:10px;text-align:center;}
  #msgs{flex:1;min-height:0;overflow-y:auto;padding:14px;background:#f3f4f7;display:flex;flex-direction:column;gap:9px;-webkit-overflow-scrolling:touch;}
  .empty{margin:auto;text-align:center;color:#8b93a1;font-size:14px;padding:0 20px;}
  .cm{max-width:84%;display:flex;flex-direction:column;gap:2px;}
  .cm.mine{align-self:flex-end;align-items:flex-end;}
  .cm.sys{align-self:center;max-width:94%;align-items:center;}
  .who{font-size:11px;font-weight:700;color:#6b7280;padding:0 4px;}
  .bubble{background:#fff;border:1px solid #e6e8ec;border-radius:16px 16px 16px 4px;padding:9px 13px;font-size:15px;line-height:1.4;white-space:pre-wrap;overflow-wrap:anywhere;}
  .cm.mine .bubble{background:#14213A;border-color:#14213A;color:#fff;border-radius:16px 16px 4px 16px;}
  .cm.sys .bubble{background:#e8ecf3;border-color:#e8ecf3;color:#445;font-size:13px;text-align:center;border-radius:12px;}
  .bubble a{color:inherit;font-weight:700;text-decoration:underline;}
  .tm{font-size:10.5px;color:#9aa1ad;padding:0 4px;}
  #hint{padding:6px 14px 0;font-size:12.5px;color:#b42318;min-height:18px;background:#fff;}
  form{display:flex;gap:8px;align-items:flex-end;padding:8px 12px;padding-bottom:max(12px,env(safe-area-inset-bottom));background:#fff;border-top:1px solid #eef0f3;}
  textarea{flex:1;min-width:0;resize:none;border:1px solid #d9dde4;border-radius:12px;padding:11px 13px;font:inherit;font-size:16px;max-height:120px;}
  button{flex-shrink:0;min-height:46px;border:0;border-radius:12px;background:#14213A;color:#fff;font-weight:700;font-size:15px;padding:0 20px;cursor:pointer;font-family:inherit;}
  button:disabled{opacity:.5;}
  .note{padding:0 14px 8px;font-size:11.5px;color:#8b93a1;background:#fff;text-align:center;}
  .closed{padding:16px;text-align:center;font-size:14px;color:#6b7280;background:#fff;border-top:1px solid #eef0f3;}
  .invalid{max-width:460px;margin:80px auto;padding:0 22px;text-align:center;}
  .invalid h1{font-size:21px;color:#14213A;}
  .invalid p{color:#6b7280;line-height:1.55;}
</style>
</head>
<body>
<?php if (!$booking): ?>
  <div class="invalid">
    <h1>This chat link isn&rsquo;t valid</h1>
    <p>The link may be incomplete, or the job may have been cancelled. Please use the link from your latest email, or contact MAHE&rsquo;S SERVICES directly and we&rsquo;ll be happy to help.</p>
  </div>
<?php else: ?>
  <div class="app">
    <header>
      <div class="brand">MAHE&rsquo;S <span>SERVICES</span></div>
      <div class="sub">
        <div class="svc"><?= mahe_e($serviceNames[$booking['service_slug']] ?? 'Your service') ?> &middot; Ref <?= mahe_e($booking['reference']) ?></div>
        <div class="pill <?= $open ? '' : 'done' ?>" id="statusPill"><?= mahe_e($statusText[$booking['status']] ?? 'In progress') ?></div>
      </div>
    </header>

    <?php if ($hasMap): ?>
    <div id="mapBox" aria-label="Live vehicle location"><div id="map"></div><div id="mapMsg">Your vehicle&rsquo;s live location will appear here.</div></div>
    <?php endif; ?>

    <div id="msgs" aria-live="polite"><div class="empty">Loading your conversation&hellip;</div></div>

    <div id="hint" role="status"></div>
    <div class="note">For your privacy, please don&rsquo;t share payment or health-card numbers here.</div>
    <form id="form" <?= $open ? '' : 'style="display:none;"' ?>>
      <textarea id="text" rows="1" maxlength="1000" placeholder="Write a message&hellip;" aria-label="Message"></textarea>
      <button type="submit" id="sendBtn">Send</button>
    </form>
    <div class="closed" id="closed" <?= $open ? 'style="display:none;"' : '' ?>>This job is finished, so the chat is now closed. Thank you for choosing MAHE&rsquo;S SERVICES.</div>
  </div>

<script>
(function () {
  var token = <?= json_encode($token) ?>;
  var api = 'api/chat.php';
  var list = document.getElementById('msgs');
  var form = document.getElementById('form');
  var text = document.getElementById('text');
  var sendBtn = document.getElementById('sendBtn');
  var hint = document.getElementById('hint');
  var closedBox = document.getElementById('closed');
  var pill = document.getElementById('statusPill');
  var labels = { assigned: 'Your team member has been assigned', in_progress: 'Your job is under way', completed: 'Completed', cancelled: 'Cancelled' };
  var lastId = 0, busy = false;

  function bubble(m) {
    var wrap = document.createElement('div');
    wrap.className = 'cm' + (m.mine ? ' mine' : '') + (m.system ? ' sys' : '');
    if (!m.system) {
      var who = document.createElement('div');
      who.className = 'who';
      who.textContent = m.who;
      wrap.appendChild(who);
    }
    var b = document.createElement('div');
    b.className = 'bubble';
    if (m.kind === 'location') {
      var a = document.createElement('a');
      a.href = 'https://www.google.com/maps?q=' + encodeURIComponent(m.body);
      a.target = '_blank';
      a.rel = 'noopener';
      a.textContent = '📍 Live location — open in Maps';
      b.appendChild(a);
    } else {
      b.textContent = m.body;
    }
    wrap.appendChild(b);
    var tm = document.createElement('div');
    tm.className = 'tm';
    tm.textContent = m.time;
    wrap.appendChild(tm);
    return wrap;
  }

  function apply(d) {
    var first = lastId === 0;
    var intro = list.querySelector('.empty');
    if (intro && (d.messages.length || !first)) intro.remove();
    if (first && !d.messages.length && intro) intro.textContent = 'No messages yet. Your team member will message you here.';

    var near = list.scrollHeight - list.scrollTop - list.clientHeight < 90;
    d.messages.forEach(function (m) {
      if (m.id <= lastId) return;
      lastId = m.id;
      list.appendChild(bubble(m));
    });
    if (near || first) list.scrollTop = list.scrollHeight;

    form.style.display = d.open ? '' : 'none';
    closedBox.style.display = d.open ? 'none' : '';
    if (labels[d.status]) pill.textContent = labels[d.status];
    pill.classList.toggle('done', !d.open);
  }

  function url() { return api + '?action=poll&t=' + encodeURIComponent(token) + '&after=' + lastId; }

  function poll() {
    return fetch(url())
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.ok) { hint.textContent = ''; apply(d); } else { hint.textContent = d.error || ''; } })
      .catch(function () {});
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var v = text.value.trim();
    if (!v || busy) return;
    busy = true;
    sendBtn.disabled = true;
    var body = new URLSearchParams();
    body.set('action', 'send');
    body.set('t', token);
    body.set('after', String(lastId));
    body.set('body', v);
    fetch(api, { method: 'POST', body: body })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        busy = false;
        sendBtn.disabled = false;
        if (!d.ok) { hint.textContent = d.error || 'Could not send your message.'; return; }
        hint.textContent = '';
        text.value = '';
        text.style.height = '';
        apply(d);
      })
      .catch(function () { busy = false; sendBtn.disabled = false; hint.textContent = 'Connection problem. Please try again.'; });
  });

  text.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true })); }
  });
  text.addEventListener('input', function () {
    text.style.height = 'auto';
    text.style.height = Math.min(text.scrollHeight, 120) + 'px';
  });

  poll();
  (function loop() { if (!document.hidden) poll(); setTimeout(loop, 4000); })();
})();
</script>
<?php if ($hasMap): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
  var box = document.getElementById('mapBox');
  var msg = document.getElementById('mapMsg');
  var token = <?= json_encode($token) ?>;
  var map = null, marker = null, centred = false;

  function ago(iso) {
    var t = Date.parse(iso);
    if (!t) return '';
    var s = Math.max(0, Math.round((Date.now() - t) / 1000));
    if (s < 60) return 'just now';
    if (s < 3600) return Math.round(s / 60) + ' min ago';
    return Math.round(s / 3600) + ' h ago';
  }

  function show(p) {
    if (typeof L === 'undefined') {
      msg.innerHTML = '';
      var a = document.createElement('a');
      a.href = 'https://www.google.com/maps?q=' + p.lat + ',' + p.lng;
      a.target = '_blank'; a.rel = 'noopener'; a.style.color = '#fff';
      a.textContent = 'Open your vehicle’s location in Maps';
      msg.appendChild(a);
      return;
    }
    if (!map) {
      map = L.map('map', { zoomControl: true }).setView([p.lat, p.lng], 15);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
      marker = L.marker([p.lat, p.lng]).addTo(map);
      centred = true;
    } else {
      marker.setLatLng([p.lat, p.lng]);
      map.panTo([p.lat, p.lng]);
    }
    msg.textContent = 'Your vehicle · updated ' + (ago(p.updated_at) || 'just now');
    setTimeout(function () { map.invalidateSize(); }, 50);
  }

  function tick() {
    if (document.hidden) return;
    fetch('api/chat.php?action=position&t=' + encodeURIComponent(token))
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) return;
        if (d.available && d.position) { box.classList.add('on'); show(d.position); }
        else if (box.classList.contains('on')) { msg.textContent = 'Waiting for the vehicle\u2019s latest location…'; }
      })
      .catch(function () {});
  }
  tick();
  setInterval(tick, 10000);
})();
</script>
<?php endif; ?>
<?php endif; ?>
</body>
</html>
