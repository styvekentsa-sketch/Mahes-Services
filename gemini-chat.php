<?php
// gemini-chat.php
header('Content-Type: application/json');

// Récupération de la clé API stockée de manière sécurisée
$apiKey = getenv('GEMINI_API_KEY') ?: 'TON_API_KEY_SI_PAS_DE_ENV';

// Lecture du message envoyé par ton interface HTML/JS
$input = json_decode(file_get_contents('php://input'), true);
$userMessage = $input['message'] ?? '';

if (empty($userMessage)) {
    echo json_encode(['error' => 'Message vide']);
    exit;
}

// URL officielle de l'API Gemini pour la génération de texte
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;

// Structuration de la requête avec les instructions de comportement (System Instruction)
$data = [
    "contents" => [
        ["parts" => [["text" => $userMessage]]]
    ],
    "systemInstruction" => [
        "parts" => [
            ["text" => "Tu es MAHE ASSIST, l'assistant IA officiel de MAHE'S SERVICES. Tu es poli, professionnel et tu guides les clients vers les services de logistique, nettoyage et transport médical."]
        ]
    ]
];

// Envoi de la requête via cURL
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_init($url) ? curl_exec($ch) : false;
curl_close($ch);

// Renvoi de la réponse de l'IA à ton site internet
echo $response;
?>