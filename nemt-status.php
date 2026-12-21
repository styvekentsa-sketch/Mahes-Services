<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

// Deliberately NOT indexed and NOT linked from anywhere on the site —
// the only way to reach a valid view of this page is the single-use
// link sent to the patient/family contact on file. See spec §7.
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Trip Status — MAHE'S SERVICES</title>
<link rel="icon" href="favicon.ico" sizes="48x48">
<link rel="icon" type="image/png" sizes="192x192" href="assets/img/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/img/icons/apple-touch-icon.png">
<meta name="theme-color" content="#14213A">
<link rel="preload" href="assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
<link href="assets/css/site.css?v=20261221" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
  body { background: var(--paper); }
  .trip { max-width: 480px; margin: 0 auto; padding: clamp(40px, 8vw, 72px) 20px; }
  .trip__logo { display: flex; justify-content: center; margin-bottom: 28px; }
  .trip__card { padding: 32px 28px; border: 1px solid var(--line); border-radius: var(--radius-lg); background: #fff; }
  .trip__card h1 { font-size: 1.5rem; letter-spacing: -0.02em; margin: 0; }
  .trip__ref { margin: 6px 0 20px; font-size: 0.875rem; color: var(--muted); }
  .trip__msg { margin: 0; color: var(--muted); text-align: center; }
  .trip__msg.err { color: #B42318; }
  .tstep { display: flex; align-items: center; gap: 14px; padding: 12px 0; border-top: 1px solid var(--line); color: var(--muted); }
  .tstep .dot { width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--line); display: flex; align-items: center; justify-content: center; font-size: 0.8125rem; font-weight: 600; flex-shrink: 0; }
  .tstep.done .dot { background: var(--gold); border-color: var(--gold); color: #fff; }
  .tstep.current { color: var(--ink); font-weight: 600; }
  .tstep.current .dot { background: var(--ink); border-color: var(--ink); color: #fff; }
  #nemt-map { height: 300px; border-radius: var(--radius); border: 1px solid var(--line); margin-top: 16px; z-index: 0; }
</style>
</head>
<body>
<main class="trip">
  <div class="trip__logo">
    <a href="./" class="brand"><img src="assets/img/icons/icon-96.png" alt="" width="40" height="40"><span>MAHE'S SERVICES</span></a>
  </div>
  <div id="content" class="trip__card">
    <p class="trip__msg">Loading trip status…</p>
  </div>
</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
  const STEPS = ['confirmed', 'assigned', 'in_progress', 'completed'];
  const LABELS = { confirmed: 'Scheduled', assigned: 'Driver Assigned', in_progress: 'Driver En Route', completed: 'Trip Completed' };
  const params = new URLSearchParams(window.location.search);
  const token = params.get('token') || '';
  const content = document.getElementById('content');
  let map = null, marker = null, pollTimer = null;

  function renderError(message) {
    content.innerHTML = '<p class="trip__msg err">' + message + '</p>';
  }

  function renderStatus(data) {
    const idx = STEPS.indexOf(data.status);
    let stepsHtml = '';
    STEPS.forEach((s, i) => {
      const cls = idx === -1 ? '' : (i < idx ? 'done' : (i === idx ? 'current' : ''));
      stepsHtml += '<div class="tstep ' + cls + '"><div class="dot">' + (i < idx ? '&#10003;' : (i + 1)) + '</div><span>' + LABELS[s] + '</span></div>';
    });

    content.innerHTML =
      '<h1>Trip status</h1>' +
      '<p class="trip__ref">' + data.reference + '</p>' +
      '<div>' + stepsHtml + '</div>' +
      (data.status === 'in_progress' ? '<div id="nemt-map"></div><p class="trip__ref" id="noPosition" style="display:none;">Live position isn\'t available right now.</p>' : '');

    if (data.status === 'in_progress' && data.position) {
      document.getElementById('noPosition').style.display = 'none';
      if (!map) {
        map = L.map('nemt-map').setView([data.position.lat, data.position.lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
        marker = L.marker([data.position.lat, data.position.lng]).addTo(map);
      } else {
        marker.setLatLng([data.position.lat, data.position.lng]);
        map.panTo([data.position.lat, data.position.lng]);
      }
    } else if (data.status === 'in_progress') {
      const el = document.getElementById('noPosition');
      if (el) el.style.display = 'block';
    }
  }

  function poll() {
    fetch('api/tracking-nemt.php?token=' + encodeURIComponent(token))
      .then(r => r.json())
      .then(data => {
        if (!data.ok) {
          renderError(data.error || 'This link has expired or is invalid.');
          if (pollTimer) clearInterval(pollTimer);
          return;
        }
        renderStatus(data);
        if (data.status !== 'in_progress' && data.status !== 'assigned' && pollTimer) {
          clearInterval(pollTimer);
        }
      })
      .catch(() => renderError('Something went wrong. Please try again shortly.'));
  }

  if (!token) {
    renderError('This link is missing a required token.');
  } else {
    poll();
    pollTimer = setInterval(poll, 12000); // poll every 12s — see spec §7
  }
})();
</script>
</body>
</html>
