# SpeakWise AI Voice Coach - Azure Speech API 修正版

此版本只修正語音 API：

- AI 對話：Groq API
- 文字轉語音：Azure Speech TTS
- 前端播放：維持原本 blob audio 播放方式

## 修改重點

1. `config.php` 已改成 Azure Speech 設定。
2. `api/tts.php` 已改為 Azure Speech REST API。
3. 前端提示文字由 ElevenLabs 改為 Azure Speech。
4. Azure 錯誤會回傳 JSON，方便前端顯示錯誤並退回瀏覽器朗讀。

## 設定方式

請打開 `config.php`，填入新的金鑰：

```php
define('GROQ_API_KEY', '你的新 Groq API Key');
define('GROQ_MODEL', 'llama-3.3-70b-versatile');

define('AZURE_SPEECH_KEY', '你的新 Azure Speech Key');
define('AZURE_SPEECH_REGION', 'eastus');
define('AZURE_SPEECH_VOICE', 'en-US-JennyNeural');
```

注意：`AZURE_SPEECH_REGION` 必須和 Azure Portal 裡 Speech 資源的 Region 一樣。

## 常見錯誤

### 1. 尚未設定 Azure Speech Key
代表 `config.php` 沒改好，或 Apache/PHP 載到舊檔案。

### 2. Azure Speech API 回傳錯誤
通常是 Key、Region、Voice 其中一個錯。

### 3. PHP cURL 尚未啟用
請到 `php.ini` 開啟：

```ini
extension=curl
```

然後重啟 Apache。

### 4. 前端還顯示 ElevenLabs
代表瀏覽器快取或你上傳到伺服器的不是新版檔案。
請重新整理：Ctrl + F5。

## 測試方式

開啟網站後，輸入一句英文，例如：

```text
Hello, I want to practice English speaking.
```

按送出文字，系統應該會：

1. Groq 產生英文回覆
2. Azure Speech 產生 mp3
3. 瀏覽器播放語音
