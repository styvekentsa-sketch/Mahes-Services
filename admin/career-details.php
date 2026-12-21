<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/CareerApplication.php';

$user = mahe_require_admin();
$appId = (int) ($_GET['id'] ?? $_POST['application_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    CareerApplication::updateStatus($appId, mahe_key((string) ($_POST['status'] ?? '')));
    header('Location: career-details.php?id=' . $appId);
    exit;
}

$app = $appId > 0 ? CareerApplication::find($appId) : null;

if (!$app) {
    mahe_admin_head('Application Not Found', 'careers', $user);
    echo '<div class="card"><div class="empty">That application does not exist. <a class="link" href="careers.php">Back to applications</a></div></div>';
    mahe_admin_foot();
    exit;
}

// Opening a new application marks it as reviewed, like an inbox.
if ($app['status'] === 'new') {
    CareerApplication::updateStatus($appId, 'reviewed');
    $app['status'] = 'reviewed';
}

$divisionLabels = [
    'cleaning' => 'Cleaning', 'medical_courier' => 'Medical Courier', 'nemt' => 'NEMT Driver',
    'administration' => 'Administration', 'other' => 'Other', 'general' => 'General',
];
$phone = trim((string) ($app['phone'] ?? ''));
$tel = preg_replace('/[^\d+]/', '', $phone);
$waDigits = preg_replace('/\D+/', '', $phone);
$subject = rawurlencode('Your application to MAHE\'S SERVICES' . (!empty($app['position']) ? ' — ' . $app['position'] : ''));
$hasResume = !empty($app['resume_path']);
$resumeExt = $hasResume ? strtolower(pathinfo((string) ($app['resume_filename'] ?: $app['resume_path']), PATHINFO_EXTENSION)) : '';

mahe_admin_head($app['name'], 'careers', $user);
?>
<style>
  .kv{display:grid;grid-template-columns:150px minmax(0,1fr);gap:12px 16px;margin:0;}
  .kv dt{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);padding-top:2px;}
  .kv dd{margin:0;font-size:14px;overflow-wrap:anywhere;}
  .msgbox{background:#f8f9fb;border-radius:10px;padding:14px 16px;font-size:14px;line-height:1.7;white-space:pre-wrap;overflow-wrap:anywhere;}
  .btnrow{display:flex;gap:8px;flex-wrap:wrap;}
  .btn.alt{background:#fff;color:var(--navy);border:1.5px solid var(--navy);}
  .btn.alt:hover{background:#f1f3f7;}
  .btn.wa{background:#1f9d6b;}
  .stbtn{background:none;border:1px solid var(--border);color:var(--navy);padding:7px 14px;border-radius:100px;font-size:12.5px;}
  .stbtn.on{background:var(--navy);color:#fff;border-color:var(--navy);cursor:default;}
  @media (max-width:640px){ .kv{grid-template-columns:minmax(0,1fr);gap:2px 0;} .kv dd{margin-bottom:10px;} }
</style>
<div class="page-head">
  <h1><?= mahe_e($app['name']) ?> <span class="badge <?= mahe_e($app['status']) ?>" style="margin-left:8px;vertical-align:middle;"><?= mahe_e($app['status']) ?></span></h1>
  <a class="link" href="careers.php">&larr; All applications</a>
</div>

<div class="two-col">
  <div>
    <div class="card">
      <h3>Application</h3>
      <dl class="kv">
        <dt>Applied for</dt><dd><strong><?= mahe_e($app['position'] ?: 'General application') ?></strong></dd>
        <dt>Division</dt><dd><?= mahe_e($divisionLabels[$app['division']] ?? ucfirst((string) $app['division'])) ?></dd>
        <dt>Received</dt><dd><?= mahe_e(date('l, M j, Y \a\t g:i A', strtotime((string) $app['created_at']))) ?></dd>
        <dt>Email</dt><dd><a class="link" href="mailto:<?= mahe_e($app['email']) ?>"><?= mahe_e($app['email']) ?></a></dd>
        <dt>Phone</dt><dd><?= $phone !== '' ? '<a class="link" href="tel:' . mahe_e($tel) . '">' . mahe_e($phone) . '</a>' : '—' ?></dd>
      </dl>
    </div>

    <div class="card">
      <h3>About the applicant</h3>
      <div class="msgbox"><?= mahe_e($app['message']) ?></div>
    </div>

    <div class="card">
      <h3>Résumé / CV</h3>
      <?php if ($hasResume): ?>
        <p style="margin:0 0 12px;font-size:13px;"><i class="bi bi-file-earmark-text"></i> <?= mahe_e($app['resume_filename'] ?: 'résumé') ?></p>
        <div class="btnrow">
          <a class="btn" download href="download.php?type=resume&amp;id=<?= (int) $app['id'] ?>"><i class="bi bi-download"></i> Download</a>
          <?php if ($resumeExt === 'pdf'): ?><a class="btn alt" target="_blank" rel="noopener" href="download.php?type=resume&amp;id=<?= (int) $app['id'] ?>"><i class="bi bi-eye"></i> Open</a><?php endif; ?>
        </div>
      <?php else: ?>
        <div class="empty" style="padding:8px 0;text-align:left;">No résumé was attached.</div>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="card">
      <h3>Contact</h3>
      <div class="btnrow" style="flex-direction:column;">
        <a class="btn" href="mailto:<?= mahe_e($app['email']) ?>?subject=<?= $subject ?>"><i class="bi bi-envelope"></i> Reply by email</a>
        <?php if ($tel !== ''): ?><a class="btn alt" href="tel:<?= mahe_e($tel) ?>"><i class="bi bi-telephone"></i> Call</a><?php endif; ?>
        <?php if (strlen($waDigits) >= 8): ?><a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/<?= mahe_e($waDigits) ?>"><i class="bi bi-whatsapp"></i> WhatsApp</a><?php endif; ?>
      </div>
    </div>

    <div class="card">
      <h3>Status</h3>
      <div class="btnrow">
        <?php foreach (['new' => 'New', 'reviewed' => 'Reviewed', 'archived' => 'Archived'] as $k => $label): ?>
          <form method="post" style="margin:0;"><?= mahe_csrf_field() ?>
            <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
            <input type="hidden" name="status" value="<?= $k ?>">
            <button type="submit" class="stbtn <?= $app['status'] === $k ? 'on' : '' ?>" <?= $app['status'] === $k ? 'disabled' : '' ?>><?= $label ?></button>
          </form>
        <?php endforeach; ?>
      </div>
      <p style="font-size:12px;color:var(--muted);margin:12px 0 0;">Archive applications you've dealt with to keep the list clean.</p>
    </div>
  </div>
</div>
<?php
mahe_admin_foot();
