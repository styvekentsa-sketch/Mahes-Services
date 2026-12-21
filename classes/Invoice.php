<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Invoices and receipts.
 *
 * Life of an invoice:
 *   draft  : being prepared, no number yet, can be deleted.
 *   open   : issued (number INV-YYYY-0001), sent to the client, waiting for payment.
 *   paid   : payment recorded; a receipt number (REC-YYYY-0001) is given once and kept.
 *   void   : cancelled after being issued; the number is kept so there are no gaps.
 * "Overdue" is not stored: an open invoice whose due date has passed (see displayStatus()).
 *
 * The client opens his documents with the private link /invoice.php?t=<public_token>.
 */
final class Invoice
{
    public const STATUSES = ['draft', 'open', 'paid', 'void'];
    public const METHODS = ['interac' => 'Interac e-Transfer', 'cash' => 'Cash', 'cheque' => 'Cheque'];

    private static bool $schemaReady = false;

    /** Creates the tables on first use (the site has no migration tool; same approach as app_settings). */
    public static function ensureSchema(): void
    {
        if (self::$schemaReady) {
            return;
        }
        $pdo = Database::pdo();
        $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            number VARCHAR(30) NULL,
            receipt_number VARCHAR(30) NULL,
            status ENUM('draft', 'open', 'paid', 'void') NOT NULL DEFAULT 'draft',
            booking_id INT UNSIGNED NULL,
            customer_id INT UNSIGNED NULL,
            bill_name VARCHAR(150) NOT NULL,
            bill_email VARCHAR(190) NULL,
            bill_phone VARCHAR(40) NULL,
            bill_address VARCHAR(255) NULL,
            lang CHAR(2) NOT NULL DEFAULT 'en',
            issue_date DATE NOT NULL,
            due_date DATE NULL,
            subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
            tax_label VARCHAR(20) NULL,
            tax_rate DECIMAL(5,3) NOT NULL DEFAULT 0,
            tax_number VARCHAR(40) NULL,
            tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            total DECIMAL(10,2) NOT NULL DEFAULT 0,
            notes TEXT NULL,
            payment_method ENUM('interac', 'cash', 'cheque') NULL,
            payment_reference VARCHAR(100) NULL,
            paid_at DATE NULL,
            public_token CHAR(40) NOT NULL,
            issued_at DATETIME NULL,
            last_sent_at DATETIME NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_invoice_number (number),
            UNIQUE KEY uq_invoice_receipt (receipt_number),
            UNIQUE KEY uq_invoice_token (public_token),
            INDEX idx_invoice_status (status),
            INDEX idx_invoice_issue (issue_date),
            INDEX idx_invoice_booking (booking_id),
            INDEX idx_invoice_customer (customer_id),
            CONSTRAINT fk_invoice_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
            CONSTRAINT fk_invoice_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS invoice_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT UNSIGNED NOT NULL,
            position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            description VARCHAR(255) NOT NULL,
            quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
            unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            INDEX idx_item_invoice (invoice_id, position),
            CONSTRAINT fk_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS invoice_events (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT UNSIGNED NOT NULL,
            event VARCHAR(30) NOT NULL,
            detail VARCHAR(255) NULL,
            user_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_event_invoice (invoice_id, created_at),
            CONSTRAINT fk_event_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS invoice_counters (
            kind VARCHAR(10) NOT NULL,
            year SMALLINT UNSIGNED NOT NULL,
            last INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (kind, year)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        self::$schemaReady = true;
    }

    /** Next number of a series, safe with two admins at once: INV-2027-0001, REC-2027-0001. */
    private static function nextNumber(string $kind): string
    {
        $pdo = Database::pdo();
        $year = (int) date('Y');
        $stmt = $pdo->prepare('INSERT INTO invoice_counters (kind, year, last) VALUES (:k, :y, LAST_INSERT_ID(1))
                               ON DUPLICATE KEY UPDATE last = LAST_INSERT_ID(last + 1)');
        $stmt->execute(['k' => $kind, 'y' => $year]);
        $n = (int) $pdo->query('SELECT LAST_INSERT_ID()')->fetchColumn();
        return sprintf('%s-%d-%04d', $kind, $year, $n);
    }

    /**
     * Checks and normalises the posted form. Returns [data, items] or throws InvalidArgumentException
     * with a message for the admin.
     */
    public static function validate(array $in): array
    {
        $name = trim((string) ($in['bill_name'] ?? ''));
        $email = trim((string) ($in['bill_email'] ?? ''));
        $phone = trim((string) ($in['bill_phone'] ?? ''));
        $address = trim((string) ($in['bill_address'] ?? ''));
        $issue = (string) ($in['issue_date'] ?? '');
        $due = (string) ($in['due_date'] ?? '');
        $lang = ($in['lang'] ?? 'en') === 'fr' ? 'fr' : 'en';
        $notes = trim((string) ($in['notes'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException('Enter the client name.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('The email address is not valid.');
        }
        $isDate = static fn (string $d): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
        if (!$isDate($issue)) {
            throw new InvalidArgumentException('Enter a valid invoice date.');
        }
        if ($due !== '' && !$isDate($due)) {
            throw new InvalidArgumentException('Enter a valid due date.');
        }
        if ($due !== '' && $due < $issue) {
            throw new InvalidArgumentException('The due date cannot be before the invoice date.');
        }

        $items = [];
        $descs = (array) ($in['item_desc'] ?? []);
        $qtys = (array) ($in['item_qty'] ?? []);
        $prices = (array) ($in['item_price'] ?? []);
        foreach ($descs as $i => $desc) {
            $desc = trim(preg_replace('/\s+/u', ' ', (string) $desc) ?? '');
            $qtyRaw = str_replace(',', '.', trim((string) ($qtys[$i] ?? '')));
            $priceRaw = str_replace([',', '$', ' '], ['.', '', ''], trim((string) ($prices[$i] ?? '')));
            if ($desc === '' && $priceRaw === '') {
                continue; // empty row (a quantity alone does not count)
            }
            if ($desc === '') {
                throw new InvalidArgumentException('Each line needs a description.');
            }
            if (!is_numeric($qtyRaw) || (float) $qtyRaw <= 0) {
                throw new InvalidArgumentException('Quantity must be a number above 0 (line "' . mb_substr($desc, 0, 40) . '").');
            }
            if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
                throw new InvalidArgumentException('Unit price must be a number of 0 or more (line "' . mb_substr($desc, 0, 40) . '").');
            }
            $qty = round((float) $qtyRaw, 2);
            $price = round((float) $priceRaw, 2);
            $items[] = ['description' => mb_substr($desc, 0, 255), 'quantity' => $qty, 'unit_price' => $price, 'amount' => round($qty * $price, 2)];
        }
        if (!$items) {
            throw new InvalidArgumentException('Add at least one line to the invoice.');
        }
        if (count($items) > 60) {
            throw new InvalidArgumentException('An invoice can have up to 60 lines.');
        }

        $data = [
            'bill_name' => mb_substr($name, 0, 150),
            'bill_email' => $email !== '' ? mb_substr($email, 0, 190) : null,
            'bill_phone' => $phone !== '' ? mb_substr($phone, 0, 40) : null,
            'bill_address' => $address !== '' ? mb_substr($address, 0, 255) : null,
            'lang' => $lang,
            'issue_date' => $issue,
            'due_date' => $due !== '' ? $due : null,
            'notes' => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
        ];
        return [$data, $items];
    }

    /** Totals from the lines and the tax rate (percent). */
    private static function totals(array $items, float $taxRate): array
    {
        $subtotal = round(array_sum(array_column($items, 'amount')), 2);
        $tax = round($subtotal * $taxRate / 100, 2);
        return ['subtotal' => $subtotal, 'tax_amount' => $tax, 'total' => round($subtotal + $tax, 2)];
    }

    /** Customer record for this email (created if new); null without an email. */
    private static function customerFor(?string $email, string $name, ?string $phone): ?int
    {
        if ($email === null) {
            return null;
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $ins = $pdo->prepare('INSERT INTO customers (name, email, phone) VALUES (:name, :email, :phone)');
        $ins->execute(['name' => $name, 'email' => $email, 'phone' => $phone]);
        return (int) $pdo->lastInsertId();
    }

    private static function saveItems(int $invoiceId, array $items): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = :id')->execute(['id' => $invoiceId]);
        $ins = $pdo->prepare('INSERT INTO invoice_items (invoice_id, position, description, quantity, unit_price, amount)
                              VALUES (:inv, :pos, :descr, :qty, :price, :amount)');
        foreach (array_values($items) as $pos => $it) {
            $ins->execute(['inv' => $invoiceId, 'pos' => $pos, 'descr' => $it['description'], 'qty' => $it['quantity'],
                'price' => $it['unit_price'], 'amount' => $it['amount']]);
        }
    }

    public static function create(array $data, array $items, ?int $bookingId, int $userId): int
    {
        self::ensureSchema();
        $pdo = Database::pdo();
        $taxRate = max(0.0, min(30.0, (float) mahe_env('INVOICE_TAX_RATE', '0')));
        $taxLabel = $taxRate > 0 ? mb_substr(mahe_env('INVOICE_TAX_LABEL', 'GST'), 0, 20) : null;
        $taxNumber = $taxRate > 0 ? (mb_substr(mahe_env('INVOICE_TAX_NUMBER', ''), 0, 40) ?: null) : null;
        $t = self::totals($items, $taxRate);

        $pdo->beginTransaction();
        try {
            $customerId = null;
            if ($bookingId) {
                $stmt = $pdo->prepare('SELECT customer_id FROM bookings WHERE id = :id');
                $stmt->execute(['id' => $bookingId]);
                $customerId = ($c = $stmt->fetchColumn()) ? (int) $c : null;
                if ($customerId === null) {
                    $bookingId = null;
                }
            }
            $customerId ??= self::customerFor($data['bill_email'], $data['bill_name'], $data['bill_phone']);

            $stmt = $pdo->prepare('INSERT INTO invoices (status, booking_id, customer_id, bill_name, bill_email, bill_phone, bill_address, lang,
                    issue_date, due_date, subtotal, tax_label, tax_rate, tax_number, tax_amount, total, notes, public_token, created_by)
                VALUES (\'draft\', :booking, :customer, :name, :email, :phone, :address, :lang,
                    :issue, :due, :subtotal, :tax_label, :tax_rate, :tax_number, :tax_amount, :total, :notes, :token, :user)');
            $stmt->execute([
                'booking' => $bookingId, 'customer' => $customerId,
                'name' => $data['bill_name'], 'email' => $data['bill_email'], 'phone' => $data['bill_phone'], 'address' => $data['bill_address'],
                'lang' => $data['lang'], 'issue' => $data['issue_date'], 'due' => $data['due_date'],
                'subtotal' => $t['subtotal'], 'tax_label' => $taxLabel, 'tax_rate' => $taxRate, 'tax_number' => $taxNumber,
                'tax_amount' => $t['tax_amount'], 'total' => $t['total'], 'notes' => $data['notes'],
                'token' => bin2hex(random_bytes(20)), 'user' => $userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            self::saveItems($id, $items);
            self::log($id, 'created', $bookingId ? 'From a booking' : null, $userId);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Changes the client, dates and lines. Only drafts and unpaid invoices can be changed. */
    public static function update(int $id, array $data, array $items, int $userId): void
    {
        $inv = self::find($id);
        if (!$inv) {
            throw new InvalidArgumentException('Invoice not found.');
        }
        if (!in_array($inv['status'], ['draft', 'open'], true)) {
            throw new InvalidArgumentException('A paid or void invoice can no longer be changed.');
        }
        $t = self::totals($items, (float) $inv['tax_rate']);
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $customerId = $inv['booking_id'] ? $inv['customer_id'] : self::customerFor($data['bill_email'], $data['bill_name'], $data['bill_phone']);
            $stmt = $pdo->prepare('UPDATE invoices SET customer_id = :customer, bill_name = :name, bill_email = :email, bill_phone = :phone,
                    bill_address = :address, lang = :lang, issue_date = :issue, due_date = :due, subtotal = :subtotal,
                    tax_amount = :tax_amount, total = :total, notes = :notes WHERE id = :id');
            $stmt->execute([
                'customer' => $customerId, 'name' => $data['bill_name'], 'email' => $data['bill_email'], 'phone' => $data['bill_phone'],
                'address' => $data['bill_address'], 'lang' => $data['lang'], 'issue' => $data['issue_date'], 'due' => $data['due_date'],
                'subtotal' => $t['subtotal'], 'tax_amount' => $t['tax_amount'], 'total' => $t['total'], 'notes' => $data['notes'], 'id' => $id,
            ]);
            self::saveItems($id, $items);
            self::log($id, 'edited', $inv['status'] === 'open' ? 'Changed after being issued' : null, $userId);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Gives the invoice its number (once) and makes it ready to send. */
    public static function issue(int $id, int $userId): array
    {
        $inv = self::find($id);
        if (!$inv) {
            throw new InvalidArgumentException('Invoice not found.');
        }
        if ($inv['status'] !== 'draft') {
            return $inv;
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $number = $inv['number'] ?: self::nextNumber('INV');
            $pdo->prepare("UPDATE invoices SET number = :n, status = 'open', issued_at = NOW() WHERE id = :id AND status = 'draft'")
                ->execute(['n' => $number, 'id' => $id]);
            self::log($id, 'issued', $number, $userId);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return self::find($id);
    }

    public static function markPaid(int $id, string $method, string $date, string $reference, int $userId): array
    {
        $inv = self::find($id);
        if (!$inv) {
            throw new InvalidArgumentException('Invoice not found.');
        }
        if (!isset(self::METHODS[$method])) {
            throw new InvalidArgumentException('Choose how the client paid.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new InvalidArgumentException('Enter a valid payment date.');
        }
        if ($date > date('Y-m-d')) {
            throw new InvalidArgumentException('The payment date cannot be in the future.');
        }
        if ($inv['status'] === 'draft') {
            $inv = self::issue($id, $userId);
        }
        if ($inv['status'] !== 'open') {
            throw new InvalidArgumentException('Only an unpaid invoice can be marked as paid.');
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $receipt = $inv['receipt_number'] ?: self::nextNumber('REC');
            $pdo->prepare("UPDATE invoices SET status = 'paid', receipt_number = :r, payment_method = :m, payment_reference = :ref, paid_at = :d
                           WHERE id = :id AND status = 'open'")
                ->execute(['r' => $receipt, 'm' => $method, 'ref' => mb_substr(trim($reference), 0, 100) ?: null, 'd' => $date, 'id' => $id]);
            self::log($id, 'paid', self::METHODS[$method] . ' · ' . $receipt, $userId);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return self::find($id);
    }

    /** Back to unpaid (payment entered by mistake). The receipt number is kept for when it is paid again. */
    public static function undoPayment(int $id, int $userId): void
    {
        $stmt = Database::pdo()->prepare("UPDATE invoices SET status = 'open', payment_method = NULL, payment_reference = NULL, paid_at = NULL
                                          WHERE id = :id AND status = 'paid'");
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount()) {
            self::log($id, 'payment_undone', null, $userId);
        }
    }

    public static function void(int $id, int $userId): void
    {
        $stmt = Database::pdo()->prepare("UPDATE invoices SET status = 'void' WHERE id = :id AND status = 'open'");
        $stmt->execute(['id' => $id]);
        if (!$stmt->rowCount()) {
            throw new InvalidArgumentException('Only an unpaid invoice can be voided.');
        }
        self::log($id, 'voided', null, $userId);
    }

    /** Only a draft (no number yet) can be deleted; issued invoices are voided instead. */
    public static function deleteDraft(int $id): void
    {
        $stmt = Database::pdo()->prepare("DELETE FROM invoices WHERE id = :id AND status = 'draft'");
        $stmt->execute(['id' => $id]);
        if (!$stmt->rowCount()) {
            throw new InvalidArgumentException('Only a draft can be deleted. Void an issued invoice instead.');
        }
    }

    public static function log(int $id, string $event, ?string $detail, ?int $userId): void
    {
        Database::pdo()->prepare('INSERT INTO invoice_events (invoice_id, event, detail, user_id) VALUES (:id, :e, :d, :u)')
            ->execute(['id' => $id, 'e' => $event, 'd' => $detail !== null ? mb_substr($detail, 0, 255) : null, 'u' => $userId]);
    }

    public static function markSent(int $id, string $channel, string $to, int $userId): void
    {
        Database::pdo()->prepare('UPDATE invoices SET last_sent_at = NOW() WHERE id = :id')->execute(['id' => $id]);
        self::log($id, 'sent_' . $channel, $to, $userId);
    }

    public static function find(int $id): ?array
    {
        self::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT i.*, b.reference AS booking_reference, b.service_slug, u.name AS created_by_name
            FROM invoices i
            LEFT JOIN bookings b ON b.id = i.booking_id
            LEFT JOIN users u ON u.id = i.created_by
            WHERE i.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** For the client's private link. Drafts are never shown. */
    public static function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
            return null;
        }
        self::ensureSchema();
        $stmt = Database::pdo()->prepare("SELECT i.*, b.reference AS booking_reference, b.service_slug
            FROM invoices i LEFT JOIN bookings b ON b.id = i.booking_id
            WHERE i.public_token = :t AND i.status <> 'draft' LIMIT 1");
        $stmt->execute(['t' => $token]);
        return $stmt->fetch() ?: null;
    }

    public static function items(int $id): array
    {
        $stmt = Database::pdo()->prepare('SELECT description, quantity, unit_price, amount FROM invoice_items WHERE invoice_id = :id ORDER BY position, id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    public static function events(int $id): array
    {
        $stmt = Database::pdo()->prepare('SELECT e.event, e.detail, e.created_at, u.name AS user_name
            FROM invoice_events e LEFT JOIN users u ON u.id = e.user_id
            WHERE e.invoice_id = :id ORDER BY e.created_at DESC, e.id DESC');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    /** draft | open | overdue | paid | void */
    public static function displayStatus(array $inv): string
    {
        if ($inv['status'] === 'open' && !empty($inv['due_date']) && $inv['due_date'] < date('Y-m-d')) {
            return 'overdue';
        }
        return (string) $inv['status'];
    }

    public static function statusLabel(string $display): string
    {
        return ['draft' => 'Draft', 'open' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void'][$display] ?? ucfirst($display);
    }

    /** Badge class for admin.css (.badge.<class>). */
    public static function badgeClass(string $display): string
    {
        return ['draft' => 'draft', 'open' => 'pending', 'overdue' => 'overdue', 'paid' => 'completed', 'void' => 'cancelled'][$display] ?? 'draft';
    }

    /** List with filters: q (number, client, booking), status (draft|open|overdue|paid|void). */
    public static function search(array $f, int $page, int $perPage): array
    {
        self::ensureSchema();
        $where = ['1 = 1'];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $cols = ['i.number', 'i.receipt_number', 'i.bill_name', 'i.bill_email', 'i.bill_phone', 'b.reference'];
            $or = [];
            foreach ($cols as $k => $col) {
                $or[] = "{$col} LIKE :q{$k}";
                $params["q{$k}"] = $like;
            }
            $where[] = '(' . implode(' OR ', $or) . ')';
        }
        $status = (string) ($f['status'] ?? '');
        if ($status === 'overdue') {
            $where[] = "i.status = 'open' AND i.due_date IS NOT NULL AND i.due_date < CURDATE()";
        } elseif ($status === 'open') {
            $where[] = "i.status = 'open'";
        } elseif (in_array($status, ['draft', 'paid', 'void'], true)) {
            $where[] = 'i.status = :st';
            $params['st'] = $status;
        }
        $sql = 'FROM invoices i LEFT JOIN bookings b ON b.id = i.booking_id WHERE ' . implode(' AND ', $where);
        $pdo = Database::pdo();
        $count = $pdo->prepare("SELECT COUNT(*) {$sql}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $rows = $pdo->prepare("SELECT i.*, b.reference AS booking_reference {$sql}
            ORDER BY (i.status = 'draft') DESC, i.issue_date DESC, i.id DESC LIMIT {$perPage} OFFSET {$offset}");
        $rows->execute($params);
        return ['rows' => $rows->fetchAll(), 'total' => $total];
    }

    /** Figures for the top of the Invoices page. */
    public static function stats(): array
    {
        self::ensureSchema();
        $r = Database::pdo()->query("SELECT
                COALESCE(SUM(CASE WHEN status = 'open' THEN total END), 0) AS unpaid_total,
                COUNT(CASE WHEN status = 'open' THEN 1 END) AS unpaid_count,
                COALESCE(SUM(CASE WHEN status = 'open' AND due_date < CURDATE() THEN total END), 0) AS overdue_total,
                COUNT(CASE WHEN status = 'open' AND due_date < CURDATE() THEN 1 END) AS overdue_count,
                COALESCE(SUM(CASE WHEN status = 'paid' AND paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN total END), 0) AS paid_month,
                COUNT(CASE WHEN status = 'draft' THEN 1 END) AS draft_count
            FROM invoices")->fetch();
        return $r ?: [];
    }

    public static function overdueCount(): int
    {
        try {
            return (int) Database::pdo()->query("SELECT COUNT(*) FROM invoices WHERE status = 'open' AND due_date < CURDATE()")->fetchColumn();
        } catch (Throwable $e) {
            return 0; // table not created yet
        }
    }

    public static function forBooking(int $bookingId): array
    {
        self::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT * FROM invoices WHERE booking_id = :id ORDER BY id DESC');
        $stmt->execute(['id' => $bookingId]);
        return $stmt->fetchAll();
    }

    public static function forCustomer(int $customerId): array
    {
        self::ensureSchema();
        $stmt = Database::pdo()->prepare('SELECT * FROM invoices WHERE customer_id = :id ORDER BY issue_date DESC, id DESC');
        $stmt->execute(['id' => $customerId]);
        return $stmt->fetchAll();
    }
}
