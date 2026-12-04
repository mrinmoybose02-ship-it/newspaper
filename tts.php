<?php
/**
 * ============================================================
 *  tts.php — Standalone Text-to-Speech (Voice) Module  v1.0
 * ============================================================
 *  100% separate from admin_dashboard.php:
 *    - No require/include of the dashboard, no shared functions,
 *      no database, no session dependency. Drop this file into the
 *      same folder (or any folder) and open it directly.
 *
 *  How it works:
 *    - Uses the browser's built-in Web Speech API (speechSynthesis).
 *    - No API key, no external service, works on plain PHP hosting.
 *    - Text never leaves the device (private & free).
 *
 *  Trigger it from ANY page (including admin_dashboard.php) without
 *  editing that file:
 *      <a href="tts.php?text=Your+announcement&autoplay=1" target="_blank">🔊 Listen</a>
 *  or from PHP:
 *      header('Location: tts.php?text=' . urlencode($msg) . '&autoplay=1'); exit;
 * ============================================================
 */

header('Content-Type: text/html; charset=UTF-8');

// Optional: pre-fill the textarea via ?text=... (safe output below)
$prefillText = isset($_GET['text']) ? (string) $_GET['text'] : '';
if (function_exists('mb_substr')) {
    $prefillText = mb_substr($prefillText, 0, 50000, 'UTF-8');
} elseif (strlen($prefillText) > 200000) {
    $prefillText = substr($prefillText, 0, 200000);
}
$prefillEsc  = htmlspecialchars($prefillText, ENT_QUOTES, 'UTF-8');

// Back-link to the admin dashboard — shown only when admin_dashboard.php
// sits in the same folder (keeps tts.php fully standalone elsewhere).
$dashboardLink = is_file(__DIR__ . '/admin_dashboard.php') ? 'admin_dashboard.php' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Voice — Text to Speech (TTS) · টেক্সট টু স্পিচ</title>
<style>
:root{
  --bg:#f1f5f9; --card:#ffffff; --ink:#0f172a; --muted:#64748b;
  --brand:#4f46e5; --brand2:#7c3aed; --ok:#059669; --warn:#b45309;
  --err:#dc2626; --line:#e2e8f0; --radius:14px;
}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{
  font-family:system-ui,-apple-system,"Segoe UI","Noto Sans Bengali","Hind Siliguri",sans-serif;
  background:var(--bg); color:var(--ink);
  font-size:clamp(15px,1.5vw,16px); line-height:1.55;
}
.wrap{max-width:900px;margin:0 auto;padding:clamp(12px,3vw,28px)}
.hero{
  background:linear-gradient(135deg,#4f46e5,#7c3aed 60%,#a855f7);
  color:#fff;border-radius:var(--radius);
  padding:clamp(18px,4vw,32px);
  box-shadow:0 10px 30px rgba(79,70,229,.25);
}
.hero h1{font-size:clamp(1.35rem,4.5vw,2.05rem);margin:0 0 6px}
.hero .sub{opacity:.94;font-size:clamp(.85rem,2.5vw,1rem);margin:0}
.badge{
  display:inline-block;background:rgba(255,255,255,.16);
  border:1px solid rgba(255,255,255,.4);padding:3px 12px;
  border-radius:999px;font-size:.75rem;font-weight:600;margin-top:12px;
}
a.badge{color:#fff;text-decoration:none;transition:background .15s}
a.badge:hover{background:rgba(255,255,255,.3)}
.card{
  background:var(--card);border:1px solid var(--line);
  border-radius:var(--radius);padding:clamp(14px,3vw,24px);
  margin-top:16px;box-shadow:0 4px 14px rgba(15,23,42,.05);
}
.card h2{font-size:clamp(1.05rem,3vw,1.25rem);margin:0 0 12px}
label{font-weight:600;font-size:.9rem;display:block;margin-bottom:6px}
.hint{font-weight:400;color:var(--muted);font-size:.8rem}
textarea{
  width:100%;min-height:190px;padding:12px 14px;
  border:1.5px solid var(--line);border-radius:10px;
  font:inherit;font-size:1.02rem;resize:vertical;background:#f8fafc;
}
textarea:focus{outline:none;border-color:var(--brand);background:#fff;box-shadow:0 0 0 3px rgba(79,70,229,.12)}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;margin-top:16px}
select,input[type="search"],input[type="text"]{
  width:100%;padding:10px 12px;border:1.5px solid var(--line);
  border-radius:10px;font:inherit;background:#f8fafc;color:var(--ink);
}
select:focus,input:focus{outline:none;border-color:var(--brand)}
input[type="range"]{width:100%;accent-color:var(--brand);cursor:pointer}
.val{color:var(--brand);font-weight:700}
.row{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
button{
  font:inherit;font-weight:700;border:0;border-radius:10px;
  padding:11px 18px;cursor:pointer;display:inline-flex;
  align-items:center;gap:8px;transition:background .15s,transform .05s;
}
button:active{transform:scale(.97)}
button:disabled{opacity:.45;cursor:not-allowed;transform:none}
.btn-main{background:var(--brand);color:#fff;flex:1;min-width:150px;justify-content:center;font-size:1.02rem}
.btn-main:hover:not(:disabled){background:#4338ca}
.btn-alt{background:#eef2ff;color:var(--brand)}
.btn-alt:hover:not(:disabled){background:#e0e7ff}
.btn-danger{background:#fee2e2;color:var(--err)}
.btn-danger:hover:not(:disabled){background:#fecaca}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.chip{
  background:#f1f5f9;border:1px solid var(--line);border-radius:999px;
  padding:7px 13px;font-size:.85rem;cursor:pointer;font-weight:600;color:#334155;
}
.chip:hover{background:#e2e8f0}
.progress{height:10px;background:#e2e8f0;border-radius:999px;overflow:hidden;margin-top:16px}
.progress>i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--brand),var(--brand2));transition:width .3s}
.status{margin-top:10px;font-weight:600;color:var(--muted);font-size:.95rem}
.status.speaking{color:var(--ok)}
.status.paused{color:var(--warn)}
.status.error{color:var(--err)}
.now{
  margin-top:8px;padding:10px 14px;background:#f8fafc;
  border-left:4px solid var(--brand);border-radius:8px;
  font-size:.95rem;display:none;white-space:pre-wrap;word-break:break-word;
}
.count{margin-top:8px;color:var(--muted);font-size:.85rem}
details{margin-top:18px;border:1px solid var(--line);border-radius:var(--radius);background:var(--card)}
summary{cursor:pointer;font-weight:700;padding:14px 18px;font-size:.98rem;user-select:none}
summary:hover{color:var(--brand)}
details .inner{padding:0 clamp(14px,3vw,24px) clamp(14px,3vw,20px)}
pre{
  background:#0f172a;color:#e2e8f0;padding:14px;padding-right:70px;
  border-radius:10px;overflow-x:auto;font-size:.83rem;line-height:1.5;
  position:relative;margin:10px 0;font-family:ui-monospace,Menlo,Consolas,monospace;
}
.copy{position:absolute;top:8px;right:8px;background:#334155;color:#e2e8f0;font-size:.72rem;padding:5px 10px;border-radius:7px;border:1px solid #475569}
.copy:hover{background:#475569}
.note{background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:.88rem;margin-top:12px}
.banner{background:#fee2e2;color:#991b1b;padding:12px 16px;border-radius:10px;margin-bottom:14px;display:none;font-weight:600}
.qa{display:flex;gap:8px;flex-wrap:wrap}
.qa input[type="text"]{flex:1;min-width:200px}
footer{margin-top:20px;color:var(--muted);font-size:.8rem;text-align:center}
.overlay{
  position:fixed;inset:0;background:rgba(15,23,42,.8);
  display:none;align-items:center;justify-content:center;z-index:50;padding:20px;
}
.overlay button{background:#fff;color:var(--brand);font-size:clamp(1rem,3vw,1.25rem);padding:20px 34px;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.35)}
@media (max-width:640px){
  .btn-main{min-width:100%;order:-1}
  .row button{flex:1;justify-content:center}
}
</style>
</head>
<body>

<div class="overlay" id="overlay">
  <button id="overlayBtn" type="button">▶&nbsp; Start Listening / শুনতে ট্যাপ করুন</button>
</div>

<div class="wrap">

  <div class="hero">
    <h1>🔊 Voice — Text to Speech</h1>
    <p class="sub">Standalone voice module · স্বতন্ত্র ভয়েস মডিউল — <strong>টেক্সট থেকে কথা</strong> (বাংলা ও English)</p>
    <span class="badge">✅ Standalone voice module — linked with admin_dashboard.php by a simple link, zero shared code</span>
<?php if ($dashboardLink): ?>
    <a class="badge" href="<?= $dashboardLink ?>" title="Open admin_dashboard.php">← Back to Admin Dashboard / ড্যাশবোর্ডে ফিরুন</a>
<?php endif; ?>
  </div>

  <div class="banner" id="banner">⚠️ Your browser does not support speech synthesis (Web Speech API). Please use Chrome, Edge, Safari or Firefox (modern version). / আপনার ব্রাউজার ভয়েস সাপোর্ট করে না — আধুনিক Chrome/Edge/Safari ব্যবহার করুন।</div>

  <div class="card">
    <h2>📝 Text to Speak · যে টেক্সট পড়া হবে</h2>
    <textarea id="ta" placeholder="Type or paste text here… (Bengali / English / any language)&#10;এখানে বাংলা বা ইংরেজি লিখুন — ভয়েস অটো মিলবে।"><?php echo $prefillEsc; ?></textarea>
    <div class="count" id="count">0 chars · 0 words · ~0 sec</div>
    <div class="chips" id="chips">
      <span class="chip" data-t="নমস্কার! এটি আমাদের অ্যাডমিন প্যানেলের ভয়েস বার্তা। আজকের সব আপডেট শুনে নিন। ধন্যবাদ।">🇮🇳 Bengali greeting</span>
      <span class="chip" data-t="শুভ দুর্গাপুজো! আজ মহাষষ্ঠী। পঞ্জিকা ও উৎসবের সব তথ্য শুনতে এই পেজ ব্যবহার করুন।">🙏 Festival announcement</span>
      <span class="chip" data-t="Welcome to the admin dashboard voice module. All systems are running normally. Have a great day!">🇬🇧 English sample</span>
    </div>
  </div>

  <div class="card">
    <h2>🎛️ Voice Settings · ভয়েস সেটিংস</h2>
    <div class="grid">
      <div style="grid-column:1/-1">
        <label for="voiceSelect">🎙️ Voice <span class="hint">(Auto = match text language · বাংলা টেক্সট হলে বাংলা ভয়েস)</span></label>
        <input type="search" id="voiceFilter" placeholder="🔎 Filter voices / ভয়েস খুঁজুন…" style="margin-bottom:8px">
        <select id="voiceSelect"></select>
      </div>
      <div>
        <label for="rate">⚡ Speed / গতি — <span class="val" id="rateVal">1.0×</span></label>
        <input type="range" id="rate" min="0.5" max="2" step="0.1" value="1">
      </div>
      <div>
        <label for="pitch">🎵 Pitch / সুর — <span class="val" id="pitchVal">1.0</span></label>
        <input type="range" id="pitch" min="0" max="2" step="0.1" value="1">
      </div>
      <div>
        <label for="vol">🔊 Volume / ভলিউম — <span class="val" id="volVal">100%</span></label>
        <input type="range" id="vol" min="0" max="100" step="5" value="100">
      </div>
    </div>

    <div class="row">
      <button class="btn-main" id="btnSpeak" type="button">▶ Speak / পড়ুন</button>
      <button class="btn-alt" id="btnPause" type="button" disabled>⏸ Pause</button>
      <button class="btn-alt" id="btnResume" type="button" disabled>⏵ Resume</button>
      <button class="btn-danger" id="btnStop" type="button" disabled>⏹ Stop</button>
      <button class="btn-alt" id="btnClear" type="button">🗑 Clear</button>
    </div>

    <div class="progress"><i id="bar"></i></div>
    <div class="status" id="status">Ready / প্রস্তুত</div>
    <div class="now" id="now"></div>
  </div>

  <details>
    <summary>🔌 How to use from your dashboard (optional) — কীভাবে ব্যবহার করবেন</summary>
    <div class="inner">
      <p><strong>আপডেট করা <code>admin_dashboard.php</code>-এর টপবারে ইতিমধ্যেই "Voice / TTS" বাটন যোগ করা আছে (শুধু একটি লিংক — TTS কোড এই ফাইলে আলাদা)।</strong> অন্য কোনো পেজ থেকে খুলতে নিচের যেকোনো উপায় ব্যবহার করুন:</p>

      <p><strong>1) Simple link from any HTML page (open in new tab):</strong></p>
<pre id="code1">&lt;a href="tts.php?text=&lt;?= urlencode('আজকের বিশেষ ঘোষণা: দুর্গাপুজো শুরু!') ?>&amp;autoplay=1"
   target="_blank"&gt;🔊 Listen / শুনুন&lt;/a&gt;<button class="copy" data-target="code1" type="button">Copy</button></pre>

      <p><strong>2) From PHP code (redirect, e.g. after saving a notice):</strong></p>
<pre id="code2">&lt;?php
$message = 'নতুন নোটিশ যোগ হয়েছে। দয়া করে শুনুন।';
header('Location: tts.php?text=' . urlencode($message) . '&amp;autoplay=1');
exit;
<button class="copy" data-target="code2" type="button">Copy</button></pre>

      <p><strong>3) Embed the whole tool inside a page (iframe):</strong></p>
<pre id="code3">&lt;iframe src="tts.php"
        style="width:100%;max-width:900px;height:640px;border:0;border-radius:12px"
        title="Text to Speech"&gt;&lt;/iframe&gt;<button class="copy" data-target="code3" type="button">Copy</button></pre>

      <p style="margin-top:14px"><strong>⚡ Quick announce — try it now:</strong></p>
      <div class="qa">
        <input type="text" id="qaText" placeholder="Type a short message / ছোট বার্তা লিখুন…" maxlength="300">
        <button class="btn-alt" id="qaBtn" type="button">📢 Announce in new tab</button>
      </div>

      <div class="note">
        <strong>Notes / নোট:</strong>
        <ul style="margin:8px 0 0;padding-left:20px">
          <li>Long text is auto-split into sentence chunks (Bengali দাঁড়ি <strong>।</strong> supported) — this fixes Chrome's long-speech cutoff.</li>
          <li>Available voices depend on the device/browser. For Bengali, install/enable a Bengali voice (e.g. <em>Google বাংলা</em> on Android/Chrome, or the Bengali language pack on Windows).</li>
          <li>Volume also depends on device volume. Pause support varies on some Android browsers (Stop always works).</li>
          <li>Privacy: the text is spoken locally in the browser — nothing is sent to any server.</li>
          <li>Shortcuts: <strong>Ctrl+Enter</strong> = Speak, <strong>Esc</strong> = Stop.</li>
        </ul>
      </div>
    </div>
  </details>

  <footer>tts.php — Standalone TTS Module v1.1 · Linked with admin_dashboard.php (topbar button) · Zero shared code</footer>
</div>

<script>
(function () {
  'use strict';

  var synth = window.speechSynthesis || null;
  var $ = function (id) { return document.getElementById(id); };

  var ta = $('ta'), voiceSelect = $('voiceSelect'), voiceFilter = $('voiceFilter');
  var rateEl = $('rate'), pitchEl = $('pitch'), volEl = $('vol');
  var rateVal = $('rateVal'), pitchVal = $('pitchVal'), volVal = $('volVal');
  var btnSpeak = $('btnSpeak'), btnPause = $('btnPause'), btnResume = $('btnResume');
  var btnStop = $('btnStop'), btnClear = $('btnClear');
  var bar = $('bar'), statusEl = $('status'), nowEl = $('now'), countEl = $('count');
  var banner = $('banner'), overlay = $('overlay'), overlayBtn = $('overlayBtn');

  var voices = [];
  var queue = [], qi = 0, userStopped = false, keepAlive = null;
  var isSpeaking = false, isPaused = false;

  if (!synth) { banner.style.display = 'block'; }

  /* ---------- text chunking (sentence-aware, Bengali দাঁড়ি supported) ---------- */
  function splitChunks(text, max) {
    max = max || 180;
    var out = [];
    var paras = text.replace(/\r/g, '').split(/\n+/);
    for (var p = 0; p < paras.length; p++) {
      var t = paras[p].trim();
      if (!t) continue;
      var sentences = t.match(/[^।॥.!?]+[।॥.!?]*/g) || [t];
      var cur = '';
      for (var i = 0; i < sentences.length; i++) {
        var s = sentences[i].trim();
        if (!s) continue;
        if (s.length > max) {
          if (cur) { out.push(cur.trim()); cur = ''; }
          var words = s.split(/\s+/), line = '';
          for (var w = 0; w < words.length; w++) {
            var cand = line ? line + ' ' + words[w] : words[w];
            if (cand.length > max) { if (line) out.push(line.trim()); line = words[w]; }
            else { line = cand; }
          }
          if (line) cur = line;
          continue;
        }
        var merged = cur ? cur + ' ' + s : s;
        if (merged.length <= max) { cur = merged; }
        else { if (cur) out.push(cur.trim()); cur = s; }
      }
      if (cur) out.push(cur.trim());
    }
    return out.filter(Boolean);
  }

  /* ---------- voices ---------- */
  function refreshVoices() {
    if (!synth) return;
    voices = synth.getVoices() || [];
    renderVoiceOptions();
  }

  function renderVoiceOptions() {
    var cur = voiceSelect.value || 'auto';
    var q = (voiceFilter.value || '').trim().toLowerCase();
    var list = voices.filter(function (v) {
      return !q || ((v.name + ' ' + (v.lang || '')).toLowerCase().indexOf(q) !== -1);
    });
    var bn = list.filter(function (v) { return (v.lang || '').toLowerCase().replace('_', '-').indexOf('bn') === 0; });
    var rest = list.filter(function (v) { return (v.lang || '').toLowerCase().replace('_', '-').indexOf('bn') !== 0; });

    voiceSelect.innerHTML = '';
    var auto = document.createElement('option');
    auto.value = 'auto';
    auto.textContent = '🌐 Auto — match text language / স্বয়ংক্রিয়';
    voiceSelect.appendChild(auto);

    function addGroup(label, arr) {
      if (!arr.length) return;
      var g = document.createElement('optgroup');
      g.label = label;
      for (var i = 0; i < arr.length; i++) {
        var o = document.createElement('option');
        o.value = arr[i].name;
        o.textContent = arr[i].name + ' (' + (arr[i].lang || '?') + ')' + (arr[i].default ? ' ✔default' : '');
        g.appendChild(o);
      }
      voiceSelect.appendChild(g);
    }
    addGroup('বাংলা / Bengali', bn);
    var byLang = {};
    for (var i = 0; i < rest.length; i++) {
      var key = rest[i].lang || 'other';
      if (!byLang[key]) byLang[key] = [];
      byLang[key].push(rest[i]);
    }
    var keys = Object.keys(byLang).sort();
    for (var k = 0; k < keys.length; k++) addGroup(keys[k], byLang[keys[k]]);

    // restore previous selection if still present
    var found = false;
    for (var j = 0; j < voiceSelect.options.length; j++) {
      if (voiceSelect.options[j].value === cur) { found = true; break; }
    }
    voiceSelect.value = found ? cur : 'auto';
  }

  function resolveVoice(text) {
    var sel = voiceSelect.value;
    if (sel && sel !== 'auto') {
      for (var i = 0; i < voices.length; i++) {
        if (voices[i].name === sel) return voices[i];
      }
    }
    var wantBn = /[\u0980-\u09FF]/.test(text);
    var pref = wantBn ? 'bn' : ((navigator.language || 'en').slice(0, 2).toLowerCase());
    function startsWithLang(v, p) { return (v.lang || '').toLowerCase().replace('_', '-').indexOf(p) === 0; }
    for (var j = 0; j < voices.length; j++) if (startsWithLang(voices[j], pref)) return voices[j];
    for (var k = 0; k < voices.length; k++) if (startsWithLang(voices[k], 'en')) return voices[k];
    for (var m = 0; m < voices.length; m++) if (voices[m].default) return voices[m];
    return voices[0] || null;
  }

  if (synth) {
    refreshVoices();
    if (typeof synth.onvoiceschanged !== 'undefined') synth.onvoiceschanged = refreshVoices;
    setTimeout(refreshVoices, 300);
    setTimeout(refreshVoices, 1200);
  }

  /* ---------- settings persistence ---------- */
  function saveSettings() {
    try {
      localStorage.setItem('ttsSettings', JSON.stringify({
        voice: voiceSelect.value, rate: rateEl.value, pitch: pitchEl.value, vol: volEl.value
      }));
    } catch (e) {}
  }
  function loadSettings() {
    try {
      var s = JSON.parse(localStorage.getItem('ttsSettings') || '{}');
      if (s.rate) rateEl.value = clampNum(parseFloat(s.rate), 0.5, 2, 1);
      if (s.pitch !== undefined) pitchEl.value = clampNum(parseFloat(s.pitch), 0, 2, 1);
      if (s.vol !== undefined) volEl.value = clampNum(parseFloat(s.vol), 0, 100, 100);
      if (s.voice) voiceSelect.dataset.wanted = s.voice;
    } catch (e) {}
    updateSliders();
  }
  function clampNum(n, min, max, dflt) {
    if (isNaN(n)) return dflt;
    return Math.min(max, Math.max(min, n));
  }

  function updateSliders() {
    rateVal.textContent = parseFloat(rateEl.value).toFixed(1) + '×';
    pitchVal.textContent = parseFloat(pitchEl.value).toFixed(1);
    volVal.textContent = volEl.value + '%';
  }

  /* ---------- UI state ---------- */
  function setStatus(msg, cls) {
    statusEl.textContent = msg;
    statusEl.className = 'status' + (cls ? ' ' + cls : '');
  }
  function updateButtons() {
    btnSpeak.disabled = isSpeaking;
    btnPause.disabled = !isSpeaking || isPaused;
    btnResume.disabled = !isSpeaking || !isPaused;
    btnStop.disabled = !isSpeaking;
  }
  function updateProgress() {
    var pct = queue.length ? Math.round((qi / queue.length) * 100) : 0;
    bar.style.width = pct + '%';
  }

  /* ---------- count + estimate ---------- */
  function updateCount() {
    var text = ta.value;
    var chars = text.length;
    var words = text.trim() ? text.trim().split(/\s+/).length : 0;
    var secs = 0;
    if (words > 0) {
      var rate = parseFloat(rateEl.value) || 1;
      secs = Math.round((words / (170 * rate)) * 60);
    }
    var mm = Math.floor(secs / 60), ss = secs % 60;
    var dur = (mm > 0 ? mm + ' min ' : '') + ss + ' sec';
    countEl.textContent = chars.toLocaleString() + ' chars · ' + words.toLocaleString() + ' words · ~' + dur;
  }

  /* ---------- speaking engine ---------- */
  function stopKeepAlive() { if (keepAlive) { clearInterval(keepAlive); keepAlive = null; } }

  function speakNext() {
    if (userStopped) return;
    if (qi >= queue.length) { finish(); return; }
    var text = queue[qi];
    var u = new SpeechSynthesisUtterance(text);
    var v = resolveVoice(text);
    if (v) { u.voice = v; u.lang = v.lang; }
    else if (/[\u0980-\u09FF]/.test(text)) { u.lang = 'bn-IN'; }
    u.rate = clampNum(parseFloat(rateEl.value), 0.1, 10, 1);
    u.pitch = clampNum(parseFloat(pitchEl.value), 0, 2, 1);
    u.volume = clampNum(parseFloat(volEl.value) / 100, 0, 1, 1);
    u.onend = function () {
      if (userStopped) return;
      qi++;
      updateProgress();
      speakNext();
    };
    u.onerror = function (e) {
      if (userStopped) return;
      var code = (e && e.error) || 'error';
      if (code === 'interrupted' || code === 'canceled') return;
      stopKeepAlive();
      isSpeaking = false; isPaused = false; updateButtons();
      setStatus('❌ Speech error: ' + code + (code === 'not-allowed' ? ' — tap the Speak button (browser needs a click first).' : ''), 'error');
      nowEl.style.display = 'none';
    };
    nowEl.textContent = '🗣 ' + text;
    nowEl.style.display = 'block';
    updateProgress();
    synth.speak(u);
    // Chrome long-speech safeguard
    stopKeepAlive();
    keepAlive = setInterval(function () {
      if (synth.speaking && !synth.paused) { synth.resume(); }
    }, 10000);
  }

  function speakAll() {
    if (!synth) return;
    var text = ta.value.trim();
    if (!text) { setStatus('⚠️ Please type some text first / আগে কিছু লিখুন', 'error'); return; }
    stopSpeech(true);
    queue = splitChunks(text);
    if (!queue.length) { setStatus('⚠️ Nothing to speak', 'error'); return; }
    qi = 0; userStopped = false;
    isSpeaking = true; isPaused = false;
    updateButtons();
    setStatus('Speaking… / পড়া হচ্ছে… (chunk 1 of ' + queue.length + ')', 'speaking');
    speakNext();
  }

  function finish() {
    stopKeepAlive();
    isSpeaking = false; isPaused = false;
    updateButtons();
    bar.style.width = '100%';
    setStatus('✅ Done / শেষ', 'speaking');
    nowEl.style.display = 'none';
    setTimeout(function () { if (!isSpeaking) { bar.style.width = '0%'; } }, 2500);
  }

  function stopSpeech(silent) {
    userStopped = true;
    stopKeepAlive();
    if (synth) synth.cancel();
    isSpeaking = false; isPaused = false;
    updateButtons();
    if (!silent) {
      bar.style.width = '0%';
      setStatus('⏹ Stopped / বন্ধ করা হয়েছে', '');
      nowEl.style.display = 'none';
    }
  }

  /* ---------- events ---------- */
  btnSpeak.addEventListener('click', speakAll);
  btnPause.addEventListener('click', function () {
    if (!synth) return;
    synth.pause();
    isPaused = true; updateButtons();
    setStatus('⏸ Paused / বিরতি', 'paused');
  });
  btnResume.addEventListener('click', function () {
    if (!synth) return;
    synth.resume();
    isPaused = false; updateButtons();
    setStatus('Speaking… / পড়া হচ্ছে…', 'speaking');
  });
  btnStop.addEventListener('click', function () { stopSpeech(false); });
  btnClear.addEventListener('click', function () {
    stopSpeech(true);
    ta.value = '';
    updateCount();
    bar.style.width = '0%';
    setStatus('Ready / প্রস্তুত', '');
    nowEl.style.display = 'none';
    ta.focus();
  });

  rateEl.addEventListener('input', function () { updateSliders(); updateCount(); saveSettings(); });
  pitchEl.addEventListener('input', function () { updateSliders(); saveSettings(); });
  volEl.addEventListener('input', function () { updateSliders(); saveSettings(); });
  voiceSelect.addEventListener('change', saveSettings);
  voiceFilter.addEventListener('input', renderVoiceOptions);
  ta.addEventListener('input', updateCount);

  // sample chips
  var chips = document.querySelectorAll('.chip');
  for (var c = 0; c < chips.length; c++) {
    chips[c].addEventListener('click', function () {
      stopSpeech(true);
      ta.value = this.getAttribute('data-t');
      updateCount();
      setStatus('Sample loaded — press Speak / নমুনা লোড হয়েছে — Speak চাপুন', '');
    });
  }

  // keyboard shortcuts
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); speakAll(); }
    if (e.key === 'Escape' && isSpeaking) { stopSpeech(false); }
  });

  // copy buttons
  var copies = document.querySelectorAll('.copy');
  for (var cp = 0; cp < copies.length; cp++) {
    copies[cp].addEventListener('click', function () {
      var el = $(this.getAttribute('data-target'));
      var btn = this;
      if (!el) return;
      var text = el.textContent.replace(/^[\s\S]*?(?=\n?<)/, '').replace(/Copy$/, '').trim();
      // simpler: take the pre's text minus the button label
      text = el.textContent.replace('Copy', '').trim();
      function done() {
        btn.textContent = 'Copied ✓';
        setTimeout(function () { btn.textContent = 'Copy'; }, 1500);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, done);
      } else {
        var r = document.createRange(); r.selectNodeContents(el);
        var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(r);
        try { document.execCommand('copy'); } catch (e) {}
        sel.removeAllRanges(); done();
      }
    });
  }

  // quick announce demo (opens this same file with ?text=&autoplay=1)
  $('qaBtn').addEventListener('click', function () {
    var t = ($('qaText').value || '').trim();
    if (!t) { $('qaText').focus(); return; }
    window.open(location.pathname + '?text=' + encodeURIComponent(t) + '&autoplay=1', '_blank');
  });

  // restore settings, then URL params
  loadSettings();

  var params = new URLSearchParams(location.search);
  if (params.get('rate')) rateEl.value = clampNum(parseFloat(params.get('rate')), 0.5, 2, 1);
  if (params.get('pitch')) pitchEl.value = clampNum(parseFloat(params.get('pitch')), 0, 2, 1);
  if (params.get('vol')) volEl.value = clampNum(parseFloat(params.get('vol')), 0, 100, 100);
  updateSliders();
  updateCount();
  updateButtons();

  // autoplay needs one user gesture → show the overlay
  if (params.get('autoplay') === '1' && ta.value.trim() && synth) {
    overlay.style.display = 'flex';
    overlayBtn.addEventListener('click', function () {
      overlay.style.display = 'none';
      speakAll();
    });
  }

  // apply saved voice once voices arrive
  setTimeout(function () {
    var wanted = voiceSelect.dataset.wanted;
    if (wanted) {
      for (var i = 0; i < voiceSelect.options.length; i++) {
        if (voiceSelect.options[i].value === wanted) { voiceSelect.value = wanted; break; }
      }
    }
    if (!voices.length && synth) {
      setStatus('ℹ️ No voices listed yet — press Speak anyway, or reload the page.', '');
    }
  }, 600);
})();
</script>
</body>
</html>
