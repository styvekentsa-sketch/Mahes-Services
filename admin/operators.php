<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/User.php';

$user = mahe_require_admin();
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

            User::create($name, $email, $password, User::ROLE_OPERATOR, mahe_post_string('phone', 40) ?: null);
            $flash = 'Operator account created.';
        } elseif (($_POST['action'] ?? '') === 'toggle_active') {
            User::setActive((int) $_POST['user_id'], (int) $_POST['active'] === 1);
            $flash = 'Operator status updated.';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    }
}

$operators = User::listByRole(User::ROLE_OPERATOR);

mahe_admin_head('Operators', 'operators', $user);
?>
<div class="page-head"><h1>Operators</h1></div>
<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="card">
  <h3 style="margin-top:0;font-size:15px;">Add Operator</h3>
  <p style="font-size:12px;color:#889;margin-top:-6px;">Share the email/password with the operator directly — there's no self-signup, admins create every operator account.</p>
  <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">
    <?= mahe_csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div><label style="display:block;font-size:11px;">Name</label><input type="text" name="name" required></div>
    <div><label style="display:block;font-size:11px;">Email</label><input type="email" name="email" required></div>
    <div><label style="display:block;font-size:11px;">Temporary Password</label><input type="text" name="password" placeholder="min. 10 characters" required></div>
    <div><label style="display:block;font-size:11px;">Phone</label><input type="text" name="phone" placeholder="Optional"></div>
    <button type="submit">Add Operator</button>
  </form>
</div>

<div class="card">
<?php if (!$operators): ?>
  <div class="empty">No operators yet — the site currently has one operator's worth of work; add accounts here as the team grows (designed for 5+).</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Added</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($operators as $op): ?>
      <tr>
        <td><a class="link" href="operator-details.php?id=<?= (int) $op['id'] ?>"><?= mahe_e($op['name']) ?></a></td>
        <td><?= mahe_e($op['email']) ?></td>
        <td><?= $op['phone'] ? mahe_e($op['phone']) : '—' ?></td>
        <td><span class="badge <?= $op['active'] ? 'active' : 'inactive' ?>"><?= $op['active'] ? 'active' : 'inactive' ?></span></td>
        <td><?= mahe_e($op['created_at']) ?></td>
        <td><a class="link" href="operator-details.php?id=<?= (int) $op['id'] ?>">Manage</a><?php if ($op['active']): ?> &middot; <a class="link" href="team-chat.php?with=<?= (int) $op['id'] ?>">Message</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
