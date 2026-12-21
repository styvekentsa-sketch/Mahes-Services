<?php

declare(strict_types=1);

/**
 * Admin home: the Hub, laid out like the GTC Dashboard home page.
 * Banner (greeting, global search, quick actions), key figures, "To do", modules by family,
 * then recent bookings and the booking breakdown. Everything the former dashboard showed is still here:
 * the 7 figures, the overdue-jobs alert, Recent Bookings, Bookings by Status and the quick links (= module tiles).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/ContactMessage.php';
require_once __DIR__ . '/../classes/Review.php';
require_once __DIR__ . '/../classes/Vehicle.php';
require_once __DIR__ . '/../classes/JobTimer.php';

$user = mahe_require_admin();

$bookingCounts = Booking::counts();
$totalBookings = array_sum($bookingCounts);
$activeDeliveries = $bookingCounts['assigned'] + $bookingCounts['in_progress'];
$unreadMessages = ContactMessage::countUnread();
$reviewStats = Review::aggregateStats();
$vehicles = Vehicle::listAll();
$activeVehicles = count(array_filter($vehicles, static fn($v) => $v['status'] === 'active'));
$recentBookings = Booking::listAll(null, 6);
$overdueJobs = JobTimer::overdueCount();
$counters = mahe_admin_counters($user);

// The company works in British Columbia: greeting and date follow Vancouver time
$now = new DateTimeImmutable('now', new DateTimeZone('America/Vancouver'));
$hour = (int) $now->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) $user['name']))[0] ?: (string) $user['name'];

// Things that need someone (shown only when there is something to do)
$alerts = [];
if ($overdueJobs > 0) {
    $alerts[] = ['tone' => 'red', 'icon' => 'timer', 'text' => $overdueJobs . ' job' . ($overdueJobs === 1 ? ' is' : 's are') . ' past the estimated time', 'cta' => 'Open Live Jobs', 'href' => 'live-jobs.php'];
}
if ($bookingCounts['pending'] > 0) {
    $alerts[] = ['tone' => 'gold', 'icon' => 'calendar', 'text' => $bookingCounts['pending'] . ' booking' . ($bookingCounts['pending'] === 1 ? '' : 's') . ' to confirm', 'cta' => 'Review', 'href' => 'bookings.php?status=pending'];
}
if ($unreadMessages > 0) {
    $alerts[] = ['tone' => 'red', 'icon' => 'mail', 'text' => $unreadMessages . ' unread message' . ($unreadMessages === 1 ? '' : 's'), 'cta' => 'Read', 'href' => 'messages.php'];
}
if ($counters['reviews'] > 0) {
    $alerts[] = ['tone' => 'gold', 'icon' => 'star', 'text' => $counters['reviews'] . ' review' . ($counters['reviews'] === 1 ? '' : 's') . ' awaiting approval', 'cta' => 'Moderate', 'href' => 'reviews.php'];
}
if ($counters['careers'] > 0) {
    $alerts[] = ['tone' => 'gold', 'icon' => 'briefcase', 'text' => $counters['careers'] . ' new application' . ($counters['careers'] === 1 ? '' : 's'), 'cta' => 'Open', 'href' => 'careers.php'];
}
if ($counters['invoices'] > 0) {
    $alerts[] = ['tone' => 'red', 'icon' => 'receipt', 'text' => $counters['invoices'] . ' invoice' . ($counters['invoices'] === 1 ? ' is' : 's are') . ' overdue', 'cta' => 'Follow up', 'href' => 'invoices.php?status=overdue'];
}

// Live counters on the module tiles: [text, tone]
$tileCounters = [
    'bookings'  => $bookingCounts['pending'] ? [$bookingCounts['pending'] . ' to confirm', 'gold'] : [$totalBookings . ' in total', 'muted'],
    'live_jobs' => $overdueJobs ? [$overdueJobs . ' overdue', 'red'] : ($bookingCounts['in_progress'] ? [$bookingCounts['in_progress'] . ' in progress', 'blue'] : null),
    'vehicles'  => [$activeVehicles . ' / ' . count($vehicles) . ' active', 'green'],
    'team_chat' => $counters['team_chat'] ? [$counters['team_chat'] . ' unread', 'red'] : null,
    'messages'  => $unreadMessages ? [$unreadMessages . ' unread', 'magenta'] : null,
    'reviews'   => $counters['reviews'] ? [$counters['reviews'] . ' to approve', 'gold'] : null,
    'careers'   => $counters['careers'] ? [$counters['careers'] . ' new', 'gold'] : null,
    'invoices'  => $counters['invoices'] ? [$counters['invoices'] . ' overdue', 'red'] : null,
];

$families = mahe_admin_families($user);
$moduleCount = array_sum(array_map(static fn ($f) => count($f['items']), $families));

$quick = [
    ['bookings.php?status=pending', 'Bookings to confirm'],
    ['live-jobs.php', 'Live Jobs'],
    ['operators.php', 'Add an operator'],
    ['jobs.php?new=1', 'New job posting'],
    ['invoice-edit.php', 'New invoice'],
];

mahe_admin_head('Home', 'dashboard', $user);
?>

<!-- ==================== WELCOME BANNER ==================== -->
<section class="hx-hero" aria-labelledby="hub-title">
    <div class="hx-hero__bg" aria-hidden="true"></div>
    <div class="hx-hero__top">
        <div class="hx-hero__hello">
            <p class="hx-hero__date"><?= mahe_icon('clock') ?><?= mahe_e($now->format('l, F j, Y')) ?></p>
            <h2 class="hx-hero__title" id="hub-title"><?= mahe_e($greeting) ?>, <?= mahe_e($firstName) ?></h2>
            <p class="hx-hero__sub"><span class="hx-hero__role"><?= mahe_e(mahe_role_label((string) $user['role'])) ?></span> Here is your day at a glance.</p>
        </div>
        <div class="hx-hero__actions">
            <a href="/" class="hx-glass" target="_blank" rel="noopener"><?= mahe_icon('external') ?><span>View the website</span></a>
            <a href="change-password.php" class="hx-glass"><?= mahe_icon('key') ?><span>My password</span></a>
            <a href="logout.php" class="hx-glass"><?= mahe_icon('logout') ?><span>Log out</span></a>
        </div>
    </div>

    <!-- Global search (assets/js/admin-search.js): bookings, customers, team, vehicles, messages, applications, modules -->
    <div class="gs-hub hx-search" data-gs-inline data-gs-user="<?= (int) $user['id'] ?>" role="search">
        <div class="gs-field gs-field--hub" data-gs-field>
            <span class="gs-field__icon" aria-hidden="true"><?= mahe_icon('search') ?></span>
            <label class="visually-hidden" for="gs-hub-input">Search everything</label>
            <input type="search" id="gs-hub-input" data-gs-input autocomplete="off" spellcheck="false" maxlength="80"
                   placeholder="Search a booking, a customer, an operator, a vehicle, a message…"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="gs-hub-results">
            <kbd class="gs-field__kbd" data-gs-kbd aria-hidden="true">Ctrl K</kbd>
        </div>
        <div class="gs-results gs-results--dropdown" id="gs-hub-results" role="listbox" aria-label="Search results" data-gs-results hidden></div>
    </div>

    <nav class="hx-quick" aria-label="Quick actions">
        <?php foreach ($quick as [$href, $label]): ?>
            <a href="<?= mahe_e($href) ?>" class="hx-quick__btn"><span class="hx-quick__plus"><?= mahe_icon('plus') ?></span><span><?= mahe_e($label) ?></span></a>
        <?php endforeach; ?>
    </nav>
</section>

<!-- ==================== KEY FIGURES ==================== -->
<section class="hx-kpis" aria-label="Key figures">
    <a class="hx-kpi hx-kpi--gold hx-kpi--link" href="bookings.php?status=pending">
        <header class="hx-kpi__head"><span class="hx-kpi__icon"><?= mahe_icon('calendar') ?></span><h3>Pending bookings</h3><span class="hx-kpi__go"><?= mahe_icon('arrow') ?></span></header>
        <p class="hx-kpi__value"><?= (int) $bookingCounts['pending'] ?></p>
        <footer class="hx-kpi__foot">
            <?php if ($bookingCounts['pending']): ?>
                <span class="hx-kpi__note">to confirm · <strong><?= (int) $totalBookings ?></strong> bookings in total</span>
            <?php else: ?>
                <span class="hx-kpi__ok"><?= mahe_icon('check') ?> Nothing waiting</span>
            <?php endif; ?>
        </footer>
    </a>

    <a class="hx-kpi hx-kpi--<?= $overdueJobs ? 'red' : 'blue' ?> hx-kpi--link" href="live-jobs.php">
        <header class="hx-kpi__head"><span class="hx-kpi__icon"><?= mahe_icon('truck') ?></span><h3>Active deliveries</h3><span class="hx-kpi__go"><?= mahe_icon('arrow') ?></span></header>
        <p class="hx-kpi__value"><?= (int) $activeDeliveries ?></p>
        <footer class="hx-kpi__foot">
            <?php if ($overdueJobs): ?>
                <span class="hx-trend hx-trend--down"><?= (int) $overdueJobs ?> overdue</span>
            <?php else: ?>
                <span class="hx-kpi__note"><strong><?= (int) $bookingCounts['in_progress'] ?></strong> in progress · <?= (int) $bookingCounts['assigned'] ?> assigned</span>
            <?php endif; ?>
        </footer>
    </a>

    <a class="hx-kpi hx-kpi--magenta hx-kpi--link" href="messages.php">
        <header class="hx-kpi__head"><span class="hx-kpi__icon"><?= mahe_icon('mail') ?></span><h3>Unread messages</h3><span class="hx-kpi__go"><?= mahe_icon('arrow') ?></span></header>
        <p class="hx-kpi__value"><?= (int) $unreadMessages ?></p>
        <footer class="hx-kpi__foot"><span class="hx-kpi__note">from the website contact form</span></footer>
    </a>

    <a class="hx-kpi hx-kpi--green hx-kpi--link" href="reviews.php">
        <header class="hx-kpi__head"><span class="hx-kpi__icon"><?= mahe_icon('star') ?></span><h3>Average rating</h3><span class="hx-kpi__go"><?= mahe_icon('arrow') ?></span></header>
        <p class="hx-kpi__value"><?= $reviewStats['average'] ? mahe_e((string) $reviewStats['average']) . ' <small>/ 5</small>' : '—' ?></p>
        <footer class="hx-kpi__foot"><span class="hx-kpi__note"><strong><?= (int) $reviewStats['total'] ?></strong> approved review<?= $reviewStats['total'] === 1 ? '' : 's' ?></span></footer>
    </a>
</section>

<?php if ($alerts): ?>
<!-- ==================== TO DO (only when there is something to do) ==================== -->
<section class="hx-alerts" aria-label="To do">
    <h2 class="hx-alerts__title"><?= mahe_icon('bell') ?> To do</h2>
    <ul class="hx-alerts__list">
        <?php foreach ($alerts as $a): ?>
            <li class="hx-alert hx-alert--<?= mahe_e($a['tone']) ?>">
                <span class="hx-alert__icon"><?= mahe_icon($a['icon']) ?></span>
                <span class="hx-alert__text"><?= mahe_e($a['text']) ?></span>
                <a href="<?= mahe_e($a['href']) ?>" class="hx-alert__cta"><?= mahe_e($a['cta']) ?><?= mahe_icon('arrow') ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<!-- ==================== MODULES (by family) ==================== -->
<section class="hx-modules" aria-labelledby="hx-modules-title">
    <header class="hx-head">
        <h2 id="hx-modules-title">Modules</h2>
        <span class="hx-head__count"><?= (int) $moduleCount ?></span>
    </header>
    <div class="hx-groups">
        <?php foreach ($families as $f): $n = count($f['items']); ?>
            <section class="hx-group hx-group--<?= mahe_e($f['tone']) ?>" style="--span: <?= $n >= 4 ? 12 : $n * 3 ?>; --cols: <?= min($n, 5) ?>" aria-label="<?= mahe_e($f['label']) ?>">
                <h3 class="hx-group__label"><span class="hx-group__dot" aria-hidden="true"></span><?= mahe_e($f['label']) ?></h3>
                <nav class="hx-group__tiles">
                    <?php foreach ($f['items'] as $key => $m): $c = $tileCounters[$key] ?? null; ?>
                        <a href="<?= mahe_e($m['href']) ?>" class="hx-tile">
                            <span class="hx-tile__icon"><?= mahe_icon($m['icon']) ?></span>
                            <span class="hx-tile__body">
                                <span class="hx-tile__title"><?= mahe_e($m['label']) ?></span>
                                <span class="hx-tile__desc"><?= mahe_e($m['desc']) ?></span>
                                <?php if ($c): ?><span class="hx-count hx-count--<?= mahe_e($c[1]) ?>"><?= mahe_e($c[0]) ?></span><?php endif; ?>
                            </span>
                            <span class="hx-tile__go" aria-hidden="true"><?= mahe_icon('arrow') ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </section>
        <?php endforeach; ?>
    </div>
</section>

<!-- ==================== ACTIVITY ==================== -->
<div class="hx-split">
    <div class="hx-split__main">
        <section class="panel hx-panel">
            <header class="panel__head">
                <h2 class="panel__title">Recent Bookings <span class="cell-sub">(<?= (int) $totalBookings ?> in total)</span></h2>
                <a class="panel__link" href="bookings.php">View all</a>
            </header>
            <?php if (!$recentBookings): ?>
                <div class="empty">No bookings yet.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table hx-table">
                        <thead><tr><th>Reference</th><th>Customer</th><th>Service</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentBookings as $b): ?>
                            <tr>
                                <td><a class="link-strong" href="booking-details.php?id=<?= (int) $b['id'] ?>"><?= mahe_e($b['reference']) ?></a></td>
                                <td class="hx-table__client"><span class="hx-avatar"><?= mahe_e(mahe_initials((string) $b['customer_name'])) ?></span><?= mahe_e($b['customer_name']) ?></td>
                                <td><?= mahe_e(ucfirst(str_replace('_', ' ', (string) $b['service_slug']))) ?></td>
                                <td><span class="badge <?= mahe_e($b['status']) ?>"><?= mahe_e(str_replace('_', ' ', $b['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="hx-split__side">
        <section class="panel hx-panel hx-side">
            <header class="panel__head"><h2 class="panel__title">Bookings by Status</h2></header>
            <ul class="hx-status">
                <?php foreach ($bookingCounts as $status => $count): ?>
                    <li>
                        <a href="bookings.php?status=<?= mahe_e($status) ?>">
                            <span class="badge <?= mahe_e($status) ?>"><?= mahe_e(str_replace('_', ' ', $status)) ?></span>
                            <span class="hx-status__bar" aria-hidden="true"><span style="width: <?= $totalBookings ? round($count / $totalBookings * 100) : 0 ?>%"></span></span>
                            <strong><?= (int) $count ?></strong>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="panel hx-panel hx-side">
            <header class="panel__head"><h2 class="panel__title">At a glance</h2></header>
            <div class="hx-visits">
                <div><p class="hx-visits__value"><?= (int) $totalBookings ?></p><p class="hx-visits__label">Total bookings</p></div>
                <div><p class="hx-visits__value"><?= (int) $bookingCounts['completed'] ?></p><p class="hx-visits__label">Completed</p></div>
                <div><p class="hx-visits__value"><?= (int) $activeVehicles ?> / <?= count($vehicles) ?></p><p class="hx-visits__label">Active vehicles</p></div>
                <div><p class="hx-visits__value"><?= (int) $reviewStats['total'] ?></p><p class="hx-visits__label">Approved reviews</p></div>
            </div>
        </section>
    </aside>
</div>
<?php
mahe_admin_foot();
