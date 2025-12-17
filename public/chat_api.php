<?php
// chat_api.php
header('Content-Type: application/json');

// 1. Get User Input
$json = file_get_contents('php://input');
$data = json_decode($json, true);
$userMessage = $data['message'] ?? '';

if (empty($userMessage)) {
    echo json_encode(['error' => 'No message provided']);
    exit;
}

// 2. YOUR GEMINI API KEY
$apiKey = "AIzaSyAMUIVY1sz9-En2NJR7M5B2L4bAKrjSH2g"; 

// 3. API Endpoint (Gemini 2.0 Flash)
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=" . $apiKey;

// 4. STRICT System Instructions for AuxinBot
$systemPrompt = "You are AuxinBot, the official facility assistant for Mindoro State University (MinSU) Main Campus. " .
                "Your knowledge is STRICTLY limited to: " .
                "1. Campus Facilities (Buildings, gym, laboratories, library, offices). " .
                "2. University Vehicles (Bus schedules, availability, usage policies). " .
                "3. Main Campus general information (Location, maps, layout). " .
                "If the user asks about ANYTHING else (like math, homework, farming, weather, personal advice, or general trivia), " .
                "you must politely refuse and say: 'I can only assist with MinSU Main Campus facilities and vehicles.' " .
                "Keep answers professional, concise, and helpful for students and staff.";

$payload = [
    "system_instruction" => [
        "parts" => [ ["text" => $systemPrompt] ]
    ],
    "contents" => [
        [
            "role" => "user",
            "parts" => [ ["text" => $userMessage] ]
        ]
    ]
];

// 5. Execute cURL
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    echo json_encode(['error' => 'Curl error: ' . curl_error($ch)]);
    curl_close($ch);
    exit;
}
curl_close($ch);

// 6. Return Response
$responseData = json_decode($response, true);
if ($httpCode === 200 && isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
    echo json_encode(['response' => $responseData['candidates'][0]['content']['parts'][0]['text']]);
} else {
    echo json_encode(['error' => 'API Error', 'details' => $responseData]);
}
?>