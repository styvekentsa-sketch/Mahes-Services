<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

mahe_start_session();

$error = '';
$emailValue = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = mahe_post_string('email', 190);
    $emailValue = $email;
    $password = (string) ($_POST['password'] ?? ''); // not run through mahe_clean() — a password may legitimately contain any character

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } elseif (mahe_login($email, $password)) {
        $user = mahe_current_user();
        header('Location: ' . (in_array($user['role'], ['admin', 'super_admin'], true) ? 'dashboard.php' : '../operator/index.php'));
        exit;
    } else {
        // Same message whether the account doesn't exist, the password
        // is wrong, or the IP is rate-limited — don't let the response
        // reveal which.
        $error = 'Incorrect email or password, or too many attempts. Please try again shortly.';
    }
}

// Already logged in? Skip straight to the right dashboard.
$existing = mahe_current_user();
if ($existing !== null) {
    header('Location: ' . (in_array($existing['role'], ['admin', 'super_admin'], true) ? 'dashboard.php' : '../operator/index.php'));
    exit;
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Sign In — MAHE'S SERVICES</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<style>
  :root{--navy:#1A2B48; --navy-d:#0F1B33; --gold:#C5A048; --gold-d:#a8872f;}
  *{box-sizing:border-box;}
  body{font-family:'Montserrat',system-ui,sans-serif;background:#eef0f4;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;color:#1D2733;}
  .shell{display:grid;grid-template-columns:1fr 1fr;width:100%;max-width:920px;min-height:520px;background:#fff;border-radius:28px;overflow:hidden;box-shadow:0 24px 60px rgba(26,43,72,.18);}
  .form-side{padding:48px 44px;display:flex;flex-direction:column;justify-content:center;text-align:center;}
  .form-side h1{font-size:34px;font-weight:700;margin:0;color:#1d1d1f;}
  .form-side p.sub{font-size:16px;margin:4px 0 30px;color:#333;}
  .field{position:relative;margin-bottom:18px;}
  .field i.lead{position:absolute;left:20px;top:50%;transform:translateY(-50%);font-size:20px;color:var(--navy);pointer-events:none;}
  .field input{width:100%;height:52px;border:0;border-radius:100px;background:#fff;box-shadow:0 6px 20px rgba(26,43,72,.12);padding:0 52px 0 58px;font:inherit;font-size:14px;color:#1D2733;}
  .field input::placeholder{color:#8a93a3;}
  .field input:focus{outline:2px solid rgba(197,160,72,.6);}
  .field .eye{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:38px;height:38px;border:0;background:none;color:var(--navy);font-size:18px;cursor:pointer;border-radius:50%;padding:0;}
  .field .eye:hover{background:rgba(26,43,72,.07);}
  .btn-sign{margin-top:10px;align-self:center;min-width:190px;height:48px;border:0;border-radius:100px;background:linear-gradient(135deg,var(--navy),#2d4a7c);color:#fff;font:inherit;font-weight:600;font-size:15px;letter-spacing:.5px;cursor:pointer;box-shadow:0 8px 20px rgba(26,43,72,.3);transition:transform .15s,box-shadow .15s;}
  .btn-sign:hover{transform:translateY(-1px);box-shadow:0 12px 24px rgba(26,43,72,.35);}
  .note{margin-top:26px;font-size:12.5px;color:#7a8394;}
  .err{background:#f8d7da;color:#842029;font-size:13px;padding:10px 14px;border-radius:14px;margin-bottom:18px;text-align:left;}
  .panel{position:relative;background:linear-gradient(145deg,var(--navy) 0%,var(--navy-d) 100%);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:48px 40px;overflow:hidden;}
  .panel::before{content:"";position:absolute;width:340px;height:340px;border-radius:50%;background:radial-gradient(circle,rgba(197,160,72,.35),transparent 70%);top:-120px;right:-100px;}
  .panel::after{content:"";position:absolute;width:260px;height:260px;border-radius:50%;background:radial-gradient(circle,rgba(197,160,72,.18),transparent 70%);bottom:-90px;left:-80px;}
  .panel > *{position:relative;z-index:1;}
  .panel img{width:84px;height:84px;object-fit:cover;border-radius:50%;border:3px solid var(--gold);margin-bottom:22px;background:#fff;}
  .panel h2{font-size:30px;font-weight:700;margin:0 0 14px;}
  .panel p{font-size:14.5px;line-height:1.8;max-width:290px;margin:0;color:rgba(255,255,255,.85);}
  .panel .tag{margin-top:26px;font-size:11px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);font-weight:600;}
  @media (max-width:760px){
    body{padding:14px;align-items:flex-start;}
    .shell{grid-template-columns:1fr;border-radius:22px;min-height:0;}
    .panel{order:-1;padding:28px 24px;}
    .panel img{width:58px;height:58px;margin-bottom:12px;}
    .panel h2{font-size:22px;margin-bottom:6px;}
    .panel p,.panel .tag{display:none;}
    .form-side{padding:30px 22px 34px;}
    .form-side h1{font-size:28px;}
  }
</style>
</head>
<body>
<main class="shell">
  <section class="form-side">
    <h1>Hello!</h1>
    <p class="sub">Sign in to your account</p>
    <?php if ($error): ?><div class="err" role="alert"><?= mahe_e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
      <div class="field">
        <i class="bi bi-envelope lead" aria-hidden="true"></i>
        <input type="email" name="email" placeholder="E-Mail" aria-label="Email" value="<?= mahe_e($emailValue) ?>" required <?= $emailValue === '' ? 'autofocus' : '' ?>>
      </div>
      <div class="field">
        <i class="bi bi-lock lead" aria-hidden="true"></i>
        <input type="password" name="password" id="pw" placeholder="Password" aria-label="Password" required <?= $emailValue !== '' ? 'autofocus' : '' ?>>
        <button type="button" class="eye" id="pwToggle" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
      </div>
      <button type="submit" class="btn-sign">SIGN IN</button>
    </form>
    <p class="note">Internal access for MAHE'S SERVICES admins and operators only.</p>
  </section>
  <aside class="panel">
    <img src="../assets/img/logo-mahe.jpeg" alt="MAHE'S SERVICES logo">
    <h2>Welcome Back</h2>
    <p>Manage bookings, track jobs and keep every client served with care.</p>
    <div class="tag">MAHE'S SERVICES</div>
  </aside>
</main>
<script>
  (function () {
    var pw = document.getElementById('pw'), btn = document.getElementById('pwToggle');
    btn.addEventListener('click', function () {
      var show = pw.type === 'password';
      pw.type = show ? 'text' : 'password';
      btn.querySelector('i').className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye');
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  })();
</script>
</body>
</html>
