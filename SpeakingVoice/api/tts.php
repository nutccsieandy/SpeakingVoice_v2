<?php
require_once __DIR__ . '/../config.php';

function json_error(int $status, string $message, array $extra = []): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['error' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!function_exists('curl_init')) {
    json_error(500, 'PHP cURL 尚未啟用，請到 php.ini 開啟 extension=curl。');
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);
$text = trim((string)($body['text'] ?? ''));

if ($text === '') {
    json_error(400, '沒有可播放的文字。');
}

$key = defined('AZURE_SPEECH_KEY') ? trim((string)AZURE_SPEECH_KEY) : '';
$region = defined('AZURE_SPEECH_REGION') ? trim((string)AZURE_SPEECH_REGION) : '';
$voice = defined('AZURE_SPEECH_VOICE') ? trim((string)AZURE_SPEECH_VOICE) : 'en-US-JennyNeural';

if ($key === '' || str_contains($key, '請填入') || $key === 'YOUR_AZURE_SPEECH_KEY') {
    json_error(500, '尚未設定 Azure Speech Key，請修改 config.php。');
}

if ($region === '' || str_contains($region, '請填入')) {
    json_error(500, '尚未設定 Azure Speech Region，請修改 config.php。');
}

// 只拿 AI 回覆中的可朗讀文字，避免把標籤唸出來。
$speakText = preg_replace('/^(Conversation|Correction|Next Question):\s*/mi', '', $text);
$speakText = preg_replace('/\s+/', ' ', (string)$speakText);
$speakText = htmlspecialchars(trim($speakText), ENT_XML1 | ENT_QUOTES, 'UTF-8');

if ($speakText === '') {
    json_error(400, '清理後沒有可朗讀文字。');
}

$url = "https://{$region}.tts.speech.microsoft.com/cognitiveservices/v1";
$ssml = "<speak version='1.0' xml:lang='en-US'><voice xml:lang='en-US' name='{$voice}'>{$speakText}</voice></speak>";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Ocp-Apim-Subscription-Key: ' . $key,
        'Content-Type: application/ssml+xml',
        'X-Microsoft-OutputFormat: audio-16khz-32kbitrate-mono-mp3',
        'User-Agent: SpeakWiseAI'
    ],
    CURLOPT_POSTFIELDS => $ssml,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 40,
]);

$audio = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($audio === false || $curlError !== '') {
    json_error(500, 'Azure Speech 連線失敗：' . $curlError);
}

if ($httpCode >= 400) {
    json_error($httpCode, 'Azure Speech API 回傳錯誤。請確認 Key、Region、Voice 是否正確。', [
        'azure_status' => $httpCode,
        'azure_detail' => is_string($audio) ? mb_substr($audio, 0, 500) : ''
    ]);
}

header('Content-Type: audio/mpeg');
header('Cache-Control: no-store');
echo $audio;
