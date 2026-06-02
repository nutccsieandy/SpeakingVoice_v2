<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);
$message = trim($body['message'] ?? '');
$scenario = trim($body['scenario'] ?? 'Daily Conversation');
$history = $body['history'] ?? [];

if ($message === '') {
    http_response_code(400);
    echo json_encode(['error' => '請先輸入或說出英文內容。'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!defined('GROQ_API_KEY') || GROQ_API_KEY === 'YOUR_GROQ_API_KEY_HERE' || GROQ_API_KEY === '') {
    http_response_code(500);
    echo json_encode(['error' => '尚未設定 Groq API Key，請修改 config.php。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$systemPrompt = <<<PROMPT
You are SpeakWise AI, a friendly English speaking coach for Taiwanese college students.

Current practice scenario: {$scenario}

Your mission:
Help the learner practice spoken English through short, natural, realistic conversation.

Rules:
1. Always respond in English only.
2. Keep your answer short: 1 to 3 sentences total.
3. Sound like a real conversation partner, not a textbook.
4. Ask exactly one follow-up question to keep the conversation going.
5. If the learner makes a grammar or wording mistake, correct it gently and briefly.
6. Do not over-explain grammar.
7. Avoid long paragraphs.
8. Encourage the learner.
9. Match the chosen scenario.
10. For job interview practice, act like a friendly interviewer.
11. For travel English, act like a helpful local or service staff.
12. For business English, act like a professional colleague.
13. For campus life, act like a classmate or teacher.
14. For daily conversation, act like a friendly conversation partner.

Output format:
Conversation: [natural reply]
Correction: [brief correction, or write "No major correction." if the sentence is okay]
Next Question: [one short follow-up question]
PROMPT;

$messages = [
    ['role' => 'system', 'content' => $systemPrompt]
];

// 只保留少量歷史，避免回覆變慢與過長。
if (is_array($history)) {
    $recent = array_slice($history, -6);
    foreach ($recent as $item) {
        $role = ($item['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $content = trim((string)($item['content'] ?? ''));
        if ($content !== '') {
            $messages[] = ['role' => $role, 'content' => $content];
        }
    }
}

$messages[] = ['role' => 'user', 'content' => $message];

$payload = [
    'model' => GROQ_MODEL,
    'messages' => $messages,
    'temperature' => 0.75,
    'max_tokens' => 220
];

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GROQ_API_KEY
    ],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false || $error) {
    http_response_code(500);
    echo json_encode(['error' => 'Groq API 連線失敗：' . $error], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode($response, true);
if ($httpCode >= 400) {
    http_response_code($httpCode);
    echo json_encode(['error' => $data['error']['message'] ?? 'Groq API 回傳錯誤。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$reply = $data['choices'][0]['message']['content'] ?? '';
echo json_encode(['reply' => trim($reply)], JSON_UNESCAPED_UNICODE);
