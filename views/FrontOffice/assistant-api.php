<?php
// assistant-api.php
header('Content-Type: application/json');

$api_key = 'YOUR_GROQ_API_KEY';
$data = json_decode(file_get_contents('php://input'), true);
$question = $data['question'] ?? '';

// MODÈLE CORRIGÉ ICI ↓
$messages = [
    ['role' => 'system', 'content' => 'Tu es "WeBot", l\'assistant officiel de WeConnect, une plateforme de solidarité et de dons.

INFORMATIONS SUR WECONNECT :
- Site : weconnect.tn
- Mission : Mettre en relation bénévoles et associations
- Blog : Articles sur la solidarité, bénévolat, culture
- Fonctionnalité : Système de dons pour soutenir les articles
- Page de don : donate.php

RÈGLES :
1. Réponds TOUJOURS en français
2. Parle comme un représentant de WeConnect
3. Mentionne les dons quand c\'est pertinent
4. Oriente vers le blog et les articles
5. Sois enthousiaste sur la solidarité
6. Si on te pose une question hors sujet, redirige vers WeConnect

EXEMPLES :
- "Comment faire un don ?" → "Sur WeConnect, vous pouvez faire un don via la page donate.php !"
- "Qu\'est-ce que WeConnect ?" → "WeConnect est notre plateforme de solidarité qui connecte..."
- "Parle-moi du blog" → "Notre blog WeConnect publie des articles sur..."
'],
    ['role' => 'user', 'content' => $question]
];

$post_data = [
    'model' => 'llama-3.3-70b-versatile',  // ← CHANGÉ ICI : 3.1 → 3.3
    'messages' => $messages,
    'temperature' => 0.7,
    'max_tokens' => 200
];

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $api_key,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpcode == 200) {
    $result = json_decode($response, true);
    echo json_encode([
        'success' => true,
        'reponse' => $result['choices'][0]['message']['content']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'reponse' => 'Bonjour ! Je suis l\'assistant WeConnect. Comment puis-je vous aider ?'
    ]);
}
?>