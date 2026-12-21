<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php'; // for mahe_env()

return [
    // Session cookie lifetime in seconds for admin/operator logins.
    'session_lifetime' => (int) mahe_env('SESSION_LIFETIME', '28800'), // 8 hours

    // How many failed login attempts before a temporary lockout, and
    // for how long (seconds).
    'login_max_attempts' => (int) mahe_env('LOGIN_MAX_ATTEMPTS', '5'),
    'login_lockout_seconds' => (int) mahe_env('LOGIN_LOCKOUT_SECONDS', '300'),

    // Tracking-lookup rate limiting (courier reference + NEMT token
    // endpoints), per IP.
    'tracking_max_attempts' => (int) mahe_env('TRACKING_MAX_ATTEMPTS', '10'),
    'tracking_window_seconds' => (int) mahe_env('TRACKING_WINDOW_SECONDS', '60'),

    // ----- Live job timer & client chat -----
    // Minutes pre-selected on the operator's "Start job" screen, per service.
    'job_default_eta' => ['cleaning' => 120, 'medical_courier' => 45, 'nemt' => 60],
    // Choices offered to the operator when starting a job (minutes).
    'job_eta_options' => [15, 30, 45, 60, 90, 120, 180, 240],

    // Ready-made, professional messages the admin can send to a client
    // when a job is reassigned (editable before sending).
    'reassure_templates' => [
        'delay' => "We're sorry for the delay with your service. To make sure you get the care you deserve, we have assigned a new team member to your job. They will update you here shortly with a new arrival time. Thank you for your patience.",
        'unavailable' => "Thank you for your patience. Your assigned team member is no longer available, so we have arranged a replacement and are prioritising your job. You will receive an update right here very soon.",
        'checking' => "We are following up on your job right now and will keep you informed here. A member of our team is taking care of this personally. Thank you for your understanding.",
    ],

    // Default NEMT token lifetime past the scheduled trip time.
    'nemt_token_lifetime_hours' => (int) mahe_env('NEMT_TOKEN_LIFETIME_HOURS', '6'),
];
