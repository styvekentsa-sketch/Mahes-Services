<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/ContactMessage.php';
require_once __DIR__ . '/../classes/Review.php';
require_once __DIR__ . '/../classes/Vehicle.php';
require_once __DIR__ . '/../classes/JobTimer.php';

$user = mahe_require_admin();

$bookingCounts = Booking::counts();
$totalBookings = array_sum($bookingCounts);
$activeDeliveries = $bookingCounts['assigned'] + $bookingCounts['in_progress'];
$unreadMessages = ContactMessage::countUnread();
$reviewStats = Review::aggregateStats();
$vehicles = Vehicle::listAll();
$activeVehicles = count(array_filter($vehicles, static fn($v) => $v['status'] === 'active'));
$recentBookings = Booking::listAll(null, 6);

mahe_admin_head('Dashboard', 'dashboard', $user);
?>
<div class="topbar">
  <h1>Welcome back, <?= mahe_e(explode(' ', $user['name'])[0]) ?></h1>
  <a href="bookings.php" class="btn"><i class="bi bi-search"></i> Find a Booking</a>
</div>

<?php $overdueJobs = JobTimer::overdueCount(); if ($overdueJobs > 0): ?>
<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:#fde2e4;color:#8f1d14;border:1px solid #f5b5ae;border-radius:12px;padding:12px 16px;margin-bottom:18px;font-size:13.5px;font-weight:600;">
  <i class="bi bi-exclamation-triangle-fill"></i>
  <span><?= (int) $overdueJobs ?> job<?= $overdueJobs === 1 ? ' is' : 's are' ?> past the estimated time.</span>
  <a href="live-jobs.php" style="color:#8f1d14;text-decoration:underline;">Open Live Jobs &rarr;</a>
</div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat"><div class="icon"><i class="bi bi-calendar3"></i></div><div><div class="num"><?= (int) $totalBookings ?></div><div class="label">Total Bookings</div></div></div>
  <div class="stat"><div class="icon"><i class="bi bi-hourglass-split"></i></div><div><div class="num"><?= (int) $bookingCounts['pending'] ?></div><div class="label">Pending</div></div></div>
  <div class="stat"><div class="icon"><i class="bi bi-truck"></i></div><div><div class="num"><?= (int) $activeDeliveries ?></div><div class="label">Active Deliveries</div></div></div>
  <div class="stat"><div class="icon"><i class="bi bi-check2-circle"></i></div><div><div class="num"><?= (int) $bookingCounts['completed'] ?></div><div class="label">Completed</div></div></div>
  <div class="stat"><div class="icon"><i class="bi bi-envelope"></i></div><div><div class="num"><?= (int) $unreadMessages ?></div><div class="label">Unread Messages</div></div></div>
  <div class="stat"><div class="icon"><i class="bi bi-star-fill"></i></div><div><div class="num"><?= $reviewStats['average'] ?: '—' ?></div><div class="label">Avg. Rating (<?= (int) $reviewStats['total'] ?>)</div></div></div>
  <div class="stat"><div class="icon"><i class="bi bi-car-front"></i></div><div><div class="num"><?= (int) $activeVehicles ?> / <?= count($vehicles) ?></div><div class="label">Active Vehicles</div></div></div>
</div>

<div class="two-col">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <h3 style="margin:0;">Recent Bookings</h3>
      <a class="link" href="bookings.php">View all &rarr;</a>
    </div>
    <?php if (!$recentBookings): ?>
      <div class="empty">No bookings yet.</div>
    <?php else: ?>
      <div class="table-scroll">
      <table>
        <thead><tr><th>Reference</th><th>Customer</th><th>Service</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recentBookings as $b): ?>
          <tr>
            <td><a class="link" href="booking-details.php?id=<?= (int) $b['id'] ?>"><?= mahe_e($b['reference']) ?></a></td>
            <td><?= mahe_e($b['customer_name']) ?></td>
            <td><?= mahe_e($b['service_slug']) ?></td>
            <td><span class="badge <?= mahe_e($b['status']) ?>"><?= mahe_e(str_replace('_', ' ', $b['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>Bookings by Status</h3>
    <div class="table-scroll">
    <table>
      <tbody>
        <?php foreach ($bookingCounts as $status => $count): ?>
          <tr><td><span class="badge <?= mahe_e($status) ?>"><?= mahe_e(str_replace('_', ' ', $status)) ?></span></td><td style="text-align:right;font-weight:700;"><?= (int) $count ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="card">
  <h3>Quick Links</h3>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a class="btn" href="bookings.php"><i class="bi bi-calendar-check"></i> Bookings</a>
    <a class="btn" href="customers.php"><i class="bi bi-people"></i> Customers</a>
    <a class="btn" href="vehicles.php"><i class="bi bi-truck"></i> Vehicles</a>
    <a class="btn" href="operators.php"><i class="bi bi-person-badge"></i> Operators</a>
    <a class="btn" href="messages.php"><i class="bi bi-envelope"></i> Messages</a>
    <a class="btn" href="reviews.php"><i class="bi bi-star"></i> Reviews</a>
  </div>
</div>
<?php
mahe_admin_foot();
