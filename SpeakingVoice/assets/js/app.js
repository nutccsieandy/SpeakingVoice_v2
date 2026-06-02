const chatBox = document.getElementById('chatBox');
const messageInput = document.getElementById('messageInput');
const startBtn = document.getElementById('startBtn');
const stopBtn = document.getElementById('stopBtn');
const sendBtn = document.getElementById('sendBtn');
const clearBtn = document.getElementById('clearBtn');
const autoSend = document.getElementById('autoSend');
const statusText = document.getElementById('statusText');
const voiceOrb = document.getElementById('voiceOrb');
const scenarioButtons = document.querySelectorAll('.scenario');

let recognition = null;
let selectedScenario = 'Daily Conversation';
let history = [];
let currentAudio = null;

scenarioButtons.forEach(btn => {
  btn.addEventListener('click', () => {
    scenarioButtons.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    selectedScenario = btn.dataset.scenario;
    setStatus(`已切換情境：${selectedScenario}`);
  });
});

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function setStatus(text, listening = false) {
  statusText.textContent = text;
  voiceOrb.classList.toggle('listening', listening);
}

function addMessage(role, text) {
  const div = document.createElement('div');
  div.className = `msg ${role === 'user' ? 'user' : 'ai'}`;
  const name = role === 'user' ? 'You' : 'AI';
  div.innerHTML = `
    <div class="avatar">${role === 'user' ? 'You' : 'AI'}</div>
    <div class="bubble"><b>${name}</b><p>${escapeHtml(text)}</p></div>
  `;
  chatBox.appendChild(div);
  chatBox.scrollTop = chatBox.scrollHeight;
}

function initRecognition() {
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) {
    alert('此瀏覽器不支援語音辨識，建議使用 Chrome。');
    return null;
  }

  const rec = new SpeechRecognition();
  rec.lang = 'en-US';
  rec.continuous = false;
  rec.interimResults = false;

  rec.onstart = () => setStatus('正在聆聽，請直接說英文...', true);

  rec.onresult = (event) => {
    const text = event.results[0][0].transcript;
    messageInput.value = text;
    setStatus('已轉成文字');
    if (autoSend.checked) {
      setTimeout(sendMessage, 300);
    }
  };

  rec.onerror = (event) => {
    setStatus('語音辨識失敗，請確認麥克風權限');
    console.warn('Speech recognition error:', event.error);
  };

  rec.onend = () => {
    if (voiceOrb.classList.contains('listening')) setStatus('語音辨識已停止');
    voiceOrb.classList.remove('listening');
  };

  return rec;
}

function startVoice() {
  if (currentAudio) currentAudio.pause();
  recognition = initRecognition();
  if (recognition) recognition.start();
}

function stopVoice() {
  if (recognition) recognition.stop();
  setStatus('已停止聆聽');
}

async function sendMessage() {
  const text = messageInput.value.trim();
  if (!text) {
    setStatus('請先輸入或說出英文');
    return;
  }

  addMessage('user', text);
  history.push({ role: 'user', content: text });
  messageInput.value = '';
  setStatus('Groq 正在產生回覆...');
  sendBtn.disabled = true;
  startBtn.disabled = true;

  try {
    const res = await fetch('api/groq.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        message: text,
        scenario: selectedScenario,
        history
      })
    });

    const data = await res.json();
    if (!res.ok || data.error) throw new Error(data.error || 'Groq API 發生錯誤');

    const reply = data.reply || 'Sorry, I could not generate a reply.';
    addMessage('ai', reply);
    history.push({ role: 'assistant', content: reply });
    history = history.slice(-8);

    await playAzureSpeech(reply);
  } catch (err) {
    addMessage('ai', `系統錯誤：${err.message}`);
    setStatus('發生錯誤');
  } finally {
    sendBtn.disabled = false;
    startBtn.disabled = false;
  }
}

async function playAzureSpeech(text) {
  setStatus('Azure Speech 正在產生自然語音...');
  try {
    const res = await fetch('api/tts.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ text })
    });

    const contentType = res.headers.get('Content-Type') || '';
    if (!res.ok || contentType.includes('application/json')) {
      const err = await res.json().catch(() => ({}));
      throw new Error(err.error || 'Azure Speech TTS 發生錯誤');
    }

    const blob = await res.blob();
    const audioUrl = URL.createObjectURL(blob);
    if (currentAudio) currentAudio.pause();
    currentAudio = new Audio(audioUrl);
    currentAudio.onplay = () => setStatus('正在播放 AI 自然語音');
    currentAudio.onended = () => {
      setStatus('可以繼續說下一句');
      URL.revokeObjectURL(audioUrl);
    };
    await currentAudio.play();
  } catch (err) {
    console.warn(err);
    setStatus('Azure Speech 播放失敗，改用瀏覽器內建朗讀');
    fallbackSpeak(text);
  }
}

function fallbackSpeak(text) {
  if (!window.speechSynthesis) return;
  const cleaned = text.replace(/^(Conversation|Correction|Next Question):\s*/gim, '').trim();
  const utter = new SpeechSynthesisUtterance(cleaned);
  utter.lang = 'en-US';
  utter.rate = 0.92;
  utter.pitch = 1.04;
  utter.onend = () => setStatus('可以繼續說下一句');
  speechSynthesis.cancel();
  speechSynthesis.speak(utter);
}

startBtn.addEventListener('click', startVoice);
stopBtn.addEventListener('click', stopVoice);
sendBtn.addEventListener('click', sendMessage);
messageInput.addEventListener('keydown', (e) => {
  if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) sendMessage();
});
clearBtn.addEventListener('click', () => {
  history = [];
  chatBox.innerHTML = `
    <div class="msg ai">
      <div class="avatar">AI</div>
      <div class="bubble">
        <b>SpeakWise AI</b>
        <p>Hello! I’m your English speaking coach. Choose a scenario and say something in English.</p>
      </div>
    </div>`;
  setStatus('對話已清除');
});
