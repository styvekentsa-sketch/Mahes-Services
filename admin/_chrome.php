<?php
/**
 * Admin panel layout: same design system as the GTC Dashboard (dark sidebar grouped by family and colour,
 * collapsible to an icon rail with Ctrl + B, top bar with breadcrumb, global search Ctrl + K, profile),
 * adapted to MAHE'S SERVICES.
 *
 * Usage, after mahe_require_admin():
 *   mahe_admin_head($title, 'module-key', $user);   … page content …   mahe_admin_foot();
 * The 'dashboard' key opens the Hub layout (no sidebar, full width), like the GTC home page.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_icons.php';

/**
 * Modules, grouped by family. Each family has a colour (tone) used in the sidebar, the page header icon
 * and the Hub tiles. 'super' = super admin only. Only pages that exist are listed.
 */
const MAHE_ADMIN_FAMILIES = [
    'operations' => ['label' => 'Operations', 'tone' => 'blue', 'items' => [
        'bookings'  => ['href' => 'bookings.php',  'icon' => 'calendar', 'label' => 'Bookings',  'desc' => 'Requests, status, assignment'],
        'live_jobs' => ['href' => 'live-jobs.php', 'icon' => 'timer',    'label' => 'Live Jobs', 'desc' => 'Jobs in progress, timers, client chat'],
        'customers' => ['href' => 'customers.php', 'icon' => 'users',    'label' => 'Customers', 'desc' => 'Client records and history'],
        'invoices'  => ['href' => 'invoices.php',  'icon' => 'receipt',  'label' => 'Invoices',  'desc' => 'Invoices, receipts and payments'],
    ]],
    'fleet' => ['label' => 'Fleet & Team', 'tone' => 'green', 'items' => [
        'vehicles'  => ['href' => 'vehicles.php',  'icon' => 'truck',    'label' => 'Vehicles',  'desc' => 'Fleet, status, GPS (Traccar)'],
        'operators' => ['href' => 'operators.php', 'icon' => 'badge',    'label' => 'Operators', 'desc' => 'Field team accounts and workload'],
    ]],
    'communication' => ['label' => 'Communication', 'tone' => 'magenta', 'items' => [
        'team_chat' => ['href' => 'team-chat.php', 'icon' => 'chat',     'label' => 'Team Chat', 'desc' => 'Private chat and calls with operators'],
        'messages'  => ['href' => 'messages.php',  'icon' => 'mail',     'label' => 'Messages',  'desc' => 'Contact form messages from the website'],
        'reviews'   => ['href' => 'reviews.php',   'icon' => 'star',     'label' => 'Reviews',   'desc' => 'Approve client reviews shown on the site'],
    ]],
    'business' => ['label' => 'Business', 'tone' => 'gold', 'items' => [
        'services'  => ['href' => 'services.php',  'icon' => 'layers',    'label' => 'Services',     'desc' => 'Service divisions and cleaning types'],
        'jobs'      => ['href' => 'jobs.php',      'icon' => 'megaphone', 'label' => 'Job Postings', 'desc' => 'Openings published on the Careers page'],
        'careers'   => ['href' => 'careers.php',   'icon' => 'briefcase', 'label' => 'Applications', 'desc' => 'Applications and resumes received'],
    ]],
    'admin' => ['label' => 'Administration', 'tone' => 'slate', 'items' => [
        'admins'    => ['href' => 'admins.php',    'icon' => 'shield',   'label' => 'Admins',    'desc' => 'Admin accounts (super admin only)', 'super' => true],
        'settings'  => ['href' => 'settings.php',  'icon' => 'settings', 'label' => 'Settings',  'desc' => 'My profile, notifications, security, system'],
    ]],
];

/** Families with only the modules this account may open. */
function mahe_admin_families(array $user): array
{
    $out = [];
    foreach (MAHE_ADMIN_FAMILIES as $key => $family) {
        $items = array_filter($family['items'], static fn ($m) => empty($m['super']) || ($user['role'] ?? '') === 'super_admin');
        if ($items) {
            $out[$key] = ['items' => $items] + $family;
        }
    }
    return $out;
}

/** Live counters shown in the sidebar and on the Hub tiles (0 when a table is not there yet). */
function mahe_admin_counters(array $user): array
{
    $c = ['live_jobs' => 0, 'team_chat' => 0, 'messages' => 0, 'pending' => 0, 'reviews' => 0, 'careers' => 0, 'invoices' => 0];
    try {
        $pdo = Database::pdo();
        $c['messages'] = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
        $c['pending'] = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
        $c['reviews'] = (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
        $c['careers'] = (int) $pdo->query("SELECT COUNT(*) FROM career_applications WHERE status = 'new'")->fetchColumn();
    } catch (Throwable $e) {
        // counters are a convenience: never break a page for them
    }
    if (is_file(__DIR__ . '/../classes/JobTimer.php')) {
        try {
            require_once __DIR__ . '/../classes/JobTimer.php';
            $c['live_jobs'] = JobTimer::overdueCount();
        } catch (Throwable $e) {
        }
    }
    if (is_file(__DIR__ . '/../classes/Invoice.php')) {
        require_once __DIR__ . '/../classes/Invoice.php';
        $c['invoices'] = Invoice::overdueCount();
    }
    if (is_file(__DIR__ . '/../classes/StaffChat.php')) {
        try {
            require_once __DIR__ . '/../classes/StaffChat.php';
            $c['team_chat'] = StaffChat::unreadTotal($user);
        } catch (Throwable $e) {
        }
    }
    return $c;
}

function mahe_role_label(string $role): string
{
    return ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'operator' => 'Operator'][$role] ?? ucfirst(str_replace('_', ' ', $role));
}

/** Asset URL with a version stamp (browsers reload a file as soon as it changes). */
function mahe_asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    return '../' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function mahe_admin_head(string $title, string $active, array $user): void
{
    $hub = $active === 'dashboard';
    $families = mahe_admin_families($user);
    $counters = mahe_admin_counters($user);
    $badges = ['live_jobs' => $counters['live_jobs'], 'team_chat' => $counters['team_chat'], 'messages' => $counters['messages'], 'invoices' => $counters['invoices']];

    // Header of a module page: family colour icon, breadcrumb (Home > Family > Module) then the title
    $current = null;
    $family = null;
    foreach ($families as $f) {
        if (isset($f['items'][$active])) {
            $current = $f['items'][$active];
            $family = $f;
        }
    }
    if ($active === 'change_password') {
        $current = ['href' => 'change-password.php', 'icon' => 'key', 'label' => 'My Password'];
        $family = ['label' => 'My account', 'tone' => 'slate'];
    }
    $crumbs = [];
    if ($current && !$hub) {
        $crumbs[] = ['Home', 'dashboard.php'];
        $crumbs[] = [$family['label'], null];
        if (mb_strtolower($current['label']) !== mb_strtolower($title)) {
            $crumbs[] = [$current['label'], $current['href']];
        }
    }
    $name = (string) ($user['name'] ?? '');
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#14213A">
<title><?= mahe_e($title) ?> | MAHE'S SERVICES Admin</title>
<link rel="preload" href="../assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="icon" href="../assets/img/favicon-mahe.jpeg">
<link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="<?= mahe_e(mahe_asset('assets/css/admin-select.css')) ?>" rel="stylesheet">
<link href="<?= mahe_e(mahe_asset('assets/css/admin.css')) ?>" rel="stylesheet">
<link href="<?= mahe_e(mahe_asset('assets/css/admin-search.css')) ?>" rel="stylesheet">
<!-- Collapsed sidebar (icon rail): remembered choice, applied before the page is drawn (assets/js/admin.js) -->
<script>try { if (localStorage.getItem('mahe.sidebar') === 'collapsed') document.documentElement.classList.add('sb-collapsed'); } catch (e) {}</script>
</head>
<body class="dash<?= $hub ? ' dash--hub' : '' ?>">

<?php if (!$hub): ?>
<aside class="sidebar" id="sidebar" aria-label="Admin menu">
    <div class="sidebar__brand">
        <span class="sidebar__logo"><img src="../assets/img/logo-mahe.jpeg" alt="MAHE'S SERVICES" width="42" height="42"></span>
        <span class="sidebar__name">MAHE'S SERVICES<small>Admin</small></span>
    </div>

    <nav class="sidebar__nav">
        <a href="dashboard.php" class="sidebar__link sidebar__link--home" data-tip="Home (Hub)"><?= mahe_icon('grid') ?><span>Home (Hub)</span></a>
        <?php foreach ($families as $f): ?>
            <p class="sidebar__group sidebar__group--<?= mahe_e($f['tone']) ?>" aria-hidden="true"><span><?= mahe_e($f['label']) ?></span></p>
            <?php foreach ($f['items'] as $key => $item): $isActive = $key === $active; $count = $badges[$key] ?? 0; ?>
                <a href="<?= mahe_e($item['href']) ?>" class="sidebar__link sidebar__link--<?= mahe_e($f['tone']) ?><?= $isActive ? ' is-active' : '' ?>" data-tip="<?= mahe_e($item['label']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                    <?= mahe_icon($item['icon']) ?>
                    <span><?= mahe_e($item['label']) ?></span>
                    <?php if ($key === 'team_chat'): ?>
                        <span class="sidebar__count" data-sc-total<?= $count > 0 ? '' : ' style="display:none"' ?>><?= (int) $count ?></span>
                    <?php elseif ($count > 0): ?>
                        <span class="sidebar__count" title="<?= $key === 'live_jobs' ? 'Jobs past their estimated time' : ($key === 'invoices' ? 'Overdue invoices' : 'Unread') ?>"><?= (int) $count ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar__footer">
        <a href="/" class="sidebar__link" target="_blank" rel="noopener" data-tip="View the website"><?= mahe_icon('external') ?><span>View the website</span></a>
        <a href="change-password.php" class="sidebar__link<?= $active === 'change_password' ? ' is-active' : '' ?>" data-tip="My password"<?= $active === 'change_password' ? ' aria-current="page"' : '' ?>><?= mahe_icon('key') ?><span>My password</span></a>
        <a href="logout.php" class="sidebar__link" data-tip="Log out"><?= mahe_icon('logout') ?><span>Log out</span></a>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>
<?php endif; ?>

<div class="dash-main">
    <header class="topbar">
        <?php if ($hub): ?>
            <a href="dashboard.php" class="topbar__brand" aria-label="MAHE'S SERVICES — Admin home">
                <img src="../assets/img/logo-mahe.jpeg" alt="" width="40" height="40">
                <span>MAHE'S SERVICES<small>Admin</small></span>
            </a>
        <?php else: ?>
            <!-- Computer: shrink the menu to an icon rail (Ctrl + B); phone: "menu" button below -->
            <button class="topbar__collapse" id="sidebar-collapse" type="button" aria-controls="sidebar" aria-expanded="true"
                    aria-keyshortcuts="Control+B Meta+B" aria-label="Hide the menu">
                <?= mahe_icon('sidebar') ?>
                <span class="topbar__tip" role="tooltip"><span data-collapse-label>Hide the menu</span><kbd data-collapse-kbd>Ctrl B</kbd></span>
            </button>
            <button class="topbar__menu" id="sidebar-toggle" type="button" aria-label="Open the menu" aria-controls="sidebar" aria-expanded="false">
                <?= mahe_icon('menu') ?>
            </button>
            <a href="dashboard.php" class="topbar__hub" title="Back to the Hub: all modules"><?= mahe_icon('arrow-left') ?><span>Hub</span></a>
        <?php endif; ?>
        <div class="topbar__heading">
            <?php if ($current && !$hub): ?>
                <span class="topbar__icon topbar__icon--<?= mahe_e($family['tone'] ?? 'blue') ?>" aria-hidden="true"><?= mahe_icon($current['icon']) ?></span>
            <?php endif; ?>
            <div class="topbar__text">
                <?php if ($crumbs): ?>
                    <nav class="topbar__crumbs" aria-label="Breadcrumb">
                        <ol>
                            <?php foreach ($crumbs as [$label, $href]): ?>
                                <li><?= $href ? '<a href="' . mahe_e($href) . '">' . mahe_e($label) . '</a>' : '<span>' . mahe_e($label) . '</span>' ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                <?php endif; ?>
                <h1 class="topbar__title"><?= mahe_e($title) ?></h1>
            </div>
        </div>
        <!-- Global search: opened by this button or Ctrl + K (assets/js/admin-search.js) -->
        <button type="button" class="topbar__search" data-gs-open aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K" title="Search everything (Ctrl + K)">
            <?= mahe_icon('search') ?><span class="topbar__search-label">Search…</span><kbd data-gs-kbd>Ctrl K</kbd>
        </button>
        <a href="change-password.php" class="topbar__user" title="My account" aria-label="My account: <?= mahe_e($name) ?>">
            <span class="avatar"><?= mahe_e(mahe_initials($name) ?: '?') ?></span>
            <span class="topbar__meta">
                <strong><?= mahe_e($name) ?></strong>
                <small><?= mahe_e(mahe_role_label((string) ($user['role'] ?? ''))) ?></small>
            </span>
        </a>
    </header>

    <!-- Notifications: success messages slide in at the corner (assets/js/admin.js) -->
    <div class="toasts" data-toasts aria-live="polite"></div>

    <main class="dash-content">
<?php
}

function mahe_admin_foot(): void
{
    $user = mahe_current_user() ?? [];
    ?>
    </main>
    <footer class="dash-footer">&copy; <?= date('Y') ?> MAHE'S SERVICES — Internal management area</footer>
</div>

<!-- Global search window (Ctrl + K), common to every admin page: results from search-api.php -->
<div class="gs-palette" data-gs-palette data-gs-user="<?= (int) ($user['id'] ?? 0) ?>" hidden>
    <div class="gs-dialog" role="dialog" aria-modal="true" aria-labelledby="gs-palette-title">
        <h2 class="visually-hidden" id="gs-palette-title">Search everything</h2>
        <div class="gs-field gs-field--palette" data-gs-field>
            <span class="gs-field__icon" aria-hidden="true"><?= mahe_icon('search') ?></span>
            <input type="search" id="gs-palette-input" data-gs-input autocomplete="off" spellcheck="false" maxlength="80"
                   placeholder="Booking reference, customer, email, phone, operator, vehicle…"
                   role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="gs-palette-results" aria-label="Search everything">
            <button type="button" class="gs-field__esc" data-gs-close aria-label="Close the search"><kbd data-gs-close>Esc</kbd><span class="gs-field__close" data-gs-close>Close</span></button>
        </div>
        <div class="gs-results" id="gs-palette-results" role="listbox" aria-label="Search results" data-gs-results>
            <div class="gs-msg gs-msg--idle"><strong>Search everything</strong><span>Type at least 2 characters. Searches bookings, customers, operators, vehicles, messages, applications and modules.</span></div>
        </div>
        <footer class="gs-dialog__foot" aria-hidden="true">
            <span><kbd>&uarr;</kbd><kbd>&darr;</kbd> browse</span><span><kbd>Enter</kbd> open</span><span><kbd>Esc</kbd> close</span>
        </footer>
    </div>
</div>

<script src="<?= mahe_e(mahe_asset('assets/js/admin.js')) ?>" defer></script>
<script src="<?= mahe_e(mahe_asset('assets/js/admin-search.js')) ?>" defer></script>
<script src="<?= mahe_e(mahe_asset('assets/js/admin-select.js')) ?>" defer></script>
<script>
/* Keep the red "Team Chat" counter up to date while any admin page is open. */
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
