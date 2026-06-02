<?php
// SpeakWise AI 設定檔
// 正式部署請盡量改用環境變數，避免 API Key 外洩。

// Groq：AI 對話回覆
// 你也可以在主機環境變數設定 GROQ_API_KEY。
define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: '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');
define('GROQ_MODEL', getenv('GROQ_MODEL') ?: 'llama-3.3-70b-versatile');

// Azure Speech：文字轉語音 TTS
// 注意：AZURE_SPEECH_REGION 必須和 Azure Portal 裡 Speech 資源的 Region 完全一致。
define('AZURE_SPEECH_KEY', getenv('AZURE_SPEECH_KEY') ?: 'FJpAAsHeYYcjZPKt2WBPfLHT4YNJwzEDlVObjcrF1mzaZtsPIpFAJQQJ99CFACYeBjFXJ3w3AAAYACOGY0GR');
define('AZURE_SPEECH_REGION', getenv('AZURE_SPEECH_REGION') ?: 'eastus');
define('AZURE_SPEECH_VOICE', getenv('AZURE_SPEECH_VOICE') ?: 'en-US-JennyNeural');
