<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/CareerJob.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';
$editing = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $postId = (int) ($_POST['job_id'] ?? 0);

    try {
        if ($action === 'save') {
            $data = [
                'title' => mahe_post_string('title', 150),
                'category' => mahe_key(mahe_post_string('category', 40)),
                'job_type' => mahe_key(mahe_post_string('job_type', 30)),
                'location' => mahe_post_string('location', 150),
                'pay' => mahe_post_string('pay', 100),
                'summary' => mahe_post_string('summary', 300),
                'description' => mahe_post_text('description', 5000),
                'requirements' => mahe_post_text('requirements', 3000),
                'closes_on' => mahe_post_string('closes_on', 10),
                'is_published' => isset($_POST['is_published']),
            ];
            try {
                CareerJob::save($postId > 0 ? $postId : null, $data);
            } catch (InvalidArgumentException $e) {
                // Keep what was typed so nothing is lost.
                $editing = $data + ['id' => $postId];
                throw $e;
            }
            $flash = $postId > 0 ? 'Job posting updated.' : 'Job posting created.';
        } elseif ($action === 'publish' || $action === 'unpublish') {
            CareerJob::setPublished($postId, $action === 'publish');
            $flash = $action === 'publish' ? 'Posting is now live on the Careers page.' : 'Posting hidden from the Careers page.';
        } elseif ($action === 'delete') {
            CareerJob::delete($postId);
            $flash = 'Posting deleted. Applications already received are kept.';
        }
    } catch (Throwable $e) {
        $flash = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Could not save. Have you run the career_jobs SQL step? (' . $e->getMessage() . ')';
        $flashType = 'err';
    }
}

if ($editing === null && isset($_GET['edit'])) {
    $editing = CareerJob::find((int) $_GET['edit']);
}
$creatingNew = isset($_GET['new']) || ($editing !== null && empty($editing['id']));

try {
    $jobs = CareerJob::listAll();
} catch (Throwable $e) {
    $jobs = [];
    $flash = 'The job postings table is missing. Run database/migrations/2026-10-09_career_jobs.sql in phpMyAdmin first.';
    $flashType = 'err';
}

$f = $editing ?? ['id' => 0, 'title' => '', 'category' => 'cleaning', 'job_type' => 'full_time', 'location' => '', 'pay' => '',
    'summary' => '', 'description' => '', 'requirements' => '', 'closes_on' => '', 'is_published' => 1];
$showForm = $editing !== null || $creatingNew;

mahe_admin_head('Job Postings', 'jobs', $user);
?>
<style>
  .fgrid{display:grid; grid-template-columns:1fr 1fr; gap:14px;}
  .fgrid .full{grid-column:1/-1;}
  .fgrid label{display:block; font-size:11.5px; font-weight:700; color:var(--muted); margin-bottom:4px;}
  .fgrid input[type=text], .fgrid input[type=date], .fgrid select, .fgrid textarea{width:100%; box-sizing:border-box;}
  .fgrid textarea{min-height:110px; resize:vertical;}
  .row-actions{display:flex; gap:10px; flex-wrap:wrap; align-items:center;}
  .row-actions form{margin:0;}
  .lnk{background:none; color:var(--gold-dark); padding:0; font-size:13px; font-weight:700; text-decoration:none; cursor:pointer; border:0;}
  .lnk:hover{text-decoration:underline; background:none;}
  .lnk.red{color:#b02a37;}
  @media (max-width:640px){ .fgrid{grid-template-columns:1fr;} }
</style>
<div class="page-head">
  <h1>Job Postings</h1>
  <?php if (!$showForm): ?><a class="btn" href="jobs.php?new=1"><i class="bi bi-plus-lg"></i> New posting</a><?php endif; ?>
</div>
<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<?php if ($showForm): ?>
<div class="card">
  <h3><?= !empty($f['id']) ? 'Edit posting' : 'New posting' ?></h3>
  <form method="post" action="jobs.php">
    <?= mahe_csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="job_id" value="<?= (int) $f['id'] ?>">
    <div class="fgrid">
      <div class="full"><label>Job title *</label><input type="text" name="title" maxlength="150" value="<?= mahe_e((string) $f['title']) ?>" placeholder="e.g. Residential Cleaner" required></div>
      <div><label>Category *</label>
        <select name="category"><?php foreach (CareerJob::CATEGORIES as $k => $label): ?>
          <option value="<?= mahe_e($k) ?>" <?= $f['category'] === $k ? 'selected' : '' ?>><?= mahe_e($label) ?></option>
        <?php endforeach; ?></select></div>
      <div><label>Job type *</label>
        <select name="job_type"><?php foreach (CareerJob::TYPES as $k => $label): ?>
          <option value="<?= mahe_e($k) ?>" <?= $f['job_type'] === $k ? 'selected' : '' ?>><?= mahe_e($label) ?></option>
        <?php endforeach; ?></select></div>
      <div><label>Location</label><input type="text" name="location" maxlength="150" value="<?= mahe_e((string) $f['location']) ?>" placeholder="e.g. Surrey, BC"></div>
      <div><label>Pay (optional)</label><input type="text" name="pay" maxlength="100" value="<?= mahe_e((string) $f['pay']) ?>" placeholder="e.g. $22–26/hour"></div>
      <div class="full"><label>Short summary * <span style="font-weight:400;">(shown on the card, max 300 characters)</span></label><input type="text" name="summary" maxlength="300" value="<?= mahe_e((string) $f['summary']) ?>" required></div>
      <div class="full"><label>Full description *</label><textarea name="description" required><?= mahe_e((string) $f['description']) ?></textarea></div>
      <div class="full"><label>Requirements (optional)</label><textarea name="requirements"><?= mahe_e((string) $f['requirements']) ?></textarea></div>
      <div><label>Closing date (optional — it hides itself after this day)</label><input type="date" name="closes_on" value="<?= mahe_e((string) $f['closes_on']) ?>"></div>
      <div style="display:flex;align-items:flex-end;"><label style="display:flex;gap:8px;align-items:center;font-size:13px;color:var(--text);margin:0 0 8px;">
        <input type="checkbox" name="is_published" value="1" <?= !empty($f['is_published']) ? 'checked' : '' ?>> Publish on the Careers page now</label></div>
    </div>
    <div class="row-actions" style="margin-top:16px;">
      <button type="submit">Save posting</button>
      <a class="lnk" href="jobs.php">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="card">
<?php if (!$jobs): ?>
  <div class="empty">No postings yet. Click “New posting” to publish your first gig.</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Position</th><th>Category</th><th>Type</th><th>Closes</th><th>Status</th><th>Applicants</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($jobs as $j):
        $live = (int) $j['is_live'] === 1;
        $expired = (int) $j['is_published'] === 1 && !$live;
        $cls = $live ? 'active' : ($expired ? 'rejected' : 'archived');
        $lbl = $live ? 'Live' : ($expired ? 'Closed (date passed)' : 'Hidden');
    ?>
      <tr>
        <td><strong><?= mahe_e($j['title']) ?></strong><br><span style="color:#889;font-size:11px;"><?= mahe_e($j['location'] ?: '—') ?></span></td>
        <td><?= mahe_e(CareerJob::CATEGORIES[$j['category']] ?? $j['category']) ?></td>
        <td><?= mahe_e(CareerJob::TYPES[$j['job_type']] ?? $j['job_type']) ?></td>
        <td><?= mahe_e($j['closes_on'] ?: '—') ?></td>
        <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
        <td><?= (int) $j['applicants'] > 0 ? '<a class="link" href="careers.php">' . (int) $j['applicants'] . '</a>' : '0' ?></td>
        <td><div class="row-actions">
          <a class="lnk" href="jobs.php?edit=<?= (int) $j['id'] ?>">Edit</a>
          <form method="post"><?= mahe_csrf_field() ?><input type="hidden" name="job_id" value="<?= (int) $j['id'] ?>">
            <input type="hidden" name="action" value="<?= (int) $j['is_published'] === 1 ? 'unpublish' : 'publish' ?>">
            <button type="submit" class="lnk"><?= (int) $j['is_published'] === 1 ? 'Hide' : 'Publish' ?></button></form>
          <form method="post" onsubmit="return confirm('Delete this posting? Applications already received are kept.');"><?= mahe_csrf_field() ?>
            <input type="hidden" name="job_id" value="<?= (int) $j['id'] ?>"><input type="hidden" name="action" value="delete">
            <button type="submit" class="lnk red">Delete</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
