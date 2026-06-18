<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

function mahe_chat_error(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    mahe_chat_error('Use POST to send a chat message.', 405);
}

$apiKey = mahe_env('GEMINI_API_KEY');

if ($apiKey === '' || $apiKey === 'TON_API_KEY_SI_PAS_DE_ENV') {
    mahe_chat_error('Gemini API key is not configured.', 500);
}

$input = json_decode((string) file_get_contents('php://input'), true);
$userMessage = mahe_clean_text((string) ($input['message'] ?? ''), 2000);

if ($userMessage === '') {
    mahe_chat_error('Message is empty.');
}

if (!function_exists('curl_init')) {
    mahe_chat_error('PHP cURL extension is not enabled on this server.', 500);
}

$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . rawurlencode($apiKey);
$payload = [
    'contents' => [
        ['parts' => [['text' => $userMessage]]],
    ],
    'systemInstruction' => [
        'parts' => [
            ['text' => "You are MAHE ASSIST, the official assistant for MAHE'S SERVICES. Be polite, concise, and guide clients toward cleaning, detailing, refurbishment, errands, and transportation services."],
        ],
    ],
];

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT => 20,
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
    mahe_chat_error('Unable to reach Gemini: ' . $curlError, 502);
}

if ($httpCode >= 400) {
    http_response_code($httpCode);
    echo $response;
    exit;
}

$decoded = json_decode((string) $response, true);

if (!is_array($decoded)) {
    mahe_chat_error('Gemini returned an invalid response.', 502);
}

echo json_encode($decoded, JSON_UNESCAPED_SLASHES);
