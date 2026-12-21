<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Review.php';

$user = mahe_require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $id = (int) $_POST['review_id'];
    $action = (string) $_POST['action'];

    if ($action === 'delete') {
        Review::delete($id);
    } else {
        Review::updateStatus($id, mahe_key($action) === 'approve' ? 'approved' : 'rejected');
    }

    header('Location: reviews.php');
    exit;
}

$statusFilter = mahe_key((string) ($_GET['status'] ?? ''));
$reviews = Review::listAll($statusFilter !== '' ? $statusFilter : null);
$stats = Review::aggregateStats();

mahe_admin_head('Reviews', 'reviews', $user);
?>
<div class="page-head"><h1>Reviews</h1></div>

<div class="stat-grid" style="grid-template-columns:repeat(2,1fr);max-width:400px;">
  <div class="stat"><div class="num"><?= $stats['average'] ?: '—' ?></div><div class="label">Average (approved)</div></div>
  <div class="stat"><div class="num"><?= (int) $stats['total'] ?></div><div class="label">Total Approved</div></div>
</div>

<div class="card" style="margin-bottom:14px;">
  <form method="get" style="display:flex;gap:10px;align-items:center;">
    <label style="font-size:13px;">Filter:</label>
    <select name="status" onchange="this.form.submit()">
      <option value="">All</option>
      <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
      <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
    </select>
  </form>
</div>

<div class="card">
<?php if (!$reviews): ?>
  <div class="empty">No reviews match this filter.</div>
<?php endif; ?>
<?php foreach ($reviews as $r): ?>
  <div style="border:1px solid #eee;border-radius:10px;padding:14px;margin-bottom:12px;">
    <span class="badge <?= mahe_e($r['status']) ?>"><?= mahe_e($r['status']) ?></span>
    <strong style="margin-left:6px;"><?= mahe_e($r['name']) ?></strong>
    — <?= mahe_e($r['service_slug'] ?: 'General') ?> — <?= (int) $r['rating'] ?>/5
    <p style="margin:8px 0;"><?= nl2br(mahe_e($r['review_text'])) ?></p>
    <form method="post" style="display:inline;">
      <?= mahe_csrf_field() ?>
      <input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>">
      <input type="hidden" name="action" value="approve">
      <button type="submit">Approve</button>
    </form>
    <form method="post" style="display:inline;">
      <?= mahe_csrf_field() ?>
      <input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>">
      <input type="hidden" name="action" value="reject">
      <button type="submit">Reject</button>
    </form>
    <form method="post" style="display:inline;" onsubmit="return confirm('Delete this review permanently?');">
      <?= mahe_csrf_field() ?>
      <input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>">
      <input type="hidden" name="action" value="delete">
      <button type="submit" class="danger">Delete</button>
    </form>
  </div>
<?php endforeach; ?>
</div>
<?php
mahe_admin_foot();
