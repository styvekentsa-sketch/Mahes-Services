<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../includes/invoice_doc.php';

$user = mahe_require_admin();

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
if (!in_array($status, ['', 'draft', 'open', 'overdue', 'paid', 'void'], true)) {
    $status = '';
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$result = Invoice::search(['q' => $q, 'status' => $status], $page, $perPage);
$rows = $result['rows'];
$total = $result['total'];
$totalPages = max(1, (int) ceil($total / $perPage));
$stats = Invoice::stats();
$deleted = isset($_GET['deleted']);

mahe_admin_head('Invoices', 'invoices', $user);
?>
<div class="page-head">
  <h1>Invoices <span>(<?= (int) $total ?>)</span></h1>
  <a href="invoice-edit.php" class="btn btn--primary"><?= mahe_icon('plus') ?> New invoice</a>
</div>

<?php if ($deleted): ?><div class="msg ok">The draft was deleted.</div><?php endif; ?>

<div class="stat-grid">
  <a class="stat" href="invoices.php?status=open" style="text-decoration:none;color:inherit;">
    <div class="icon" style="background:#fff1d6;color:#8a5a00;"><i class="bi bi-hourglass-split"></i></div>
    <div><div class="num"><?= mahe_e(mahe_money($stats['unpaid_total'] ?? 0)) ?></div><div class="label">Unpaid · <?= (int) ($stats['unpaid_count'] ?? 0) ?> invoice<?= (int) ($stats['unpaid_count'] ?? 0) === 1 ? '' : 's' ?></div></div>
  </a>
  <a class="stat" href="invoices.php?status=overdue" style="text-decoration:none;color:inherit;">
    <div class="icon" style="background:#fde2e4;color:#b42318;"><i class="bi bi-exclamation-octagon"></i></div>
    <div><div class="num"><?= mahe_e(mahe_money($stats['overdue_total'] ?? 0)) ?></div><div class="label">Overdue · <?= (int) ($stats['overdue_count'] ?? 0) ?></div></div>
  </a>
  <a class="stat" href="invoices.php?status=paid" style="text-decoration:none;color:inherit;">
    <div class="icon" style="background:#dcf3ea;color:#0f5132;"><i class="bi bi-check2-circle"></i></div>
    <div><div class="num"><?= mahe_e(mahe_money($stats['paid_month'] ?? 0)) ?></div><div class="label">Paid this month</div></div>
  </a>
  <a class="stat" href="invoices.php?status=draft" style="text-decoration:none;color:inherit;">
    <div class="icon"><i class="bi bi-pencil-square"></i></div>
    <div><div class="num"><?= (int) ($stats['draft_count'] ?? 0) ?></div><div class="label">Drafts to finish</div></div>
  </a>
</div>

<div class="card" style="margin-top:1.25rem;">
  <form method="get" class="filters-grid">
    <div class="ff ff--wide"><label for="f-q">Search</label>
      <input id="f-q" type="text" name="q" value="<?= mahe_e($q) ?>" placeholder="Invoice or receipt number, client, booking…"></div>
    <div class="ff"><label for="f-status">Status</label>
      <select id="f-status" name="status">
        <option value="">All invoices</option>
        <?php foreach (['draft' => 'Draft', 'open' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void'] as $k => $label): ?>
          <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="ff ff--actions"><button type="submit">Filter</button><?php if ($q !== '' || $status !== ''): ?><a href="invoices.php" class="link">Clear</a><?php endif; ?></div>
  </form>
</div>

<div class="card">
<?php if (!$rows): ?>
  <div class="empty">
    <?php if ($q !== '' || $status !== ''): ?>
      No invoice matches this search.
    <?php else: ?>
      No invoices yet. Create one from a booking (button <strong>Create invoice</strong>) or with <a class="link" href="invoice-edit.php">New invoice</a>.
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Number</th><th>Client</th><th>Date</th><th>Due</th><th style="text-align:right;">Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $d = Invoice::displayStatus($r); ?>
      <tr>
        <td><strong><?= mahe_e($r['number'] ?: 'Draft') ?></strong><?php if ($r['booking_reference']): ?><div class="cell-sub"><?= mahe_e($r['booking_reference']) ?></div><?php endif; ?></td>
        <td class="td-long"><?= mahe_e($r['bill_name']) ?><?php if ($r['bill_email'] || $r['bill_phone']): ?><div class="cell-sub"><?= mahe_e($r['bill_email'] ?: $r['bill_phone']) ?></div><?php endif; ?></td>
        <td><?= mahe_e(date('M j, Y', strtotime((string) $r['issue_date']))) ?></td>
        <td><?= $r['due_date'] ? mahe_e(date('M j, Y', strtotime((string) $r['due_date']))) : '—' ?></td>
        <td style="text-align:right;font-weight:600;white-space:nowrap;"><?= mahe_e(mahe_money($r['total'])) ?></td>
        <td><span class="badge <?= Invoice::badgeClass($d) ?>"><?= mahe_e(Invoice::statusLabel($d)) ?></span></td>
        <td><a class="link" href="invoice-details.php?id=<?= (int) $r['id'] ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div style="display:flex;gap:6px;align-items:center;margin-top:16px;font-size:13px;">
      <?php $base = array_filter(['q' => $q, 'status' => $status]); ?>
      <?php if ($page > 1): ?><a class="link" href="?<?= http_build_query(array_merge($base, ['page' => $page - 1])) ?>">&larr; Prev</a><?php endif; ?>
      <span style="color:#889;">Page <?= (int) $page ?> of <?= (int) $totalPages ?></span>
      <?php if ($page < $totalPages): ?><a class="link" href="?<?= http_build_query(array_merge($base, ['page' => $page + 1])) ?>">Next &rarr;</a><?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
