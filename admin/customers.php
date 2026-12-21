<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Customer.php';

$user = mahe_require_admin();

$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$result = Customer::listWithStats($q, $page, $perPage);
$customers = $result['rows'];
$total = $result['total'];
$totalPages = max(1, (int) ceil($total / $perPage));

mahe_admin_head('Customers', 'customers', $user);
?>
<div class="page-head"><h1>Customers <span style="font-weight:400;color:#889;font-size:14px;">(<?= (int) $total ?>)</span></h1></div>

<div class="card" style="margin-bottom:14px;">
  <form method="get" style="display:flex;gap:10px;align-items:center;">
    <input type="text" name="q" value="<?= mahe_e($q) ?>" placeholder="Search name, email, phone…" style="min-width:260px;">
    <button type="submit">Search</button>
    <?php if ($q !== ''): ?><a href="customers.php" class="link">Clear</a><?php endif; ?>
  </form>
</div>

<div class="card">
<?php if (!$customers): ?>
  <div class="empty">No customers match this search.</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Total Bookings</th><th>Last Booking</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($customers as $c): ?>
      <tr>
        <td><?= mahe_e($c['name']) ?></td>
        <td><?= mahe_e($c['email']) ?></td>
        <td><?= $c['phone'] ? mahe_e($c['phone']) : '—' ?></td>
        <td><?= (int) $c['total_bookings'] ?></td>
        <td><?= $c['last_booking_at'] ? mahe_e($c['last_booking_at']) : '—' ?></td>
        <td><a class="link" href="customer-details.php?id=<?= (int) $c['id'] ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div style="display:flex;gap:6px;align-items:center;margin-top:16px;font-size:13px;">
      <?php $base = $q !== '' ? ['q' => $q] : []; ?>
      <?php if ($page > 1): ?><a class="link" href="?<?= http_build_query(array_merge($base, ['page' => $page - 1])) ?>">&larr; Prev</a><?php endif; ?>
      <span style="color:#889;">Page <?= (int) $page ?> of <?= (int) $totalPages ?></span>
      <?php if ($page < $totalPages): ?><a class="link" href="?<?= http_build_query(array_merge($base, ['page' => $page + 1])) ?>">Next &rarr;</a><?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
