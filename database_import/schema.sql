-- MAHE'S SERVICES — MySQL schema
-- Matches mahes-services-backend-spec.md §C. Run this once against a
-- fresh database (see database/README.md for setup steps), then run
-- database/migrate_json_to_mysql.php once to import any existing
-- /data/*.json records.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Users: admin + operator accounts. Extensible to more roles later —
-- just add values to the ENUM (or switch to a roles table if the role
-- list grows past a handful).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'operator') NOT NULL DEFAULT 'operator',
    phone VARCHAR(40) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Services: mirrors includes/services.php. Kept as its own table so the
-- admin can toggle a service active/inactive without touching PHP, and
-- so bookings/reviews can foreign-key against a real row instead of a
-- loose string.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS services (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug ENUM('cleaning', 'medical_courier', 'nemt') NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    division_name VARCHAR(150) NOT NULL,
    icon VARCHAR(60) NOT NULL,
    page_path VARCHAR(255) NOT NULL,
    summary VARCHAR(500) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO services (slug, name, division_name, icon, page_path, summary) VALUES
    ('cleaning', 'Professional Cleaning', "MAHE'S CLEANING", 'bi-house-heart-fill', 'services/professional-cleaning.html',
     'Cleaning for homes and residential buildings, shopping malls, schools, hospitals, post-construction sites and other similar spaces.'),
    ('medical_courier', 'Medical Courier', "MAHE'S MEDICAL COURIER", 'bi-heart-pulse-fill', 'services/logistics.html#medical-courier',
     'Secure transport of prescriptions, medical records, healthcare documentation, medical supplies and clinical equipment.'),
    ('nemt', 'Non-Emergency Transport (NEMT)', "MAHE'S NEMT", 'bi-truck', 'services/logistics.html#nemt',
     'Non-emergency medical transportation to appointments, dialysis, imaging and rehabilitation, with dignity and safety.')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ---------------------------------------------------------------------
-- Cleaning types: the 6 clickable "type of space" cards. Only relevant
-- when bookings.service_slug = 'cleaning'.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cleaning_types (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    label VARCHAR(150) NOT NULL,
    icon VARCHAR(60) NOT NULL,
    description VARCHAR(300) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO cleaning_types (slug, label, icon, description) VALUES
    ('homes', 'Homes &amp; Residential Buildings', 'bi-house-heart-fill', 'Houses, apartments, condominiums and rental properties.'),
    ('malls', 'Shopping Malls', 'bi-bag-check-fill', 'Common areas, entryways, washrooms and high-traffic retail spaces.'),
    ('schools', 'Schools', 'bi-mortarboard-fill', 'Classrooms, hallways, gymnasiums and shared spaces.'),
    ('hospitals', 'Hospitals', 'bi-hospital-fill', 'Healthcare-grade cleaning for hospitals and medical clinics.'),
    ('post_construction', 'Post-Construction Sites', 'bi-building-add', 'End-of-construction cleaning before occupancy.'),
    ('other', 'Other Similar Spaces', 'bi-grid-fill', 'Offices, restaurants, government and municipal facilities.')
ON DUPLICATE KEY UPDATE label = VALUES(label);

-- ---------------------------------------------------------------------
-- Customers: kept guest-friendly (no password/login), matching the
-- site's current no-account UX. A booking/contact always upserts a
-- customer row by email so repeat customers accumulate history.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_customer_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Vehicles
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vehicles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(20) NOT NULL UNIQUE,
    license_plate VARCHAR(20) NULL,
    vehicle_type VARCHAR(60) NULL,
    status ENUM('active', 'maintenance', 'inactive') NOT NULL DEFAULT 'active',
    traccar_device_id VARCHAR(60) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Bookings
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(20) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    service_slug ENUM('cleaning', 'medical_courier', 'nemt') NOT NULL,
    cleaning_type_slug VARCHAR(40) NULL,
    preferred_date DATE NULL,
    area VARCHAR(60) NULL,
    address VARCHAR(255) NULL,
    details TEXT NOT NULL,
    status ENUM('pending', 'confirmed', 'assigned', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    assigned_operator_id INT UNSIGNED NULL,
    assigned_vehicle_id INT UNSIGNED NULL,
    chat_token CHAR(32) NULL,            -- private link token for the client chat (created when the job starts)
    started_at DATETIME NULL,            -- when the operator tapped "Start job"
    eta_minutes SMALLINT UNSIGNED NULL,  -- the time allowed for the job
    due_at DATETIME NULL,                -- started_at + eta_minutes (extended by admin)
    source_url VARCHAR(500) NULL,
    ip VARCHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    CONSTRAINT fk_booking_operator FOREIGN KEY (assigned_operator_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_booking_vehicle FOREIGN KEY (assigned_vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    UNIQUE KEY uq_booking_chat_token (chat_token),
    INDEX idx_booking_status (status),
    INDEX idx_booking_status_due (status, due_at),
    INDEX idx_booking_service (service_slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_status_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    old_status VARCHAR(20) NULL,
    new_status VARCHAR(20) NOT NULL,
    changed_by_user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Operator <-> vehicle assignment history (kept as its own table, not
-- just a column, so reassignment/history work correctly).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS operator_vehicle_assignments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    operator_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    booking_id INT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    unassigned_at DATETIME NULL,
    CONSTRAINT fk_ova_operator FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ova_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    CONSTRAINT fk_ova_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Contact messages
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NULL,
    request_type VARCHAR(40) NOT NULL DEFAULT 'general',
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'archived') NOT NULL DEFAULT 'unread',
    source_url VARCHAR(500) NULL,
    ip VARCHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Reviews
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NULL,
    service_slug VARCHAR(60) NULL,
    rating TINYINT UNSIGNED NOT NULL,
    review_text TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    ip VARCHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_review_status (status),
    CONSTRAINT chk_rating_range CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Career applications
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS career_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NULL,
    division VARCHAR(40) NOT NULL DEFAULT 'general',
    job_id INT UNSIGNED NULL,
    position VARCHAR(150) NULL,
    message TEXT NOT NULL,
    resume_filename VARCHAR(255) NULL,
    -- Path (relative to /data) where the actual uploaded résumé bytes
    -- live, set by classes/FileUpload.php. NULL if no résumé was
    -- attached. resume_filename above stays as the original filename
    -- for display; this column is what admin/download.php reads from.
    resume_path VARCHAR(300) NULL,
    status ENUM('new', 'reviewed', 'archived') NOT NULL DEFAULT 'new',
    ip VARCHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_career_status (status),
    INDEX idx_career_job (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Job postings published by the admin on the Careers page
CREATE TABLE IF NOT EXISTS career_jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(40) NOT NULL DEFAULT 'other',
    location VARCHAR(150) NULL,
    job_type VARCHAR(30) NOT NULL DEFAULT 'full_time',
    pay VARCHAR(100) NULL,
    summary VARCHAR(300) NOT NULL,
    description TEXT NOT NULL,
    requirements TEXT NULL,
    closes_on DATE NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_job_pub (is_published, closes_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Booking attachments (site photos, floor plans, RFPs, reference docs).
-- A booking can have several; each row is one stored file.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS booking_attachments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_path VARCHAR(300) NOT NULL, -- relative to /data, e.g. uploads/bookings/<hex>.pdf
    size_bytes INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attachment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    INDEX idx_attachment_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    sender_type ENUM('client', 'operator', 'admin', 'system') NOT NULL,
    sender_user_id INT UNSIGNED NULL,
    kind ENUM('text', 'location') NOT NULL DEFAULT 'text',
    body VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_message_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_user FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_message_booking (booking_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- NEMT single-use tracking tokens — see spec §7. Medical Courier does
-- NOT use this table; it tracks via bookings.reference directly.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS nemt_tracking_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    token CHAR(64) NOT NULL UNIQUE,
    issued_to_contact VARCHAR(190) NULL,
    expires_at DATETIME NOT NULL,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    revoked TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_token_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    INDEX idx_token_lookup (token, revoked, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Login attempts — server-side rate limiting keyed by IP, so it can't
-- be bypassed by clearing cookies. Rows older than the lockout window
-- are irrelevant and can be pruned periodically (not required for
-- correctness, just housekeeping).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(64) NOT NULL,
    email VARCHAR(190) NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_ip_time (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Tracking-lookup attempts — same idea, for the courier reference and
-- NEMT token endpoints (§7's "rate-limit regardless of whether the
-- token/reference itself is correct").
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tracking_lookup_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(64) NOT NULL,
    kind ENUM('courier', 'nemt') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tracking_attempts_ip_time (ip, kind, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Private staff chat: one thread per (operator, admin) pair. Never shown
-- to clients.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    operator_id INT UNSIGNED NOT NULL,
    admin_id INT UNSIGNED NOT NULL,
    sender_role ENUM('admin', 'operator') NOT NULL,
    body VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    CONSTRAINT fk_staffmsg_operator FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_staffmsg_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_staffmsg_pair (operator_id, admin_id, id),
    INDEX idx_staffmsg_unread (admin_id, sender_role, read_at),
    INDEX idx_staffmsg_unread_op (operator_id, sender_role, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Settings changed from Admin > Settings (they win over the .env file).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS app_settings (
    name VARCHAR(64) NOT NULL PRIMARY KEY,
    value TEXT NOT NULL,
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- Invoices and receipts (also created automatically by classes/Invoice.php on first use)
CREATE TABLE IF NOT EXISTS invoices (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    description VARCHAR(255) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    INDEX idx_item_invoice (invoice_id, position),
    CONSTRAINT fk_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    event VARCHAR(30) NOT NULL,
    detail VARCHAR(255) NULL,
    user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_invoice (invoice_id, created_at),
    CONSTRAINT fk_event_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_counters (
    kind VARCHAR(10) NOT NULL,
    year SMALLINT UNSIGNED NOT NULL,
    last INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (kind, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
