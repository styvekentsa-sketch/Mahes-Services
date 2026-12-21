<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Track Your Delivery — MAHE'S SERVICES</title>
<meta name="description" content="Track your MAHE'S SERVICES Medical Courier delivery in real time.">
<link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/main.css?v=20261020" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
  #courier-map { height: 360px; border-radius: var(--radius-md); border: 1px solid #eee; }
  .status-pill { display:inline-block; padding:4px 14px; border-radius:100px; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; }
  .status-pill.pending, .status-pill.confirmed { background:#fff3cd; color:#7a5a16; }
  .status-pill.assigned, .status-pill.in_progress { background:#dbe6f7; color:#1a3d7a; }
  .status-pill.completed { background:#d1f2ea; color:#0f5132; }
  .status-pill.cancelled { background:#f8d7da; color:#842029; }
</style>
</head>
<body class="index-page">
<?php $ROOT = ''; $header = str_replace('{{ROOT}}', $ROOT, file_get_contents(__DIR__ . '/includes/header.html')); foreach (['HOME','ABOUT','SERVICES','REVIEWS','CAREERS','CONTACT'] as $k) { $header = str_replace('{{ACTIVE_' . $k . '}}', '', $header); } echo $header; ?>

<main class="main">
  <section class="dynamic-hero" style="padding:70px 0 40px;">
    <div class="container">
      <span style="color: var(--brand-gold-light); letter-spacing: 3px; font-weight: 600; text-transform: uppercase; font-size:12px;">Medical Courier</span>
      <h1 class="fw-bold mt-2" style="font-family: 'Montserrat', sans-serif; font-size: 34px; color: #ffffff;">Track Your Delivery</h1>
      <p class="text-white-50 mt-2" style="max-width:600px;">Enter your booking reference to see live status and delivery location.</p>
    </div>
  </section>

  <section class="py-5 bg-white">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <div class="p-4 bg-white rounded shadow-sm border mb-4">
            <label class="form-label small fw-bold">Booking Reference</label>
            <div class="d-flex gap-2">
              <input type="text" id="refInput" class="form-control" placeholder="MAH-2026-XXXXXX">
              <button id="trackBtn" class="btn" style="background:var(--brand-gold); color:#fff; white-space:nowrap;">Track</button>
            </div>
            <div id="trackError" class="text-danger small mt-2" style="display:none;"></div>
          </div>

          <div id="result" style="display:none;">
            <div class="p-4 bg-white rounded shadow-sm border mb-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <strong id="resRef"></strong>
                <span id="resStatus" class="status-pill"></span>
              </div>
              <p class="text-muted small mb-1" id="resService"></p>
              <p class="text-muted small mb-0">Last updated: <span id="resUpdated">—</span></p>
            </div>
            <div id="courier-map"></div>
            <p class="text-muted small text-center mt-2" id="noPosition" style="display:none;">Live position isn't available for this delivery right now.</p>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php echo str_replace('{{ROOT}}', $ROOT, str_replace('{{AREAS_LIST_PILLS}}', '', file_get_contents(__DIR__ . '/includes/footer.html'))); ?>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/i18n.js"></script>
<script src="assets/js/main.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
  let map = null, marker = null, pollTimer = null;

  function statusClass(s) { return s || 'pending'; }

  function renderResult(data) {
    document.getElementById('result').style.display = 'block';
    document.getElementById('resRef').textContent = data.reference;
    document.getElementById('resService').textContent = data.service_name;
    const pill = document.getElementById('resStatus');
    pill.textContent = data.status.replace('_', ' ');
    pill.className = 'status-pill ' + statusClass(data.status);

    if (data.position) {
      document.getElementById('noPosition').style.display = 'none';
      document.getElementById('resUpdated').textContent = data.position.updated_at || '—';
      if (!map) {
        map = L.map('courier-map').setView([data.position.lat, data.position.lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
        marker = L.marker([data.position.lat, data.position.lng]).addTo(map);
      } else {
        marker.setLatLng([data.position.lat, data.position.lng]);
        map.panTo([data.position.lat, data.position.lng]);
      }
    } else {
      document.getElementById('noPosition').style.display = 'block';
    }
  }

  function poll(reference) {
    fetch('api/tracking-courier.php?reference=' + encodeURIComponent(reference))
      .then(r => r.json())
      .then(data => {
        if (!data.ok) {
          document.getElementById('trackError').textContent = data.error || 'Delivery not found.';
          document.getElementById('trackError').style.display = 'block';
          document.getElementById('result').style.display = 'none';
          if (pollTimer) clearInterval(pollTimer);
          return;
        }
        document.getElementById('trackError').style.display = 'none';
        renderResult(data);
        // Only keep polling while the delivery is actually moving.
        if (data.status !== 'assigned' && data.status !== 'in_progress' && pollTimer) {
          clearInterval(pollTimer);
        }
      })
      .catch(() => {
        document.getElementById('trackError').textContent = 'Something went wrong. Please try again shortly.';
        document.getElementById('trackError').style.display = 'block';
      });
  }

  document.getElementById('trackBtn').addEventListener('click', function () {
    const ref = document.getElementById('refInput').value.trim();
    if (!ref) return;
    if (pollTimer) clearInterval(pollTimer);
    poll(ref);
    pollTimer = setInterval(() => poll(ref), 12000); // poll every 12s — see spec §7
  });

  // Support a pre-filled ?ref= from the booking confirmation page
  const params = new URLSearchParams(window.location.search);
  const prefill = params.get('ref');
  if (prefill) {
    document.getElementById('refInput').value = prefill;
    document.getElementById('trackBtn').click();
  }
})();
</script>
</body>
</html>
