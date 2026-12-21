<?php

declare(strict_types=1);

/**
 * Global search of the admin panel (Ctrl + K window and Hub search bar, assets/js/admin-search.js).
 * Same answer format as the GTC Dashboard:
 *   { query, total, categories: [ { key, label, icon, count, more, items: [ { title, sub, meta?, badge?, url } ] } ], scopes }
 * Every word typed must be found (in any of the searched columns); upper/lower case is ignored.
 * URLs are relative to the admin/ folder.
 */
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/admin_icons.php';
require_once __DIR__ . '/../admin/_chrome.php';

const MAHE_GS_LIMIT = 5;

/** "WHERE" part: every word must match one of the columns. One placeholder per use (MySQL native prepares). */
function mahe_gs_where(array $words, array $columns, array &$params): string
{
    $and = [];
    foreach ($words as $i => $word) {
        $like = '%' . addcslashes($word, '%_\\') . '%';
        $or = [];
        foreach ($columns as $j => $col) {
            $name = "w{$i}c{$j}";
            $or[] = "{$col} LIKE :{$name}";
            $params[$name] = $like;
        }
        $and[] = '(' . implode(' OR ', $or) . ')';
    }
    return implode(' AND ', $and);
}

/** Runs one category: count + first rows. */
function mahe_gs_run(string $from, string $select, array $words, array $columns, string $order): array
{
    $params = [];
    $where = mahe_gs_where($words, $columns, $params);
    $pdo = Database::pdo();
    $count = $pdo->prepare("SELECT COUNT(*) FROM {$from} WHERE {$where}");
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    if ($total === 0) {
        return [0, []];
    }
    $rows = $pdo->prepare("SELECT {$select} FROM {$from} WHERE {$where} ORDER BY {$order} LIMIT " . MAHE_GS_LIMIT);
    $rows->execute($params);
    return [$total, $rows->fetchAll()];
}

function mahe_gs_status_badge(string $status): array
{
    $tones = [
        'pending' => 'warning', 'new' => 'warning', 'unread' => 'warning',
        'confirmed' => 'info', 'assigned' => 'info', 'in_progress' => 'info', 'read' => 'info', 'reviewed' => 'info',
        'completed' => 'success', 'active' => 'success',
        'cancelled' => 'danger', 'inactive' => 'danger',
        'archived' => 'muted', 'maintenance' => 'muted',
    ];
    return ['label' => ucfirst(str_replace('_', ' ', $status)), 'tone' => $tones[$status] ?? 'muted'];
}

function mahe_gs_scopes(array $user): array
{
    return ['bookings', 'customers', 'invoices', 'team', 'vehicles', 'messages', 'applications', 'modules'];
}

function mahe_gs_search(string $q, array $user): array
{
    $q = trim(preg_replace('/\s+/u', ' ', $q) ?? '');
    $q = mb_substr($q, 0, 80);
    $scopes = mahe_gs_scopes($user);
    if (mb_strlen($q) < 2) {
        return ['query' => $q, 'total' => 0, 'categories' => [], 'scopes' => $scopes];
    }
    $words = array_slice(array_values(array_filter(explode(' ', $q), static fn ($w) => $w !== '')), 0, 5);
    $categories = [];
    $add = static function (string $key, string $label, string $icon, int $count, ?string $more, array $items) use (&$categories): void {
        if ($count > 0) {
            $categories[] = ['key' => $key, 'label' => $label, 'icon' => mahe_icon($icon), 'count' => $count, 'more' => $more, 'items' => $items];
        }
    };

    // Bookings: reference, customer, address
    [$n, $rows] = mahe_gs_run(
        'bookings b JOIN customers c ON c.id = b.customer_id',
        'b.id, b.reference, b.status, b.service_slug, b.preferred_date, c.name AS customer',
        $words, ['b.reference', 'c.name', 'c.email', 'c.phone', 'b.address', 'b.area'], 'b.created_at DESC'
    );
    $add('bookings', 'Bookings', 'calendar', $n, 'bookings.php?q=' . rawurlencode($q), array_map(static fn ($r) => [
        'title' => $r['reference'] . ' · ' . $r['customer'],
        'sub' => ucfirst(str_replace('_', ' ', (string) $r['service_slug'])) . ($r['preferred_date'] ? ' · ' . date('M j, Y', strtotime((string) $r['preferred_date'])) : ''),
        'badge' => mahe_gs_status_badge((string) $r['status']),
        'url' => 'booking-details.php?id=' . (int) $r['id'],
    ], $rows));

    // Customers
    [$n, $rows] = mahe_gs_run('customers c', 'c.id, c.name, c.email, c.phone', $words, ['c.name', 'c.email', 'c.phone'], 'c.name');
    $add('customers', 'Customers', 'users', $n, 'customers.php?q=' . rawurlencode($q), array_map(static fn ($r) => [
        'title' => $r['name'],
        'sub' => trim($r['email'] . ($r['phone'] ? ' · ' . $r['phone'] : '')),
        'url' => 'customer-details.php?id=' . (int) $r['id'],
    ], $rows));

    // Invoices and receipts
    try {
        require_once __DIR__ . '/../classes/Invoice.php';
        Invoice::ensureSchema();
        [$n, $rows] = mahe_gs_run('invoices i', 'i.id, i.number, i.receipt_number, i.bill_name, i.total, i.status, i.due_date, i.issue_date',
            $words, ['i.number', 'i.receipt_number', 'i.bill_name', 'i.bill_email', 'i.bill_phone'], 'i.issue_date DESC, i.id DESC');
        $add('invoices', 'Invoices', 'receipt', $n, 'invoices.php?q=' . rawurlencode($q), array_map(static function ($r) {
            $d = Invoice::displayStatus($r);
            return [
                'title' => ($r['number'] ?: 'Draft') . ' · ' . $r['bill_name'],
                'sub' => '$' . number_format((float) $r['total'], 2) . ($r['receipt_number'] ? ' · ' . $r['receipt_number'] : ''),
                'badge' => ['label' => Invoice::statusLabel($d), 'tone' => ['paid' => 'success', 'overdue' => 'danger', 'open' => 'warning', 'void' => 'muted', 'draft' => 'muted'][$d] ?? 'muted'],
                'url' => 'invoice-details.php?id=' . (int) $r['id'],
            ];
        }, $rows));
    } catch (Throwable $e) {
        // invoices are optional in the search
    }

    // Team: operators (and admins for the super admin)
    $roles = ($user['role'] ?? '') === 'super_admin' ? "('operator', 'admin')" : "('operator')";
    [$n, $rows] = mahe_gs_run("(SELECT * FROM users WHERE role IN {$roles}) u", 'u.id, u.name, u.email, u.role, u.active', $words, ['u.name', 'u.email', 'u.phone'], 'u.name');
    $add('team', 'Team', 'badge', $n, null, array_map(static fn ($r) => [
        'title' => $r['name'],
        'sub' => $r['email'] . ' · ' . mahe_role_label((string) $r['role']),
        'badge' => mahe_gs_status_badge($r['active'] ? 'active' : 'inactive'),
        'url' => ($r['role'] === 'operator' ? 'operator-details.php?id=' : 'admin-details.php?id=') . (int) $r['id'],
    ], $rows));

    // Vehicles
    [$n, $rows] = mahe_gs_run('vehicles v', 'v.id, v.identifier, v.license_plate, v.vehicle_type, v.status', $words, ['v.identifier', 'v.license_plate', 'v.vehicle_type'], 'v.identifier');
    $add('vehicles', 'Vehicles', 'truck', $n, 'vehicles.php', array_map(static fn ($r) => [
        'title' => $r['identifier'],
        'sub' => trim(($r['license_plate'] ?? '') . ' ' . ($r['vehicle_type'] ? '· ' . $r['vehicle_type'] : '')),
        'badge' => mahe_gs_status_badge((string) $r['status']),
        'url' => 'vehicle-details.php?id=' . (int) $r['id'],
    ], $rows));

    // Contact messages
    [$n, $rows] = mahe_gs_run('contact_messages m', 'm.id, m.name, m.email, m.request_type, m.status, m.created_at', $words, ['m.name', 'm.email', 'm.phone', 'm.message'], 'm.created_at DESC');
    $add('messages', 'Messages', 'mail', $n, 'messages.php', array_map(static fn ($r) => [
        'title' => $r['name'],
        'sub' => $r['email'] . ' · ' . ucfirst((string) $r['request_type']),
        'meta' => date('M j', strtotime((string) $r['created_at'])),
        'badge' => mahe_gs_status_badge((string) $r['status']),
        'url' => 'message-details.php?id=' . (int) $r['id'],
    ], $rows));

    // Career applications
    [$n, $rows] = mahe_gs_run('career_applications a', 'a.id, a.name, a.email, a.position, a.status', $words, ['a.name', 'a.email', 'a.position'], 'a.created_at DESC');
    $add('careers', 'Applications', 'briefcase', $n, 'careers.php', array_map(static fn ($r) => [
        'title' => $r['name'],
        'sub' => trim(($r['position'] ?: 'General application') . ' · ' . $r['email']),
        'badge' => mahe_gs_status_badge((string) $r['status']),
        'url' => 'career-details.php?id=' . (int) $r['id'],
    ], $rows));

    // Modules of the admin panel
    $modules = [];
    foreach (mahe_admin_families($user) as $family) {
        foreach ($family['items'] as $m) {
            $hay = mb_strtolower($m['label'] . ' ' . $m['desc'] . ' ' . $family['label']);
            $all = true;
            foreach ($words as $w) {
                $all = $all && str_contains($hay, mb_strtolower($w));
            }
            if ($all) {
                $modules[] = ['title' => $m['label'], 'sub' => $m['desc'], 'url' => $m['href'], 'icon' => mahe_icon($m['icon'])];
            }
        }
    }
    $add('modules', 'Modules', 'grid', count($modules), null, $modules);

    $total = array_sum(array_column($categories, 'count'));
    return ['query' => $q, 'total' => $total, 'categories' => $categories, 'scopes' => $scopes];
}
