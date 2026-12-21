<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/StaffChat.php';
require_once __DIR__ . '/../includes/staff_chat_ui.php';

$user = mahe_require_operator('../admin/login.php');

// Admins have their own Team Chat page.
if ($user['role'] !== User::ROLE_OPERATOR) {
    header('Location: ../admin/team-chat.php');
    exit;
}

$ready = StaffChat::available();
$people = $ready ? StaffChat::partners($user) : [];
$withId = (int) ($_GET['with'] ?? 0);
$partner = ($ready && $withId > 0) ? StaffChat::partnerFor($user, $withId) : null;
if ($ready && !$partner && count($people) === 1 && !isset($_GET['list'])) {
    $partner = StaffChat::partnerFor($user, (int) $people[0]['id']);
}
$activeId = $partner ? (int) $partner['id'] : 0;

// If the person has no phone saved, the Call button dials the office number.
$dispatchPhone = trim(mahe_env('MAHE_DISPATCH_PHONE', '+1 (506) 269-8433'));

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#1A2B48">
<title>Messages — MAHE'S SERVICES</title>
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
  .wrap{max-width:720px;margin:-36px auto 0;padding:0 16px 40px;}
  .box{background:#fff;border-radius:16px;padding:14px;box-shadow:0 6px 18px rgba(26,43,72,.10);}
  .msg{padding:12px 14px;border-radius:12px;font-size:13.5px;background:#f8d7da;color:#842029;}
  .sc-back{color:var(--navy);text-decoration:none;font-size:20px;line-height:1;padding:4px 6px 4px 0;}
  .st-title{font-family:'Montserrat',sans-serif;font-size:13px;font-weight:700;color:var(--navy);text-transform:uppercase;letter-spacing:1px;margin:2px 2px 10px;}
  .empty{color:#899;font-size:14px;text-align:center;padding:26px 10px;}
</style>
</head>
<body>
<header class="hero">
  <div class="hero-in">
    <div class="bar">
      <div class="brand"><img src="../assets/img/logo-mahe.jpeg" alt=""><div>MAHE'S SERVICES<small>Operator portal</small></div></div>
      <a class="pill" href="index.php"><i class="bi bi-arrow-left"></i> My jobs</a>
    </div>
    <div class="hello"><h1>Messages</h1><small>Private chat and calls with the office. Clients never see this.</small></div>
  </div>
</header>

<div class="wrap">
<?php if (!$ready): ?>
  <div class="msg">Messages are not available yet. Please tell the office.</div>
<?php elseif (!$people): ?>
  <div class="box"><div class="empty"><i class="bi bi-person-x" style="display:block;font-size:32px;color:var(--gold);margin-bottom:6px;"></i>No admin accounts are available to message right now.</div></div>
<?php elseif ($partner):
    $multi = count($people) > 1;
    $back = $multi
        ? '<a class="sc-back" href="messages.php?list=1" aria-label="Back to the list"><i class="bi bi-arrow-left"></i></a>'
        : '';
    $hasOwnPhone = StaffChat::telNumber((string) ($partner['phone'] ?? '')) !== '';
    $callPhone = $hasOwnPhone ? (string) $partner['phone'] : $dispatchPhone;
    mahe_staff_chat_thread($partner, '../api/staff-chat.php', $callPhone, $back, '', !$hasOwnPhone);
else: ?>
  <div class="st-title">Choose who to message</div>
  <div class="box"><?php mahe_staff_chat_people($people, 0, 'messages.php'); ?></div>
<?php endif; ?>
</div>
<?php if ($ready): mahe_staff_chat_assets(); ?>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.MaheStaff) MaheStaff.watch('../api/staff-chat.php', 10); });</script>
<?php endif; ?>
</body>
</html>
