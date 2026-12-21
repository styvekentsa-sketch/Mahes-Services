<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/password_change.php';

$user = mahe_require_operator('../admin/login.php');

// Admins change their password inside the admin panel.
if ($user['role'] !== User::ROLE_OPERATOR) {
    header('Location: ../admin/change-password.php');
    exit;
}

$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    [$flash, $flashType] = mahe_handle_password_change($user, '../admin/login.php');
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#1A2B48">
<title>Change my password — MAHE'S SERVICES</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700&display=swap" rel="stylesheet">
<link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<style>
  :root{--navy:#1A2B48;--navy-d:#0F1B33;--gold:#C5A048;--bg:#f2f4f8;--muted:#6b7280;}
  *{box-sizing:border-box;}
  body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--bg);margin:0;color:#1D2733;-webkit-text-size-adjust:100%;}
  .hero{background:linear-gradient(145deg,var(--navy),var(--navy-d));color:#fff;padding:16px 16px 56px;}
  .hero-in{max-width:720px;margin:0 auto;}
  .bar{display:flex;align-items:center;justify-content:space-between;gap:12px;}
  .brand{display:flex;align-items:center;gap:10px;font-family:'Montserrat',sans-serif;font-weight:700;font-size:14px;line-height:1.2;}
  .brand img{width:36px;height:36px;border-radius:50%;border:2px solid var(--gold);object-fit:cover;background:#fff;}
  .brand small{display:block;font-weight:500;font-size:11px;color:rgba(255,255,255,.6);}
  a.pill{color:#fff;text-decoration:none;font-size:13px;font-weight:600;background:rgba(255,255,255,.12);border-radius:100px;padding:8px 14px;display:inline-flex;align-items:center;gap:6px;}
  a.pill:hover{background:rgba(255,255,255,.2);}
  .hello{margin:22px 0 0;font-family:'Montserrat',sans-serif;}
  .hello h1{margin:0;font-size:24px;font-weight:700;}
  .hello small{display:block;font-size:13px;color:rgba(255,255,255,.7);margin-top:4px;font-family:system-ui,sans-serif;}
  .wrap{max-width:520px;margin:-36px auto 0;padding:0 16px 40px;}
  .box{background:#fff;border-radius:16px;padding:18px;box-shadow:0 6px 18px rgba(26,43,72,.10);}
  .msg{padding:12px 14px;border-radius:12px;font-size:13.5px;margin-bottom:12px;}
  .msg.ok{background:#d1f2ea;color:#0f5132;}
  .msg.err{background:#f8d7da;color:#842029;}
  .pw-label{display:block;font-size:12.5px;font-weight:700;color:var(--muted);margin:14px 0 5px;}
  .pw-label:first-of-type{margin-top:0;}
  .pw-input{width:100%;padding:12px 13px;border:1px solid #d9dce1;border-radius:10px;font-size:16px;font-family:inherit;}
  .pw-input:focus{outline:2px solid rgba(197,160,72,.35);border-color:var(--gold);}
  .pw-hint{font-size:12px;color:#889;margin-top:6px;}
  .pw-show{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--muted);margin:16px 0 18px;cursor:pointer;}
  button{width:100%;background:var(--navy);color:#fff;border:0;padding:13px;border-radius:12px;font-size:15px;font-weight:700;cursor:pointer;}
  button:hover{background:#243a5e;}
  @media (max-width:480px){ .brand small{display:none;} }
</style>
</head>
<body>
<header class="hero">
  <div class="hero-in">
    <div class="bar">
      <div class="brand"><img src="../assets/img/logo-mahe.jpeg" alt=""><div>MAHE'S SERVICES<small>Operator portal</small></div></div>
      <a class="pill" href="index.php"><i class="bi bi-arrow-left"></i> My jobs</a>
    </div>
    <div class="hello"><h1>Change my password</h1><small><?= mahe_e($user['email']) ?></small></div>
  </div>
</header>

<div class="wrap">
  <?php if ($flash): ?><div class="msg <?= mahe_e($flashType) ?>"><?= mahe_e($flash) ?></div><?php endif; ?>
  <div class="box">
    <form method="post">
      <?php mahe_password_change_fields(); ?>
      <button type="submit">Save new password</button>
    </form>
  </div>
</div>
</body>
</html>
