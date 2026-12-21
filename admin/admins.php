<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/User.php';

$user = mahe_require_super_admin();
$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();

    try {
        if (($_POST['action'] ?? '') === 'create') {
            $name = mahe_post_string('name', 150);
            $email = mahe_post_string('email', 190);
            $password = (string) ($_POST['password'] ?? '');

            if ($name === '' || !mahe_valid_email($email) || strlen($password) < 10) {
                throw new InvalidArgumentException('Please provide a name, a valid email, and a password of at least 10 characters.');
            }

            // Always a regular admin — creating another super admin isn't
            // available from this UI; there is exactly one (the site owner).
            User::create($name, $email, $password, User::ROLE_ADMIN, mahe_post_string('phone', 40) ?: null);
            $flash = 'Admin account created. Share the email and password with them directly.';
        } elseif (($_POST['action'] ?? '') === 'toggle_active') {
            User::setActive((int) $_POST['user_id'], (int) $_POST['active'] === 1);
            $flash = 'Admin status updated.';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    }
}

$admins = User::listByRole(User::ROLE_ADMIN);

mahe_admin_head('Admins', 'admins', $user);
?>
<div class="page-head"><h1>Admins</h1></div>
<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>
<p style="font-size:12px;color:#889;margin-top:-10px;margin-bottom:16px;">Only you, as the super admin, can create or deactivate admin accounts — regular admins can't manage each other.</p>

<div class="card">
  <h3 style="margin-top:0;font-size:15px;">Add Admin</h3>
  <p style="font-size:12px;color:#889;margin-top:-6px;">Full access to everything in this panel except admin-account management — only add people you trust with that. Share the email/password with them directly; there's no self-signup.</p>
  <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">
    <?= mahe_csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div><label style="display:block;font-size:11px;">Name</label><input type="text" name="name" required></div>
    <div><label style="display:block;font-size:11px;">Email</label><input type="email" name="email" required></div>
    <div><label style="display:block;font-size:11px;">Temporary Password</label><input type="text" name="password" placeholder="min. 10 characters" required></div>
    <div><label style="display:block;font-size:11px;">Phone</label><input type="text" name="phone" placeholder="Optional"></div>
    <button type="submit">Add Admin</button>
  </form>
</div>

<div class="card">
<?php if (!$admins): ?>
  <div class="empty">No admins yet.</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Added</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($admins as $a): ?>
      <tr>
        <td><a class="link" href="admin-details.php?id=<?= (int) $a['id'] ?>"><?= mahe_e($a['name']) ?></a></td>
        <td><?= mahe_e($a['email']) ?></td>
        <td><?= $a['phone'] ? mahe_e($a['phone']) : '—' ?></td>
        <td><span class="badge <?= $a['active'] ? 'active' : 'inactive' ?>"><?= $a['active'] ? 'active' : 'inactive' ?></span></td>
        <td><?= mahe_e($a['created_at']) ?></td>
        <td><a class="link" href="admin-details.php?id=<?= (int) $a['id'] ?>">Manage</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
