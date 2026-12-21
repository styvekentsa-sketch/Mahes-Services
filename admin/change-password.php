<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/password_change.php';
require_once __DIR__ . '/_chrome.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    [$flash, $flashType] = mahe_handle_password_change($user, 'login.php');
}

mahe_admin_head('Change My Password', 'change_password', $user);
?>
<style>
  .pw-card{max-width:460px;}
  .pw-label{display:block;font-size:11.5px;font-weight:700;color:var(--muted);margin:12px 0 4px;}
  .pw-input{width:100%;}
  .pw-hint{font-size:11.5px;color:#889;margin-top:5px;}
  .pw-show{display:flex;align-items:center;gap:7px;font-size:12.5px;color:var(--muted);margin:14px 0 16px;cursor:pointer;}
</style>
<div class="page-head">
  <h1>Change My Password</h1>
</div>

<?php if ($flash): ?><div class="msg <?= mahe_e($flashType) ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="card pw-card">
  <h3>Your account: <?= mahe_e($user['email']) ?></h3>
  <form method="post">
    <?php mahe_password_change_fields(); ?>
    <button type="submit" style="width:100%;">Save New Password</button>
  </form>
</div>
<?php
mahe_admin_foot();
