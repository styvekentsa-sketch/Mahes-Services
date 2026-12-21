<?php
/**
 * Shared admin chrome. Include AFTER calling mahe_require_admin() (or
 * mahe_require_operator() for the operator side reusing this file) so
 * $adminUser is defined, then call mahe_admin_head($title, 'active-key')
 * to open the page and mahe_admin_foot() to close it.
 */
declare(strict_types=1);

/**
 * Nav groups shown in the sidebar. Grouped/labeled the way the admin
 * panel spec recommends (Operations / Business / Communication /
 * People) — only pages that actually exist are listed; unbuilt spec
 * items (Live Tracking, Reports, Audit Log, Notifications, Settings)
 * are deliberately left out rather than linked as dead pages.
 */
const MAHE_ADMIN_NAV = [
    'Operations' => [
        'dashboard' => ['dashboard.php', 'bi-speedometer2', 'Dashboard'],
        'bookings' => ['bookings.php', 'bi-calendar-check', 'Bookings'],
        'live_jobs' => ['live-jobs.php', 'bi-stopwatch', 'Live Jobs'],
        'customers' => ['customers.php', 'bi-people', 'Customers'],
        'vehicles' => ['vehicles.php', 'bi-truck', 'Vehicles'],
        'operators' => ['operators.php', 'bi-person-badge', 'Operators'],
        'admins' => ['admins.php', 'bi-shield-lock', 'Admins', true],
    ],
    'Business' => [
        'services' => ['services.php', 'bi-grid-1x2', 'Services'],
    ],
    'Communication' => [
        'team_chat' => ['team-chat.php', 'bi-chat-dots', 'Team Chat'],
        'messages' => ['messages.php', 'bi-envelope', 'Messages'],
        'reviews' => ['reviews.php', 'bi-star', 'Reviews'],
    ],
    'People' => [
        'jobs' => ['jobs.php', 'bi-megaphone', 'Job Postings'],
        'careers' => ['careers.php', 'bi-briefcase', 'Careers Applications'],
    ],
];

function mahe_admin_head(string $title, string $active, array $user): void
{
    // Count of overdue jobs for the red badge next to "Live Jobs" (0 if the
    // job-timer migration has not been run yet — it never breaks a page).
    $overdueJobs = 0;
    if (is_file(__DIR__ . '/../classes/JobTimer.php')) {
        require_once __DIR__ . '/../classes/JobTimer.php';
        $overdueJobs = JobTimer::overdueCount();
    }
    // Unread private messages from operators (0 until the staff-chat SQL is run).
    $staffUnread = 0;
    if (is_file(__DIR__ . '/../classes/StaffChat.php')) {
        try {
            require_once __DIR__ . '/../classes/StaffChat.php';
            $staffUnread = StaffChat::unreadTotal($user);
        } catch (Throwable $e) {
            $staffUnread = 0;
        }
    }
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= mahe_e($title) ?> — MAHE'S SERVICES Admin</title>
<link href="https://fonts.googleapis.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Montserrat:wght@600;700&display=swap" rel="stylesheet">
<link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<style>
  :root {
    --navy:#1A2B48; --navy-light:#243a5e; --gold:#C5A048; --gold-dark:#a8853a;
    --bg:#f3f4f7; --border:#e6e8ec; --text:#1D2733; --muted:#6b7280;
    --sidebar-w:240px; --radius:12px;
  }
  *{box-sizing:border-box;}
  html,body{margin:0;padding:0; overflow-x:hidden; max-width:100%;}
  body{
    font-family:'Lato',system-ui,-apple-system,sans-serif;
    background:var(--bg); color:var(--text); font-size:14px; line-height:1.5;
    -webkit-font-smoothing:antialiased;
  }
  h1,h2,h3,h4{font-family:'Montserrat',sans-serif;}
  a{color:inherit;}

  /* ---------- Shell layout ---------- */
  .shell{display:flex;min-height:100vh;}

  /* ---------- Sidebar ---------- */
  .sidebar{
    width:var(--sidebar-w); flex-shrink:0; background:var(--navy); color:#fff;
    display:flex; flex-direction:column; position:sticky; top:0; height:100vh; height:100dvh;
    overflow-y:auto; overflow-x:hidden; z-index:40;
    -webkit-overflow-scrolling:touch; overscroll-behavior:contain;
  }
  .sidebar .brand{
    display:flex; align-items:center; gap:10px; padding:20px 18px;
    border-bottom:1px solid rgba(255,255,255,.08);
  }
  .sidebar .brand .mark{
    width:34px; height:34px; border-radius:9px; background:var(--gold);
    display:flex; align-items:center; justify-content:center;
    font-family:'Montserrat',sans-serif; font-weight:700; color:var(--navy); font-size:15px; flex-shrink:0;
  }
  .sidebar .brand .txt{font-family:'Montserrat',sans-serif; font-weight:700; font-size:14px; line-height:1.25;}
  .sidebar .brand .txt small{display:block; font-weight:400; font-size:11px; color:rgba(255,255,255,.55); margin-top:1px;}
  .sidebar-close{display:none; background:none; border:0; color:rgba(255,255,255,.7); font-size:20px; margin-left:auto; cursor:pointer; padding:4px;}

  .nav-group{padding:14px 12px 4px;}
  .nav-group-label{
    font-size:10.5px; text-transform:uppercase; letter-spacing:1px; font-weight:700;
    color:rgba(255,255,255,.4); padding:0 10px 6px;
  }
  .sidebar nav a{
    display:flex; align-items:center; gap:11px; padding:9px 12px; margin-bottom:2px;
    color:rgba(255,255,255,.78); text-decoration:none; font-size:13.5px; font-weight:600;
    border-radius:8px; transition:background .15s, color .15s;
  }
  .sidebar nav a i{font-size:15px; width:18px; text-align:center; flex-shrink:0;}
  .sidebar nav a:hover{background:rgba(255,255,255,.06); color:#fff;}
  .sidebar nav a.active{background:var(--gold); color:var(--navy);}
  .nav-badge{margin-left:auto; background:#d92d20; color:#fff; border-radius:100px; font-size:10.5px; font-weight:700; padding:1px 8px; line-height:1.5;}

  .sidebar-footer{
    margin-top:auto; padding:14px 18px; border-top:1px solid rgba(255,255,255,.08);
    padding-bottom:calc(14px + env(safe-area-inset-bottom, 0px));
  }
  .sidebar-footer .who{display:flex; align-items:center; gap:9px; margin-bottom:10px;}
  .sidebar-footer .avatar{
    width:30px; height:30px; border-radius:50%; background:rgba(255,255,255,.12);
    display:flex; align-items:center; justify-content:center; font-weight:700; font-size:12px; flex-shrink:0;
  }
  .sidebar-footer .name{font-size:12.5px; font-weight:700; color:#fff; line-height:1.2;}
  .sidebar-footer .role{font-size:10.5px; color:var(--gold); text-transform:uppercase; letter-spacing:.5px;}
  .sidebar-footer a.logout{
    display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600;
    color:rgba(255,255,255,.65); text-decoration:none;
  }
  .sidebar-footer a.logout:hover,.sidebar-footer a.logout.current{color:#fff;}
  .sidebar-footer a.logout.current i{color:var(--gold);}

  .sidebar-overlay{display:none; position:fixed; inset:0; background:rgba(11,18,38,.55); z-index:39;}

  /* ---------- Mobile top bar (hidden on desktop) ---------- */
  .mobile-topbar{
    display:none; position:sticky; top:0; z-index:30; background:var(--navy); color:#fff;
    align-items:center; gap:12px; padding:12px 16px; box-shadow:0 2px 8px rgba(0,0,0,.1);
  }
  .mobile-topbar button{
    background:rgba(255,255,255,.1); border:0; color:#fff; width:36px; height:36px;
    border-radius:8px; font-size:17px; cursor:pointer; flex-shrink:0;
  }
  .mobile-topbar .txt{font-family:'Montserrat',sans-serif; font-weight:700; font-size:14px;}
  .mobile-topbar .txt small{display:block; font-weight:400; font-size:10.5px; color:rgba(255,255,255,.55);}

  /* ---------- Main content ---------- */
  .main{flex:1; min-width:0; padding:30px 34px 60px; max-width:1180px;}
  .topbar{display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:22px; flex-wrap:wrap; min-width:0;}
  .topbar h1{font-size:21px; margin:0; font-weight:700; color:var(--navy); min-width:0;}

  .card{background:#fff; border:1px solid var(--border); border-radius:var(--radius); padding:20px 22px; box-shadow:0 1px 3px rgba(16,24,40,.04); margin-bottom:18px; min-width:0;}
  .card h3{margin-top:0; font-size:14.5px; font-weight:700; color:var(--navy);}

  .table-scroll{overflow-x:auto; margin:0 -2px; min-width:0;}
  table{width:100%; border-collapse:collapse; font-size:13px; min-width:560px;}
  th,td{text-align:left; padding:10px 10px; border-bottom:1px solid var(--border); vertical-align:top;}
  th{color:var(--muted); font-weight:700; font-size:10.5px; text-transform:uppercase; letter-spacing:.5px; white-space:nowrap;}
  tbody tr:hover{background:#fafbfc;}

  .badge{display:inline-block; font-size:11px; padding:3px 10px; border-radius:100px; font-weight:700; white-space:nowrap;}
  .badge.pending,.badge.new,.badge.unread{background:#fff3cd; color:#7a5a16;}
  .badge.confirmed,.badge.assigned,.badge.read,.badge.reviewed{background:#dbe6f7; color:#1a3d7a;}
  .badge.in_progress{background:#dcefff; color:#0b5ed7;}
  .badge.completed,.badge.approved,.badge.active{background:#d1f2ea; color:#0f5132;}
  .badge.cancelled,.badge.rejected,.badge.inactive{background:#f8d7da; color:#842029;}
  .badge.archived,.badge.maintenance{background:#e9ecef; color:#495057;}

  .stat-grid{display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:14px; margin-bottom:22px; min-width:0;}
  .stat{background:#fff; border:1px solid var(--border); border-radius:var(--radius); padding:16px 18px; box-shadow:0 1px 3px rgba(16,24,40,.04); display:flex; align-items:center; gap:13px; min-width:0;}
  .stat .icon{width:40px; height:40px; border-radius:10px; background:rgba(197,160,72,.14); color:var(--gold-dark); display:flex; align-items:center; justify-content:center; font-size:17px; flex-shrink:0;}
  .stat .num{font-size:22px; font-weight:700; color:var(--navy); font-family:'Montserrat',sans-serif; line-height:1.1;}
  .stat .label{font-size:11.5px; color:var(--muted); margin-top:2px;}

  select, input[type=text], input[type=email], input[type=password], input[type=date], textarea{
    padding:8px 10px; border:1px solid #d9dce1; border-radius:8px; font-size:13px; font-family:inherit; color:var(--text);
  }
  select:focus, input:focus, textarea:focus{outline:2px solid rgba(197,160,72,.35); border-color:var(--gold);}
  button, .btn{background:var(--navy); color:#fff; border:0; padding:9px 18px; border-radius:8px; cursor:pointer; font-size:13px; font-weight:700; text-decoration:none; display:inline-block; transition:background .15s;}
  button:hover, .btn:hover{background:var(--navy-light);}
  button.danger{background:#b02a37;}
  button.danger:hover{background:#8f2129;}
  a.link{color:var(--gold-dark); font-weight:700; font-size:13px; text-decoration:none;}
  a.link:hover{text-decoration:underline;}
  .empty{color:#9aa3af; font-size:13px; padding:24px 0; text-align:center;}
  .msg{padding:11px 15px; border-radius:9px; font-size:13px; margin-bottom:16px;}
  .msg.ok{background:#d1f2ea; color:#0f5132;}
  .msg.err{background:#f8d7da; color:#842029;}

  .two-col{display:grid; grid-template-columns:2fr 1fr; gap:20px; align-items:start; min-width:0;}
  .two-col > *{min-width:0;}

  @media (max-width: 900px) {
    .sidebar{position:fixed; left:0; top:0; bottom:0; height:auto; padding-bottom:70px; transform:translateX(-100%); transition:transform .2s ease; box-shadow:4px 0 24px rgba(0,0,0,.2);}
    .sidebar.open{transform:translateX(0);}
    .sidebar-close{display:block;}
    .sidebar-overlay.open{display:block;}
    .mobile-topbar{display:flex;}
    .main{padding:20px 16px 50px;}
    .topbar h1{font-size:18px;}
    .stat-grid{grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:10px;}
    .stat{padding:13px 14px;}
    .card{padding:16px;}
    .two-col{grid-template-columns:1fr;}
  }

  @media (max-width: 480px) {
    .stat-grid{grid-template-columns:1fr 1fr;}
  }
  @media (max-width: 360px) {
    .stat-grid{grid-template-columns:1fr;}
  }
</style>
</head>
<body>
<div class="mobile-topbar">
  <button type="button" id="mahe-sidebar-toggle" aria-label="Open menu"><i class="bi bi-list"></i></button>
  <div class="txt">MAHE'S SERVICES<small>Admin Panel</small></div>
</div>
<div class="sidebar-overlay" id="mahe-sidebar-overlay"></div>
<div class="shell">
  <div class="sidebar" id="mahe-sidebar">
    <div class="brand">
      <div class="mark">M</div>
      <div class="txt">MAHE'S SERVICES<small>Admin Panel</small></div>
      <button type="button" class="sidebar-close" id="mahe-sidebar-close" aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
    </div>
    <?php foreach (MAHE_ADMIN_NAV as $group => $items): ?>
      <div class="nav-group">
        <div class="nav-group-label"><?= mahe_e($group) ?></div>
        <nav>
          <?php foreach ($items as $key => $item): [$href, $icon, $label] = $item; if (($item[3] ?? false) && $user['role'] !== 'super_admin') continue; ?>
            <a href="<?= mahe_e($href) ?>" class="<?= $active === $key ? 'active' : '' ?>"><i class="bi <?= mahe_e($icon) ?>"></i> <?= mahe_e($label) ?><?php if ($key === 'live_jobs' && $overdueJobs > 0): ?><span class="nav-badge"><?= (int) $overdueJobs ?></span><?php endif; ?><?php if ($key === 'team_chat'): ?><span class="nav-badge" data-sc-total<?= $staffUnread > 0 ? '' : ' style="display:none"' ?>><?= (int) $staffUnread ?></span><?php endif; ?></a>
          <?php endforeach; ?>
        </nav>
      </div>
    <?php endforeach; ?>
    <div class="sidebar-footer">
      <div class="who">
        <div class="avatar"><?= mahe_e(strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
        <div>
          <div class="name"><?= mahe_e($user['name']) ?></div>
          <div class="role"><?= mahe_e(str_replace('_', ' ', $user['role'])) ?></div>
        </div>
      </div>
      <a href="change-password.php" class="logout<?= $active === 'change_password' ? ' current' : '' ?>" style="margin-bottom:8px;"><i class="bi bi-key"></i> Change My Password</a>
      <a href="logout.php" class="logout"><i class="bi bi-box-arrow-right"></i> Log Out</a>
    </div>
  </div>
  <div class="main">
<?php
}

function mahe_admin_foot(): void
{
    ?>
  </div>
</div>
<script>
(function () {
  var sidebar = document.getElementById('mahe-sidebar');
  var overlay = document.getElementById('mahe-sidebar-overlay');
  var openBtn = document.getElementById('mahe-sidebar-toggle');
  var closeBtn = document.getElementById('mahe-sidebar-close');

  function openSidebar() {
    sidebar.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  }

  if (openBtn) openBtn.addEventListener('click', openSidebar);
  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
  if (overlay) overlay.addEventListener('click', closeSidebar);
})();

/* Keep the red "Team Chat" badge up to date while any admin page is open. */
(function () {
  var badge = document.querySelector('[data-sc-total]');
  if (!badge || window.MaheStaff) return;
  function tick() {
    if (document.hidden) return;
    fetch('../api/staff-chat.php?action=summary&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.ok) return;
        badge.textContent = d.total > 99 ? '99+' : String(d.total);
        badge.style.display = d.total > 0 ? '' : 'none';
      })
      .catch(function () {});
  }
  setInterval(tick, 20000);
})();
</script>
</body>
</html>
<?php
}
