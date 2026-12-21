<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/User.php';

$user = mahe_require_super_admin();
$flash = '';
$flashType = 'ok';

$targetId = (int) ($_GET['id'] ?? $_POST['user_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();

    try {
        if (($_POST['action'] ?? '') === 'update_profile') {
            User::updateProfile(
                $targetId,
                mahe_post_string('name', 150),
                mahe_post_string('email', 190),
                mahe_post_string('phone', 40) ?: null
            );
            $flash = 'Profile updated.';
        } elseif (($_POST['action'] ?? '') === 'reset_password') {
            User::resetPassword($targetId, (string) ($_POST['new_password'] ?? ''));
            $flash = 'Password reset. Share the new password with them directly.';
        } elseif (($_POST['action'] ?? '') === 'toggle_active') {
            User::setActive($targetId, (int) $_POST['active'] === 1);
            $flash = 'Status updated.';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    }
}

$admin = $targetId > 0 ? User::findById($targetId) : null;

if (!$admin || $admin['role'] !== User::ROLE_ADMIN) {
    mahe_admin_head('Admin Not Found', 'admins', $user);
    echo '<div class="card"><div class="empty">That admin account does not exist.</div></div>';
    mahe_admin_foot();
    exit;
}

mahe_admin_head($admin['name'], 'admins', $user);
?>
<div class="page-head">
  <h1><?= mahe_e($admin['name']) ?> <span class="badge <?= $admin['active'] ? 'active' : 'inactive' ?>" style="margin-left:8px;vertical-align:middle;"><?= $admin['active'] ? 'active' : 'inactive' ?></span></h1>
  <a href="admins.php" class="link">&larr; Back to Admins</a>
</div>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="two-col">
  <div>
    <div class="card">
      <h3 style="margin-top:0;">Edit Profile</h3>
      <form method="post">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <input type="hidden" name="user_id" value="<?= (int) $admin['id'] ?>">
        <label style="display:block;font-size:11px;margin-bottom:2px;">Name</label>
        <input type="text" name="name" value="<?= mahe_e($admin['name']) ?>" style="width:100%;margin-bottom:8px;" required>
        <label style="display:block;font-size:11px;margin-bottom:2px;">Email</label>
        <input type="email" name="email" value="<?= mahe_e($admin['email']) ?>" style="width:100%;margin-bottom:8px;" required>
        <label style="display:block;font-size:11px;margin-bottom:2px;">Phone</label>
        <input type="text" name="phone" value="<?= mahe_e($admin['phone'] ?? '') ?>" style="width:100%;margin-bottom:8px;" placeholder="Optional">
        <button type="submit" style="width:100%;">Save Changes</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <h3 style="margin-top:0;">Reset Password</h3>
      <p style="font-size:12px;color:#889;margin-top:-6px;">Sets a new password directly. Share it with them through a secure channel.</p>
      <form method="post" onsubmit="return confirm('Reset this admin\'s password? Their current password will stop working immediately.');">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="user_id" value="<?= (int) $admin['id'] ?>">
        <input type="text" name="new_password" placeholder="New password (min. 10 characters)" style="width:100%;margin-bottom:8px;" required>
        <button type="submit" style="width:100%;">Reset Password</button>
      </form>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Account Status</h3>
      <p style="font-size:12px;color:#889;">A deactivated admin can no longer sign in. As the super admin, only you can do this — regular admins can't deactivate each other.</p>
      <form method="post" onsubmit="return confirm('<?= $admin['active'] ? 'Deactivate' : 'Reactivate' ?> this admin?');">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="toggle_active">
        <input type="hidden" name="user_id" value="<?= (int) $admin['id'] ?>">
        <input type="hidden" name="active" value="<?= $admin['active'] ? 0 : 1 ?>">
        <button type="submit" class="<?= $admin['active'] ? 'danger' : '' ?>" style="width:100%;"><?= $admin['active'] ? 'Deactivate' : 'Reactivate' ?></button>
      </form>
    </div>
  </div>
</div>
<?php
mahe_admin_foot();
