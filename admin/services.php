<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Service.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();

    try {
        $slug = mahe_key((string) ($_POST['slug'] ?? ''));
        Service::update(
            $slug,
            mahe_post_string('name', 150),
            mahe_post_string('summary', 500),
            isset($_POST['active'])
        );
        $flash = 'Service updated.';
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    }
}

$services = Service::listAll();

mahe_admin_head('Services', 'services', $user);
?>
<div class="page-head"><h1>Services</h1></div>
<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="msg" style="background:#fff3cd;color:#7a5a16;">
  <strong>How this works:</strong> deactivating a service here stops <em>new bookings</em> for it — the booking form will reject a submission for a disabled service with a clear message, and existing bookings are never affected. It does <strong>not</strong> hide the service from the marketing pages (those are static HTML, not database-driven) — if you're pausing a service publicly, tell your developer to update the relevant page too.
</div>

<div class="card">
<?php foreach ($services as $s): ?>
  <form method="post" style="border:1px solid #eee;border-radius:10px;padding:16px;margin-bottom:14px;">
    <?= mahe_csrf_field() ?>
    <input type="hidden" name="slug" value="<?= mahe_e($s['slug']) ?>">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <strong style="font-size:14px;"><?= mahe_e($s['division_name']) ?></strong>
      <span class="badge <?= $s['active'] ? 'active' : 'inactive' ?>"><?= $s['active'] ? 'active' : 'inactive' ?></span>
    </div>
    <label style="display:block;font-size:11px;margin-bottom:2px;">Display Name</label>
    <input type="text" name="name" value="<?= mahe_e($s['name']) ?>" style="width:100%;margin-bottom:8px;" required>
    <label style="display:block;font-size:11px;margin-bottom:2px;">Summary</label>
    <textarea name="summary" rows="2" style="width:100%;padding:7px 9px;border:1px solid #ddd;border-radius:6px;font-size:13px;margin-bottom:8px;" required><?= mahe_e($s['summary']) ?></textarea>
    <label style="font-size:12px;"><input type="checkbox" name="active" value="1" <?= $s['active'] ? 'checked' : '' ?>> Accepting new bookings for this service</label>
    <div style="margin-top:10px;"><button type="submit">Save</button></div>
  </form>
<?php endforeach; ?>
</div>
<?php
mahe_admin_foot();
