<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Customer.php';
require_once __DIR__ . '/../includes/invoice_doc.php';

$user = mahe_require_admin();

$customerId = (int) ($_GET['id'] ?? 0);
$customer = $customerId > 0 ? Customer::find($customerId) : null;

if (!$customer) {
    mahe_admin_head('Customer Not Found', 'customers', $user);
    echo '<div class="card"><div class="empty">That customer does not exist.</div></div>';
    mahe_admin_foot();
    exit;
}

$bookings = Customer::getBookings($customerId);
$invoices = Invoice::forCustomer($customerId);

mahe_admin_head($customer['name'], 'customers', $user);
?>
<div class="page-head">
  <h1><?= mahe_e($customer['name']) ?></h1>
  <a href="customers.php" class="link">&larr; Back to Customers</a>
</div>

<div class="card">
  <h3 style="margin-top:0;font-size:15px;">Contact Information</h3>
  <p style="margin:4px 0;font-size:13px;"><strong>Email:</strong> <a class="link" href="mailto:<?= mahe_e($customer['email']) ?>"><?= mahe_e($customer['email']) ?></a></p>
  <p style="margin:4px 0;font-size:13px;"><strong>Phone:</strong> <?= $customer['phone'] ? '<a class="link" href="tel:' . mahe_e($customer['phone']) . '">' . mahe_e($customer['phone']) . '</a>' : '—' ?></p>
  <p style="margin:4px 0;font-size:13px;"><strong>Customer since:</strong> <?= mahe_e($customer['created_at']) ?></p>
</div>

<div class="card">
  <h3 style="margin-top:0;font-size:15px;">Booking History (<?= count($bookings) ?>)</h3>
  <?php if (!$bookings): ?>
    <div class="empty">No bookings yet.</div>
  <?php else: ?>
    <div class="table-scroll">
    <table>
      <thead><tr><th>Reference</th><th>Service</th><th>Status</th><th>Assigned</th><th>Submitted</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= mahe_e($b['reference']) ?></td>
          <td><?= mahe_e($b['service_slug']) ?><?= $b['cleaning_type_slug'] ? ' — ' . mahe_e($b['cleaning_type_slug']) : '' ?></td>
          <td><span class="badge <?= mahe_e($b['status']) ?>"><?= mahe_e(str_replace('_', ' ', $b['status'])) ?></span></td>
          <td><?= mahe_e($b['operator_name'] ?: '—') ?><?= $b['vehicle_identifier'] ? ' / ' . mahe_e($b['vehicle_identifier']) : '' ?></td>
          <td><?= mahe_e($b['created_at']) ?></td>
          <td><a class="link" href="booking-details.php?id=<?= (int) $b['id'] ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php endif; ?>
</div>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
    <h3 style="margin:0;font-size:15px;">Invoices (<?= count($invoices) ?>)</h3>
    <a class="btn btn--sm" href="invoice-edit.php?customer_id=<?= (int) $customerId ?>"><?= mahe_icon('plus') ?> New invoice</a>
  </div>
  <?php if (!$invoices): ?>
    <div class="empty">No invoices yet.</div>
  <?php else: ?>
    <div class="table-scroll" style="margin-top:12px;">
    <table>
      <thead><tr><th>Number</th><th>Date</th><th style="text-align:right;">Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($invoices as $i): $d = Invoice::displayStatus($i); ?>
        <tr>
          <td><?= mahe_e($i['number'] ?: 'Draft') ?></td>
          <td><?= mahe_e(date('M j, Y', strtotime((string) $i['issue_date']))) ?></td>
          <td style="text-align:right;font-weight:600;"><?= mahe_e(mahe_money($i['total'])) ?></td>
          <td><span class="badge <?= Invoice::badgeClass($d) ?>"><?= mahe_e(Invoice::statusLabel($d)) ?></span></td>
          <td><a class="link" href="invoice-details.php?id=<?= (int) $i['id'] ?>">Open</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php endif; ?>
</div>
<?php
mahe_admin_foot();
