<?php
$appName = 'SpeakWise AI Voice Coach';
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($appName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Noto+Sans+TC:wght@400;500;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <main class="app-shell">
    <section class="hero-card">
      <div class="hero-topline">Groq × Azure Speech × Web Speech API</div>
      <div class="hero-grid">
        <div>
          <h1>SpeakWise AI<br><span>英文口說教練</span></h1>
          <p class="hero-text">按下麥克風直接說英文，系統會自動轉文字、送給 Groq 產生自然對話，再用 Azure Speech 播放自然 AI 聲音。</p>
          <div class="hero-actions">
            <button id="startBtn" class="btn primary">🎙 開始說話</button>
            <button id="stopBtn" class="btn ghost">⏹ 停止</button>
            <button id="sendBtn" class="btn dark">送出文字</button>
          </div>
        </div>
        <div class="voice-orb-wrap">
          <div class="voice-orb" id="voiceOrb"><span>AI</span></div>
          <p id="statusText" class="status-text">準備開始練習</p>
        </div>
      </div>
    </section>

    <section class="panel-grid">
      <aside class="scenario-panel card">
        <h2>練習情境</h2>
        <p>選一個情境，AI 會用該角色陪你短句對話。</p>
        <div class="scenario-list" id="scenarioList">
          <button class="scenario active" data-scenario="Daily Conversation">☕ 日常英文</button>
          <button class="scenario" data-scenario="Job Interview">💼 英文面試</button>
          <button class="scenario" data-scenario="Travel English">✈️ 旅遊英文</button>
          <button class="scenario" data-scenario="Campus Life">🏫 校園英文</button>
          <button class="scenario" data-scenario="Business English">📈 商務英文</button>
        </div>

        <div class="tips-box">
          <b>展示重點</b>
          <span>語音輸入 → Groq 回覆 → Azure Speech 自然朗讀</span>
        </div>
      </aside>

      <section class="chat-panel card">
        <div class="chat-header">
          <div>
            <h2>AI 對話練習</h2>
            <p>建議每次說 1–2 句，AI 會簡短回應並追問。</p>
          </div>
          <button id="clearBtn" class="mini-btn">清除對話</button>
        </div>

        <div id="chatBox" class="chat-box">
          <div class="msg ai">
            <div class="avatar">AI</div>
            <div class="bubble">
              <b>SpeakWise AI</b>
              <p>Hello! I’m your English speaking coach. Choose a scenario and say something in English.</p>
            </div>
          </div>
        </div>

        <div class="input-area">
          <textarea id="messageInput" rows="3" placeholder="你可以直接輸入英文，或按『開始說話』使用語音輸入..."></textarea>
          <div class="input-footer">
            <span id="hintText">Chrome 瀏覽器語音辨識效果較佳；Azure Speech 需填入 Key 與 Region。</span>
            <label class="auto-send">
              <input type="checkbox" id="autoSend" checked>
              說完自動送出
            </label>
          </div>
        </div>
      </section>
    </section>
  </main>

  <script src="assets/js/app.js"></script>
</body>
</html>
