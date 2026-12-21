<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/CareerApplication.php';

$user = mahe_require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    CareerApplication::updateStatus((int) ($_POST['application_id'] ?? 0), mahe_key((string) ($_POST['status'] ?? '')));
    header('Location: careers.php' . (isset($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : ''));
    exit;
}

$filter = mahe_key((string) ($_GET['status'] ?? ''));
if (!in_array($filter, ['new', 'reviewed', 'archived'], true)) {
    $filter = '';
}
$counts = CareerApplication::countsByStatus();
$applications = CareerApplication::listAll($filter !== '' ? $filter : null);

$divisionLabels = [
    'cleaning' => 'Cleaning', 'medical_courier' => 'Medical Courier', 'nemt' => 'NEMT Driver',
    'administration' => 'Administration', 'other' => 'Other', 'general' => 'General',
];

mahe_admin_head('Careers Applications', 'careers', $user);
?>
<style>
  .tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;}
  .tabs a{padding:7px 15px;border-radius:100px;font-size:13px;font-weight:700;text-decoration:none;background:#fff;border:1px solid var(--border);color:var(--navy);}
  .tabs a.on{background:var(--navy);color:#fff;border-color:var(--navy);}
  .tabs a span{opacity:.65;margin-left:4px;font-weight:600;}
  .app-row{cursor:pointer;}
  .app-row td a.name{color:var(--navy);font-weight:700;text-decoration:none;}
  .app-row td a.name:hover{text-decoration:underline;}
  .prev{color:#667;font-size:12px;margin-top:3px;max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .sub{color:#889;font-size:11px;}
</style>
<div class="page-head"><h1>Careers Applications</h1></div>

<div class="tabs">
  <a href="careers.php" class="<?= $filter === '' ? 'on' : '' ?>">All<span><?= array_sum($counts) ?></span></a>
  <a href="careers.php?status=new" class="<?= $filter === 'new' ? 'on' : '' ?>">New<span><?= $counts['new'] ?></span></a>
  <a href="careers.php?status=reviewed" class="<?= $filter === 'reviewed' ? 'on' : '' ?>">Reviewed<span><?= $counts['reviewed'] ?></span></a>
  <a href="careers.php?status=archived" class="<?= $filter === 'archived' ? 'on' : '' ?>">Archived<span><?= $counts['archived'] ?></span></a>
</div>

<div class="card">
<?php if (!$applications): ?>
  <div class="empty">No applications here yet.</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Applicant</th><th>Applied for</th><th>Status</th><th>Received</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($applications as $a): $url = 'career-details.php?id=' . (int) $a['id']; ?>
      <tr class="app-row" onclick="location.href='<?= mahe_e($url) ?>'">
        <td>
          <a class="name" href="<?= mahe_e($url) ?>"><?= mahe_e($a['name']) ?></a>
          <div class="sub"><?= mahe_e($a['email']) ?><?= !empty($a['phone']) ? ' · ' . mahe_e($a['phone']) : '' ?></div>
          <div class="prev"><?= mahe_e(mb_substr(preg_replace('/\s+/', ' ', (string) $a['message']) ?? '', 0, 140)) ?></div>
        </td>
        <td><strong><?= mahe_e($a['position'] ?: 'General application') ?></strong>
          <div class="sub"><?= mahe_e($divisionLabels[$a['division']] ?? ucfirst((string) $a['division'])) ?><?= !empty($a['resume_path']) ? ' · <i class="bi bi-paperclip"></i> résumé' : '' ?></div></td>
        <td><span class="badge <?= mahe_e($a['status']) ?>"><?= mahe_e($a['status']) ?></span></td>
        <td style="white-space:nowrap;"><?= mahe_e(date('M j, Y', strtotime((string) $a['created_at']))) ?><div class="sub"><?= mahe_e(date('g:i A', strtotime((string) $a['created_at']))) ?></div></td>
        <td><a class="link" href="<?= mahe_e($url) ?>">View &rarr;</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
