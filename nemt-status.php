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
<link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/main.css?v=20261020" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
  body { background: #f8f6f1; }
  .wrap { max-width: 480px; margin: 60px auto; padding: 0 16px; }
  .step { display:flex; align-items:center; gap:12px; padding:10px 0; }
  .step .dot { width:28px; height:28px; border-radius:50%; background:#e9ecef; color:#889; display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:700; flex-shrink:0; }
  .step.done .dot { background:var(--brand-gold); color:#fff; }
  .step.current .dot { background:var(--brand-navy); color:#fff; }
  #nemt-map { height: 300px; border-radius: var(--radius-md); border: 1px solid #eee; margin-top: 16px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="text-center mb-4">
    <img src="assets/img/logo-mahe.jpeg" alt="MAHE'S SERVICES" style="height:40px;">
  </div>
  <div id="content" class="p-4 bg-white rounded shadow-sm border text-center">
    <p class="text-muted">Loading trip status…</p>
  </div>
</div>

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
    content.innerHTML = '<p class="text-danger mb-0">' + message + '</p>';
  }

  function renderStatus(data) {
    const idx = STEPS.indexOf(data.status);
    let stepsHtml = '';
    STEPS.forEach((s, i) => {
      const cls = idx === -1 ? '' : (i < idx ? 'done' : (i === idx ? 'current' : ''));
      stepsHtml += '<div class="step ' + cls + '"><div class="dot">' + (i < idx ? '✓' : (i + 1)) + '</div><span>' + LABELS[s] + '</span></div>';
    });

    content.innerHTML =
      '<h1 class="fw-bold" style="font-size:20px;">Trip Status</h1>' +
      '<p class="text-muted small mb-3">' + data.reference + '</p>' +
      '<div class="text-start" style="max-width:280px;margin:0 auto;">' + stepsHtml + '</div>' +
      (data.status === 'in_progress' ? '<div id="nemt-map"></div><p class="text-muted small mt-2" id="noPosition" style="display:none;">Live position isn\'t available right now.</p>' : '');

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
