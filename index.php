<?php
require_once __DIR__ . '/config/database.php';
$basePrefix = getBaseUrlPrefix();
$selectedTid = (int)($_GET['tournament_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LIVE SCORE PBVSI — Volleyball Profesional</title>
  <link rel="icon" type="image/png" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="apple-touch-icon" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/volley.css?v=16">
  <script>window.VOLLEY_BASE = <?= json_encode($basePrefix) ?>;</script>
</head>
<body class="pub-ls-page">

<!-- Sticky Brand Header (matching mockup) -->
<header class="pub-ls-header">
  <div class="pub-ls-header-inner">
    <a href="<?= $basePrefix ?>/index.php" class="pub-ls-brand">
      <img src="<?= $basePrefix ?>/uploads/logo_pbvsi.png" alt="PBVSI Logo">
      <span>LIVE SCORE PBVSI</span>
    </a>
    <div style="display:flex;align-items:center;gap:8px;">
      <a href="<?= $basePrefix ?>/scoreboard.php" target="_blank" class="topbar-chip hide-sm"><i class="fa-solid fa-tv"></i> TV Board</a>
      <a href="<?= $basePrefix ?>/panel/index.php" class="btn btn-warning btn-sm btn-pill"><i class="fa-solid fa-lock"></i> Admin</a>
    </div>
  </div>
</header>

<div class="pub-ls-wrap">
  <!-- YESTERDAY | DATE / TODAY | TOMORROW -->
  <div class="pub-date-strip">
    <button type="button" class="pub-date-btn" onclick="shiftDate(-1)">
      <div class="pub-date-main">&lt;</div>
      <div class="pub-date-sub">Yesterday</div>
    </button>
    <button type="button" class="pub-date-btn active" id="btn-date-center" onclick="toggleShowAllDates()">
      <div class="pub-date-main" id="date-center-label">Semua Tanggal</div>
      <div class="pub-date-sub" id="date-center-sub">Today / All Live</div>
    </button>
    <button type="button" class="pub-date-btn" onclick="shiftDate(1)">
      <div class="pub-date-main">&gt;</div>
      <div class="pub-date-sub">Tomorrow</div>
    </button>
  </div>

  <!-- Sub-Navigation Tabs + Tournament Filter -->
  <div class="pub-nav-panel">
    <div class="pub-sub-tabs">
      <button type="button" class="pub-tab-btn active" data-tab="live" onclick="switchPubTab('live', this)"><i class="fa-solid fa-tower-broadcast"></i> <span class="tab-txt-full">Live Score</span><span class="tab-txt-short">Live</span></button>
      <button type="button" class="pub-tab-btn" data-tab="klasemen" onclick="switchPubTab('klasemen', this)"><i class="fa-solid fa-ranking-star"></i> <span class="tab-txt-full">Klasemen Pool</span><span class="tab-txt-short">Klasemen</span></button>
      <button type="button" class="pub-tab-btn" data-tab="bagan" onclick="switchPubTab('bagan', this)"><i class="fa-solid fa-sitemap"></i> <span class="tab-txt-full">Bagan Knockout</span><span class="tab-txt-short">Bagan</span></button>
      <button type="button" class="pub-tab-btn" data-tab="jadwal" onclick="switchPubTab('jadwal', this)"><i class="fa-regular fa-calendar-days"></i> <span class="tab-txt-full">Jadwal &amp; Hasil</span><span class="tab-txt-short">Jadwal</span></button>
      <button type="button" class="pub-tab-btn" data-tab="tim" onclick="switchPubTab('tim', this)"><i class="fa-solid fa-users"></i> <span class="tab-txt-full">Daftar Tim</span><span class="tab-txt-short">Tim</span></button>
    </div>
    <div class="pub-tourney-filter">
      <select id="pub-tourney-select" class="filter-select" onchange="renderCurrentTab()">
        <option value="0">🏆 Semua Turnamen</option>
      </select>
    </div>
  </div>

  <!-- LIVE SCORE TAB -->
  <div id="tab-live-container">
    <div class="pub-section-pill" style="display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap;">
      <span>DAFTAR PERTANDINGAN BERJALAN</span>
      <span id="pub-live-clock" style="font-size:11px;background:rgba(255,255,255,0.16);padding:2px 9px;border-radius:999px;font-weight:700;">Sync...</span>
    </div>
    <div id="pub-match-groups">
      <div class="card"><div class="empty-state">Memuat daftar pertandingan...</div></div>
    </div>
  </div>

  <!-- OTHER TABS (Klasemen, Bagan, Jadwal, Tim) -->
  <div id="tab-other-container" style="display:none;"></div>
</div>

<!-- PUBLIC TEAM ROSTER MODAL -->
<div class="modal-overlay" id="pub-roster-modal" onclick="if(event.target===this)VolleyApp.closeModal('pub-roster-modal')">
  <div class="modal-box" id="pub-roster-box" style="max-width:700px;">
    <div class="modal-header">
      <h3 id="pub-roster-title">Roster Tim</h3>
      <button type="button" class="modal-close" onclick="VolleyApp.closeModal('pub-roster-modal')">&times;</button>
    </div>
    <div class="modal-body" id="pub-roster-body"></div>
    <div class="modal-footer end">
      <button type="button" class="btn btn-outline btn-sm" onclick="VolleyApp.closeModal('pub-roster-modal')">Tutup</button>
    </div>
  </div>
</div>

<script src="<?= $basePrefix ?>/assets/js/volley-utils.js?v=14"></script>
<script>
const INITIAL_TID = <?= $selectedTid ?>;
const MONTHS_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

let pubTab = 'live';
let pubTournaments = [];
let liveFeedMap = {};
let pubTeams = [];
let pubTeamsLoaded = false;

let filterDate = ''; // '' means show all dates (smart default so screen is rich immediately)
let collapsedGroups = {};

function toIsoDate(d) {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function formatDateLabel(iso) {
  if (!iso) return 'Semua Tanggal';
  const parts = iso.split('-');
  if (parts.length !== 3) return iso;
  return `${Number(parts[2])} ${MONTHS_ID[Number(parts[1]) - 1] || ''} ${parts[0]}`;
}

function updateDateUI() {
  const main = document.getElementById('date-center-label');
  const sub = document.getElementById('date-center-sub');
  const todayIso = toIsoDate(new Date());
  if (!filterDate) {
    main.textContent = formatDateLabel(todayIso);
    sub.textContent = 'SEMUA MATCH • KLIK UBAH';
  } else {
    main.textContent = formatDateLabel(filterDate);
    sub.textContent = (filterDate === todayIso) ? 'TODAY' : 'FILTER TANGGAL';
  }
}

function shiftDate(delta) {
  let base;
  if (filterDate) {
    base = new Date(filterDate + 'T00:00:00');
  } else {
    // Jump to latest match date available when first pressing < / >, otherwise today
    const allDates = [];
    pubTournaments.forEach(t => (t.phases || []).forEach(p => (p.matches || []).forEach(m => {
      if (m.match_datetime) allDates.push(String(m.match_datetime).slice(0, 10));
    })));
    allDates.sort();
    base = allDates.length ? new Date(allDates[allDates.length - 1] + 'T00:00:00') : new Date();
  }
  base.setDate(base.getDate() + delta);
  filterDate = toIsoDate(base);
  updateDateUI();
  renderLiveFeedView();
}

function toggleShowAllDates() {
  filterDate = '';
  updateDateUI();
  renderLiveFeedView();
}

function toggleGroupCollapse(tid) {
  collapsedGroups[tid] = !collapsedGroups[tid];
  const el = document.getElementById('tgroup-' + tid);
  const btn = document.getElementById('tgroup-btn-' + tid);
  if (el) el.classList.toggle('collapsed', Boolean(collapsedGroups[tid]));
  if (btn) btn.textContent = collapsedGroups[tid] ? '+' : '−';
}

function switchPubTab(tab, btn) {
  pubTab = tab;
  document.querySelectorAll('.pub-tab-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  document.getElementById('tab-live-container').style.display = (tab === 'live') ? 'block' : 'none';
  document.getElementById('tab-other-container').style.display = (tab === 'live') ? 'none' : 'block';

  if (tab === 'tim' && !pubTeamsLoaded) {
    loadPubTeams();
    return;
  }
  renderCurrentTab();
}

function renderCurrentTab() {
  if (pubTab === 'live') renderLiveFeedView();
  else renderOtherTab();
}

function renderMatchCard(m, tourneyName, bestOf, category, division, defaultVenue) {
  const { esc, renderLogo } = VolleyApp;
  // Overlay real-time score from ultra-lightweight livescore.json if available!
  const live = liveFeedMap[Number(m.id)];
  const status = live ? live.status : m.status;
  const setsA = live ? live.team_a.sets : Number(m.sets_won_a || 0);
  const setsB = live ? live.team_b.sets : Number(m.sets_won_b || 0);
  const scoreA = live ? live.team_a.score : Number(m.live_score_a || 0);
  const scoreB = live ? live.team_b.score : Number(m.live_score_b || 0);
  const curSet = live ? live.current_set : Number(m.current_set || 1);
  const serving = live ? live.serving : (m.serving || 'A');
  const setScores = (live && live.set_scores) ? live.set_scores : (m.set_scores || []);
  const logoA = (live && live.team_a.logo) || m.team_a_logo || '';
  const logoB = (live && live.team_b.logo) || m.team_b_logo || '';
  const bo = Number(bestOf) === 5 ? 5 : 3;

  const statusLabel = status === 'live' ? 'LIVE' : (status === 'finished' ? 'SELESAI' : 'TERJADWAL');
  const aWonMatch = status === 'finished' && setsA > setsB;
  const bWonMatch = status === 'finished' && setsB > setsA;

  // Middle arena panel
  let arenaCenter = '';
  if (status === 'live') {
    const r = (live && live.rules) || { target: curSet >= bo ? 15 : 25, is_rubber: curSet >= bo, state: 'normal', label: '' };
    let ruleChip = '';
    if (r.state === 'deuce') {
      ruleChip = `<div style="display:inline-block;background:#dc2626;color:#fff;font-size:10px;font-weight:900;padding:2px 8px;border-radius:999px;margin-bottom:4px;"><i class="fa-solid fa-fire"></i> DEUCE (WIN BY 2)</div>`;
    } else if (r.state === 'match_point' || r.state === 'set_point') {
      ruleChip = `<div style="display:inline-block;background:#facc15;color:#291F6C;font-size:10px;font-weight:900;padding:2px 8px;border-radius:999px;margin-bottom:4px;"><i class="fa-solid fa-bolt"></i> ${esc(r.label)}</div>`;
    } else if (r.is_rubber) {
      ruleChip = `<div style="display:inline-block;background:#dc2626;color:#fff;font-size:10px;font-weight:900;padding:2px 8px;border-radius:999px;margin-bottom:4px;">RUBBER SET • 15 PTS</div>`;
    }
    arenaCenter = `<div class="pmc-arena-center">
      ${ruleChip}
      <div style="font-size:10.5px;color:${VolleyApp.isWomen(category) ? '#be185d' : '#0057A5'};font-weight:800;margin-bottom:4px;">● SET ${curSet} BERLANGSUNG (TARGET ${r.target})</div>
      <div class="pmc-arena-live-score">${serving === 'A' ? `<img src="${window.VOLLEY_BASE}/uploads/mikasaV200W.gif" alt="Serve" style="width:22px;height:22px;vertical-align:middle;margin-right:6px;border-radius:50%;">` : ''}${scoreA}<span class="sep">:</span>${scoreB}${serving === 'B' ? `<img src="${window.VOLLEY_BASE}/uploads/mikasaV200W.gif" alt="Serve" style="width:22px;height:22px;vertical-align:middle;margin-left:6px;border-radius:50%;">` : ''}</div>
      <a href="${window.VOLLEY_BASE}/scoreboard.php?match_id=${m.id}" target="_blank" style="display:inline-block;margin-top:6px;font-size:10.5px;color:${VolleyApp.isWomen(category) ? '#be185d' : '#0057A5'};font-weight:700;text-decoration:underline;"><i class="fa-solid fa-tv"></i> Buka Layar TV</a>
    </div>`;
  } else if (status === 'finished') {
    arenaCenter = `<div class="pmc-arena-center" style="color:${VolleyApp.isWomen(category) ? '#be185d' : '#312783'};"><i class="fa-solid fa-trophy" style="color:#eab308;"></i> PERTANDINGAN SELESAI <i class="fa-solid fa-trophy" style="color:#eab308;"></i></div>`;
  } else {
    const dtTxt = m.match_datetime ? String(m.match_datetime).slice(11, 16) + ' WIB' : 'JADWAL';
    arenaCenter = `<div class="pmc-arena-center" style="color:${VolleyApp.isWomen(category) ? '#be185d' : '#0057A5'};"><i class="fa-regular fa-clock"></i> ${esc(dtTxt)}</div>`;
  }

  // Bottom SET cards (3 for BO3, 5 for BO5)
  let setsHtml = '';
  for (let i = 0; i < bo; i++) {
    const s = setScores[i];
    const isCur = (status === 'live' && (i + 1) === curSet && !s);
    let scoreContent = '0-0';
    if (s) {
      const aW = Number(s.a) > Number(s.b);
      const bW = Number(s.b) > Number(s.a);
      scoreContent = `<span class="${aW ? 'win' : ''}">${s.a}</span>-<span class="${bW ? 'win' : ''}">${s.b}</span>`;
    } else if (isCur) {
      scoreContent = `<span style="color:#00A9E8;">${scoreA}-${scoreB}</span>`;
    }
    setsHtml += `<div class="pmc-set-box ${isCur ? 'is-current' : ''}">
      <div class="pmc-set-head">SET ${i + 1}</div>
      <div class="pmc-set-score">${scoreContent}</div>
    </div>`;
  }

  const pinkCls = VolleyApp.isWomen(category) ? 'theme-pink' : '';
  return `<div class="pmc-card ${pinkCls}">
    <div class="pmc-meta-bar">
      <span>MATCH: ${m.match_no} (BO${bo})</span>
      <span class="pmc-meta-center">${esc(category)} - ${esc(division)}</span>
      <span class="pmc-status-txt ${status}"><span class="dot"></span> ${statusLabel}</span>
    </div>

    <div class="pmc-teams-bar">
      <div class="pmc-team-side">
        <span class="pmc-team-title">${esc(m.team_a_name)}</span>
        ${renderLogo(logoA, m.team_a_code, 34)}
      </div>
      <div class="pmc-vs-sets"><span class="${aWonMatch ? 'win' : ''}">${setsA}</span><small>vs</small><span class="${bWonMatch ? 'win' : ''}">${setsB}</span></div>
      <div class="pmc-team-side right">
        ${renderLogo(logoB, m.team_b_code, 34)}
        <span class="pmc-team-title">${esc(m.team_b_name)}</span>
      </div>
    </div>

    <div class="pmc-arena-box">
      ${renderLogo(logoA, m.team_a_code, 38)}
      ${arenaCenter}
      ${renderLogo(logoB, m.team_b_code, 38)}
    </div>

    <div class="pmc-sets-grid" style="grid-template-columns:repeat(${bo},1fr);">
      ${setsHtml}
    </div>

    <div class="pmc-foot">
      <span><i class="fa-solid fa-location-dot"></i> ${esc(m.venue || defaultVenue || '')} | Fase: ${esc(m.round_name)}</span>
      ${m.match_datetime ? `<span>${esc(String(m.match_datetime).slice(0, 10))}</span>` : ''}
    </div>
  </div>`;
}

function renderLiveFeedView() {
  const { esc } = VolleyApp;
  const container = document.getElementById('pub-match-groups');
  const filterTid = parseInt(document.getElementById('pub-tourney-select').value, 10) || 0;

  const groupsHtml = [];
  pubTournaments.forEach(t => {
    if (filterTid > 0 && Number(t.id) !== filterTid) return;
    const matchItems = [];
    (t.phases || []).forEach(p => {
      (p.matches || []).forEach(m => {
        if (filterDate && String(m.match_datetime || '').slice(0, 10) !== filterDate) return;
        matchItems.push({ m, p });
      });
    });
    if (!matchItems.length) return;

    // Sort: live first, then finished, then scheduled
    const order = { live: 0, finished: 1, scheduled: 2 };
    matchItems.sort((a, b) => {
      const sa = (liveFeedMap[a.m.id]?.status) || a.m.status;
      const sb = (liveFeedMap[b.m.id]?.status) || b.m.status;
      if ((order[sa] ?? 9) !== (order[sb] ?? 9)) return (order[sa] ?? 9) - (order[sb] ?? 9);
      return Number(a.m.match_no) - Number(b.m.match_no);
    });

    const isCol = Boolean(collapsedGroups[t.id]);
    const tPink = VolleyApp.isWomen(t.division) ? 'theme-pink' : '';
    groupsHtml.push(`<div class="pub-tgroup-card ${tPink} ${isCol ? 'collapsed' : ''}" id="tgroup-${t.id}">
      <div class="pub-tgroup-head" onclick="toggleGroupCollapse(${t.id})">
        <span class="pub-tgroup-title">${esc(t.name)}</span>
        <span class="pub-tgroup-toggle" id="tgroup-btn-${t.id}">${isCol ? '+' : '−'}</span>
      </div>
      <div class="pub-tgroup-body">
        ${matchItems.map(({ m, p }) => renderMatchCard(m, t.name, p.best_of, p.category, p.division, t.venue)).join('')}
      </div>
    </div>`);
  });

  if (!groupsHtml.length) {
    container.innerHTML = `<div class="card"><div class="empty-state">
      <strong>Tidak ada pertandingan pada ${filterDate ? formatDateLabel(filterDate) : 'filter ini'}</strong>
      <button type="button" class="btn btn-primary btn-sm" style="margin-top:10px;" onclick="toggleShowAllDates()">Tampilkan Semua Pertandingan</button>
    </div></div>`;
    return;
  }
  container.innerHTML = groupsHtml.join('');
}

async function pollLiveFeed() {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/public.php?type=livescore&t=' + Date.now());
    const json = await res.json();
    const map = {};
    [...(json.live || []), ...(json.upcoming || []), ...(json.recent || [])].forEach(item => {
      map[Number(item.id)] = item;
    });
    liveFeedMap = map;
    document.getElementById('pub-live-clock').textContent = 'Update: ' + new Date(json.updated_at || Date.now()).toLocaleTimeString('id-ID');
    if (pubTab === 'live' && pubTournaments.length) {
      renderLiveFeedView();
    }
  } catch (err) {
    document.getElementById('pub-live-clock').textContent = 'Offline';
  }
}

async function loadPubTournaments() {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/public.php?type=tournaments&t=' + Date.now());
    const json = await res.json();
    pubTournaments = json.tournaments || [];
    const sel = document.getElementById('pub-tourney-select');
    sel.innerHTML = '<option value="0">Semua Turnamen</option>' +
      pubTournaments.map(t => `<option value="${t.id}">${VolleyApp.esc(t.name)}</option>`).join('');
    if (INITIAL_TID && pubTournaments.some(t => Number(t.id) === INITIAL_TID)) {
      sel.value = INITIAL_TID;
    }
    renderCurrentTab();
  } catch (err) {
    document.getElementById('pub-match-groups').innerHTML = `<div class="card"><div class="empty-state"><strong>Database belum siap</strong>Buka <a href="${window.VOLLEY_BASE}/setup.php" style="color:#0057A5;font-weight:700;">setup.php</a> untuk install otomatis.</div></div>`;
  }
}

async function loadPubTeams() {
  const box = document.getElementById('tab-other-container');
  box.innerHTML = '<div class="card"><div class="empty-state">Memuat daftar tim...</div></div>';
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/public.php?type=teams&t=' + Date.now());
    const json = await res.json();
    pubTeams = json.teams || [];
    pubTeamsLoaded = true;
    renderOtherTab();
  } catch (err) {
    box.innerHTML = '<div class="card"><div class="empty-state">Gagal memuat daftar tim.</div></div>';
  }
}

function openPublicTeamRoster(teamId) {
  const { esc, renderLogo, renderJerseys, isWomen } = VolleyApp;
  const t = pubTeams.find(x => Number(x.id) === Number(teamId));
  if (!t) return;
  const pink = isWomen(t.category);
  const modalBox = document.getElementById('pub-roster-box');
  modalBox.classList.toggle('roster-modal-pink', pink);
  document.getElementById('pub-roster-title').textContent = `👥 Roster — ${t.name} [${t.code}]`;

  const players = t.players || [];
  const officials = t.officials || [];

  const playersHtml = players.length
    ? `<div class="table-scroll"><table class="data-table" style="min-width:0;width:100%;">
        <thead><tr><th style="width:48px;" class="text-center">No</th><th>Nama Pemain</th><th style="width:70px;" class="text-center">Pos</th></tr></thead>
        <tbody>${players.map(p => `<tr>
          <td class="text-center" style="font-weight:900;">${esc(p.jersey_no)}</td>
          <td>
            <div style="font-weight:800;color:${pink ? '#9d174d' : '#312783'};">${esc(p.full_name)}${Number(p.is_captain) === 1 ? '<span class="cap-pill">C</span>' : ''}</div>
            ${p.jersey_name ? `<div style="font-size:11px;color:#64748b;">Nama Jersey: ${esc(p.jersey_name)}</div>` : ''}
          </td>
          <td class="text-center"><span class="badge ${pink ? 'badge-putri' : 'badge-indigo'}">${esc(p.position || '-')}</span></td>
        </tr>`).join('')}</tbody>
      </table></div>`
    : '<div class="empty-state" style="padding:18px;">Belum ada daftar pemain yang diinput untuk tim ini.</div>';

  const officialsHtml = officials.length
    ? `<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:6px;">
        ${officials.map(o => `<div style="background:${pink ? '#fdf2f8' : '#f2f9fe'};border:1px solid ${pink ? '#fbcfe8' : '#cde4f5'};border-radius:9px;padding:6px 10px;font-size:12px;">
          <strong style="color:${pink ? '#be185d' : '#0057A5'};">${esc(o.bench || o.role)}:</strong> ${esc(o.full_name)}
        </div>`).join('')}
      </div>`
    : '<div style="font-size:12px;color:#64748b;">Belum ada data ofisial.</div>';

  document.getElementById('pub-roster-body').innerHTML = `
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid #e2e8f0;margin-bottom:14px;">
      <div style="display:flex;align-items:center;gap:12px;">
        ${renderLogo(t.logo, t.code, 54)}
        <div>
          <div style="font-size:17px;font-weight:900;color:${pink ? '#9d174d' : '#312783'};">${esc(t.name)}</div>
          <div style="display:flex;gap:6px;margin-top:4px;flex-wrap:wrap;">
            <span class="badge badge-indigo">${esc(t.division)}</span>
            <span class="badge ${pink ? 'badge-putri' : 'badge-putra'}">${esc(t.category)}</span>
            <span class="badge badge-aktif">${players.length} Pemain</span>
          </div>
        </div>
      </div>
      ${renderJerseys(t.jersey_color_1, t.jersey_color_2, t.jersey_color_3)}
    </div>

    <div style="font-size:12.5px;font-weight:800;text-transform:uppercase;color:${pink ? '#9d174d' : '#312783'};margin-bottom:8px;"><i class="fa-solid fa-volleyball"></i> Daftar Pemain (${players.length})</div>
    ${playersHtml}

    <div style="font-size:12.5px;font-weight:800;text-transform:uppercase;color:${pink ? '#9d174d' : '#312783'};margin:16px 0 4px;"><i class="fa-solid fa-user-tie"></i> Ofisial &amp; Pelatih (${officials.length})</div>
    ${officialsHtml}
  `;

  VolleyApp.openModal('pub-roster-modal');
}

function renderOtherTab() {
  const { esc, renderLogo, renderJerseys, formatDateTimeShort } = VolleyApp;
  const box = document.getElementById('tab-other-container');

  if (pubTab === 'tim') {
    if (!pubTeams.length) { box.innerHTML = '<div class="card"><div class="empty-state">Belum ada tim terdaftar.</div></div>'; return; }
    // Desktop Table + Mobile Clean Cards
    const desktopRows = pubTeams.map(t => `<tr class="${VolleyApp.isWomen(t.category) ? 'row-pink' : ''}" style="cursor:pointer;" onclick="openPublicTeamRoster(${t.id})">
      <td style="font-weight:900;color:var(--indigo);">${esc(t.code)}</td>
      <td><div class="cell-entity">${renderLogo(t.logo, t.code, 34)}<span>${esc(t.name)}</span></div></td>
      <td class="text-center"><span class="badge badge-indigo">${esc(t.division)}</span></td>
      <td class="text-center"><span class="badge ${VolleyApp.isWomen(t.category) ? 'badge-putri' : 'badge-putra'}">${esc(t.category)}</span></td>
      <td class="text-center">${renderJerseys(t.jersey_color_1, t.jersey_color_2, t.jersey_color_3)}</td>
      <td class="text-center"><span class="badge badge-aktif">${t.player_count}</span> / <span class="badge badge-indigo">${t.official_count}</span></td>
      <td class="text-center"><button type="button" class="btn btn-outline btn-sm" onclick="event.stopPropagation();openPublicTeamRoster(${t.id})"><i class="fa-solid fa-users"></i> Lihat Pemain</button></td>
    </tr>`).join('');

    const mobileCards = pubTeams.map(t => {
      const pink = VolleyApp.isWomen(t.category);
      return `<div class="pub-mteam-card clickable ${pink ? 'theme-pink' : ''}" onclick="openPublicTeamRoster(${t.id})">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
          <div style="display:flex;align-items:center;gap:10px;min-width:0;">
            ${renderLogo(t.logo, t.code, 42)}
            <div style="min-width:0;">
              <div style="font-weight:900;font-size:14px;color:${pink ? '#9d174d' : '#312783'};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(t.name)}</div>
              <div style="font-size:11.5px;font-weight:700;color:#4b5d8c;">[${esc(t.code)}] • ${esc(t.division)}</div>
            </div>
          </div>
          <span class="badge ${pink ? 'badge-putri' : 'badge-indigo'}" style="font-size:10.5px;">Lihat →</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:10px;padding-top:8px;border-top:1px solid #eef2f6;">
          <div style="display:flex;align-items:center;gap:6px;">
            <span class="badge ${pink ? 'badge-putri' : 'badge-putra'}">${esc(t.category)}</span>
            <span class="badge badge-aktif">${t.player_count} Pemain</span>
          </div>
          ${renderJerseys(t.jersey_color_1, t.jersey_color_2, t.jersey_color_3)}
        </div>
      </div>`;
    }).join('');

    box.innerHTML = `
      <div class="card pub-desktop-only"><div class="table-scroll"><table class="data-table">
        <thead><tr><th>Kode</th><th>Nama Tim</th><th class="text-center">Divisi</th><th class="text-center">Kategori</th><th class="text-center">Jersey</th><th class="text-center">Pemain / Official</th><th class="text-center">Roster</th></tr></thead>
        <tbody>${desktopRows}</tbody>
      </table></div></div>
      <div class="pub-mobile-only pub-mteam-grid">${mobileCards}</div>
    `;
    return;
  }

  const selTid = parseInt(document.getElementById('pub-tourney-select').value, 10) || 0;
  const listT = selTid > 0 ? pubTournaments.filter(x => Number(x.id) === selTid) : pubTournaments;
  if (!listT.length) { box.innerHTML = '<div class="card"><div class="empty-state">Belum ada turnamen tersedia.</div></div>'; return; }

  if (pubTab === 'klasemen') {
    const html = [];
    listT.forEach(t => (t.phases || []).filter(p => p.phase_type === 'group').forEach(p => {
      const bestOf = Number(p.best_of) || 3;
      const dKeys = bestOf === 5 ? ['3-0','3-1','3-2','2-3','1-3','0-3'] : ['2-0','2-1','1-2','0-2'];
      (p.groups || []).forEach(g => {
        html.push(`<div class="phase-section-card ${VolleyApp.isWomen(p.category) ? 'theme-pink' : ''}">
          <div class="phase-royal-head"><div><h3>${esc(g.name)}</h3><div class="phase-royal-sub">${esc(t.name)} • ${esc(p.division)} • ${esc(p.category)} • BO${bestOf}</div></div></div>
          <div class="phase-body">
            <div class="pub-swipe-hint">← Geser tabel ke samping untuk detail lengkap →</div>
            <div class="table-scroll"><table class="standings-table standings-sticky">
              <thead>
                <tr><th rowspan="2">Rank</th><th rowspan="2" class="left sticky-col">Team</th><th colspan="3">Matches</th><th colspan="${dKeys.length}">Details</th><th rowspan="2">Points</th><th colspan="3">Sets</th><th colspan="3">Scores</th></tr>
                <tr><th>T</th><th>W</th><th>L</th>${dKeys.map(k => `<th>${k}</th>`).join('')}<th>W</th><th>L</th><th>Ratio</th><th>W</th><th>L</th><th>Ratio</th></tr>
              </thead>
              <tbody>
                ${(g.standings || []).map(r => `<tr>
                  <td style="font-weight:800;">${r.rank}</td>
                  <td class="left sticky-col"><div class="cell-entity">${renderLogo(r.logo, r.team_code, 26)}<span>${esc(r.team_name)} <span style="color:var(--royal);font-size:11px;">[${esc(r.team_code)}]</span></span></div></td>
                  <td>${r.played}</td><td style="color:#16a34a;font-weight:800;">${r.won}</td><td style="color:#dc2626;font-weight:800;">${r.lost}</td>
                  ${dKeys.map(k => `<td>${(r.details && r.details[k]) || 0}</td>`).join('')}
                  <td class="pts-cell">${r.points}</td>
                  <td>${r.sets_won}</td><td>${r.sets_lost}</td><td>${r.set_ratio}</td>
                  <td>${r.score_won}</td><td>${r.score_lost}</td><td>${r.score_ratio}</td>
                </tr>`).join('')}
              </tbody>
            </table></div>
          </div>
        </div>`);
      });
    }));
    box.innerHTML = html.join('') || '<div class="card"><div class="empty-state">Belum ada Klasemen Pool.</div></div>';
    return;
  }

  if (pubTab === 'bagan') {
    const html = [];
    listT.forEach(t => (t.phases || []).filter(p => p.phase_type === 'knockout').forEach(p => {
      html.push(`<div class="phase-section-card ${VolleyApp.isWomen(p.category) ? 'theme-pink' : ''}">
        <div class="phase-royal-head"><div><h3><i class="fa-solid fa-trophy"></i> ${esc(p.name)}</h3><div class="phase-royal-sub">${esc(t.name)} • ${esc(p.division)} • ${esc(p.category)} • BO${p.best_of}</div></div></div>
        <div class="phase-body">
          <div class="pub-swipe-hint">← Geser bagan ke samping untuk melihat semua babak →</div>
          <div class="bracket-scroll"><div class="bracket-grid">
            ${(p.rounds || []).map(rnd => `<div class="bracket-round">
              <div class="bracket-round-title">${esc(rnd.round_name)}</div>
              <div class="bracket-round-matches">
                ${rnd.matches.map(m => {
                  const aWin = m.status === 'finished' && m.winner_side === 'A';
                  const bWin = m.status === 'finished' && m.winner_side === 'B';
                  return `<div class="bracket-match ${m.status === 'live' ? 'is-live' : ''}" data-finished="${m.status === 'finished' ? '1' : '0'}">
                    <div class="bracket-match-meta"><span>Match #${m.match_no}</span><span>${m.status === 'live' ? '● LIVE' : (m.status === 'finished' ? 'SELESAI' : 'TERJADWAL')}</span></div>
                    <div class="bracket-team ${aWin ? 'winner' : ''}"><div class="bracket-team-left"><span class="bracket-seed">${esc(m.team_a_seed||'')}</span><span class="bracket-team-name">${esc(m.team_a_name)}</span></div><span class="bracket-score">${m.status === 'live' ? m.live_score_a : m.sets_won_a}</span></div>
                    <div class="bracket-team ${bWin ? 'winner' : ''}"><div class="bracket-team-left"><span class="bracket-seed">${esc(m.team_b_seed||'')}</span><span class="bracket-team-name">${esc(m.team_b_name)}</span></div><span class="bracket-score">${m.status === 'live' ? m.live_score_b : m.sets_won_b}</span></div>
                  </div>`;
                }).join('')}
              </div>
            </div>`).join('')}
          </div></div>
        </div>
      </div>`);
    }));
    box.innerHTML = html.join('') || '<div class="card"><div class="empty-state">Belum ada Bagan Knockout.</div></div>';
    requestAnimationFrame(() => VolleyApp.drawBracketLines());
    return;
  }

  // Jadwal & Hasil — Sleek Cards on Mobile, Clean Table on Desktop!
  const allItems = [];
  listT.forEach(t => (t.phases || []).forEach(p => (p.matches || []).forEach(m => {
    allItems.push({ m, p, t });
  })));

  if (!allItems.length) {
    box.innerHTML = '<div class="card"><div class="empty-state">Belum ada jadwal pertandingan.</div></div>';
    return;
  }

  const desktopRows = allItems.map(({ m, p, t }) => {
    const sets = (m.set_scores || []).map(s => `[${s.a}-${s.b}]`).join(' ');
    const pink = VolleyApp.isWomen(p.category);
    return `<tr class="${pink ? 'row-pink' : ''}">
      <td style="text-align:center;"><span class="match-no-badge">${m.match_no}</span></td>
      <td style="text-align:center;white-space:nowrap;font-weight:600;">${formatDateTimeShort(m.match_datetime)}</td>
      <td style="text-align:center;"><strong>${esc(m.round_name)}</strong><br><span style="font-size:12px;color:#4b5d8c;">${esc(t.name)}</span></td>
      <td>
        <div class="match-versus-row">
          <span class="match-team-name">${esc(m.team_a_name)} <span class="match-team-code">[${esc(m.team_a_code)}]</span></span>
          ${renderLogo(m.team_a_logo, m.team_a_code, 28)}
          <span class="score-box-btn ${m.status === 'live' ? 'live' : (m.winner_side === 'A' ? 'win' : '')}">${m.sets_won_a}</span>
          <span style="color:#dc2626;font-weight:900;">VS</span>
          <span class="score-box-btn ${m.status === 'live' ? 'live' : (m.winner_side === 'B' ? 'win' : '')}">${m.sets_won_b}</span>
          ${renderLogo(m.team_b_logo, m.team_b_code, 28)}
          <span class="match-team-name"><span class="match-team-code">[${esc(m.team_b_code)}]</span> ${esc(m.team_b_name)}</span>
        </div>
        ${sets ? `<div class="score-sets-line">${esc(sets)}</div>` : ''}
      </td>
    </tr>`;
  }).join('');

  const mobileCards = allItems.map(({ m, p, t }) => {
    const pink = VolleyApp.isWomen(p.category);
    const live = liveFeedMap[Number(m.id)];
    const status = live ? live.status : m.status;
    const setsA = live ? live.team_a.sets : Number(m.sets_won_a || 0);
    const setsB = live ? live.team_b.sets : Number(m.sets_won_b || 0);
    const setScores = (live && live.set_scores) ? live.set_scores : (m.set_scores || []);
    const aWin = status === 'finished' && setsA > setsB;
    const bWin = status === 'finished' && setsB > setsA;
    const statusTxt = status === 'live' ? 'LIVE' : (status === 'finished' ? 'SELESAI' : 'JADWAL');
    const stCls = status === 'live' ? 'badge-live' : (status === 'finished' ? 'badge-selesai' : 'badge-akan');
    const setsChips = setScores.map(s => `<span class="ps-chip">${s.a}-${s.b}</span>`).join('');

    return `<div class="pub-sched-card ${pink ? 'theme-pink' : ''}">
      <div class="pub-sched-head">
        <span>#${m.match_no} • ${esc(m.round_name)} • ${formatDateTimeShort(m.match_datetime)}</span>
        <span class="badge ${stCls}" style="font-size:9.5px;padding:2px 7px;">${status === 'live' ? '<span class="dot-live"></span> ' : ''}${statusTxt}</span>
      </div>
      <div class="pub-sched-tourney">${esc(t.name)}</div>
      <div class="pub-sched-vs">
        <div class="pub-sched-team left">
          <span class="pub-sched-name">${esc(m.team_a_name)}</span>
          ${renderLogo(m.team_a_logo, m.team_a_code, 28)}
        </div>
        <div class="pub-sched-score">
          <span class="ps-num ${aWin ? 'win' : (status === 'live' ? 'live' : '')}">${setsA}</span>
          <span class="ps-sep">-</span>
          <span class="ps-num ${bWin ? 'win' : (status === 'live' ? 'live' : '')}">${setsB}</span>
        </div>
        <div class="pub-sched-team right">
          ${renderLogo(m.team_b_logo, m.team_b_code, 28)}
          <span class="pub-sched-name">${esc(m.team_b_name)}</span>
        </div>
      </div>
      ${setsChips ? `<div class="pub-sched-sets">${setsChips}</div>` : ''}
    </div>`;
  }).join('');

  box.innerHTML = `
    <div class="card pub-desktop-only"><div class="table-scroll"><table class="schedule-table">
      <thead><tr><th>No</th><th>Waktu</th><th>Babak / Turnamen</th><th>Pertandingan &amp; Skor</th></tr></thead>
      <tbody>${desktopRows}</tbody>
    </table></div></div>
    <div class="pub-mobile-only pub-sched-list">${mobileCards}</div>
  `;
}

document.addEventListener('DOMContentLoaded', () => {
  updateDateUI();
  loadPubTournaments();
  pollLiveFeed();
  setInterval(pollLiveFeed, 2000);
});
</script>
</body>
</html>
