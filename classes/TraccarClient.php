<?php

declare(strict_types=1);

/**
 * Thin client for Traccar's REST API. This is the ONLY class that ever
 * makes an HTTP call to Traccar — nothing else in the codebase, and
 * certainly nothing in the browser, talks to Traccar directly.
 *
 * Uses Traccar's standard HTTP Basic Auth against a service account
 * (username/password from config/traccar.php) — this is the
 * long-stable, universally-supported auth method across Traccar
 * versions. If your Traccar instance is configured for a static API
 * token instead, set TRACCAR_API_TOKEN and this class will send it as
 * the Basic Auth "username" with an empty password, which is how
 * Traccar's token auth is documented to work — verify this against the
 * exact version you deploy before relying on it in production, since
 * Traccar's auth options have evolved across major versions.
 *
 * Endpoints used (standard Traccar REST API):
 *   GET /api/devices              — list devices, or ?id= for one
 *   GET /api/positions?deviceId=  — latest position for a device
 *
 * All methods return null (not an exception) for "no data available"
 * conditions (offline device, no GPS fix yet, unknown device id) so
 * callers can show a friendly "position unavailable" state rather than
 * a hard error. Actual connectivity/auth failures throw
 * TraccarUnavailableException, which callers should catch and turn
 * into a generic user-facing message — never surface the raw error.
 */
final class TraccarClient
{
    private string $baseUrl;
    private string $authHeader;
    private int $timeout;

    public function __construct(?array $config = null)
    {
        $config ??= require __DIR__ . '/../config/traccar.php';

        if ($config['base_url'] === '') {
            throw new TraccarUnavailableException('Traccar is not configured (TRACCAR_SERVER_URL is empty).');
        }

        $this->baseUrl = $config['base_url'];
        $this->timeout = $config['timeout'];

        if ($config['token'] !== '') {
            $this->authHeader = 'Basic ' . base64_encode($config['token'] . ':');
        } else {
            $this->authHeader = 'Basic ' . base64_encode($config['username'] . ':' . $config['password']);
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function getDevices(): array
    {
        return (array) $this->request('GET', '/api/devices');
    }

    public function getDevice(string $deviceId): ?array
    {
        $devices = (array) $this->request('GET', '/api/devices', ['id' => $deviceId]);
        return $devices[0] ?? null;
    }

    /**
     * Latest known position for one device. Returns null (not an
     * exception) if the device has never reported, or has no recent fix
     * — that's a normal, expected state, not a server error.
     */
    public function getDevicePosition(string $deviceId): ?array
    {
        $positions = $this->getDevicePositions([$deviceId]);
        return $positions[$deviceId] ?? null;
    }

    /**
     * @param array<int, string> $deviceIds
     * @return array<string, array{lat: float, lng: float, updated_at: string, speed: float}>
     *   Keyed by deviceId; devices with no position are simply absent
     *   from the result rather than present-with-null.
     */
    public function getDevicePositions(array $deviceIds): array
    {
        if (empty($deviceIds)) {
            return [];
        }

        // Traccar's /api/positions returns ALL latest positions when
        // called with no deviceId filter; filter client-side rather
        // than relying on a specific multi-id query param, since that
        // param's exact name/support has varied across Traccar
        // versions — this way it works regardless.
        $all = (array) $this->request('GET', '/api/positions');
        $wanted = array_flip(array_map('strval', $deviceIds));
        $result = [];

        foreach ($all as $position) {
            $deviceId = (string) ($position['deviceId'] ?? '');

            if (!isset($wanted[$deviceId])) {
                continue;
            }

            if (!isset($position['latitude'], $position['longitude'])) {
                continue; // no GPS fix yet — omit rather than fabricate 0,0
            }

            $result[$deviceId] = [
                'lat' => (float) $position['latitude'],
                'lng' => (float) $position['longitude'],
                'updated_at' => (string) ($position['fixTime'] ?? $position['deviceTime'] ?? ''),
                'speed' => (float) ($position['speed'] ?? 0),
            ];
        }

        return $result;
    }

    /** 'online' | 'offline' | 'unknown' — Traccar's own device status field. */
    public function getDeviceStatus(string $deviceId): string
    {
        $device = $this->getDevice($deviceId);
        return $device['status'] ?? 'unknown';
    }

    /**
     * @return mixed Decoded JSON response body.
     * @throws TraccarUnavailableException on any transport, auth, or
     *   HTTP-level failure. Callers must catch this — never let it
     *   surface a raw error message or stack trace to the browser.
     */
    private function request(string $method, string $path, array $query = [])
    {
        $url = $this->baseUrl . $path;
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $this->authHeader,
                'Accept: application/json',
            ],
        ]);

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            error_log("[Traccar] Transport error calling {$path}: {$error}");
            throw new TraccarUnavailableException('Could not reach the tracking server.');
        }

        if ($status === 401 || $status === 403) {
            error_log("[Traccar] Auth error calling {$path} (HTTP {$status}) — check TRACCAR credentials.");
            throw new TraccarUnavailableException('Tracking server authentication failed.');
        }

        if ($status >= 400) {
            error_log("[Traccar] HTTP {$status} calling {$path}: " . substr((string) $body, 0, 300));
            throw new TraccarUnavailableException('The tracking server returned an error.');
        }

        $decoded = json_decode((string) $body, true);

        if (!is_array($decoded)) {
            error_log("[Traccar] Unexpected response body calling {$path}");
            throw new TraccarUnavailableException('The tracking server returned an unexpected response.');
        }

        return $decoded;
    }
}

final class TraccarUnavailableException extends RuntimeException
{
}
