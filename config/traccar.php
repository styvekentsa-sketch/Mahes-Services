<?php

declare(strict_types=1);

/**
 * Traccar server connection settings — read from environment variables
 * so switching between a dev and production Traccar server never means
 * editing code. See .env.example for the keys.
 *
 * NEVER echo any of these values in an HTTP response, log them to a
 * client-visible place, or pass them to the browser. All Traccar calls
 * go through classes/TraccarClient.php, server-side only.
 */

require_once __DIR__ . '/../includes/bootstrap.php'; // for mahe_env()

return [
    // e.g. https://traccar.mahesservices.com or http://localhost:8082
    'base_url' => rtrim(mahe_env('TRACCAR_SERVER_URL', ''), '/'),

    // Traccar supports both a service-account username/password and a
    // token; use whichever your Traccar instance is configured for.
    'username' => mahe_env('TRACCAR_USERNAME', ''),
    'password' => mahe_env('TRACCAR_PASSWORD', ''),
    'token' => mahe_env('TRACCAR_API_TOKEN', ''),

    // Seconds before an HTTP call to Traccar gives up — keep this short;
    // a slow/unreachable Traccar server should never hang a page load.
    'timeout' => (int) mahe_env('TRACCAR_TIMEOUT', '5'),
];
