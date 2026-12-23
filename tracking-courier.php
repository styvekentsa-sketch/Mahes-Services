<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
  <meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Track Your Delivery — MAHE'S SERVICES</title>
<meta name="description" content="Track your MAHE'S SERVICES Medical Courier delivery in real time.">
<link rel="icon" href="favicon.ico" sizes="48x48">
<link rel="icon" type="image/png" sizes="192x192" href="assets/img/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/img/icons/apple-touch-icon.png">
<meta name="theme-color" content="#14213A">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="preload" href="assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link href="assets/css/site.css?v=mxzxyz28" rel="stylesheet">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="wrap site-header__in">
    <a href="./" class="brand" aria-label="MAHE'S SERVICES, home">
      <img src="./assets/img/icons/icon-96.png" alt="" width="40" height="40">
      <span>MAHE'S SERVICES</span>
    </a>
    <nav class="nav" id="site-nav" aria-label="Main">
      <div class="nav__group">
        <button type="button" aria-expanded="false" aria-controls="nav-services"><span data-i18n="nav.services">Services</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
        <div class="nav__menu" id="nav-services">
          <a href="./services/professional-cleaning.html"><strong>Professional cleaning</strong><small>Homes, businesses, healthcare, post-construction</small></a>
          <a href="./services/logistics.html"><strong>Medical courier &amp; NEMT</strong><small>Deliveries and non-emergency patient transport</small></a>
          <a href="./services/index.html"><strong>All services</strong><small>Overview of both divisions</small></a>
        </div>
      </div>
      <a href="./about.html" data-i18n="nav.about">About</a>
      <a href="./reviews.html" data-i18n="nav.reviews">Reviews</a>
      <a href="./careers.html" data-i18n="nav.careers">Careers</a>
      <a href="./contact.html" data-i18n="nav.contact">Contact</a>
      <a href="./booking.html" class="btn btn--dark nav__cta" data-i18n="nav.book">Book a service</a>
    </nav>
    <div class="header-end">
      <div class="lang notranslate" translate="no" role="group" aria-label="Language / Langue">
        <button type="button" class="lang-btn notranslate" translate="no" data-lang="en" aria-pressed="true">EN</button>
        <button type="button" class="lang-btn notranslate" translate="no" data-lang="fr" aria-pressed="false">FR</button>
      </div>
      <a href="./booking.html" class="btn btn--dark btn--sm" data-i18n="nav.book">Book a service</a>
      <button type="button" class="menu-btn" aria-controls="site-nav" aria-expanded="false" aria-label="Menu">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg>
      </button>
    </div>
  </div>
</header>

<main id="main">
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Medical courier</span>
      <h1 class="h-xl">Track your delivery</h1>
      <p class="lead">Enter your booking reference to see the status and the courier's position.</p>
    </div>
  </section>
  <section style="padding-bottom:clamp(64px,9vw,120px)">
    <div class="wrap"><div class="track">
      <div class="form-card">
        <div class="field">
          <label for="refInput">Booking reference</label>
          <div class="track__row">
            <input type="text" id="refInput" placeholder="MAH-2026-XXXXXX" autocomplete="off">
            <button id="trackBtn" type="button" class="btn btn--dark">Track</button>
          </div>
          <p id="trackError" class="track__error" style="display:none"></p>
        </div>
      </div>
      <div id="result" style="display:none">
        <div class="track__card">
          <div class="track__head">
            <strong id="resRef"></strong>
            <span id="resStatus" class="pill"></span>
          </div>
          <p class="track__meta" id="resService"></p>
          <p class="track__meta">Last updated: <span id="resUpdated">—</span></p>
        </div>
        <div id="courier-map" class="track__map"></div>
        <p class="track__meta" id="noPosition" style="display:none;text-align:center">Live position isn't available for this delivery right now.</p>
      </div>
    </div></div>
  </section>
</main>

<footer class="site-footer">
  <div class="wrap">
    <div class="footer__grid">
      <div class="footer__brand">
        <a href="./" class="brand"><img src="./assets/img/icons/icon-96.png" alt="" width="40" height="40"><span>MAHE'S SERVICES</span></a>
        <p>Professional cleaning, medical courier and non-emergency medical transport in Metro Vancouver and the Fraser Valley.</p>
      </div>
      <div class="footer__col">
        <h4>Services</h4>
        <ul>
          <li><a href="./services/professional-cleaning.html">Professional cleaning</a></li>
          <li><a href="./services/logistics.html#courier">Medical courier</a></li>
          <li><a href="./services/logistics.html#nemt">Non-emergency transport</a></li>
          <li><a href="./booking.html">Book a service</a></li>
        </ul>
      </div>
      <div class="footer__col">
        <h4>Company</h4>
        <ul>
          <li><a href="./about.html">About</a></li>
          <li><a href="./reviews.html">Reviews</a></li>
          <li><a href="./careers.html">Careers</a></li>
          <li><a href="./contact.html">Contact</a></li>
        </ul>
      </div>
      <div class="footer__col">
        <h4>Contact</h4>
        <ul>
          <li><a href="tel:+15062698433">+1 (506) 269-8433</a></li>
          <li><a href="mailto:mahesservices@gmail.com">mahesservices@gmail.com</a></li>
          <li>BC registration FM1071979</li>
          <li>TDG &amp; WHMIS certified</li>
        </ul>
      </div>
    </div>
    <p class="footer__areas"><a href="./areas/"><strong>Areas we serve</strong></a><a href="./areas/vancouver.html">Vancouver</a> · <a href="./areas/surrey.html">Surrey</a> · <a href="./areas/delta.html">Delta</a> · <a href="./areas/burnaby.html">Burnaby</a> · <a href="./areas/coquitlam.html">Coquitlam</a> · <a href="./areas/port-coquitlam.html">Port Coquitlam</a> · <a href="./areas/port-moody.html">Port Moody</a> · <a href="./areas/maple-ridge.html">Maple Ridge</a> · <a href="./areas/langley.html">Langley</a></p>
    <div class="footer__bottom">
      <span>© <span data-year>2026</span> MAHE'S SERVICES</span>
      <nav aria-label="Legal">
        <a href="./privacy.html">Privacy</a>
        <a href="./cookies.html">Cookies</a>
        <a href="./terms.html">Terms</a>
        <a href="/admin/" rel="nofollow" data-i18n="footer.staff_login">Staff login</a>
      </nav>
    </div>
  </div>
</footer>

<script src="assets/js/i18n.js?v=mxzxyz28"></script>
<script src="assets/js/site.js?v=mxzxyz28"></script>
<script>document.querySelectorAll('[data-year]').forEach(function(e){e.textContent=new Date().getFullYear();});</script>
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
    pill.className = 'pill pill--' + statusClass(data.status);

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
