<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Chat</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root{
    --ink:#0b0d12;
    --panel:#14171f;
    --panel-soft:#1b1f2a;
    --line:#262b38;
    --amber:#e8a33d;
    --amber-dim:#8a6323;
    --amber-glow:rgba(232,163,61,0.18);
    --text-hi:#ece9e2;
    --text-lo:#8790a3;
    --user-bubble:#24314a;
    --danger:#c9645a;
  }

  *{box-sizing:border-box;}

  html,body{
    height:100%;
    margin:0;
    background:var(--ink);
    color:var(--text-hi);
    font-family:'Space Grotesk', system-ui, sans-serif;
  }

  .app{
    display:flex;
    flex-direction:column;
    height:100vh;
    max-width:760px;
    margin:0 auto;
    border-left:1px solid var(--line);
    border-right:1px solid var(--line);
  }

  /* ---------- Header ---------- */
  .chat-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:16px 20px;
    background:var(--panel);
    border-bottom:1px solid var(--line);
    flex-shrink:0;
  }

  .brand{
    display:flex;
    align-items:center;
    gap:12px;
  }

  .brand-mark{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:34px;
    height:34px;
    border-radius:8px;
    background:var(--amber-glow);
    color:var(--amber);
    font-size:16px;
    border:1px solid var(--amber-dim);
  }

  .brand-text h1{
    margin:0;
    font-size:15px;
    font-weight:600;
    letter-spacing:0.01em;
  }

  .brand-text p{
    margin:2px 0 0;
    font-size:12px;
    color:var(--text-lo);
    font-family:'IBM Plex Mono', monospace;
  }

  .status{
    display:flex;
    align-items:center;
    gap:8px;
    font-size:12px;
    color:var(--text-lo);
    font-family:'IBM Plex Mono', monospace;
  }

  .status-dot{
    width:8px;
    height:8px;
    border-radius:50%;
    background:var(--text-lo);
    transition:background .2s ease, box-shadow .2s ease;
  }

  .status-dot.connected{
    background:var(--amber);
    box-shadow:0 0 0 3px var(--amber-glow);
    animation:pulse 1.6s ease-in-out infinite;
  }

  .status-dot.error{
    background:var(--danger);
    box-shadow:0 0 0 3px rgba(201,100,90,0.18);
  }

  @keyframes pulse{
    0%,100%{ opacity:1; }
    50%{ opacity:0.45; }
  }

  /* ---------- Message area ---------- */
  .message-area{
    flex:1;
    overflow-y:auto;
    padding:24px 20px;
    display:flex;
    flex-direction:column;
    gap:16px;
    scroll-behavior:smooth;
  }

  .message-area::-webkit-scrollbar{ width:8px; }
  .message-area::-webkit-scrollbar-thumb{ background:var(--line); border-radius:8px; }
  .message-area::-webkit-scrollbar-track{ background:transparent; }

  .empty-state{
    margin:auto;
    text-align:center;
    color:var(--text-lo);
    font-size:14px;
  }

  .msg{
    max-width:78%;
    padding:11px 14px;
    border-radius:12px;
    font-size:14.5px;
    line-height:1.55;
    word-wrap:break-word;
    white-space:pre-wrap;
  }

  .msg.user{
    align-self:flex-end;
    background:var(--user-bubble);
    color:var(--text-hi);
    border-bottom-right-radius:3px;
  }

  .msg.ai{
    align-self:flex-start;
    background:var(--panel-soft);
    border:1px solid var(--line);
    border-left:2px solid var(--amber-dim);
    color:var(--text-hi);
    font-family:'IBM Plex Mono', monospace;
    font-size:13.5px;
    border-bottom-left-radius:3px;
  }

  .msg.ai.streaming .cursor{
    display:inline-block;
    width:7px;
    height:14px;
    margin-left:2px;
    background:var(--amber);
    vertical-align:text-bottom;
    animation:blink 1s step-start infinite;
  }

  @keyframes blink{
    50%{ opacity:0; }
  }

  .msg.error{
    align-self:flex-start;
    color:var(--danger);
    border-left:2px solid var(--danger);
    background:var(--panel-soft);
    font-family:'IBM Plex Mono', monospace;
    font-size:13px;
  }

  /* ---------- Typing indicator ---------- */
  .typing{
    display:inline-flex;
    align-items:center;
    gap:4px;
    padding:2px 0;
  }

  .typing span{
    width:6px;
    height:6px;
    border-radius:50%;
    background:var(--amber);
    opacity:0.3;
    animation:decay 1.2s ease-in-out infinite;
  }

  .typing span:nth-child(2){ animation-delay:0.15s; }
  .typing span:nth-child(3){ animation-delay:0.3s; }

  @keyframes decay{
    0%,100%{ opacity:0.25; transform:scale(0.85); }
    50%{ opacity:1; transform:scale(1); }
  }

  /* ---------- Composer ---------- */
  .composer{
    display:flex;
    align-items:flex-end;
    gap:10px;
    padding:14px 16px;
    background:var(--panel);
    border-top:1px solid var(--line);
    flex-shrink:0;
  }

  #input{
    flex:1;
    resize:none;
    max-height:140px;
    padding:11px 14px;
    background:var(--ink);
    border:1px solid var(--line);
    border-radius:10px;
    color:var(--text-hi);
    font-family:'Space Grotesk', sans-serif;
    font-size:14.5px;
    line-height:1.4;
    outline:none;
    transition:border-color .15s ease;
  }

  #input:focus{
    border-color:var(--amber-dim);
  }

  #input::placeholder{ color:var(--text-lo); }

  #sendBtn{
    display:flex;
    align-items:center;
    justify-content:center;
    width:42px;
    height:42px;
    border-radius:10px;
    border:1px solid var(--amber-dim);
    background:var(--amber-glow);
    color:var(--amber);
    cursor:pointer;
    flex-shrink:0;
    transition:transform .1s ease, background .15s ease;
  }

  #sendBtn:hover{ background:rgba(232,163,61,0.28); }
  #sendBtn:active{ transform:scale(0.94); }
  #sendBtn:disabled{ opacity:0.4; cursor:not-allowed; }

  #sendBtn:focus-visible,
  #input:focus-visible{
    outline:2px solid var(--amber);
    outline-offset:2px;
  }

  @media (prefers-reduced-motion: reduce){
    .status-dot.connected, .typing span, .msg.ai.streaming .cursor{
      animation:none;
    }
  }

  @media (max-width:480px){
    .msg{ max-width:88%; }
    .chat-header{ padding:14px; }
  }
</style>
</head>
<body>

<div class="app">

  <header class="chat-header">
    <div class="brand">
      <span class="brand-mark">&#9670;</span>
      <div class="brand-text">
        <h1>Local Chat</h1>
        <p class="model-tag">{{ $model ?? 'llama3' }} &middot; via Ollama</p>
      </div>
    </div>
    <div class="status">
      <span class="status-dot" id="statusDot"></span>
      <span id="statusText">Idle</span>
    </div>
  </header>

  <main class="message-area" id="messages">
    <div class="empty-state" id="emptyState">
      <p>Nothing here yet. Say something.</p>
    </div>
  </main>

  <form class="composer" id="composer">
    <textarea id="input" rows="1" placeholder="Message..." autofocus></textarea>
    <button type="submit" id="sendBtn" aria-label="Send message">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
    </button>
  </form>

</div>

<script>
(function () {
  const messages   = document.getElementById('messages');
  const emptyState = document.getElementById('emptyState');
  const form       = document.getElementById('composer');
  const input      = document.getElementById('input');
  const sendBtn    = document.getElementById('sendBtn');
  const statusDot  = document.getElementById('statusDot');
  const statusText = document.getElementById('statusText');

  let eventSource = null;

  // Auto-grow textarea
  input.addEventListener('input', () => {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 140) + 'px';
  });

  // Enter to send, Shift+Enter for newline
  input.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      form.requestSubmit();
    }
  });

  function scrollToBottom() {
    messages.scrollTop = messages.scrollHeight;
  }

  function setStatus(state, label) {
    statusDot.className = 'status-dot' + (state ? ' ' + state : '');
    statusText.textContent = label;
  }

  function addUserBubble(text) {
    emptyState.remove();
    const el = document.createElement('div');
    el.className = 'msg user';
    el.textContent = text;
    messages.appendChild(el);
    scrollToBottom();
  }

  function addAiBubbleWithTyping() {
    const el = document.createElement('div');
    el.className = 'msg ai streaming';
    el.innerHTML = '<span class="typing"><span></span><span></span><span></span></span>';
    messages.appendChild(el);
    scrollToBottom();
    return el;
  }

  function sendMessage(text) {
    addUserBubble(text);
    let firstToken = true;

    setStatus('connected', 'Streaming…');
    sendBtn.disabled = true;

    eventSource = new EventSource(url);
    eventSource = new EventSource(url);
    eventSource = new EventSource(url);
    eventSource = new EventSource(url);
    eventSource = new EventSource(url);
    eventSource = new EventSource(url);
    eventSource = new EventSource(url);

    eventSource.onmessage = (event) => {
      if (event.data === '[DONE]') {
        finish();
        return;
      }

      if (firstToken) {
        aiBubble.innerHTML = '';
        firstToken = false;
      }

      // Cursor is re-appended after each chunk so it always trails the text
      const cursor = aiBubble.querySelector('.cursor');
      if (cursor) cursor.remove();

      aiBubble.append(document.createTextNode(event.data));

      const cursorSpan = document.createElement('span');
      cursorSpan.className = 'cursor';
      aiBubble.appendChild(cursorSpan);

      scrollToBottom();
    };

    eventSource.onerror = () => {
      if (firstToken) {
        aiBubble.className = 'msg error';
        aiBubble.textContent = 'Connection lost before a response arrived. Try again.';
      }
      finish(true);
    };

    function finish(isError = false) {
      eventSource.close();
      eventSource = null;
      const cursor = aiBubble.querySelector('.cursor');
      if (cursor) cursor.remove();
      aiBubble.classList.remove('streaming');
      sendBtn.disabled = false;
      setStatus(isError ? 'error' : '', isError ? 'Error' : 'Idle');
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text || eventSource) return;

    input.value = '';
    input.style.height = 'auto';
    sendMessage(text);
  });
})();
</script>

</body>
</html>