<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo 'Please submit the form using POST.';
        exit;
    }

    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        echo 'OK';
        exit;
    }

    $name = mahe_post_string('name', 120);
    $email = mahe_post_string('email', 160);
    $phone = mahe_post_string('phone', 60);
    $message = mahe_post_text('message', 2500);
    $formType = mahe_key((string) ($_POST['form_type'] ?? ''));

    if ($formType === '') {
        $formType = isset($_POST['bespoke_specification']) ? 'booking' : 'contact';
    }

    if ($name === '') {
        throw new RuntimeException('Please enter your name.');
    }

    if (!mahe_valid_email($email)) {
        throw new RuntimeException('Please enter a valid email address.');
    }

    if ($message === '') {
        throw new RuntimeException('Please include a message or booking note.');
    }

    if ($formType === 'booking') {
        $services = mahe_services();
        $serviceSlug = mahe_key((string) ($_POST['service_slug'] ?? 'cleaning'));
        $service = $services[$serviceSlug] ?? reset($services);
        $tier = mahe_post_string('service_tier', 80);
        $postedPrice = (int) ($_POST['base_price'] ?? 0);
        $date = mahe_post_string('preferred_date', 20);
        $time = mahe_post_string('preferred_time', 20);

        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new RuntimeException('Please choose a valid preferred date.');
        }

        if ($time !== '' && !preg_match('/^\d{2}:\d{2}$/', $time)) {
            throw new RuntimeException('Please choose a valid preferred time.');
        }

        $record = [
            'id' => mahe_generate_id('BK'),
            'type' => 'booking',
            'status' => 'new',
            'created_at' => date('c'),
            'updated_at' => date('c'),
            'service_slug' => (string) $service['slug'],
            'service_name' => (string) $service['name'],
            'catalog_name' => (string) $service['catalog_name'],
            'service_tier' => $tier === '' ? 'Standard' : $tier,
            'base_price' => $postedPrice > 0 ? $postedPrice : (int) $service['base_price'],
            'specification' => mahe_post_string('bespoke_specification', 400),
            'preferred_date' => $date,
            'preferred_time' => $time,
            'address' => mahe_post_string('service_address', 300),
            'destination' => mahe_post_string('destination', 300),
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
            'source_url' => mahe_source_url(),
            'client_ip' => mahe_client_ip(),
        ];

        mahe_append_record('bookings', $record);
        mahe_notify_team($record);

        echo 'OK';
        exit;
    }

    $subject = mahe_post_string('subject', 180);

    if ($subject === '') {
        throw new RuntimeException('Please enter a subject.');
    }

    $record = [
        'id' => mahe_generate_id('MSG'),
        'type' => 'contact',
        'status' => 'new',
        'created_at' => date('c'),
        'updated_at' => date('c'),
        'subject' => $subject,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'message' => $message,
        'source_url' => mahe_source_url(),
        'client_ip' => mahe_client_ip(),
    ];

    mahe_append_record('messages', $record);
    mahe_notify_team($record);

    echo 'OK';
} catch (Throwable $error) {
    http_response_code(422);
    echo $error->getMessage();
}
