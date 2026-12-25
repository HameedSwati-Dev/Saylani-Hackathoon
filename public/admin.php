<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php'); exit;
}

$pdo = getDB();
$adminUser = $_SESSION['admin_username'] ?? 'admin';

// Live stats from DB
$totalApps   = (int)$pdo->query("SELECT COUNT(*) FROM welfare_applications")->fetchColumn();
$recommended = (int)$pdo->query("SELECT COUNT(*) FROM welfare_applications WHERE mustahiq_score >= 75 AND status NOT IN ('Rejected')")->fetchColumn();
$blocked     = (int)$pdo->query("SELECT COUNT(*) FROM welfare_applications WHERE status = 'Rejected' OR nadra_status = 'Ineligible'")->fetchColumn();
$activePins  = (int)$pdo->query("SELECT COUNT(*) FROM rescue_pins WHERE status = 'Active'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> — Admin Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: { colors: { saylani: { green:'#8DC63F', blue:'#0066B3' } } } } }
</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
  #cmdMap { height: 520px; border-radius: 12px; }
    .pulse-urgent { animation: pu 1.5s infinite; }
  @keyframes pu { 0%,100% { box-shadow:0 0 0 0 rgba(239,68,68,.7);} 50% { box-shadow:0 0 0 10px rgba(239,68,68,0);} }
  /* 🆕 Focus animation for matched pins */
  .pin-focused { animation: focusPulse 1.2s infinite; }
  @keyframes focusPulse { 0%, 100% { stroke-width: 3; } 50% { stroke-width: 6; } }
  .filter-pill { transition: all .15s ease; }
  .filter-pill.active { background:#0066B3; color:#fff; border-color:#0066B3; }
</style>
</head>
<body class="bg-gray-50 text-gray-800">

<!-- HEADER -->
<header class="bg-gradient-to-r from-saylani-blue to-saylani-green text-white shadow">
  <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
    <div class="flex items-center gap-2">
      <div class="w-9 h-9 bg-white rounded-full flex items-center justify-center text-saylani-blue font-bold">S</div>
      <div>
        <h1 class="font-bold leading-tight">Saylani Admin Dashboard</h1>
        <p class="text-xs opacity-90">Field Officer + Audit Queue + Command Center</p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <span class="text-xs opacity-90 hidden md:inline">👤 <?= htmlspecialchars($adminUser) ?></span>
      <a href="index.php" class="bg-white text-saylani-blue px-3 py-1.5 rounded text-sm font-semibold">← Public Portal</a>
      <a href="admin_logout.php" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded text-sm font-semibold">🚪 Logout</a>
    </div>
  </div>
</header>

<!-- WEATHER ALERT STRIP -->
<div class="bg-red-600 text-white text-center py-2 text-sm font-semibold">
  ❄️ Cold Wave Alert (Karachi): Blanket requests prioritized automatically.
</div>

<!-- SUMMARY CARDS -->
<div class="max-w-7xl mx-auto px-4 py-5 grid grid-cols-2 md:grid-cols-4 gap-4">
  <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-saylani-blue">
    <p class="text-xs text-gray-500">Applications Received</p>
    <p class="text-3xl font-bold text-saylani-blue" id="statTotal"><?= $totalApps ?></p>
  </div>
  <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-saylani-green">
    <p class="text-xs text-gray-500">Recommended for Visit</p>
    <p class="text-3xl font-bold text-saylani-green" id="statAuto"><?= $recommended ?></p>
  </div>
  <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-red-500">
    <p class="text-xs text-gray-500">Blocked / Ineligible</p>
    <p class="text-3xl font-bold text-red-600" id="statBlocked"><?= $blocked ?></p>
  </div>
  <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-orange-500">
    <p class="text-xs text-gray-500">Active Rescue Pins</p>
    <p class="text-3xl font-bold text-orange-600" id="statPins"><?= $activePins ?></p>
  </div>
</div>

<!-- ANALYTICS CHARTS -->
<div class="max-w-7xl mx-auto px-4">
  <div class="bg-white rounded-xl shadow-sm p-4 mb-5">
    <div class="flex items-center justify-between mb-3">
      <h3 class="font-bold text-saylani-blue">📊 Visual Analytics</h3>
      <button onclick="toggleCharts()" id="chartToggleBtn"
        class="text-xs bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded font-semibold">Hide Charts</button>
    </div>
    <div id="chartsGrid" class="grid md:grid-cols-2 gap-4">
      <div class="bg-gray-50 rounded-lg p-3">
        <p class="text-xs font-semibold text-gray-600 mb-2">Applications by Category</p>
        <div class="relative" style="height:240px;"><canvas id="catChart"></canvas></div>
      </div>
      <div class="bg-gray-50 rounded-lg p-3">
        <p class="text-xs font-semibold text-gray-600 mb-2">AI Verification Impact</p>
        <div class="relative" style="height:240px;"><canvas id="impactChart"></canvas></div>
      </div>
    </div>
  </div>
</div>

<!-- VIEW SWITCH -->
<div class="max-w-7xl mx-auto px-4">
  <div class="flex gap-2 border-b border-gray-200">
    <button onclick="switchView('audit')" id="viewBtnAudit"
      class="px-4 py-2 text-sm font-bold border-b-2 border-saylani-blue text-saylani-blue">📋 Welfare Audit Queue</button>
    <button onclick="switchView('map')" id="viewBtnMap"
      class="px-4 py-2 text-sm font-semibold text-gray-500 border-b-2 border-transparent">🗺️ Command Center Map</button>
  </div>
</div>

<!-- VIEW A: AUDIT QUEUE -->
<section id="viewAudit" class="max-w-7xl mx-auto px-4 py-5">
  <div class="bg-white rounded-xl shadow-sm p-4 mb-3">
    <div class="flex flex-col md:flex-row md:items-center gap-3">
      <input id="auditSearch" type="text" oninput="renderAuditTable()"
        placeholder="🔍 Search by Name or CNIC..."
        class="flex-1 px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-saylani-blue outline-none">
      <div class="flex flex-wrap gap-2">
        <button onclick="setFilter('All')" data-filter="All" class="filter-pill active text-xs px-3 py-1.5 border rounded-full font-semibold">All</button>
        <button onclick="setFilter('Auto-Approved')" data-filter="Auto-Approved" class="filter-pill text-xs px-3 py-1.5 border rounded-full font-semibold bg-white">Recommended</button>
        <button onclick="setFilter('Needs Manual Review')" data-filter="Needs Manual Review" class="filter-pill text-xs px-3 py-1.5 border rounded-full font-semibold bg-white">Needs Review</button>
        <button onclick="setFilter('Field Visit')" data-filter="Field Visit" class="filter-pill text-xs px-3 py-1.5 border rounded-full font-semibold bg-white">Field Visit</button>
        <button onclick="setFilter('Rejected')" data-filter="Rejected" class="filter-pill text-xs px-3 py-1.5 border rounded-full font-semibold bg-white">Rejected</button>
        <button onclick="setFilter('Disbursed')" data-filter="Disbursed" class="filter-pill text-xs px-3 py-1.5 border rounded-full font-semibold bg-white">Disbursed</button>
      </div>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-100 text-gray-600 text-xs uppercase">
          <tr>
            <th class="p-3 text-left">Name / CNIC</th>
            <th class="p-3 text-left">Category</th>
            <th class="p-3 text-left">NADRA</th>
            <th class="p-3 text-left">AI Audit Summary</th>
            <th class="p-3 text-center">Score</th>
            <th class="p-3 text-center">Status</th>
            <th class="p-3 text-center">Doc</th>
            <th class="p-3 text-center">Action</th>
          </tr>
        </thead>
        <tbody id="auditTableBody">
          <tr><td colspan="8" class="p-6 text-center text-gray-400">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- VIEW B: COMMAND CENTER MAP -->
<!-- VIEW B: COMMAND CENTER MAP -->
<section id="viewMap" class="hidden max-w-7xl mx-auto px-4 py-5">
  <div class="grid md:grid-cols-3 gap-4">
    <div class="md:col-span-2 bg-white rounded-xl shadow-sm p-3">
      <!-- 🆕 Header + Location Finder controls -->
      <div class="flex items-center justify-between mb-2 px-1">
        <h3 class="font-bold text-saylani-blue text-sm">🗺️ Live Command Center</h3>
        <div class="flex items-center gap-1">
          <button type="button" onclick="adminFocusPrev()" title="Previous Location"
            class="px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 border rounded-lg font-semibold">⏮️ Prev</button>
          <button type="button" onclick="adminFocusNext()" id="adminNextLocBtn" title="Find Next Location"
            class="px-2 py-1 text-xs bg-saylani-blue hover:bg-blue-800 text-white rounded-lg font-semibold">📍 Find Location</button>
        </div>
      </div>
      <p class="text-xs text-gray-500 mb-2 px-1">
        🔴 Needy Pin &nbsp; 🟢 Surplus Food Donor &nbsp; 🔵 AI Match (≤ 3km) &nbsp;
        <span id="adminLocBadge" class="hidden ml-1 px-1.5 py-0.5 bg-saylani-blue text-white rounded text-[10px]">—</span>
      </p>
      <div id="cmdMap"></div>
      <p class="text-xs text-gray-400 mt-2 px-1">
        Privacy: Photos sirf admin ko dikhti hain. Use "Find Location" to cycle through pins.
      </p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4">
      <h3 class="font-bold text-saylani-blue mb-2">📌 Pin Details</h3>
      <div id="pinDetail" class="text-sm text-gray-500">Koi pin select karein...</div>
    </div>
  </div>
</section>

<!-- 🆕 MORE DETAILS MODAL -->
<div id="detailModal" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4">
  <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
    <div class="sticky top-0 bg-gradient-to-r from-saylani-blue to-saylani-green text-white px-5 py-3 flex items-center justify-between rounded-t-2xl">
      <h3 class="font-bold">📋 Application — Full AI Evidence</h3>
      <button onclick="closeDetailModal()" class="text-white text-2xl leading-none hover:opacity-70">&times;</button>
    </div>
    <div id="detailModalBody" class="p-5 space-y-4 text-sm">
      <!-- filled by JS -->
    </div>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// ============================================
// GLOBAL STATE
// ============================================
let auditRows = [];
let currentFilter = 'All';
let catChart = null, impactChart = null;

// Display maps (auto-approved → Recommended for Field Visit)
const STATUS_DISPLAY = {
  'Auto-Approved':       'Recommended for Field Visit',
  'Needs Manual Review': 'Needs Manual Review',
  'Pending':             'Pending',
  'Rejected':            'Rejected',
  'Field Visit':         'Field Visit',
  'Disbursed':           'Disbursed',
};
const STATUS_COLOR = {
  'Auto-Approved':       'bg-green-100 text-green-800',
  'Needs Manual Review': 'bg-orange-100 text-orange-800',
  'Pending':             'bg-yellow-100 text-yellow-800',
  'Rejected':            'bg-red-100 text-red-800',
  'Field Visit':         'bg-blue-100 text-blue-800',
  'Disbursed':           'bg-emerald-100 text-emerald-800',
};

// ============================================
// VIEW SWITCH
// ============================================
function switchView(v) {
  document.getElementById('viewAudit').classList.toggle('hidden', v !== 'audit');
  document.getElementById('viewMap').classList.toggle('hidden', v !== 'map');
  document.getElementById('viewBtnAudit').className = v === 'audit'
    ? 'px-4 py-2 text-sm font-bold border-b-2 border-saylani-blue text-saylani-blue'
    : 'px-4 py-2 text-sm font-semibold text-gray-500 border-b-2 border-transparent';
  document.getElementById('viewBtnMap').className = v === 'map'
    ? 'px-4 py-2 text-sm font-bold border-b-2 border-saylani-blue text-saylani-blue'
    : 'px-4 py-2 text-sm font-semibold text-gray-500 border-b-2 border-transparent';
  if (v === 'map' && !window._cmdMapInit) initCommandMap();
}

function toggleCharts() {
  const grid = document.getElementById('chartsGrid');
  const btn = document.getElementById('chartToggleBtn');
  const hidden = grid.classList.toggle('hidden');
  btn.textContent = hidden ? 'Show Charts' : 'Hide Charts';
}

// ============================================
// SEARCH + FILTER
// ============================================
function setFilter(status) {
  currentFilter = status;
  document.querySelectorAll('.filter-pill').forEach(btn => {
    const active = btn.dataset.filter === status;
    btn.classList.toggle('active', active);
    btn.classList.toggle('bg-white', !active);
  });
  renderAuditTable();
}

function renderAuditTable() {
  const body = document.getElementById('auditTableBody');
  const q = (document.getElementById('auditSearch').value || '').trim().toLowerCase();
  let rows = auditRows.filter(r => {
    if (currentFilter !== 'All' && r.status !== currentFilter) return false;
    if (q) {
      const hay = ((r.full_name || '') + ' ' + (r.cnic || '')).toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
  if (!rows.length) {
    body.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-gray-400">No matching applications.</td></tr>`;
    return;
  }
  body.innerHTML = rows.map(r => rowHtml(r)).join('');
}

// ============================================
// LOAD AUDIT QUEUE
// ============================================
async function loadAuditQueue() {
  const body = document.getElementById('auditTableBody');
  try {
    const res = await fetch('api/get_admin_data.php?type=welfare');
    const data = await res.json();
    if (!data.success) {
      body.innerHTML = '<tr><td colspan="8" class="p-6 text-center text-red-500">Failed to load.</td></tr>';
      return;
    }
    auditRows = data.rows || [];
    renderAuditTable();
    updateSummaryCards();
    updateCharts();
  } catch (e) {
    body.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-red-500">Error: ${e.message}</td></tr>`;
  }
}

async function updatePinCount() {
  try {
    const res = await fetch('api/get_admin_data.php?type=map');
    const data = await res.json();
    if (data.success) {
      document.getElementById('statPins').textContent = (data.pins || []).length;
    }
  } catch (e) {}
}

function updateSummaryCards() {
  const total   = auditRows.length;
  const auto    = auditRows.filter(r => r.mustahiq_score >= 75 && r.status !== 'Rejected').length;
  const blocked = auditRows.filter(r => r.status === 'Rejected' || r.nadra_status === 'Ineligible').length;
  document.getElementById('statTotal').textContent   = total;
  document.getElementById('statAuto').textContent    = auto;
  document.getElementById('statBlocked').textContent = blocked;
  updatePinCount();
}

// ============================================
// CHARTS
// ============================================
function updateCharts() {
  const catCounts = { 'Medical Operation': 0, 'Rozgar Business': 0, 'Monthly Rashan': 0 };
  auditRows.forEach(r => { if (catCounts[r.category] !== undefined) catCounts[r.category]++; });

  const catCtx = document.getElementById('catChart').getContext('2d');
  if (catChart) catChart.destroy();
  catChart = new Chart(catCtx, {
    type: 'doughnut',
    data: {
      labels: Object.keys(catCounts),
      datasets: [{
        data: Object.values(catCounts),
        backgroundColor: ['#0066B3', '#8DC63F', '#f59e0b'],
        borderColor: '#ffffff', borderWidth: 2,
      }]
    },
    options: { responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
  });

  const recommended = auditRows.filter(r => ['Auto-Approved','Field Visit','Disbursed'].includes(r.status)).length;
  const blocked     = auditRows.filter(r => r.status === 'Rejected' || r.nadra_status === 'Ineligible').length;
  const pending     = auditRows.filter(r => ['Pending','Needs Manual Review'].includes(r.status)).length;

  const impCtx = document.getElementById('impactChart').getContext('2d');
  if (impactChart) impactChart.destroy();
  impactChart = new Chart(impCtx, {
    type: 'bar',
    data: {
      labels: ['Recommended / Disbursed', 'Blocked / Fraud', 'Pending / Manual Review'],
      datasets: [{
        label: 'Applications',
        data: [recommended, blocked, pending],
        backgroundColor: ['#8DC63F', '#ef4444', '#f59e0b'],
        borderRadius: 8,
      }]
    },
    options: { responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
}

// ============================================
// ROW HTML
// ============================================
function rowHtml(r) {
  const scoreColor = r.mustahiq_score >= 75 ? 'bg-green-100 text-green-800'
                   : r.mustahiq_score >= 40 ? 'bg-orange-100 text-orange-800'
                   : 'bg-red-100 text-red-800';
  const nadraBadge = r.nadra_status === 'Eligible'
    ? '<span class="px-2 py-0.5 rounded text-xs bg-green-100 text-green-800">Eligible (Simulated Demo API)</span>'
    : r.nadra_status === 'Ineligible'
      ? '<span class="px-2 py-0.5 rounded text-xs bg-red-100 text-red-800">Ineligible (Simulated Demo API)</span>'
      : '<span class="px-2 py-0.5 rounded text-xs bg-gray-100 text-gray-600">Not Found (Simulated Demo API)</span>';

  const statusBadge = STATUS_COLOR[r.status] || 'bg-gray-100 text-gray-700';
  const statusLabel = STATUS_DISPLAY[r.status] || r.status;

  const docBtn = r.document_path
    ? `<a href="${r.document_path}" target="_blank" class="text-saylani-blue underline text-xs">View Doc</a>`
    : '<span class="text-gray-400 text-xs">—</span>';

  let actionBtns = '';
  if (r.status === 'Auto-Approved' || r.status === 'Needs Manual Review' || r.status === 'Pending') {
    actionBtns += `<button onclick="updateWelfare(${r.id},'Field Visit')" class="bg-saylani-blue text-white text-xs px-2 py-1 rounded mb-1">Approve Field Visit</button> `;
  }
  if (r.status === 'Field Visit') {
    actionBtns += `<button onclick="updateWelfare(${r.id},'Disbursed')" class="bg-saylani-green text-white text-xs px-2 py-1 rounded mb-1">Disburse</button> `;
  }
  if (r.status !== 'Rejected' && r.status !== 'Disbursed') {
    actionBtns += `<button onclick="updateWelfare(${r.id},'Rejected')" class="bg-red-500 text-white text-xs px-2 py-1 rounded mb-1">Reject</button> `;
  }
  // 🆕 More Details button
  actionBtns += `<button onclick="openDetailModal(${r.id})" class="bg-slate-700 text-white text-xs px-2 py-1 rounded">📋 More Details</button>`;

  return `<tr class="border-b hover:bg-gray-50">
    <td class="p-3">
      <div class="font-semibold">${escapeHtml(r.full_name)}</div>
      <div class="text-xs text-gray-500">${escapeHtml(r.cnic)}</div>
    </td>
    <td class="p-3 text-xs">${escapeHtml(r.category)}</td>
    <td class="p-3">${nadraBadge}<div class="text-xs text-gray-500 mt-1">${escapeHtml(r.nadra_flags || '')}</div></td>
    <td class="p-3 text-xs max-w-xs">${escapeHtml(r.gemini_summary || '—')}
      ${r.gemini_flags ? `<div class="text-red-600 mt-1">🚩 ${escapeHtml(r.gemini_flags)}</div>` : ''}
    </td>
    <td class="p-3 text-center"><span class="px-2 py-1 rounded font-bold text-sm ${scoreColor}">${r.mustahiq_score}</span></td>
    <td class="p-3 text-center"><span class="px-2 py-0.5 rounded text-xs font-semibold ${statusBadge}">${escapeHtml(statusLabel)}</span></td>
    <td class="p-3 text-center">${docBtn}</td>
    <td class="p-3 text-center">${actionBtns || '<span class="text-gray-400 text-xs">—</span>'}</td>
  </tr>`;
}

// ============================================
// 🆕 MORE DETAILS MODAL
// ============================================
function openDetailModal(id) {
  const r = auditRows.find(x => x.id == id);
  if (!r) return;

  const statusLabel = STATUS_DISPLAY[r.status] || r.status;
  const statusColor = STATUS_COLOR[r.status] || 'bg-gray-100 text-gray-700';

  // Extract evidence — fallback to old fields if evidence JSON missing (legacy rows)
    // Extract evidence — handle string or object
  let evidence = r.evidence_data || null;
  if (typeof evidence === 'string') {
    try { evidence = JSON.parse(evidence); } catch (e) { evidence = null; }
  }
  if (!evidence) {
    // Try parsing gemini_flags / gemini_summary as fallback
    const flags = (r.gemini_flags || '');
    const readability = flags.toLowerCase().includes('blur') ? 'Partially Blurred'
                     : flags.length === 0 ? 'Clear' : 'Unknown';
    evidence = {
      document_type: r.category === 'Medical Operation' ? 'Medical Prescription' : 'Utility Bill',
      medical_need:  '—',
      readability:   readability,
      missing_info:  flags.toLowerCase().includes('missing') ? 'Cost / Stamp missing' : 'None',
    };
  }

  const nf = (r.nadra_flags || '').split('; ').filter(Boolean);
  const gf = (r.gemini_flags || '').split('; ').filter(Boolean);

  const docHtml = r.document_path
    ? `<img src="${r.document_path}" class="w-full max-h-80 object-contain rounded-lg border" onerror="this.style.display='none'">`
    : `<p class="text-gray-400 text-xs">No document uploaded</p>`;

  document.getElementById('detailModalBody').innerHTML = `
    <!-- Applicant -->
    <div class="grid grid-cols-2 gap-3">
      <div class="bg-gray-50 rounded-lg p-3">
        <p class="text-xs text-gray-500">Full Name</p>
        <p class="font-semibold">${escapeHtml(r.full_name)}</p>
      </div>
      <div class="bg-gray-50 rounded-lg p-3">
        <p class="text-xs text-gray-500">CNIC</p>
        <p class="font-semibold">${escapeHtml(r.cnic)}</p>
      </div>
      <div class="bg-gray-50 rounded-lg p-3">
        <p class="text-xs text-gray-500">Phone</p>
        <p class="font-semibold">${escapeHtml(r.phone || '—')}</p>
      </div>
      <div class="bg-gray-50 rounded-lg p-3">
        <p class="text-xs text-gray-500">Category</p>
        <p class="font-semibold">${escapeHtml(r.category)}</p>
      </div>
    </div>

    <!-- Problem -->
    <div class="bg-gray-50 rounded-lg p-3">
      <p class="text-xs text-gray-500 mb-1">Problem Detail</p>
      <p class="text-sm">${escapeHtml(r.problem_text || '—')}</p>
    </div>

    <!-- Score + Status -->
    <div class="grid grid-cols-2 gap-3">
      <div class="bg-blue-50 rounded-lg p-3 border border-blue-200">
        <p class="text-xs text-gray-500">Mustahiq Score</p>
        <p class="text-2xl font-bold text-saylani-blue">${r.mustahiq_score} / 100</p>
      </div>
      <div class="bg-gray-50 rounded-lg p-3">
        <p class="text-xs text-gray-500">Decision</p>
        <span class="inline-block mt-1 px-3 py-1 rounded-full text-xs font-bold ${statusColor}">${escapeHtml(statusLabel)}</span>
      </div>
    </div>

    <!-- NADRA -->
    <div class="bg-gray-50 rounded-lg p-3">
      <p class="text-xs text-gray-500 mb-1">NADRA / eCIB Check (Simulated Demo API)</p>
      <p class="font-semibold ${r.nadra_status === 'Eligible' ? 'text-green-700' : 'text-red-700'}">
        ${escapeHtml(r.nadra_status || 'Unknown')}
      </p>
      ${nf.length ? `<ul class="mt-2 text-xs text-red-700 list-disc list-inside space-y-0.5">${nf.map(f => `<li>🚩 ${escapeHtml(f)}</li>`).join('')}</ul>` : '<p class="text-xs text-green-700 mt-1">✅ No red flags</p>'}
    </div>

    <!-- Gemini Evidence -->
    <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
      <p class="text-xs font-bold text-saylani-blue mb-2">🔎 AI Vision Evidence</p>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs">
        <div><span class="text-gray-500">📄 Document Type:</span> <span class="font-semibold">${escapeHtml(evidence.document_type || '—')}</span></div>
        <div><span class="text-gray-500">🏥 Medical Need:</span> <span class="font-semibold">${escapeHtml(evidence.medical_need || '—')}</span></div>
        <div><span class="text-gray-500">👁️ Readability:</span> <span class="font-semibold ${evidence.readability === 'Clear' ? 'text-green-700' : evidence.readability === 'Unreadable' ? 'text-red-700' : 'text-orange-700'}">${escapeHtml(evidence.readability || '—')}</span></div>
        <div><span class="text-gray-500">⚠️ Missing Info:</span> <span class="font-semibold ${(evidence.missing_info||'None').toLowerCase() === 'none' ? 'text-green-700' : 'text-orange-700'}">${escapeHtml(evidence.missing_info || 'None')}</span></div>
      </div>
      <div class="mt-3 pt-3 border-t border-slate-200">
        <p class="text-xs text-gray-500 mb-1">📝 AI Summary (Roman Urdu)</p>
        <p class="text-sm">${escapeHtml(r.gemini_summary || '—')}</p>
      </div>
      ${gf.length ? `<div class="mt-3 pt-3 border-t border-slate-200">
        <p class="text-xs text-gray-500 mb-1">🚩 Flags</p>
        <ul class="text-xs text-red-700 list-disc list-inside space-y-0.5">${gf.map(f => `<li>${escapeHtml(f)}</li>`).join('')}</ul>
      </div>` : ''}
    </div>

    <!-- Document Preview -->
    <div>
      <p class="text-xs text-gray-500 mb-2">📎 Uploaded Document</p>
      ${docHtml}
    </div>

    <!-- Actions -->
    <div class="flex gap-2 pt-2">
      ${(r.status === 'Auto-Approved' || r.status === 'Needs Manual Review' || r.status === 'Pending')
        ? `<button onclick="updateWelfare(${r.id},'Field Visit'); closeDetailModal();" class="flex-1 bg-saylani-blue text-white py-2 rounded font-semibold text-sm">Approve Field Visit</button>` : ''}
      ${r.status === 'Field Visit'
        ? `<button onclick="updateWelfare(${r.id},'Disbursed'); closeDetailModal();" class="flex-1 bg-saylani-green text-white py-2 rounded font-semibold text-sm">Disburse</button>` : ''}
      ${(r.status !== 'Rejected' && r.status !== 'Disbursed')
        ? `<button onclick="updateWelfare(${r.id},'Rejected'); closeDetailModal();" class="flex-1 bg-red-500 text-white py-2 rounded font-semibold text-sm">Reject</button>` : ''}
      <button onclick="closeDetailModal()" class="px-4 py-2 bg-gray-200 rounded font-semibold text-sm">Close</button>
    </div>
  `;

  const modal = document.getElementById('detailModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function closeDetailModal() {
  const modal = document.getElementById('detailModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

async function updateWelfare(id, newStatus) {
  if (!confirm(`Set status to "${newStatus}"?`)) return;
  try {
    const fd = new FormData();
    fd.append('type', 'welfare');
    fd.append('id', id);
    fd.append('status', newStatus);
    const res = await fetch('api/update_status.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) loadAuditQueue();
    else alert('Error: ' + (data.error || 'failed'));
  } catch (e) { alert('Network: ' + e.message); }
}

function escapeHtml(s) {
  return String(s || '').replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
}

// ============================================
// COMMAND CENTER MAP (same as before)
// ============================================
let cmdMap = null, cmdMarkers = [], matchLines = [], cmdData = { pins: [], donors: [] }, matchCache = {};
let adminFocusList = [];   // 🆕 for Prev/Next cycling
let adminFocusIdx = -1;    // 🆕

function initCommandMap() {
  window._cmdMapInit = true;
  cmdMap = L.map('cmdMap').setView([24.8607, 67.0011], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap', maxZoom: 19 }).addTo(cmdMap);
  refreshCommandMap();
}

function haversineKm(lat1, lon1, lat2, lon2) {
  const R = 6371, toRad = d => d * Math.PI / 180;
  const dLat = toRad(lat2 - lat1), dLon = toRad(lon2 - lon1);
  const a = Math.sin(dLat/2)**2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon/2)**2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function computeMatches() {
  matchCache = {};
  const pins = cmdData.pins || [], donors = cmdData.donors || [];
  pins.forEach(p => {
    let best = null, bestDist = Infinity;
    donors.forEach(d => {
      const dist = haversineKm(+p.latitude, +p.longitude, +d.latitude, +d.longitude);
      if (dist < bestDist) { bestDist = dist; best = d; }
    });
    if (best && bestDist <= 3) matchCache[p.id] = { donor: best, distanceKm: bestDist };
  });
}

async function refreshCommandMap() {
  if (!cmdMap) return;
  cmdMarkers.forEach(m => cmdMap.removeLayer(m)); cmdMarkers = [];
  matchLines.forEach(l => cmdMap.removeLayer(l)); matchLines = [];
  adminFocusList = [];
  adminFocusIdx = -1;
  try {
    const res = await fetch('api/get_admin_data.php?type=map');
    const data = await res.json();
    cmdData = data;
    computeMatches();

    // Draw blue dashed match lines
    Object.keys(matchCache).forEach(pinId => {
      const pin = (data.pins || []).find(p => String(p.id) === String(pinId));
      const m = matchCache[pinId];
      if (!pin || !m) return;
      const line = L.polyline(
        [[+pin.latitude, +pin.longitude], [+m.donor.latitude, +m.donor.longitude]],
        { color: '#2563eb', weight: 2.5, dashArray: '6, 6', opacity: 0.9 }
      ).addTo(cmdMap);
      matchLines.push(line);
    });

    const allPts = [];

    // Red pins
    (data.pins || []).forEach(p => {
      const lat = +p.latitude, lng = +p.longitude;
      allPts.push([lat, lng]);
      const color = p.priority >= 3 ? '#dc2626' : '#ef4444';
      const m = L.circleMarker([lat, lng], {
        radius: 10, color, fillColor: color, fillOpacity: 0.85,
        className: p.priority >= 3 ? 'pulse-urgent' : ''
      }).addTo(cmdMap).on('click', () => showPinDetail('pin', p));
      cmdMarkers.push(m);
      adminFocusList.push({
        lat, lng,
        title: `🚨 ${p.need_type}`,
        marker: m, kind: 'pin', raw: p
      });
    });

    // Green donors
    (data.donors || []).forEach(d => {
      const lat = +d.latitude, lng = +d.longitude;
      allPts.push([lat, lng]);
      const m = L.circleMarker([lat, lng], {
        radius: 9, color: '#8DC63F', fillColor: '#8DC63F', fillOpacity: 0.85
      }).addTo(cmdMap).on('click', () => showPinDetail('donor', d));
      cmdMarkers.push(m);
      adminFocusList.push({
        lat, lng,
        title: `🍛 ${d.donor_name}`,
        marker: m, kind: 'donor', raw: d
      });
    });

    // Fit map to all pins
    if (allPts.length > 0) {
      cmdMap.fitBounds(L.latLngBounds(allPts).pad(0.2), { maxZoom: 15 });
    }

    document.getElementById('statPins').textContent = (data.pins || []).length;
  } catch (e) { console.warn('Map load fail:', e); }
}

// 🆕 Admin Location Finder — Prev / Next
function adminFocusIndex(idx) {
  if (!cmdMap || !adminFocusList.length) {
    alert('Map par koi active location nahi hai abhi.');
    return;
  }
  if (idx < 0) idx = adminFocusList.length - 1;
  if (idx >= adminFocusList.length) idx = 0;

  adminFocusIdx = idx;
  const item = adminFocusList[idx];

  // Remove old focus ring
  adminFocusList.forEach(x => {
    if (x.marker && x.marker._path) x.marker._path.classList.remove('pin-focused');
  });

  cmdMap.flyTo([item.lat, item.lng], 16, { duration: 0.8 });
  setTimeout(() => {
    if (item.kind === 'pin') showPinDetail('pin', item.raw);
    else showPinDetail('donor', item.raw);
    if (item.marker && item.marker._path) item.marker._path.classList.add('pin-focused');
  }, 850);

  const badge = document.getElementById('adminLocBadge');
  if (badge) {
    badge.classList.remove('hidden');
    badge.textContent = `${idx + 1}/${adminFocusList.length} • ${item.title}`;
  }
}

function adminFocusNext() {
  if (!adminFocusList.length) return alert('Map par koi active location nahi hai.');
  adminFocusIndex(adminFocusIdx + 1);
}
function adminFocusPrev() {
  if (!adminFocusList.length) return alert('Map par koi active location nahi hai.');
  adminFocusIndex(adminFocusIdx - 1);
}

async function reverseGeocodeClient(lat, lng) {
  try {
    const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`;
    const res = await fetch(url, { headers: { 'Accept-Language': 'en' } });
    const data = await res.json();
    return data.display_name || '';
  } catch (e) { return ''; }
}

async function showPinDetail(kind, obj) {
  const box = document.getElementById('pinDetail');
  const lat = obj.latitude, lng = obj.longitude;
  const coords = `${lat}, ${lng}`;
  const mapLink = `https://www.google.com/maps?q=${lat},${lng}`;
  let addressText = (obj.address || '').trim();
  if (!addressText) {
    box.innerHTML = `<p class="text-xs text-gray-500">📍 Fetching address...</p>`;
    const fetched = await reverseGeocodeClient(lat, lng);
    addressText = fetched || '— Address not available —';
  }

  if (kind === 'pin') {
    const match = matchCache[obj.id];
    const matchHtml = match ? `
      <div class="p-2 bg-blue-50 border-2 border-blue-300 rounded">
        <p class="text-xs font-bold text-blue-700 mb-1">🎯 Nearest AI-Matched Donor</p>
        <p class="text-sm font-semibold text-gray-800">${escapeHtml(match.donor.donor_name)}</p>
        <p class="text-xs text-gray-600">${escapeHtml(match.donor.item_type)} — ${escapeHtml(match.donor.quantity)}</p>
        <p class="text-xs text-blue-700 font-semibold mt-1">📏 ${match.distanceKm.toFixed(2)} km away</p>
      </div>` : '';
    box.innerHTML = `
      <div class="space-y-3">
        <div class="font-bold text-red-600 text-base">🚨 ${escapeHtml(obj.need_type)} — Priority ${obj.priority}</div>
        <div class="p-2 bg-blue-50 border border-blue-200 rounded">
          <p class="text-xs font-semibold text-saylani-blue mb-1">📍 LOCATION</p>
          <p class="text-sm font-semibold text-gray-800">${escapeHtml(addressText)}</p>
          <p class="text-xs text-gray-500 mt-1">🧭 GPS: ${coords}</p>
          <a href="${mapLink}" target="_blank" class="text-xs text-saylani-blue underline mt-1 inline-block">🗺️ Open in Google Maps →</a>
        </div>
        ${matchHtml}
        <div><p class="text-xs font-semibold text-gray-500">DESCRIPTION</p><p class="text-sm">${escapeHtml(obj.description || '—')}</p></div>
        <div><p class="text-xs font-semibold text-gray-500">REPORTER</p><p class="text-sm">${escapeHtml(obj.reporter_name || 'Anonymous')}</p></div>
        <div>
          ${obj.ai_verified ? '<span class="text-xs bg-green-100 text-green-800 px-2 py-0.5 rounded">✅ AI Verified</span>' : '<span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-0.5 rounded">⚠️ Unverified</span>'}
        </div>
        ${obj.photo_path ? `<div><p class="text-xs font-semibold text-gray-500 mb-1">PHOTO (Admin only)</p><img src="${obj.photo_path}" class="w-full rounded border" onerror="this.style.display='none'"></div>` : '<p class="text-xs text-gray-400">No photo</p>'}
        <button onclick="markPinDelivered(${obj.id})" class="w-full bg-saylani-green text-white py-2 rounded font-semibold text-sm">✅ Mark Delivered</button>
      </div>`;
  } else {
    box.innerHTML = `
      <div class="space-y-3">
        <div class="font-bold text-saylani-green text-base">🍛 ${escapeHtml(obj.donor_name)}</div>
        <div class="p-2 bg-green-50 border border-green-200 rounded">
          <p class="text-xs font-semibold text-saylani-green mb-1">📍 LOCATION</p>
          <p class="text-sm font-semibold text-gray-800">${escapeHtml(addressText)}</p>
          <p class="text-xs text-gray-500 mt-1">🧭 GPS: ${coords}</p>
          <a href="${mapLink}" target="_blank" class="text-xs text-saylani-blue underline mt-1 inline-block">🗺️ Open in Google Maps →</a>
        </div>
        <div class="grid grid-cols-2 gap-2 text-sm">
<div><p class="text-xs text-gray-500">Item</p><p>${escapeHtml(obj.item_type.replace(/^Other:\s*/, ''))}</p></div>
          <div><p class="text-xs text-gray-500">Quantity</p><p>${escapeHtml(obj.quantity)}</p></div>
          <div><p class="text-xs text-gray-500">Type</p><p>${escapeHtml(obj.donor_type.replace(/^Other:\s*/, ''))}</p></div>
          <div><p class="text-xs text-gray-500">Phone</p><p>${escapeHtml(obj.contact_phone || '—')}</p></div>
        </div>
        <button onclick="markDonorPicked(${obj.id})" class="w-full bg-saylani-blue text-white py-2 rounded font-semibold text-sm">📦 Mark Picked Up</button>
      </div>`;
  }
}

async function markPinDelivered(id) {
  if (!confirm('Mark this rescue pin as Delivered?')) return;
  try {
    const fd = new FormData(); fd.append('type', 'pin'); fd.append('id', id); fd.append('status', 'Delivered');
    const res = await fetch('api/update_status.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) { document.getElementById('pinDetail').innerHTML = '<p class="text-green-600 text-sm">✅ Marked delivered</p>'; refreshCommandMap(); }
    else alert('Error: ' + (data.error || 'failed'));
  } catch (e) { alert('Network: ' + e.message); }
}
async function markDonorPicked(id) {
  if (!confirm('Mark this donor item as Picked Up?')) return;
  try {
    const fd = new FormData(); fd.append('type', 'donor'); fd.append('id', id); fd.append('status', 'Picked Up');
    const res = await fetch('api/update_status.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) { document.getElementById('pinDetail').innerHTML = '<p class="text-green-600 text-sm">✅ Picked up</p>'; refreshCommandMap(); }
    else alert('Error: ' + (data.error || 'failed'));
  } catch (e) { alert('Network: ' + e.message); }
}

// Auto-refresh
window.addEventListener('load', () => {
  loadAuditQueue();
  setInterval(() => {
    if (!document.getElementById('viewAudit').classList.contains('hidden')) loadAuditQueue();
    if (window._cmdMapInit && !document.getElementById('viewMap').classList.contains('hidden')) refreshCommandMap();
  }, 20000);
});
</script>
</body>
</html>
