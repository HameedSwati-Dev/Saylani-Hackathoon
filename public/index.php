<?php
require_once __DIR__ . '/config/db.php';
?>
<!DOCTYPE html>
<html lang="ur" dir="ltr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> — 360° Welfare Verification</title>

<!-- Favicon (inline SVG, no 404) -->
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='48' fill='%230066B3'/%3E%3Ctext x='50' y='68' font-size='58' font-weight='bold' fill='white' text-anchor='middle' font-family='Arial'%3ES%3C/text%3E%3C/svg%3E">

<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: { extend: { colors: { saylani: { green: '#8DC63F', blue: '#0066B3' } } } }
}
</script>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
  .no-scrollbar::-webkit-scrollbar { display: none; }
  .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  body { font-family: 'Segoe UI', Tahoma, sans-serif; }
  .tab-active { border-bottom: 3px solid #0066B3; color: #0066B3; font-weight: 700; }
  .score-ring { transition: stroke-dashoffset 1.2s ease-out; }
  .pulse-red { animation: pulseRed 1.5s infinite; }
  @keyframes pulseRed { 0%,100% { box-shadow: 0 0 0 0 rgba(239,68,68,.7); } 50% { box-shadow: 0 0 0 12px rgba(239,68,68,0); } }
  .recording { animation: rec 1s infinite; }
  @keyframes rec { 50% { opacity: .3; } }
  #publicMap { height: 460px; border-radius: 12px; }
  @media (max-width: 480px) { #publicMap { height: 360px; } }
  .pin-focused { animation: focusPulse 1.2s infinite; }
  @keyframes focusPulse { 0%, 100% { stroke-width: 3; } 50% { stroke-width: 6; } }
  @keyframes popIn { 0% { transform: scale(0) rotate(-45deg); opacity: 0; } 80% { transform: scale(1.1) rotate(5deg); opacity: 1; } 100% { transform: scale(1) rotate(0deg); opacity: 1; } }
  @keyframes fadeSlideUp { 0% { opacity: 0; transform: translateY(22px); } 100% { opacity: 1; transform: translateY(0); } }
  .splash-exit { transform: translateY(-100%); opacity: 0; pointer-events: none; }
</style>
<style id="madad-visual-theme">

/* Madad-AI visual theme */
:root{--ma-blue:#0066b3;--ma-navy:#102b46;--ma-green:#8dc63f;--ma-bg:#f3f6fa;--ma-line:#dce5ed}
body{background:var(--ma-bg)!important;color:#203449!important;font-family:Inter,"Segoe UI",Tahoma,Arial,sans-serif!important;min-height:100vh}
body>header{background:linear-gradient(110deg,#063d70,#0066b3 70%,#137e87)!important;box-shadow:0 4px 18px #153d6020!important}
body>header>div{padding-top:16px;padding-bottom:16px}
body>header h1{font-size:1.35rem;letter-spacing:-.035em}
body>header a{border-radius:12px!important;padding:10px 16px!important}
body>header+div{background:#142b40!important}
.tab-btn{border:0!important;border-radius:12px!important;transition:background .2s,color .2s;min-height:46px;padding:12px 14px!important}
.tab-btn.tab-active{background:#e3f1ff!important;color:#00569a!important;box-shadow:inset 0 -3px #0066b3;border:0!important}
.tab-btn:not(.tab-active):hover{background:#edf3f8}
body>div.max-w-6xl>div.flex{background:white;border:1px solid var(--ma-line);border-radius:16px;padding:6px;gap:6px;box-shadow:0 3px 12px #163c5a08}
#tab1,#tab2,#tab3{padding-top:18px;padding-bottom:20px}
#tab1>.grid>div,#tab2>.grid>div,#tab3>div:not(.ma-banner){background:#fff!important;border:1px solid var(--ma-line)!important;border-radius:20px!important;box-shadow:0 8px 26px #17324b0b!important;padding:clamp(18px,2.3vw,30px)!important;min-width:0}
#tab1 h2,#tab2 h2,#tab3 h2{color:var(--ma-navy)!important;font-size:1.2rem!important;letter-spacing:-.025em}
#tab1 form,#tab2 form,#tab3 form{display:flex;flex-direction:column;gap:17px}
#tab1 form>*,#tab2 form>*,#tab3 form>*{margin-top:0!important;margin-bottom:0!important}
#tab1 label,#tab2 label,#tab3 label{color:#344a60;font-size:.87rem;font-weight:650}
#tab1 form input:not([type=hidden]):not([type=file]),#tab2 form input:not([type=hidden]),#tab3 form input:not([type=hidden]),#tab1 form select,#tab2 form select,#tab3 form select,#tab1 form textarea,#tab2 form textarea,#tab3 form textarea{background:#f9fbfd;border:1px solid #cdd9e4!important;border-radius:11px!important;padding:11px 13px!important;color:#1c344c;min-height:44px;outline:none;transition:box-shadow .15s,border-color .15s}
#tab1 form input:focus,#tab2 form input:focus,#tab3 form input:focus,#tab1 form select:focus,#tab2 form select:focus,#tab3 form select:focus,#tab1 form textarea:focus,#tab2 form textarea:focus,#tab3 form textarea:focus{border-color:#0066b3!important;box-shadow:0 0 0 3px #0066b31c!important}
#submitWelfareBtn,#submitRescueBtn,#submitDonorBtn,#gpsBtn{border-radius:12px!important;min-height:46px;box-shadow:0 4px 10px #0066b31c}
#submitDonorBtn{background:#397d24!important}
#dropZone,#cameraBox{background:#f3f8fc;border-radius:15px!important;padding:20px!important}
#dropZone{border-color:#90b7d5!important}
#publicMap{border:1px solid var(--ma-line);border-radius:16px!important;overflow:hidden}
#tab3>div:not(.ma-banner){max-width:850px;margin-left:auto;margin-right:auto}
#resultEmpty{background:#f7fafc;border:1px dashed #d6e3ee;border-radius:16px;padding:32px 14px!important}
body>footer{background:white;padding:20px!important}
.ma-banner{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:20px;min-height:190px;border-radius:22px;padding:clamp(22px,3.5vw,42px);margin-bottom:22px;color:white;box-shadow:0 8px 24px #153d601c;background:linear-gradient(115deg,#06345c,#0066b3 65%,#16859a)}
.ma-banner.ma-rescue{background:linear-gradient(115deg,#102c47,#075985 60%,#157b86)}
.ma-banner.ma-donor{background:linear-gradient(115deg,#174b42,#287b54 60%,#639a35)}
.ma-banner:before,.ma-banner:after{content:"";position:absolute;z-index:-1;border-radius:50%;border:1px solid #ffffff22;width:340px;height:340px;right:-85px;top:-120px;box-shadow:0 0 0 32px #ffffff09,0 0 0 64px #ffffff08,0 0 0 96px #ffffff06}
.ma-banner:after{width:160px;height:160px;right:28%;top:75%;opacity:.6}
.ma-banner-copy{position:relative;z-index:1;max-width:720px}
.ma-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#e1f6bc;border:1px solid #ffffff40;border-radius:100px;padding:6px 11px;background:#ffffff12;margin-bottom:12px}
.ma-banner h2{color:#fff!important;font-size:clamp(24px,3.2vw,40px)!important;line-height:1.12!important;letter-spacing:-.035em!important;margin:0 0 9px!important;font-weight:750}
.ma-banner p{color:#e3eff9;font-size:clamp(14px,1.4vw,17px);line-height:1.55;margin:0;max-width:640px}
.ma-art{flex:0 0 170px;width:170px;height:140px;position:relative;z-index:1;filter:drop-shadow(0 8px 14px #08243b30)}
.ma-art svg{width:100%;height:100%}
@media(max-width:640px){.ma-banner{min-height:0;padding:22px 18px;gap:8px}.ma-art{flex-basis:76px;width:76px;height:76px}.tab-btn{padding:9px 8px!important}body>header h1{font-size:1.05rem}body>header>div{gap:8px}#tab2 h2{font-size:1.05rem!important}}
@media(prefers-reduced-motion:reduce){.tab-btn{transition:none}}

</style>
</head>
<body class="bg-white text-gray-800">

<!-- ========================================================= -->
<!-- SAYLANI HACKATHON 2026 - CINEMATIC AI INTRO SPLASH SCREEN -->
<!-- ========================================================= -->
<div id="saylaniIntroSplash" class="fixed inset-0 z-[9999] flex flex-col items-center justify-center overflow-hidden bg-slate-950 text-white transition-all duration-1000 ease-in-out">
  <canvas id="aiParticlesCanvas" class="absolute inset-0 w-full h-full opacity-60"></canvas>
  <div class="absolute -top-24 -left-24 w-96 h-96 bg-[#0066B3] rounded-full mix-blend-screen filter blur-3xl opacity-30 animate-pulse"></div>
  <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-[#8DC63F] rounded-full mix-blend-screen filter blur-3xl opacity-30 animate-pulse" style="animation-delay: 1s;"></div>

  <div class="relative z-10 text-center px-6 max-w-3xl">
    <div class="relative w-28 h-28 mx-auto mb-6 flex items-center justify-center">
      <div class="absolute inset-0 rounded-full border-4 border-t-[#8DC63F] border-r-transparent border-b-[#0066B3] border-l-transparent animate-spin" style="animation-duration: 2.5s;"></div>
      <div class="absolute inset-2 rounded-full border-2 border-dashed border-[#8DC63F]/60 animate-spin" style="animation-direction: reverse; animation-duration: 5s;"></div>
      <div class="w-20 h-20 rounded-full bg-gradient-to-br from-[#0066B3] to-[#8DC63F] flex items-center justify-center shadow-[0_0_30px_rgba(141,198,63,0.6)] transform scale-0 animate-[popIn_0.7s_ease-out_forwards]">
        <span class="text-4xl font-extrabold tracking-tighter text-white">S</span>
      </div>
    </div>

    <div class="inline-block px-4 py-1 mb-3 rounded-full border border-[#8DC63F]/40 bg-[#8DC63F]/10 text-[#8DC63F] text-xs font-bold tracking-widest uppercase opacity-0 animate-[fadeSlideUp_0.6s_ease-out_0.3s_forwards]">
      ⚡ SMIT Innovation Challenge
    </div>

    <h1 class="text-4xl sm:text-6xl font-black tracking-tight mb-2 bg-clip-text text-transparent bg-gradient-to-r from-white via-[#8DC63F] to-[#38bdf8] opacity-0 animate-[fadeSlideUp_0.8s_ease-out_0.5s_forwards] drop-shadow-[0_0_25px_rgba(0,102,179,0.5)]">
      SAYLANI HACKATHON 2026
    </h1>

    <p class="text-lg sm:text-2xl font-bold text-white mt-2 opacity-0 animate-[fadeSlideUp_0.8s_ease-out_0.8s_forwards]">
      Saylani <span class="text-[#8DC63F]">Madad-AI</span>
    </p>
    <p class="text-xs sm:text-sm text-slate-200 mt-1 max-w-xl mx-auto opacity-0 animate-[fadeSlideUp_0.8s_ease-out_1s_forwards]">
      360° Autonomous Zakat Verification • Gemini Vision Audit • Hyper-Local Street Rescue Radar
    </p>

    <div class="mt-8 w-72 sm:w-96 mx-auto opacity-0 animate-[fadeSlideUp_0.6s_ease-out_1.1s_forwards]">
      <div class="flex justify-between text-[11px] font-mono text-[#8DC63F] mb-1">
        <span id="bootStatusText">Initializing Gemini AI Brain...</span>
        <span id="bootPercent">0%</span>
      </div>
      <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden p-0.5 border border-slate-700">
        <div id="bootProgressBar" class="h-full w-0 bg-gradient-to-r from-[#0066B3] via-[#8DC63F] to-emerald-400 rounded-full transition-all duration-150"></div>
      </div>
    </div>
  </div>

  <button onclick="closeSaylaniIntro()" class="absolute bottom-6 right-6 z-20 px-4 py-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-semibold text-gray-300 backdrop-blur-md transition">
    Skip Intro →
  </button>
</div>

<script>
(function() {
  const canvas = document.getElementById('aiParticlesCanvas');
  const ctx = canvas.getContext('2d');
  let particles = [];

  function resizeCanvas() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
  window.addEventListener('resize', resizeCanvas);
  resizeCanvas();

  for (let i = 0; i < 55; i++) {
    particles.push({
      x: Math.random() * canvas.width, y: Math.random() * canvas.height,
      vx: (Math.random() - 0.5) * 1.2, vy: (Math.random() - 0.5) * 1.2,
      r: Math.random() * 2.5 + 1, color: i % 2 === 0 ? '#8DC63F' : '#0066B3'
    });
  }

  let animFrame;
  function drawParticles() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    for (let i = 0; i < particles.length; i++) {
      let p = particles[i];
      p.x += p.vx; p.y += p.vy;
      if (p.x < 0 || p.x > canvas.width) p.vx *= -1;
      if (p.y < 0 || p.y > canvas.height) p.vy *= -1;
      ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fillStyle = p.color; ctx.fill();
      for (let j = i + 1; j < particles.length; j++) {
        let p2 = particles[j];
        let dist = Math.hypot(p.x - p2.x, p.y - p2.y);
        if (dist < 120) {
          ctx.beginPath(); ctx.strokeStyle = `rgba(141, 198, 63, ${1 - dist / 120})`;
          ctx.lineWidth = 0.6; ctx.moveTo(p.x, p.y); ctx.lineTo(p2.x, p2.y); ctx.stroke();
        }
      }
    }
    animFrame = requestAnimationFrame(drawParticles);
  }
  drawParticles();

  const bar = document.getElementById('bootProgressBar');
  const pct = document.getElementById('bootPercent');
  const statusTxt = document.getElementById('bootStatusText');
  const messages = [
    "Initializing Gemini Vision AI...",
    "Connecting NADRA & eCIB Gateway...",
    "Activating Street Rescue Radar...",
    "System Ready — Welcome Judges!"
  ];

  let progress = 0;
  const interval = setInterval(() => {
    progress += Math.floor(Math.random() * 5) + 3;
    if (progress >= 100) {
      progress = 100; clearInterval(interval);
      bar.style.width = '100%'; pct.textContent = '100%';
      statusTxt.textContent = messages[3];
      setTimeout(closeSaylaniIntro, 2500);
    } else {
      bar.style.width = progress + '%'; pct.textContent = progress + '%';
      if (progress < 35) statusTxt.textContent = messages[0];
      else if (progress < 70) statusTxt.textContent = messages[1];
      else statusTxt.textContent = messages[2];
    }
  }, 320);

  window.closeSaylaniIntro = function() {
    const splash = document.getElementById('saylaniIntroSplash');
    if (!splash) return;
    splash.classList.add('splash-exit');
    setTimeout(() => { cancelAnimationFrame(animFrame); splash.remove(); }, 1000);
  };
})();
</script>

<!-- ================= HEADER ================= -->
<header class="bg-gradient-to-r from-saylani-blue to-saylani-green text-white shadow-md">
  <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-2">
    <div class="flex items-center gap-2">
      <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-saylani-blue font-bold text-lg flex-shrink-0">S</div>
      <div>
        <h1 class="font-bold text-lg leading-tight">Saylani Madad-AI</h1>
        <p class="text-xs opacity-90 flex flex-wrap items-center gap-1">
          <span>360° Welfare Verification</span>
          <span class="hidden sm:inline">•</span>
          <span class="font-semibold bg-white/20 px-1.5 rounded">Khidmat Track</span>
        </p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <span class="hidden md:inline-flex items-center gap-1 bg-white/20 px-2 py-1 rounded-full text-[10px] font-bold">
        ⚡ Abdul Hameed Swati
      </span>
      <a href="admin_login.php" class="bg-white text-saylani-blue px-3 py-1.5 rounded-lg text-xs sm:text-sm font-semibold hover:bg-gray-100 whitespace-nowrap">
        Admin Login
      </a>
    </div>
  </div>
</header>

<!-- Emergency Helpline Bar -->
<div class="bg-gray-900 text-white text-xs py-1.5">
  <div class="max-w-6xl mx-auto px-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
    <span class="font-semibold text-saylani-green">🚨 Emergency Helplines:</span>
    <a href="tel:1122" class="hover:text-saylani-green">Rescue 1122</a>
    <a href="tel:115" class="hover:text-saylani-green">Edhi 115</a>
    <a href="tel:1020" class="hover:text-saylani-green">Chhipa 1020</a>
    <a href="tel:111729526" class="hover:text-saylani-green">Saylani 111-729-526</a>
  </div>
</div>

<!-- ================= TABS ================= -->
<div class="max-w-6xl mx-auto px-4 mt-4">
  <div class="flex border-b border-gray-200 overflow-x-auto no-scrollbar">
    <button onclick="switchTab(1)" id="tabBtn1"
      class="tab-btn tab-active flex-1 py-3 px-2 text-xs sm:text-sm font-semibold text-gray-600 border-b-2 border-transparent whitespace-nowrap">
      💰 <span class="hidden sm:inline">Mali Imdad & Medical</span><span class="sm:hidden">Mali Imdad</span>
    </button>
    <button onclick="switchTab(2)" id="tabBtn2"
      class="tab-btn flex-1 py-3 px-2 text-xs sm:text-sm font-semibold text-gray-600 border-b-2 border-transparent whitespace-nowrap">
      🚑 <span class="hidden sm:inline">Street Rescue Radar</span><span class="sm:hidden">Rescue</span>
    </button>
    <button onclick="switchTab(3)" id="tabBtn3"
      class="tab-btn flex-1 py-3 px-2 text-xs sm:text-sm font-semibold text-gray-600 border-b-2 border-transparent whitespace-nowrap">
      🍛 <span class="hidden sm:inline">Surplus Food Donor</span><span class="sm:hidden">Donor</span>
    </button>
  </div>
</div>

<!-- ================= TAB 1: WELFARE ================= -->
<section id="tab1" class="max-w-6xl mx-auto px-4 py-6">
  <div class="ma-banner "><div class="ma-banner-copy"><div class="ma-eyebrow">01 · Welfare verification</div><h2>Mali Imdad & Medical</h2><p>Medical, rashan aur rozgar ki madad ke liye application submit karein. AI document audit aur Mustahiq Score ka result dekhein.</p></div><div class="ma-art" aria-hidden="true"><svg viewBox="0 0 160 140" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="25" y="18" width="90" height="106" rx="14" fill="#ffffff" fill-opacity=".13" stroke="#fff" stroke-width="2"/><rect x="41" y="36" width="48" height="7" rx="3" fill="#fff"/><path d="M41 58h48M41 72h34M41 86h26" stroke="#d6e9fa" stroke-width="5" stroke-linecap="round"/><circle cx="112" cy="96" r="30" fill="#8dc63f" stroke="#e4ffb9" stroke-width="2"/><path d="m98 96 9 9 18-20" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></div>

  <div class="grid md:grid-cols-2 gap-6">
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5">
      <h2 class="text-lg font-bold text-saylani-blue mb-4">📝 Application Form</h2>
      <form id="welfareForm" enctype="multipart/form-data" class="space-y-3">
        <div>
          <label class="text-sm font-semibold">Full Name</label>
          <input name="full_name" required minlength="3"
            class="w-full mt-1 px-3 py-2 border rounded-lg focus:ring-2 focus:ring-saylani-blue outline-none"
            placeholder="Muhammad Bilal">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="text-sm font-semibold">CNIC</label>
            <input name="cnic" required pattern="\d{5}-\d{7}-\d"
              class="w-full mt-1 px-3 py-2 border rounded-lg focus:ring-2 focus:ring-saylani-blue outline-none"
              placeholder="42101-7654321-9">
            <p class="text-xs text-gray-500 mt-1">Demo: 42101-7654321-9 (Eligible)</p>
          </div>
          <div>
            <label class="text-sm font-semibold">Phone</label>
            <input name="phone" required pattern="03\d{9}"
              class="w-full mt-1 px-3 py-2 border rounded-lg focus:ring-2 focus:ring-saylani-blue outline-none"
              placeholder="03001234567">
          </div>
        </div>

        <div>
          <label class="text-sm font-semibold">Category</label>
          <select name="category" id="welfareCategory" required onchange="toggleWelfareOther()"
            class="w-full mt-1 px-3 py-2 border rounded-lg focus:ring-2 focus:ring-saylani-blue outline-none">
            <option value="">-- Select --</option>
            <option>Medical Operation</option>
            <option>Rozgar Business</option>
            <option>Monthly Rashan</option>
            <option value="Other">Other (Specify)</option>
          </select>
          <div id="welfareOtherWrap" class="hidden mt-2">
            <input type="text" name="category_other" id="welfareOtherInput"
              class="w-full px-3 py-2 border border-saylani-blue rounded-lg text-sm"
              placeholder="Please specify category (e.g., Education Fee, Ration, Emergency)">
          </div>
        </div>

        <div>
          <label class="text-sm font-semibold flex items-center justify-between">
            <span>Problem Detail (Urdu bol sakte hain)</span>
            <button type="button" id="welfareMicBtn" class="text-xs bg-saylani-green text-white px-2 py-1 rounded">🎤 Bolen</button>
          </label>
          <textarea name="problem_text" id="welfareProblem" required minlength="10" rows="3"
            class="w-full mt-1 px-3 py-2 border rounded-lg focus:ring-2 focus:ring-saylani-blue outline-none"
            placeholder="Operation ke liye 2 lakh chahiye..."></textarea>
        </div>

        <div>
          <label class="text-sm font-semibold">Hospital Parchi / Bijli Bill (Photo)</label>
          <div id="dropZone"
            class="mt-1 border-2 border-dashed border-saylani-blue rounded-lg p-4 text-center cursor-pointer hover:bg-blue-50">
            <p class="text-sm text-gray-600" id="dropText">📎 Click ya drag karke photo upload karein</p>
<input type="file" name="document" id="docInput" accept="image/*,application/pdf" class="hidden">
            <img id="docPreview" class="hidden mt-2 mx-auto max-h-32 rounded">
          </div>
        </div>

        <button type="submit" id="submitWelfareBtn"
          class="w-full bg-saylani-blue hover:bg-blue-800 text-white font-bold py-3 rounded-lg transition">
          🤖 Verify & Submit with AI
        </button>
      </form>
    </div>

    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5">
      <h2 class="text-lg font-bold text-saylani-blue mb-4">📊 Live AI Result</h2>

      <div id="resultEmpty" class="text-center text-gray-400 py-8">
        <p class="text-5xl mb-2">🤖</p>
        <p class="text-sm mb-4">Form submit karein — yahan Mustahiq Score aur AI audit nazar aayega</p>
        <div class="max-w-xs mx-auto text-left bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1.5">
          <p class="text-xs font-bold text-saylani-blue mb-1">🔍 Gemini Vision Kya Check Karega:</p>
          <p class="text-[11px] text-gray-600">📄 Document Type (Parchi / Bijli Bill)</p>
          <p class="text-[11px] text-gray-600">👁️ Readability & Missing Stamp/Cost</p>
          <p class="text-[11px] text-gray-600">💰 Bill Amount vs 15,000 limit</p>
          <p class="text-[11px] text-gray-600">🛡️ Tamper / Meme / Fake Check</p>
          <p class="text-[11px] text-gray-600">📝 Roman Urdu Summary</p>
        </div>
      </div>

      <div id="resultCard" class="hidden">
        <div class="flex flex-col items-center mb-4">
          <svg width="140" height="140" class="mb-2">
            <circle cx="70" cy="70" r="60" stroke="#e5e7eb" stroke-width="12" fill="none"/>
            <circle id="scoreRing" cx="70" cy="70" r="60" stroke="#8DC63F" stroke-width="12" fill="none"
              stroke-linecap="round" transform="rotate(-90 70 70)"
              stroke-dasharray="377" stroke-dashoffset="377" class="score-ring"/>
            <text id="scoreText" x="70" y="78" text-anchor="middle" font-size="32" font-weight="bold" fill="#0066B3">0</text>
          </svg>
          <p class="text-sm text-gray-500">Mustahiq Score (0-100)</p>
          <span id="statusBadge" class="mt-2 px-4 py-1 rounded-full text-sm font-bold"></span>
        </div>

        <div class="space-y-2 text-sm">
          <div class="flex justify-between p-2 bg-gray-50 rounded">
            <span class="font-semibold">NADRA Status</span>
            <span id="nadraStatus" class="font-bold"></span>
          </div>
          <div id="nadraFlagsBox" class="hidden p-2 bg-red-50 border border-red-200 rounded text-red-700 text-xs"></div>

          <div class="p-2 bg-gray-50 rounded">
            <p class="font-semibold mb-1">Gemini Vision Summary</p>
            <p id="geminiSummary" class="text-xs text-gray-700 leading-relaxed"></p>
          </div>

          <div class="p-3 bg-slate-50 border border-slate-200 rounded space-y-2">
            <p class="text-xs font-bold text-saylani-blue">🔎 AI Evidence</p>
            <div class="flex items-start justify-between gap-2 text-xs">
              <span class="text-gray-600">📄 Document Type</span>
              <span id="evDocType" class="font-semibold text-gray-800 text-right">—</span>
            </div>
            <div class="flex items-start justify-between gap-2 text-xs">
              <span class="text-gray-600">👁️ Readability</span>
              <span id="evReadability" class="font-semibold text-right">—</span>
            </div>
            <div class="flex items-start justify-between gap-2 text-xs">
              <span class="text-gray-600">⚠️ Missing Information</span>
              <span id="evMissing" class="font-semibold text-right">—</span>
            </div>
            <div class="flex items-start justify-between gap-2 text-xs border-t border-slate-200 pt-2">
              <span class="text-gray-600">⚖️ Verification Decision</span>
              <span id="evDecision" class="font-bold text-right">—</span>
            </div>
          </div>

          <div id="geminiFlagsBox" class="hidden p-2 bg-red-50 border border-red-200 rounded text-red-700 text-xs"></div>

          <div class="p-3 bg-blue-50 border border-blue-200 rounded">
            <p class="font-semibold text-saylani-blue mb-2 text-xs">🧮 Score Breakdown</p>
            <div class="space-y-1 text-xs">
              <div class="flex justify-between"><span class="text-gray-600">Base Score</span><span id="bdBase" class="font-bold text-gray-800">—</span></div>
              <div class="flex justify-between"><span class="text-gray-600">NADRA / eCIB Check</span><span id="bdNadra" class="font-bold text-gray-800">—</span></div>
              <div class="flex justify-between"><span class="text-gray-600">Gemini Vision Audit</span><span id="bdGemini" class="font-bold text-gray-800">—</span></div>
              <div class="border-t border-blue-300 pt-1 mt-1 flex justify-between">
                <span class="font-bold text-saylani-blue">Total Mustahiq Score</span>
                <span id="bdTotal" class="font-bold text-saylani-blue">—</span>
              </div>
              <div id="capNote" class="hidden text-[10px] text-orange-600 mt-1">
                ⚠️ Red flag cap: Score 40 tak limited (suspicious document)
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= TAB 2: STREET RESCUE ================= -->
<section id="tab2" class="hidden max-w-6xl mx-auto px-4 py-6">
  <div class="ma-banner ma-rescue"><div class="ma-banner-copy"><div class="ma-eyebrow">02 · Community rescue</div><h2>Street Rescue Radar</h2><p>Street par madad ki zaroorat report karein. Live camera aur GPS se location share karein aur public rescue map dekhein.</p></div><div class="ma-art" aria-hidden="true"><svg viewBox="0 0 160 140" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m12 91 42-15 45 15 46-16v43l-46 15-45-15-42 15z" fill="#ffffff" fill-opacity=".15" stroke="#c9efff" stroke-width="2"/><path d="M54 76v42m45-27v42" stroke="#c9efff" stroke-width="2"/><path d="M80 9c-22 0-38 16-38 36 0 27 38 53 38 53s38-26 38-53c0-20-16-36-38-36z" fill="#8dc63f" stroke="#e4ffb9" stroke-width="2"/><circle cx="80" cy="44" r="14" fill="#fff"/></svg></div></div>

  <div class="grid md:grid-cols-2 gap-6">
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5">
      <h2 class="text-lg font-bold text-saylani-blue mb-4">🚑 Report Street Needy</h2>
      <form id="rescueForm" enctype="multipart/form-data" class="space-y-3">
        <div>
          <label class="text-sm font-semibold">Aap ka Naam (optional)</label>
          <input name="reporter_name" class="w-full mt-1 px-3 py-2 border rounded-lg" placeholder="Anonymous">
        </div>

        <div>
          <label class="text-sm font-semibold">Need Type</label>
          <select name="need_type" id="rescueNeedType" required onchange="toggleRescueOther()"
            class="w-full mt-1 px-3 py-2 border rounded-lg">
            <option value="Food">🍛 Food</option>
            <option value="Blanket">🧣 Blanket</option>
            <option value="Medical">💊 Medical</option>
            <option value="Other">❓ Other (Specify)</option>
          </select>
          <div id="rescueOtherWrap" class="hidden mt-2">
            <input type="text" name="need_type_other" id="rescueOtherInput"
              class="w-full px-3 py-2 border border-saylani-blue rounded-lg text-sm"
              placeholder="Please specify need (e.g., Clothes, Water, Shelter)">
          </div>
        </div>

        <div>
          <label class="text-sm font-semibold flex items-center justify-between">
            <span>Description (Urdu voice supported)</span>
            <button type="button" id="rescueMicBtn" class="text-xs bg-saylani-green text-white px-2 py-1 rounded">🎤 Bolen</button>
          </label>
          <textarea name="description" id="rescueDesc" required rows="2"
            class="w-full mt-1 px-3 py-2 border rounded-lg"
            placeholder="SITE pul ke neeche 3 log bhooke hain..."></textarea>
        </div>

        <div>
          <label class="text-sm font-semibold text-red-600">📷 Live Camera Photo (Gallery DISABLED)</label>
          <div id="cameraBox" class="mt-1 border-2 border-dashed border-red-400 rounded-lg p-3 text-center">
            <video id="cameraPreview" autoplay playsinline class="hidden w-full rounded mb-2 max-h-56"></video>
            <canvas id="cameraCanvas" class="hidden"></canvas>
            <img id="capturedImg" class="hidden mx-auto max-h-40 rounded mb-2">
            <button type="button" onclick="openCamera()" id="openCamBtn"
              class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-semibold">
              📸 Open Live Camera
            </button>
            <button type="button" onclick="capturePhoto()" id="captureBtn"
              class="hidden bg-saylani-blue hover:bg-blue-800 text-white px-4 py-2 rounded-lg font-semibold">
              ✅ Capture Photo
            </button>
            <input type="hidden" name="photo_data" id="photoData">
          </div>
        </div>

        <div>
          <label class="text-sm font-semibold">GPS Location</label>
          <button type="button" onclick="getLocation()" id="gpsBtn"
            class="w-full mt-1 bg-saylani-blue hover:bg-blue-800 text-white px-3 py-2 rounded-lg text-sm font-semibold">
            📍 Auto-Detect Location & Auto-Fill Address
          </button>
          <p id="gpsBadge" class="mt-1 text-xs text-gray-600">Not detected</p>
          <input type="hidden" name="latitude" id="latInput">
          <input type="hidden" name="longitude" id="lngInput">
          <div class="mt-2">
            <label class="text-sm font-semibold flex items-center justify-between">
              <span>📍 Full Address</span>
              <span class="text-xs text-gray-500 font-normal">(auto-filled, editable)</span>
            </label>
            <textarea name="address" id="addressInput" rows="2"
              class="w-full mt-1 px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-saylani-blue outline-none"
              placeholder="GPS click karein — address khud fill ho jayega. Galat ho to yahan theek karein."></textarea>
            <p class="text-xs text-gray-500 mt-1">✅ Agar address galat lage to yahan manually edit kar lein</p>
          </div>
        </div>

        <button type="submit" id="submitRescueBtn"
          class="w-full bg-saylani-blue hover:bg-blue-800 text-white font-bold py-3 rounded-lg">
          🚀 Send Rescue Alert
        </button>
      </form>
      <div id="rescueResult" class="hidden mt-3 p-3 rounded-lg text-sm"></div>
    </div>

    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5">
      <div class="flex items-center justify-between mb-2">
        <h2 class="text-lg font-bold text-saylani-blue">🗺️ Live Public Map</h2>
        <div class="flex items-center gap-1">
          <button type="button" onclick="focusPrevLocation()" title="Previous Location"
            class="px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 border rounded-lg font-semibold">⏮️ Prev</button>
          <button type="button" onclick="focusNextLocation()" id="nextLocBtn" title="Find Next Location"
            class="px-2 py-1 text-xs bg-saylani-blue hover:bg-blue-800 text-white rounded-lg font-semibold">📍 Find Location</button>
        </div>
      </div>
      <p class="text-xs text-gray-500 mb-3">
        🔴 Needy Pin (photo hidden) &nbsp; 🟢 Surplus Food Donor &nbsp;
        <span id="locFocusBadge" class="hidden ml-1 px-1.5 py-0.5 bg-saylani-blue text-white rounded text-[10px]">—</span>
      </p>
      <div id="publicMap"></div>
      <div id="mapStats" class="mt-3 grid grid-cols-3 gap-2 text-xs">
        <div class="bg-red-50 border border-red-200 rounded p-2 text-center">
          <p class="text-[10px] text-gray-500">🔴 Active Need</p>
          <p class="font-bold text-red-700 text-lg" id="mapPinCount">—</p>
        </div>
        <div class="bg-green-50 border border-green-200 rounded p-2 text-center">
          <p class="text-[10px] text-gray-500">🟢 Donors</p>
          <p class="font-bold text-green-700 text-lg" id="mapDonorCount">—</p>
        </div>
        <div class="bg-blue-50 border border-blue-200 rounded p-2 text-center">
          <p class="text-[10px] text-gray-500">📍 3km Matches</p>
          <p class="font-bold text-blue-700 text-lg" id="mapMatchCount">—</p>
        </div>
      </div>
      <p class="text-xs text-gray-400 mt-2">Privacy: Photos sirf Admin ko dikhti hain. Use "Find Location" to cycle through pins.</p>
    </div>
  </div>
</section>

<!-- ================= TAB 3: DONOR ================= -->
<section id="tab3" class="hidden max-w-6xl mx-auto px-4 py-6">
  <div class="ma-banner ma-donor"><div class="ma-banner-copy"><div class="ma-eyebrow">03 · Donation coordination</div><h2>Surplus Food & Kambal Donor</h2><p>Extra food, kambal ya rashan donate karne ke liye quantity aur location register karein, taake volunteers ko alert bheja ja sake.</p></div><div class="ma-art" aria-hidden="true"><svg viewBox="0 0 160 140" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M18 67h124c-4 34-25 54-62 54S22 101 18 67z" fill="#ffffff" fill-opacity=".2" stroke="#e5ffda" stroke-width="3"/><path d="M14 65h132M47 47c-10-12 11-18 1-31m31 31c-10-12 11-18 1-31m31 31c-10-12 11-18 1-31" stroke="#e5ffda" stroke-width="5" stroke-linecap="round"/><path d="M80 104c-8-7-21-15-21-23 0-12 16-14 21-4 5-10 21-8 21 4 0 8-13 16-21 23z" fill="#a7dc57"/></svg></div></div>

  <div class="max-w-xl mx-auto bg-white border border-gray-200 rounded-2xl shadow-sm p-5">
    <h2 class="text-lg font-bold text-saylani-blue mb-4">🍛 Surplus Food / Kambal Donor</h2>
    <form id="donorForm" class="space-y-3">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="text-sm font-semibold">Donor Name</label>
          <input name="donor_name" required class="w-full mt-1 px-3 py-2 border rounded-lg" placeholder="Biryani House">
        </div>
        <div>
          <label class="text-sm font-semibold">Type</label>
          <select name="donor_type" id="donorType" onchange="toggleDonorTypeOther()" class="w-full mt-1 px-3 py-2 border rounded-lg">
            <option>Restaurant</option>
            <option>Shadi Hall</option>
            <option>Individual</option>
            <option value="Other">Other (Specify)</option>
          </select>
          <div id="donorTypeOtherWrap" class="hidden mt-2">
            <input type="text" name="donor_type_other" id="donorTypeOtherInput"
              class="w-full px-3 py-2 border border-saylani-blue rounded-lg text-sm"
              placeholder="Specify donor type (e.g., Bakery, Hotel)">
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="text-sm font-semibold">Item Type</label>
          <select name="item_type" id="donorItemType" onchange="toggleDonorItemOther()" class="w-full mt-1 px-3 py-2 border rounded-lg">
            <option>Biryani</option>
            <option>Roti</option>
            <option>Kambal</option>
            <option>Rashan</option>
            <option value="Other">Other (Specify)</option>
          </select>
          <div id="donorItemOtherWrap" class="hidden mt-2">
            <input type="text" name="item_type_other" id="donorItemOtherInput"
              class="w-full px-3 py-2 border border-saylani-blue rounded-lg text-sm"
              placeholder="Specify item (e.g., Fruits, Water Bottles)">
          </div>
        </div>
        <div>
          <label class="text-sm font-semibold">Quantity</label>
          <input name="quantity" required class="w-full mt-1 px-3 py-2 border rounded-lg" placeholder="30 plates">
        </div>
      </div>

      <div>
        <label class="text-sm font-semibold">Contact Phone</label>
        <input name="contact_phone" class="w-full mt-1 px-3 py-2 border rounded-lg" placeholder="03001234567">
      </div>

      <button type="button" onclick="getDonorLocation()"
        class="w-full bg-saylani-blue hover:bg-blue-800 text-white px-3 py-2 rounded-lg text-sm font-semibold">
        📍 Pin My Location & Auto-Fill Address
      </button>
      <p id="donorGpsBadge" class="text-xs text-gray-600">Not pinned</p>
      <input type="hidden" name="latitude" id="donorLat">
      <input type="hidden" name="longitude" id="donorLng">
      <div>
        <label class="text-sm font-semibold flex items-center justify-between">
          <span>📍 Full Address</span>
          <span class="text-xs text-gray-500 font-normal">(auto-filled, editable)</span>
        </label>
        <textarea name="address" id="donorAddress" rows="2"
          class="w-full mt-1 px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-saylani-blue outline-none"
          placeholder="Location pin karein — address khud fill ho jayega."></textarea>
      </div>

      <button type="submit" id="submitDonorBtn"
        class="w-full bg-saylani-green hover:bg-green-700 text-white font-bold py-3 rounded-lg">
        🔔 Alert Nearest Volunteers
      </button>
    </form>
    <div id="donorResult" class="hidden mt-3 p-3 rounded-lg text-sm"></div>
  </div>
</section>

<footer class="mt-10 py-4 text-center text-xs text-gray-500 border-t">
  Saylani Madad-AI © 2026 — Hackathon MVP
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// ============================================
// ESCAPE HTML
// ============================================
function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, m => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[m]));
}

// ============================================
// "OTHER" TOGGLES (Tab 1 / 2 / 3)
// ============================================
function toggleWelfareOther() {
  const sel = document.getElementById('welfareCategory');
  const wrap = document.getElementById('welfareOtherWrap');
  const inp = document.getElementById('welfareOtherInput');
  const show = sel.value === 'Other';
  wrap.classList.toggle('hidden', !show);
  inp.required = show;
  if (show) inp.focus();
}
function toggleRescueOther() {
  const sel = document.getElementById('rescueNeedType');
  const wrap = document.getElementById('rescueOtherWrap');
  const inp = document.getElementById('rescueOtherInput');
  const show = sel.value === 'Other';
  wrap.classList.toggle('hidden', !show);
  inp.required = show;
  if (show) inp.focus();
}
function toggleDonorTypeOther() {
  const sel = document.getElementById('donorType');
  const wrap = document.getElementById('donorTypeOtherWrap');
  const inp = document.getElementById('donorTypeOtherInput');
  const show = sel.value === 'Other';
  wrap.classList.toggle('hidden', !show);
  inp.required = show;
  if (show) inp.focus();
}
function toggleDonorItemOther() {
  const sel = document.getElementById('donorItemType');
  const wrap = document.getElementById('donorItemOtherWrap');
  const inp = document.getElementById('donorItemOtherInput');
  const show = sel.value === 'Other';
  wrap.classList.toggle('hidden', !show);
  inp.required = show;
  if (show) inp.focus();
}

// ============================================
// TAB SWITCH
// ============================================
function switchTab(n) {
  for (let i = 1; i <= 3; i++) {
    document.getElementById('tab' + i).classList.toggle('hidden', i !== n);
    const btn = document.getElementById('tabBtn' + i);
    btn.classList.toggle('tab-active', i === n);
    btn.classList.toggle('text-gray-600', i !== n);
  }
  if (n === 2 && !window._publicMapInit) initPublicMap();
}

// ============================================
// VOICE INPUT
// ============================================
function setupVoice(btnId, targetId) {
  const btn = document.getElementById(btnId);
  const target = document.getElementById(targetId);
  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SR) { btn.onclick = () => alert('Voice not supported in this browser'); return; }
  let rec = null, listening = false;
  btn.onclick = () => {
    if (listening && rec) { rec.stop(); return; }
    rec = new SR();
    rec.lang = 'ur-PK';
    rec.interimResults = false;
    rec.onstart = () => { listening = true; btn.textContent = '⏹️ Stop'; btn.classList.add('recording'); };
    rec.onresult = e => {
      const text = e.results[0][0].transcript;
      target.value = (target.value ? target.value + ' ' : '') + text;
    };
    rec.onend = () => { listening = false; btn.textContent = '🎤 Bolen'; btn.classList.remove('recording'); };
    rec.onerror = () => { listening = false; btn.textContent = '🎤 Bolen'; btn.classList.remove('recording'); };
    rec.start();
  };
}
window.addEventListener('DOMContentLoaded', () => {
  setupVoice('welfareMicBtn', 'welfareProblem');
  setupVoice('rescueMicBtn',  'rescueDesc');
});

// ============================================
// DRAG & DROP
// ============================================
const dropZone = document.getElementById('dropZone');
const docInput = document.getElementById('docInput');
const docPreview = document.getElementById('docPreview');
const dropText = document.getElementById('dropText');

dropZone.onclick = () => docInput.click();
dropZone.ondragover = e => { e.preventDefault(); dropZone.classList.add('bg-blue-50'); };
dropZone.ondragleave = () => dropZone.classList.remove('bg-blue-50');
dropZone.ondrop = e => {
  e.preventDefault(); dropZone.classList.remove('bg-blue-50');
  if (e.dataTransfer.files.length) { docInput.files = e.dataTransfer.files; showPreview(e.dataTransfer.files[0]); }
};
docInput.onchange = () => docInput.files[0] && showPreview(docInput.files[0]);

function showPreview(file) {
  if (!file.type.startsWith('image/')) {
    dropText.textContent = '📎 ' + file.name;
    docPreview.classList.add('hidden');
    return;
  }
  const reader = new FileReader();
  reader.onload = e => {
    docPreview.src = e.target.result;
    docPreview.classList.remove('hidden');
    dropText.textContent = '✅ ' + file.name;
  };
  reader.readAsDataURL(file);
}

// ============================================
// SUBMIT WELFARE
// ============================================
document.getElementById('welfareForm').onsubmit = async e => {
  e.preventDefault();

  // 🔒 Document compulsory check (hidden input par required kaam nahi karta)
  if (!docInput.files.length) {
    alert('⚠️ Hospital Parchi / Bijli Bill ki photo upload karna zaroori hai!');
    dropZone.classList.add('border-red-500', 'bg-red-50');
    setTimeout(() => dropZone.classList.remove('border-red-500', 'bg-red-50'), 2000);
    return;
  }

  const btn = document.getElementById('submitWelfareBtn');
  btn.disabled = true;
  btn.textContent = '⏳ AI Audit chal raha hai...';

  // Category: if Other → combine
  const catSel = document.getElementById('welfareCategory');
  const catOther = (document.getElementById('welfareOtherInput').value || '').trim();
  const effectiveCategory = catSel.value === 'Other'
    ? ('Other: ' + (catOther || 'Unspecified'))
    : catSel.value;

  const fd = new FormData(e.target);
  fd.set('category', effectiveCategory);

  try {
    const res = await fetch('api/submit_welfare.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.success) {
      alert('Error: ' + (data.errors ? data.errors.join('\n') : data.error));
      return;
    }
    renderWelfareResult(data.application);
  } catch (err) {
    alert('Network error: ' + err.message);
  } finally {
    btn.disabled = false;
    btn.textContent = '🤖 Verify & Submit with AI';
  }
};

function renderWelfareResult(app) {
  document.getElementById('resultEmpty').classList.add('hidden');
  document.getElementById('resultCard').classList.remove('hidden');

  const ring = document.getElementById('scoreRing');
  const scoreText = document.getElementById('scoreText');
  const circumference = 377;
  const offset = circumference - (app.mustahiq_score / 100) * circumference;
  const color = app.mustahiq_score >= 75 ? '#8DC63F'
              : app.mustahiq_score >= 40 ? '#f59e0b' : '#ef4444';
  ring.style.stroke = color;
  setTimeout(() => { ring.style.strokeDashoffset = offset; }, 100);
  let current = 0;
  const anim = setInterval(() => {
    current += 2;
    if (current >= app.mustahiq_score) { current = app.mustahiq_score; clearInterval(anim); }
    scoreText.textContent = current;
  }, 20);

  const badge = document.getElementById('statusBadge');
  const badgeColorMap = {
    'Auto-Approved':       'bg-green-100 text-green-800',
    'Needs Manual Review': 'bg-orange-100 text-orange-800',
    'Pending':             'bg-yellow-100 text-yellow-800',
    'Rejected':            'bg-red-100 text-red-800',
    'Field Visit':         'bg-blue-100 text-blue-800',
    'Disbursed':           'bg-emerald-100 text-emerald-800',
  };
  const displayMap = {
    'Auto-Approved':       'Recommended for Field Visit',
    'Needs Manual Review': 'Needs Manual Review',
    'Pending':             'Pending',
    'Rejected':            'Rejected',
  };
  badge.className = 'mt-2 px-4 py-1 rounded-full text-sm font-bold ' + (badgeColorMap[app.status] || 'bg-gray-100');
  badge.textContent = app.status_display || displayMap[app.status] || app.status;

  const nadraEl = document.getElementById('nadraStatus');
  const nadraDisplay = app.nadra.status === 'Eligible'
    ? 'Eligible (Simulated Demo API)'
    : app.nadra.status === 'Ineligible'
      ? 'Ineligible (Simulated Demo API)'
      : 'Not Found (Simulated Demo API)';
  nadraEl.textContent = nadraDisplay;
  nadraEl.className = 'font-bold text-xs ' + (app.nadra.status === 'Eligible' ? 'text-green-600' : 'text-red-600');

  const nf = document.getElementById('nadraFlagsBox');
  if (app.nadra.flags && app.nadra.flags.length) {
    nf.classList.remove('hidden');
    nf.innerHTML = '🚩 ' + app.nadra.flags.join('<br>🚩 ');
  } else nf.classList.add('hidden');

  document.getElementById('geminiSummary').textContent = app.gemini.summary || '—';

  const ev = app.gemini.evidence || {};
  document.getElementById('evDocType').textContent = ev.document_type || 'Unknown';
  if (ev.medical_need && ev.medical_need !== 'N/A' && ev.medical_need !== 'None') {
    document.getElementById('evDocType').textContent =
      (ev.document_type || 'Unknown') + ' — ' + ev.medical_need;
  }

  const readEl = document.getElementById('evReadability');
  const readability = ev.readability || 'Unknown';
  readEl.textContent = readability;
  readEl.className = 'font-semibold text-right ' +
    (readability === 'Clear' ? 'text-green-700'
      : readability === 'Partially Blurred' ? 'text-orange-700'
      : 'text-red-700');

  const missEl = document.getElementById('evMissing');
  const missing = (ev.missing_info || 'None').trim();
  missEl.textContent = missing;
  const hasMissing = missing && missing.toLowerCase() !== 'none' && missing.toLowerCase() !== 'n/a';
  missEl.className = 'font-semibold text-right ' + (hasMissing ? 'text-orange-700' : 'text-green-700');

  const decEl = document.getElementById('evDecision');
  const decision = app.status_display || displayMap[app.status] || app.status;
  decEl.textContent = decision;
  decEl.className = 'font-bold text-right ' +
    (app.status === 'Auto-Approved' ? 'text-green-700'
      : app.status === 'Rejected' ? 'text-red-700'
      : 'text-orange-700');

  const gf = document.getElementById('geminiFlagsBox');
  if (app.gemini.flags && app.gemini.flags.length) {
    gf.classList.remove('hidden');
    gf.innerHTML = '🚩 ' + app.gemini.flags.join('<br>🚩 ');
  } else gf.classList.add('hidden');

  if (app.breakdown) {
    document.getElementById('bdBase').textContent   = app.breakdown.base   ?? '—';
    document.getElementById('bdNadra').textContent  = app.breakdown.nadra  ?? '—';
    document.getElementById('bdGemini').textContent = app.breakdown.gemini ?? '—';
    document.getElementById('bdTotal').textContent  = app.mustahiq_score + ' / 100';
  }

  const capNote = document.getElementById('capNote');
  if (capNote && app.breakdown) {
    const rawSum = (app.breakdown.base || 0) + (app.breakdown.nadra || 0) + (app.breakdown.gemini || 0);
    if (rawSum > app.mustahiq_score) {
      capNote.classList.remove('hidden');
      capNote.textContent = `⚠️ Red flag cap: Raw ${rawSum} → capped to ${app.mustahiq_score} (suspicious document)`;
    } else {
      capNote.classList.add('hidden');
    }
  }
}

// ============================================
// CAMERA
// ============================================
let mediaStream = null;
async function openCamera() {
  try {
    mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
    const video = document.getElementById('cameraPreview');
    video.srcObject = mediaStream;
    video.classList.remove('hidden');
    document.getElementById('openCamBtn').classList.add('hidden');
    document.getElementById('captureBtn').classList.remove('hidden');
  } catch (err) {
    if (err.name === 'NotAllowedError') alert('Camera permission denied. Browser settings se allow karein.');
    else if (err.name === 'NotFoundError') alert('Koi camera device nahi mila.');
    else alert('Camera error: ' + err.message);
  }
}
function capturePhoto() {
  const video = document.getElementById('cameraPreview');
  if (!video.videoWidth || !video.videoHeight) {
    alert('Camera abhi ready nahi hai (0x0 frame). 1 second wait karein ya retake karein.');
    return;
  }
  const canvas = document.getElementById('cameraCanvas');
  canvas.width = video.videoWidth; canvas.height = video.videoHeight;
  canvas.getContext('2d').drawImage(video, 0, 0);
  const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
  document.getElementById('photoData').value = dataUrl;
  const img = document.getElementById('capturedImg');
  img.src = dataUrl; img.classList.remove('hidden');
  video.classList.add('hidden');
  document.getElementById('captureBtn').classList.add('hidden');
  if (mediaStream) mediaStream.getTracks().forEach(t => t.stop());
  document.getElementById('openCamBtn').textContent = '🔄 Retake Photo';
  document.getElementById('openCamBtn').classList.remove('hidden');
}

// ============================================
// GEOCODE
// ============================================
async function reverseGeocode(lat, lng) {
  try {
    const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`;
    const res = await fetch(url, { headers: { 'Accept-Language': 'en' } });
    const data = await res.json();
    return data.display_name || '';
  } catch (e) { return ''; }
}

function getLocation() {
  if (!navigator.geolocation) return alert('GPS not supported');
  const badge = document.getElementById('gpsBadge');
  const addrBox = document.getElementById('addressInput');
  badge.textContent = '⏳ GPS detect ho raha hai...';
  navigator.geolocation.getCurrentPosition(async pos => {
    const lat = pos.coords.latitude.toFixed(7);
    const lng = pos.coords.longitude.toFixed(7);
    document.getElementById('latInput').value = lat;
    document.getElementById('lngInput').value = lng;
    badge.textContent = `✅ GPS Locked: ${lat}, ${lng} — 📍 address fetch ho raha hai...`;
    addrBox.value = 'Fetching address...'; addrBox.disabled = true;
    const address = await reverseGeocode(lat, lng);
    addrBox.disabled = false;
    if (address) {
      addrBox.value = address;
      badge.textContent = `✅ GPS Locked — address auto-filled (galat ho to edit karein)`;
    } else {
      addrBox.value = '';
      addrBox.placeholder = 'Address fetch nahi hua — yahan manually likhein';
      badge.textContent = `✅ GPS Locked — address manually likhein`;
    }
    addrBox.focus();
  }, err => { badge.textContent = '❌ ' + err.message; },
  { enableHighAccuracy: true, timeout: 10000 });
}

document.getElementById('rescueForm').onsubmit = async e => {
  e.preventDefault();
  if (!document.getElementById('photoData').value) return alert('Live camera se photo lena zaroori hai!');
  if (!document.getElementById('latInput').value) return alert('GPS location detect karein!');
  const btn = document.getElementById('submitRescueBtn');
  btn.disabled = true; btn.textContent = '⏳ Sending...';

  // Need Type: if Other → combine
  const needSel = document.getElementById('rescueNeedType');
  const needOther = (document.getElementById('rescueOtherInput').value || '').trim();
  const effectiveNeed = needSel.value === 'Other'
    ? ('Other: ' + (needOther || 'Unspecified'))
    : needSel.value;

  const fd = new FormData(e.target);
  fd.delete('photo_data');
  fd.set('need_type', effectiveNeed);
  const blob = dataURLtoBlob(document.getElementById('photoData').value);
  fd.set('photo', blob, 'live_capture.jpg');

  try {
    const res = await fetch('api/submit_rescue.php', { method: 'POST', body: fd });
    const data = await res.json();
    const box = document.getElementById('rescueResult');
    box.classList.remove('hidden');
    if (data.success) {
      box.className = 'mt-3 p-3 rounded-lg text-sm bg-green-50 text-green-800 border border-green-200';
      const aiBadge = data.pin.ai_verified
        ? `<span class="inline-block px-2 py-0.5 rounded bg-green-200 text-green-900 text-xs font-bold">🤖 Gemini Verified</span>`
        : `<span class="inline-block px-2 py-0.5 rounded bg-yellow-200 text-yellow-900 text-xs font-bold">⚠️ Manual Admin Review</span>`;

      box.innerHTML = data.duplicate
        ? `⚠️ ${escapeHtml(data.message)} (Priority #${data.pin.priority})`
        : `✅ Rescue alert sent! Pin ID #${data.pin.id}<br>${aiBadge}<p class="text-xs mt-1">${escapeHtml(data.pin.ai_note || '')}</p>`;
      refreshPublicMap();
    } else {
      box.className = 'mt-3 p-3 rounded-lg text-sm bg-red-50 text-red-800 border border-red-200';
      box.innerHTML = '❌ ' + escapeHtml(data.error || 'Failed') + (data.ai?.note ? `<p class="text-xs mt-1">🤖 ${escapeHtml(data.ai.note)}</p>` : '');
    }
  } catch (err) { alert('Network error: ' + err.message); }
  finally { btn.disabled = false; btn.textContent = '🚀 Send Rescue Alert'; }
};

function dataURLtoBlob(dataUrl) {
  const [meta, b64] = dataUrl.split(',');
  const mime = meta.match(/:(.*?);/)[1];
  const bin = atob(b64);
  const arr = new Uint8Array(bin.length);
  for (let i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
  return new Blob([arr], { type: mime });
}

// ============================================
// DONOR
// ============================================
function getDonorLocation() {
  if (!navigator.geolocation) return alert('GPS not supported');
  const badge = document.getElementById('donorGpsBadge');
  const addrBox = document.getElementById('donorAddress');
  badge.textContent = '⏳ GPS detect ho raha hai...';
  navigator.geolocation.getCurrentPosition(async pos => {
    const lat = pos.coords.latitude.toFixed(7);
    const lng = pos.coords.longitude.toFixed(7);
    document.getElementById('donorLat').value = lat;
    document.getElementById('donorLng').value = lng;
    badge.textContent = `✅ GPS Locked: ${lat}, ${lng} — 📍 address fetch...`;
    addrBox.value = 'Fetching address...'; addrBox.disabled = true;
    const address = await reverseGeocode(lat, lng);
    addrBox.disabled = false;
    if (address) { addrBox.value = address; badge.textContent = `✅ GPS Locked — address auto-filled`; }
    else { addrBox.value = ''; addrBox.placeholder = 'Address fetch nahi hua — manually likhein'; badge.textContent = `✅ GPS Locked — address manually likhein`; }
    addrBox.focus();
  }, err => { badge.textContent = '❌ ' + err.message; }, { enableHighAccuracy: true, timeout: 10000 });
}

document.getElementById('donorForm').onsubmit = async e => {
  e.preventDefault();
  if (!document.getElementById('donorLat').value) return alert('Location pin karein!');
  const btn = document.getElementById('submitDonorBtn');
  btn.disabled = true; btn.textContent = '⏳ Sending...';

  // Donor type & item type "Other" handling
  const dTypeSel = document.getElementById('donorType');
  const dTypeOther = (document.getElementById('donorTypeOtherInput').value || '').trim();
  const effDonorType = dTypeSel.value === 'Other'
    ? ('Other: ' + (dTypeOther || 'Unspecified'))
    : dTypeSel.value;

  const iTypeSel = document.getElementById('donorItemType');
  const iTypeOther = (document.getElementById('donorItemOtherInput').value || '').trim();
  // Better display: agar Other select hai to seedha user ka text dikhe
  const effItemType = iTypeSel.value === 'Other'
    ? (iTypeOther || 'Other')
    : iTypeSel.value;

  const fd = new FormData(e.target);
  fd.set('donor_type', effDonorType);
  fd.set('item_type', effItemType);

  try {
    const res = await fetch('api/add_donor_food.php', { method: 'POST', body: fd });
    const data = await res.json();
    const box = document.getElementById('donorResult');
    box.classList.remove('hidden');
    if (data.success) {
      box.className = 'mt-3 p-3 rounded-lg text-sm bg-green-50 text-green-800 border border-green-200';
      box.textContent = `✅ Alert sent! Donor ID #${data.donor.id}`;
      e.target.reset();
      // hide other boxes
      ['donorTypeOtherWrap','donorItemOtherWrap'].forEach(id => document.getElementById(id).classList.add('hidden'));
      document.getElementById('donorGpsBadge').textContent = 'Not pinned';
      refreshPublicMap();
    } else {
      box.className = 'mt-3 p-3 rounded-lg text-sm bg-red-50 text-red-800 border border-red-200';
      box.textContent = '❌ ' + (data.error || 'Failed');
    }
  } catch (err) { alert('Network error: ' + err.message); }
  finally { btn.disabled = false; btn.textContent = '🔔 Alert Nearest Volunteers'; }
};

// ============================================
// PUBLIC MAP + LOCATION FINDER
// ============================================
let publicMap = null;
const markersLayer = [];
const matchLinesLayer = [];   // 🆕 blue dashed lines
let mapCenteredOnce = false;
let mapFocusList = [];
let mapFocusIndex = -1;

function initPublicMap() {
  window._publicMapInit = true;
  publicMap = L.map('publicMap').setView([20, 0], 2);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap', maxZoom: 19
  }).addTo(publicMap);
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(pos => {
      if (publicMap && !mapCenteredOnce) publicMap.setView([pos.coords.latitude, pos.coords.longitude], 13);
    }, () => {}, { timeout: 5000 });
  }
  refreshPublicMap();
}

async function refreshPublicMap() {
  if (!publicMap) return;
  markersLayer.forEach(m => publicMap.removeLayer(m));
  markersLayer.length = 0;
  matchLinesLayer.forEach(l => publicMap.removeLayer(l));   // 🆕
  matchLinesLayer.length = 0;                                // 🆕
  mapFocusList = [];
  mapFocusIndex = -1;

  try {
    const res = await fetch('api/get_public_data.php');
    const data = await res.json();
    const pinsArr   = Array.isArray(data.pins)   ? data.pins   : [];
    const donorsArr = Array.isArray(data.donors) ? data.donors : [];
    const allPoints = [];

    pinsArr.forEach(p => {
      const lat = +p.latitude, lng = +p.longitude;
      allPoints.push([lat, lng]);
      const m = L.circleMarker([lat, lng], { radius: 9, color: '#ef4444', fillColor: '#ef4444', fillOpacity: 0.8 })
        .addTo(publicMap)
        .bindPopup(`<b>🚨 ${escapeHtml(p.need_type)}</b><br>${escapeHtml(p.description || '')}<br>📍 ${escapeHtml(p.address || (lat+', '+lng))}<br><small>${escapeHtml(p.status)}</small>`);
      markersLayer.push(m);
      p._marker = m;   // 🆕 reference for match line
      mapFocusList.push({
        lat, lng,
        title: `🚨 ${p.need_type}`,
        subtitle: `${p.description || ''} — ${p.address || (lat+', '+lng)}`,
        type: 'Need', marker: m
      });
    });

    donorsArr.forEach(d => {
      const lat = +d.latitude, lng = +d.longitude;
      allPoints.push([lat, lng]);
      const m = L.circleMarker([lat, lng], { radius: 9, color: '#8DC63F', fillColor: '#8DC63F', fillOpacity: 0.8 })
        .addTo(publicMap)
        .bindPopup(`<b>🍛 ${escapeHtml(d.donor_name)}</b><br>${escapeHtml(d.item_type)} — ${escapeHtml(d.quantity)}<br>📍 ${escapeHtml(d.address || (lat+', '+lng))}`);
      markersLayer.push(m);
      mapFocusList.push({
        lat, lng,
        title: `🍛 ${d.donor_name}`,
        subtitle: `${d.item_type} — ${d.quantity} — ${d.address || (lat+', '+lng)}`,
        type: 'Donor', marker: m
      });
    });

    // 🆕 AI MATCH: Blue dashed lines for pins within 3 km of donors
    let matchCount = 0;
    pinsArr.forEach(p => {
      let best = null, bestDist = Infinity;
      donorsArr.forEach(d => {
        const dist = haversineKm(+p.latitude, +p.longitude, +d.latitude, +d.longitude);
        if (dist < bestDist) { bestDist = dist; best = d; }
      });
      if (best && bestDist <= 3) {
        matchCount++;
        const line = L.polyline(
          [[+p.latitude, +p.longitude], [+best.latitude, +best.longitude]],
          { color: '#2563eb', weight: 2.5, dashArray: '6, 6', opacity: 0.9 }
        ).addTo(publicMap);
        matchLinesLayer.push(line);

        // 🔗 Link in popup — show matched donor name + distance
        if (p._marker) {
          const origPopup = p._marker.getPopup().getContent();
          p._marker.setPopupContent(origPopup +
            `<hr class="my-1"><b>🎯 Nearest Donor:</b> ${escapeHtml(best.donor_name)}<br>` +
            `<small>${escapeHtml(best.item_type)} — ${escapeHtml(best.quantity)} • ${bestDist.toFixed(2)} km away</small>`
          );
        }
      }
    });

    if (allPoints.length > 0) {
      publicMap.fitBounds(L.latLngBounds(allPoints).pad(0.2), { maxZoom: 15 });
      mapCenteredOnce = true;
    }


    // Stats
    document.getElementById('mapPinCount').textContent   = pinsArr.length;
    document.getElementById('mapDonorCount').textContent = donorsArr.length;

    document.getElementById('mapMatchCount').textContent = matchCount;
  } catch (e) { console.warn('Map refresh fail:', e); }
}

function focusMapIndex(idx) {
  if (!publicMap || !mapFocusList.length) {
    alert('Map par koi active location nahi hai abhi.');
    return;
  }
  if (idx < 0) idx = mapFocusList.length - 1;
  if (idx >= mapFocusList.length) idx = 0;

  mapFocusIndex = idx;
  const item = mapFocusList[idx];

  mapFocusList.forEach(x => {
    if (x.marker && x.marker._path) x.marker._path.classList.remove('pin-focused');
  });

  publicMap.flyTo([item.lat, item.lng], 16, { duration: 0.8 });
  setTimeout(() => {
    item.marker.openPopup();
    if (item.marker._path) item.marker._path.classList.add('pin-focused');
  }, 850);

  const badge = document.getElementById('locFocusBadge');
  badge.classList.remove('hidden');
  badge.textContent = `${idx + 1}/${mapFocusList.length} • ${item.title}`;
}

function focusNextLocation() {
  if (!mapFocusList.length) return alert('Map par koi active location nahi hai.');
  focusMapIndex(mapFocusIndex + 1);
}
function focusPrevLocation() {
  if (!mapFocusList.length) return alert('Map par koi active location nahi hai.');
  focusMapIndex(mapFocusIndex - 1);
}

function haversineKm(lat1, lon1, lat2, lon2) {
  const R = 6371, toRad = d => d * Math.PI / 180;
  const dLat = toRad(lat2 - lat1), dLon = toRad(lon2 - lon1);
  const a = Math.sin(dLat/2)**2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon/2)**2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

window.addEventListener('load', () => {
  const obs = new MutationObserver(() => {
    if (!document.getElementById('tab2').classList.contains('hidden') && !window._publicMapInit) initPublicMap();
  });
  obs.observe(document.getElementById('tab2'), { attributes: true, attributeFilter: ['class'] });
});
</script>
</body>
</html>
