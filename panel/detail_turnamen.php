<?php
$pageTitle = 'Detail & Fase Turnamen';
$activeNav = 'turnamen';
require __DIR__ . '/includes/header.php';

$tournamentId = (int)($_GET['id'] ?? 0);
if ($tournamentId <= 0) {
    echo '<div class="card"><div class="empty-state"><strong>Turnamen tidak ditemukan</strong><a href="turnamen.php" class="btn btn-primary btn-sm" style="margin-top:10px;">← Kembali ke List Turnamen</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
?>

<div style="margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
  <a href="<?= $basePrefix ?>/panel/turnamen.php" class="btn btn-outline btn-sm">← Kembali ke List Turnamen</a>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="<?= $basePrefix ?>/index.php?tournament_id=<?= $tournamentId ?>" target="_blank" class="btn btn-outline btn-sm"><i class="fa-solid fa-globe"></i> Lihat di Public Page</a>
  </div>
</div>

<!-- Tournament Banner Header -->
<div id="tourney-header" class="tourney-banner">
  <span style="color:#64748b;">Memuat detail turnamen...</span>
</div>

<!-- Section Title + Create Phase Button -->
<div class="page-head">
  <div>
    <h2 class="page-title" style="font-size:19px;">Daftar Fase Turnamen</h2>
    <p class="page-subtitle">Buat fase Group (bisa banyak pool) atau Knockout (maks. 1 fase gugur per turnamen).</p>
  </div>
  <button type="button" class="btn btn-primary btn-pill" onclick="togglePhaseForm(true)">+ Buat Fase Baru</button>
</div>

<!-- Inline Collapsible Create Phase Card (Screenshot 4) -->
<div id="phase-form-card" class="phase-form-card" style="display:none;">
  <div class="phase-form-head">
    <span>+ Buat Fase / Babak Baru</span>
    <button type="button" class="modal-close" onclick="togglePhaseForm(false)">&times;</button>
  </div>
  <div class="phase-form-body">
    <div class="form-grid-2">
      <div class="form-group">
        <label class="form-label">Kategori Turnamen <span class="req">*</span></label>
        <select id="pf-category" class="form-control">
          <option value="Putra">Putra (Man)</option>
          <option value="Putri">Putri (Women)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Divisi / Kelompok Umur (KU) <span class="req">*</span></label>
        <select id="pf-division" class="form-control" onchange="onDivisionChange()">
          <option value="Senior">Senior</option>
          <option value="Youth">Youth</option>
          <option value="Junior">Junior</option>
          <option value="U-15">U-15</option>
          <option value="U-17">U-17</option>
          <option value="CUSTOM">Lainnya / Ketik KU Manual...</option>
        </select>
        <input type="text" id="pf-division-custom" class="form-control" placeholder="Ketik KU manual (contoh: U-19, Master)..." style="display:none;margin-top:8px;">
      </div>
    </div>

    <div class="form-grid-2">
      <div class="form-group">
        <label class="form-label">Tipe Fase</label>
        <select id="pf-type" class="form-control" onchange="onPhaseTypeChange()">
          <option value="group">Fase Group (Pool)</option>
          <option value="knockout" id="opt-knockout">Knockout (Sistem Gugur — Maks. 1x)</option>
        </select>
        <div id="knockout-exists-note" style="display:none;font-size:12px;color:#dc2626;font-weight:700;margin-top:6px;">
          ⚠️ Fase Knockout sudah ada di turnamen ini (hanya dapat dibuat 1 kali).
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Format / Winning Set <span class="req">*</span></label>
        <select id="pf-bestof" class="form-control">
          <option value="3">Best of 3 (2 Winning Sets)</option>
          <option value="5">Best of 5 (3 Winning Sets)</option>
        </select>
      </div>
    </div>

    <!-- GROUP BUILDER -->
    <div id="builder-group">
      <div class="card" style="background:#f8fafc;border:1px solid #e2e8f0;padding:16px;margin-bottom:16px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
          <div class="group-tabs-bar" id="group-tabs-bar" style="margin-bottom:0;"></div>
          <button type="button" class="btn btn-primary btn-sm" onclick="addNewGroupTab()">+ Tambah Group Lain</button>
        </div>
        <div class="form-grid-2">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Nama Group Aktif</label>
            <input type="text" id="active-group-name" class="form-control" placeholder="Cth: Group A / Pool Barat" oninput="updateActiveGroupMeta()">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Inisial Kode Group (contoh: A → A1, A2, A3)</label>
            <div style="display:flex;gap:8px;">
              <input type="text" id="active-group-init" class="form-control" maxlength="5" placeholder="A" oninput="updateActiveGroupInit()">
              <button type="button" class="btn btn-danger btn-sm" onclick="removeActiveGroupTab()" title="Hapus Group Aktif">Hapus</button>
            </div>
          </div>
        </div>
      </div>

      <div style="font-size:13px;font-weight:800;margin-bottom:8px;color:#0f172a;">Daftar Tim Peserta</div>
      <div class="table-scroll">
        <table class="data-table" style="min-width:520px;">
          <thead>
            <tr>
              <th style="width:120px;">ID / Kode</th>
              <th>Nama Tim Peserta</th>
              <th style="width:80px;" class="text-center">Action</th>
            </tr>
          </thead>
          <tbody id="group-teams-tbody"></tbody>
        </table>
      </div>
      <button type="button" class="btn btn-outline" style="width:100%;margin-top:10px;border-style:dashed;" onclick="addGroupTeamRow()">+ TAMBAH BARIS TIM</button>
    </div>

    <!-- KNOCKOUT BUILDER -->
    <div id="builder-knockout" style="display:none;">
      <div class="card" style="background:#f8fafc;border:1px solid #e2e8f0;padding:16px;margin-bottom:16px;">
        <div class="form-grid-2" style="align-items:end;">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Jumlah Tim / Besar Bagan Knockout <span class="req">*</span></label>
            <input type="number" id="ko-size" class="form-control" min="2" max="64" value="8" onchange="buildKnockoutSlots()">
            <div style="font-size:11.5px;color:#64748b;margin-top:5px;">Contoh: 4 (Semi Final), 8 (8 Besar), 16 (16 Besar), 32 (32 Besar).</div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-sm" onclick="setKoSize(4)">4 Besar</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="setKoSize(8)">8 Besar</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="setKoSize(16)">16 Besar</button>
          </div>
        </div>
      </div>

      <div style="font-size:13px;font-weight:800;margin-bottom:8px;color:#0f172a;">Daftar Tim Knockout (<span id="ko-count-label">8</span> Tim)</div>
      <div class="table-scroll">
        <table class="data-table" style="min-width:520px;">
          <thead>
            <tr>
              <th style="width:100px;">Slot</th>
              <th>Nama Tim Peserta</th>
            </tr>
          </thead>
          <tbody id="ko-teams-tbody"></tbody>
        </table>
      </div>
    </div>

    <div style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap;">
      <button type="button" class="btn btn-primary" id="btn-save-phase" onclick="submitPhase()">Simpan &amp; Generate Jadwal</button>
      <button type="button" class="btn btn-outline" onclick="togglePhaseForm(false)">✕ Batal</button>
    </div>
  </div>
</div>

<!-- Shared datalist of teams for quick selection or manual input -->
<datalist id="teams-datalist"></datalist>

<!-- Rendered Phases Container -->
<div id="phases-container"></div>

<script>
const TOURNAMENT_ID = <?= $tournamentId ?>;
let tournamentData = null;
let teamsMaster = [];
let openScoreMatchId = null;

// Group Builder State
let formGroups = [];
let activeGroupIdx = 0;

// Knockout Builder State
let formKoTeams = [];

function togglePhaseForm(show) {
  const el = document.getElementById('phase-form-card');
  el.style.display = show ? 'block' : 'none';
  if (show) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

function onDivisionChange() {
  const val = document.getElementById('pf-division').value;
  document.getElementById('pf-division-custom').style.display = (val === 'CUSTOM') ? 'block' : 'none';
}

function onPhaseTypeChange() {
  const type = document.getElementById('pf-type').value;
  document.getElementById('builder-group').style.display = (type === 'group') ? 'block' : 'none';
  document.getElementById('builder-knockout').style.display = (type === 'knockout') ? 'block' : 'none';
  if (type === 'knockout' && !formKoTeams.length) {
    buildKnockoutSlots();
  }
}

function initGroupBuilder() {
  formGroups = [{
    name: 'Pool A',
    initial_code: 'A',
    teams: [
      { seed_code: 'A1', team_name: '' },
      { seed_code: 'A2', team_name: '' },
      { seed_code: 'A3', team_name: '' }
    ]
  }];
  activeGroupIdx = 0;
  renderGroupBuilder();
}

function renderGroupBuilder() {
  const tabsBar = document.getElementById('group-tabs-bar');
  tabsBar.innerHTML = formGroups.map((g, i) => `
    <button type="button" class="group-tab-btn ${i === activeGroupIdx ? 'active' : ''}" onclick="switchGroupTab(${i})">
      ${VolleyApp.esc(g.name || ('Group ' + (i+1)))} (${g.teams.length})
    </button>
  `).join('');

  const cur = formGroups[activeGroupIdx];
  document.getElementById('active-group-name').value = cur.name;
  document.getElementById('active-group-init').value = cur.initial_code;

  const tbody = document.getElementById('group-teams-tbody');
  tbody.innerHTML = cur.teams.map((row, idx) => `
    <tr>
      <td>
        <input type="text" class="form-control" style="text-align:center;color:#dc2626;font-weight:800;padding:8px;"
               value="${VolleyApp.esc(row.seed_code)}"
               oninput="formGroups[${activeGroupIdx}].teams[${idx}].seed_code = this.value">
      </td>
      <td>
        <input type="text" list="teams-datalist" class="form-control" placeholder="Cari atau pilih nama tim..."
               value="${VolleyApp.esc(row.team_name)}"
               oninput="formGroups[${activeGroupIdx}].teams[${idx}].team_name = this.value">
      </td>
      <td class="text-center">
        <button type="button" class="btn-row-del" onclick="removeGroupTeamRow(${idx})">&times;</button>
      </td>
    </tr>
  `).join('');
}

function switchGroupTab(idx) {
  activeGroupIdx = idx;
  renderGroupBuilder();
}

function addNewGroupTab() {
  const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
  const nextIdx = formGroups.length;
  const init = letters[nextIdx] || ('G' + (nextIdx + 1));
  formGroups.push({
    name: 'Pool ' + init,
    initial_code: init,
    teams: [
      { seed_code: init + '1', team_name: '' },
      { seed_code: init + '2', team_name: '' },
      { seed_code: init + '3', team_name: '' }
    ]
  });
  activeGroupIdx = formGroups.length - 1;
  renderGroupBuilder();
}

function removeActiveGroupTab() {
  if (formGroups.length <= 1) {
    VolleyApp.toast('Minimal harus ada 1 Group.', 'error');
    return;
  }
  formGroups.splice(activeGroupIdx, 1);
  activeGroupIdx = Math.max(0, activeGroupIdx - 1);
  renderGroupBuilder();
}

function updateActiveGroupMeta() {
  const val = document.getElementById('active-group-name').value;
  formGroups[activeGroupIdx].name = val;
  const activeBtn = document.querySelectorAll('#group-tabs-bar .group-tab-btn')[activeGroupIdx];
  if (activeBtn) activeBtn.textContent = `${val || ('Group ' + (activeGroupIdx + 1))} (${formGroups[activeGroupIdx].teams.length})`;
}

function updateActiveGroupInit() {
  const init = document.getElementById('active-group-init').value.toUpperCase().trim() || 'A';
  formGroups[activeGroupIdx].initial_code = init;
  formGroups[activeGroupIdx].teams.forEach((t, i) => {
    t.seed_code = init + (i + 1);
  });
  renderGroupBuilder();
}

function addGroupTeamRow() {
  const cur = formGroups[activeGroupIdx];
  const init = cur.initial_code || 'A';
  cur.teams.push({ seed_code: init + (cur.teams.length + 1), team_name: '' });
  renderGroupBuilder();
}

function removeGroupTeamRow(idx) {
  const cur = formGroups[activeGroupIdx];
  if (cur.teams.length <= 2) {
    VolleyApp.toast('Minimal 2 tim dalam satu Group.', 'error');
    return;
  }
  cur.teams.splice(idx, 1);
  const init = cur.initial_code || 'A';
  cur.teams.forEach((t, i) => { t.seed_code = init + (i + 1); });
  renderGroupBuilder();
}

// Knockout Slots
function setKoSize(n) {
  document.getElementById('ko-size').value = n;
  buildKnockoutSlots();
}

function buildKnockoutSlots() {
  let size = parseInt(document.getElementById('ko-size').value, 10) || 8;
  size = Math.max(2, Math.min(64, size));
  document.getElementById('ko-size').value = size;
  document.getElementById('ko-count-label').textContent = size;

  const old = formKoTeams.slice();
  formKoTeams = [];
  for (let i = 0; i < size; i++) {
    formKoTeams.push({
      seed_code: 'K' + (i + 1),
      team_name: old[i] ? old[i].team_name : ''
    });
  }

  document.getElementById('ko-teams-tbody').innerHTML = formKoTeams.map((row, idx) => `
    <tr>
      <td><span class="badge badge-indigo" style="width:100%;justify-content:center;">${VolleyApp.esc(row.seed_code)}</span></td>
      <td>
        <input type="text" list="teams-datalist" class="form-control" placeholder="Pilih atau ketik nama tim ke-${idx + 1}..."
               value="${VolleyApp.esc(row.team_name)}"
               oninput="formKoTeams[${idx}].team_name = this.value">
      </td>
    </tr>
  `).join('');
}

async function submitPhase() {
  const btn = document.getElementById('btn-save-phase');
  const type = document.getElementById('pf-type').value;
  const category = document.getElementById('pf-category').value;
  const divSel = document.getElementById('pf-division').value;
  const division = (divSel === 'CUSTOM') ? (document.getElementById('pf-division-custom').value.trim() || 'Senior') : divSel;
  const bestOf = parseInt(document.getElementById('pf-bestof').value, 10) || 3;

  const payload = {
    tournament_id: TOURNAMENT_ID,
    phase_type: type,
    category,
    division,
    best_of: bestOf
  };

  if (type === 'group') {
    payload.groups = formGroups.map(g => ({
      name: g.name,
      initial_code: g.initial_code,
      teams: g.teams.map(t => ({ seed_code: t.seed_code, team_name: t.team_name }))
    }));
  } else {
    payload.knockout_size = parseInt(document.getElementById('ko-size').value, 10) || 8;
    payload.teams = formKoTeams.map(t => ({ seed_code: t.seed_code, team_name: t.team_name }));
  }

  btn.disabled = true;
  btn.textContent = 'Menyimpan & Generate...';
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/phases.php?action=create', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    VolleyApp.toast(json.message, 'success');
    togglePhaseForm(false);
    initGroupBuilder();
    formKoTeams = [];
    await loadTournamentDetail();
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Simpan & Generate Jadwal';
  }
}

async function deletePhase(phaseId, name) {
  if (!confirm(`Hapus fase "${name}" beserta seluruh grup, klasemen, dan jadwal pertandingannya?`)) return;
  const fd = new FormData();
  fd.append('id', phaseId);
  const res = await fetch(window.VOLLEY_BASE + '/api/phases.php?action=delete', { method: 'POST', body: fd });
  const json = await res.json();
  if (json.ok) {
    VolleyApp.toast(json.message, 'success');
    loadTournamentDetail();
  } else {
    VolleyApp.toast(json.message || 'Gagal menghapus fase', 'error');
  }
}

function toggleScoreEditor(matchId) {
  openScoreMatchId = (openScoreMatchId === matchId) ? null : matchId;
  renderPhases();
}

async function updateMatchMeta(matchId) {
  const dt = document.getElementById('dt-' + matchId)?.value || '';
  const venue = document.getElementById('vn-' + matchId)?.value || '';
  const res = await fetch(window.VOLLEY_BASE + '/api/matches.php?action=update_schedule', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: matchId, match_datetime: dt, venue })
  });
  const json = await res.json();
  VolleyApp.toast(json.message || 'Disimpan', json.ok ? 'success' : 'error');
}

async function saveInlineScores(matchId, bestOf) {
  const sets = [];
  for (let i = 1; i <= bestOf; i++) {
    const a = parseInt(document.getElementById(`sc-a-${matchId}-${i}`)?.value || '0', 10) || 0;
    const b = parseInt(document.getElementById(`sc-b-${matchId}-${i}`)?.value || '0', 10) || 0;
    sets.push({ a, b });
  }
  const res = await fetch(window.VOLLEY_BASE + '/api/matches.php?action=save_scores', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: matchId, sets })
  });
  const json = await res.json();
  if (json.ok) {
    VolleyApp.toast(json.message, 'success');
    openScoreMatchId = null;
    await loadTournamentDetail();
  } else {
    VolleyApp.toast(json.message || 'Gagal menyimpan skor', 'error');
  }
}

function renderMobileScheduleCard(m, bestOf, isPink) {
  const { esc, renderLogo, toDatetimeLocal } = VolleyApp;
  const scores = m.set_scores || [];
  const setsLine = scores.map(s => `[${s.a}-${s.b}]`).join(' ');
  const aWin = m.status === 'finished' && m.winner_side === 'A';
  const bWin = m.status === 'finished' && m.winner_side === 'B';
  const isLive = m.status === 'live';
  const isFinished = m.status === 'finished';
  const isOpen = !isFinished && openScoreMatchId === Number(m.id);

  let editorHtml = '';
  if (isOpen) {
    const boxes = [];
    for (let i = 1; i <= bestOf; i++) {
      const s = scores[i - 1] || { a: 0, b: 0 };
      boxes.push(`<div class="set-input-box" style="padding:5px 7px;">
        <span>S${i}</span>
        <input type="number" min="0" id="msc-a-${m.id}-${i}" value="${s.a}" style="width:42px;">
        <span>-</span>
        <input type="number" min="0" id="msc-b-${m.id}-${i}" value="${s.b}" style="width:42px;">
      </div>`);
    }
    editorHtml = `<div class="score-editor-panel" style="margin-top:8px;padding:10px;">
      <div class="score-editor-title">Input Skor Per Set (BO${bestOf})</div>
      <div class="score-editor-sets" style="gap:6px;">${boxes.join('')}</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:8px;">
        <input type="datetime-local" id="mdt-${m.id}" class="form-control" style="font-size:11px;padding:6px;" value="${esc(toDatetimeLocal(m.match_datetime))}" onchange="updateMatchMetaMobile(${m.id})">
        <input type="text" id="mvn-${m.id}" class="form-control" style="font-size:11px;padding:6px;" value="${esc(m.venue || '')}" placeholder="GOR / Venue" onchange="updateMatchMetaMobile(${m.id})">
      </div>
      <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap;">
        <button type="button" class="btn btn-primary btn-sm" onclick="saveInlineScoresMobile(${m.id}, ${bestOf})"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
        <button type="button" class="btn btn-outline btn-sm" onclick="toggleScoreEditor(${m.id})">Tutup</button>
      </div>
    </div>`;
  }

  return `<div class="pub-sched-card ${isPink ? 'theme-pink' : ''}">
    <div class="pub-sched-head">
      <span>#${m.match_no} • ${esc(m.round_name)}</span>
      <span>${esc(m.venue || '')}</span>
    </div>
    <div class="pub-sched-vs" style="padding:10px 8px 6px;">
      <div class="pub-sched-team left">
        <span class="pub-sched-name">${esc(m.team_a_name)}</span>
        ${renderLogo(m.team_a_logo, m.team_a_code, 26)}
      </div>
      <button type="button" class="pub-sched-score" style="background:none;border:none;cursor:${isFinished ? 'default' : 'pointer'};padding:0;" ${isFinished ? '' : `onclick="toggleScoreEditor(${m.id})"`} title="${isFinished ? 'Pertandingan selesai (terkunci)' : 'Tap untuk edit skor'}">
        <span class="ps-num ${aWin ? 'win' : (isLive ? 'live' : '')}">${isLive ? m.live_score_a : m.sets_won_a}</span>
        <span class="ps-sep">${isLive ? ':' : '-'}</span>
        <span class="ps-num ${bWin ? 'win' : (isLive ? 'live' : '')}">${isLive ? m.live_score_b : m.sets_won_b}</span>
      </button>
      <div class="pub-sched-team right">
        ${renderLogo(m.team_b_logo, m.team_b_code, 26)}
        <span class="pub-sched-name">${esc(m.team_b_name)}</span>
      </div>
    </div>
    ${setsLine ? `<div style="text-align:center;font-size:11px;font-weight:700;color:#4b5d8c;margin-bottom:6px;">${esc(setsLine)}</div>` : ''}
    <div style="display:flex;gap:6px;padding:0 8px 8px;">
      ${isFinished
        ? `<span class="badge badge-selesai" style="flex:1;justify-content:center;padding:6px 8px;"><i class="fa-solid fa-lock"></i> Selesai (Terkunci)</span>`
        : `<button type="button" class="btn btn-outline btn-sm" style="flex:1;padding:6px 8px;font-size:11px;" onclick="toggleScoreEditor(${m.id})"><i class="fa-solid fa-pen-to-square"></i> Skor</button>
           <a href="${window.VOLLEY_BASE}/panel/livescore.php?match_id=${m.id}" class="btn btn-success btn-sm" style="flex:1;padding:6px 8px;font-size:11px;"><i class="fa-solid fa-play"></i> Operator</a>`}
    </div>
    ${editorHtml}
  </div>`;
}

async function updateMatchMetaMobile(matchId) {
  const dt = document.getElementById('mdt-' + matchId)?.value || '';
  const venue = document.getElementById('mvn-' + matchId)?.value || '';
  const res = await fetch(window.VOLLEY_BASE + '/api/matches.php?action=update_schedule', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: matchId, match_datetime: dt, venue })
  });
  const json = await res.json();
  VolleyApp.toast(json.message || 'Disimpan', json.ok ? 'success' : 'error');
}

async function saveInlineScoresMobile(matchId, bestOf) {
  const sets = [];
  for (let i = 1; i <= bestOf; i++) {
    const a = parseInt(document.getElementById(`msc-a-${matchId}-${i}`)?.value || '0', 10) || 0;
    const b = parseInt(document.getElementById(`msc-b-${matchId}-${i}`)?.value || '0', 10) || 0;
    sets.push({ a, b });
  }
  const res = await fetch(window.VOLLEY_BASE + '/api/matches.php?action=save_scores', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: matchId, sets })
  });
  const json = await res.json();
  if (json.ok) {
    VolleyApp.toast(json.message, 'success');
    openScoreMatchId = null;
    await loadTournamentDetail();
  } else {
    VolleyApp.toast(json.message || 'Gagal menyimpan skor', 'error');
  }
}

function renderScheduleRow(m, bestOf) {
  const { esc, renderLogo, toDatetimeLocal } = VolleyApp;
  const scores = m.set_scores || [];
  const setsLine = scores.map(s => `[${s.a}-${s.b}]`).join(' ');
  const aWin = m.status === 'finished' && m.winner_side === 'A';
  const bWin = m.status === 'finished' && m.winner_side === 'B';
  const isLive = m.status === 'live';
  const isFinished = m.status === 'finished';

  let editorHtml = '';
  if (!isFinished && openScoreMatchId === Number(m.id)) {
    const boxes = [];
    for (let i = 1; i <= bestOf; i++) {
      const s = scores[i - 1] || { a: 0, b: 0 };
      boxes.push(`<div class="set-input-box">
        <span>Set ${i}:</span>
        <input type="number" min="0" id="sc-a-${m.id}-${i}" value="${s.a}">
        <span>-</span>
        <input type="number" min="0" id="sc-b-${m.id}-${i}" value="${s.b}">
      </div>`);
    }
    editorHtml = `<div class="score-editor-panel">
      <div class="score-editor-title">Masukkan Nilai Skor Per Set (BO${bestOf}):</div>
      <div class="score-editor-sets">${boxes.join('')}</div>
      <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
        <button type="button" class="btn btn-primary btn-sm" onclick="saveInlineScores(${m.id}, ${bestOf})"><i class="fa-solid fa-floppy-disk"></i> Simpan Skor</button>
        <button type="button" class="btn btn-outline btn-sm" onclick="toggleScoreEditor(${m.id})">Tutup</button>
        <a href="${window.VOLLEY_BASE}/panel/livescore.php?match_id=${m.id}" class="btn btn-success btn-sm"><i class="fa-solid fa-tower-broadcast"></i> Live Operator</a>
      </div>
    </div>`;
  }

  return `<tr>
    <td style="text-align:center;width:64px;"><span class="match-no-badge">${m.match_no}</span></td>
    <td style="width:210px;">
      <input type="datetime-local" id="dt-${m.id}" class="form-control" style="padding:7px 9px;font-size:12.5px;" value="${esc(toDatetimeLocal(m.match_datetime))}" ${isFinished ? 'disabled' : `onchange="updateMatchMeta(${m.id})"`}>
    </td>
    <td style="width:180px;">
      <input type="text" id="vn-${m.id}" class="form-control" style="padding:7px 9px;font-size:12.5px;" value="${esc(m.venue || '')}" ${isFinished ? 'disabled' : `onchange="updateMatchMeta(${m.id})"`}>
    </td>
    <td>
      <div class="match-versus-row">
        <span class="match-team-name">${esc(m.team_a_name)} <span class="match-team-code">[${esc(m.team_a_code)}]</span></span>
        ${renderLogo(m.team_a_logo, m.team_a_code, 28)}
        <span style="font-size:12px;color:#64748b;font-weight:700;">[${m.sets_won_a}]</span>
        <button type="button" class="score-box-btn ${isLive ? 'live' : (aWin ? 'win' : '')}" ${isFinished ? 'disabled style="cursor:not-allowed;opacity:0.9;"' : `onclick="toggleScoreEditor(${m.id})"`} title="${isFinished ? 'Pertandingan selesai (terkunci)' : 'Klik untuk input skor'}">${isLive ? 'LIVE' : m.sets_won_a}${isFinished ? '' : ' ▾'}</button>
        <span style="color:#dc2626;font-weight:900;font-size:12px;">VS</span>
        <button type="button" class="score-box-btn ${isLive ? 'live' : (bWin ? 'win' : '')}" ${isFinished ? 'disabled style="cursor:not-allowed;opacity:0.9;"' : `onclick="toggleScoreEditor(${m.id})"`} title="${isFinished ? 'Pertandingan selesai (terkunci)' : 'Klik untuk input skor'}">${isLive ? 'LIVE' : m.sets_won_b}${isFinished ? '' : ' ▾'}</button>
        <span style="font-size:12px;color:#64748b;font-weight:700;">[${m.sets_won_b}]</span>
        ${renderLogo(m.team_b_logo, m.team_b_code, 28)}
        <span class="match-team-name"><span class="match-team-code">[${esc(m.team_b_code)}]</span> ${esc(m.team_b_name)}</span>
        ${isFinished
          ? `<span class="badge badge-selesai" title="Skor terkunci" style="font-size:10px;padding:3px 7px;"><i class="fa-solid fa-lock"></i> Locked</span>`
          : `<a href="${window.VOLLEY_BASE}/panel/livescore.php?match_id=${m.id}" class="btn-icon live" style="width:28px;height:28px;font-size:11px;" title="Buka di Live Score Operator"><i class="fa-solid fa-play"></i></a>`}
      </div>
      ${setsLine ? `<div class="score-sets-line">${esc(setsLine)}</div>` : ''}
      ${isLive ? `<div class="score-sets-line" style="color:#dc2626;">SET ${m.current_set}: ${m.live_score_a} - ${m.live_score_b}</div>` : ''}
      ${editorHtml}
    </td>
  </tr>`;
}

function renderPhases() {
  const { esc, renderLogo } = VolleyApp;
  const box = document.getElementById('phases-container');
  const phases = tournamentData.phases || [];

  // Disable Knockout option if one already exists
  const hasKo = phases.some(p => p.phase_type === 'knockout');
  const optKo = document.getElementById('opt-knockout');
  const noteKo = document.getElementById('knockout-exists-note');
  if (optKo) {
    optKo.disabled = hasKo;
    noteKo.style.display = hasKo ? 'block' : 'none';
    if (hasKo && document.getElementById('pf-type').value === 'knockout') {
      document.getElementById('pf-type').value = 'group';
      onPhaseTypeChange();
    }
  }

  if (!phases.length) {
    box.innerHTML = `<div class="card"><div class="empty-state">
      <strong>Belum ada fase turnamen</strong>
      Klik tombol <b>"+ Buat Fase Baru"</b> di atas untuk membuat Fase Group (Pool) atau Bagan Knockout.
    </div></div>`;
    return;
  }

  box.innerHTML = phases.map(p => {
    const bestOf = Number(p.best_of) || 3;
    const detailKeys = bestOf === 5 ? ['3-0', '3-1', '3-2', '2-3', '1-3', '0-3'] : ['2-0', '2-1', '1-2', '0-2'];

    if (p.phase_type === 'group') {
      const groupsHtml = (p.groups || []).map(g => {
        const rowsHtml = (g.standings || []).map(r => `
          <tr>
            <td style="font-weight:800;">${r.rank}</td>
            <td class="left sticky-col">
              <div class="cell-entity">
                ${renderLogo(r.logo, r.team_code, 28)}
                <span>${esc(r.team_name)} <span style="color:var(--royal);font-size:12px;">[${esc(r.team_code)}]</span></span>
              </div>
            </td>
            <td>${r.played}</td>
            <td style="color:#16a34a;font-weight:800;">${r.won}</td>
            <td style="color:#dc2626;font-weight:800;">${r.lost}</td>
            ${detailKeys.map(k => `<td>${(r.details && r.details[k]) || 0}</td>`).join('')}
            <td class="pts-cell">${r.points}</td>
            <td>${r.sets_won}</td>
            <td>${r.sets_lost}</td>
            <td>${r.set_ratio}</td>
            <td>${r.score_won}</td>
            <td>${r.score_lost}</td>
            <td>${r.score_ratio}</td>
          </tr>
        `).join('');

        const matchRows = (g.matches || []).map(m => renderScheduleRow(m, bestOf)).join('');
        const isPinkPhase = VolleyApp.isWomen(p.category);
        const mobileMatchCards = (g.matches || []).map(m => renderMobileScheduleCard(m, bestOf, isPinkPhase)).join('');

        return `<div style="margin-bottom:28px;">
          <div class="standings-title">KLASEMEN ${esc(g.name)}</div>
          <div class="pub-swipe-hint">← Geser tabel ke samping untuk detail lengkap →</div>
          <div class="table-scroll" style="margin-bottom:22px;">
            <table class="standings-table standings-sticky">
              <thead>
                <tr>
                  <th rowspan="2">Rank</th>
                  <th rowspan="2" class="left sticky-col">Team</th>
                  <th colspan="3">Matches</th>
                  <th colspan="${detailKeys.length}">Details</th>
                  <th rowspan="2">Points</th>
                  <th colspan="3">Sets</th>
                  <th colspan="3">Scores</th>
                </tr>
                <tr>
                  <th>T</th><th>W</th><th>L</th>
                  ${detailKeys.map(k => `<th>${k}</th>`).join('')}
                  <th>W</th><th>L</th><th>Ratio</th>
                  <th>W</th><th>L</th><th>Ratio</th>
                </tr>
              </thead>
              <tbody>${rowsHtml}</tbody>
            </table>
          </div>

          <div style="font-size:12.5px;font-weight:800;text-transform:uppercase;color:#312783;margin:8px 0 10px;">Jadwal &amp; Hasil Pertandingan — ${esc(g.name)}:</div>
          <div class="pub-desktop-only table-scroll">
            <table class="schedule-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Waktu</th>
                  <th>GOR / Lapangan</th>
                  <th>Team A vs Team B (Klik Skor Untuk Input)</th>
                </tr>
              </thead>
              <tbody>${matchRows || '<tr><td colspan="4" style="text-align:center;color:#64748b;">Belum ada jadwal.</td></tr>'}</tbody>
            </table>
          </div>
          <div class="pub-mobile-only pub-sched-list">${mobileMatchCards || '<div class="empty-state">Belum ada jadwal.</div>'}</div>
        </div>`;
      }).join('');

      return `<div class="phase-section-card ${VolleyApp.isWomen(p.category) ? 'theme-pink' : ''}">
        <div class="phase-royal-head">
          <div>
            <h3>Fase: ${esc(p.name)}</h3>
            <div class="phase-royal-sub">${esc(p.division)} • ${esc(p.category)} • BO${bestOf}</div>
          </div>
          <div style="display:flex;gap:8px;align-items:center;">
            <button type="button" class="btn btn-danger btn-sm" onclick="deletePhase(${p.id}, ${JSON.stringify(p.name).replace(/"/g, '&quot;')})"><i class="fa-solid fa-trash"></i> Hapus Fase</button>
          </div>
        </div>
        <div class="phase-body">${groupsHtml}</div>
      </div>`;
    }

    // KNOCKOUT RENDER
    const bracketHtml = (p.rounds || []).map(rnd => `
      <div class="bracket-round">
        <div class="bracket-round-title">${esc(rnd.round_name)}</div>
        <div class="bracket-round-matches">
          ${rnd.matches.map(m => {
            const aWin = m.status === 'finished' && m.winner_side === 'A';
            const bWin = m.status === 'finished' && m.winner_side === 'B';
            const isLive = m.status === 'live';
            return `<div class="bracket-match ${isLive ? 'is-live' : ''}" data-finished="${m.status === 'finished' ? '1' : '0'}">
              <div class="bracket-match-meta">
                <span>Match #${m.match_no}</span>
                <span>${isLive ? '<span style="color:#dc2626;font-weight:900;">● LIVE</span>' : (m.status === 'finished' ? 'SELESAI' : 'TERJADWAL')}</span>
              </div>
              <div class="bracket-team ${aWin ? 'winner' : ''}">
                <div class="bracket-team-left">
                  <span class="bracket-seed">${esc(m.team_a_seed || '')}</span>
                  <span class="bracket-team-name">${esc(m.team_a_name)}</span>
                </div>
                <span class="bracket-score">${isLive ? m.live_score_a : m.sets_won_a}</span>
              </div>
              <div class="bracket-team ${bWin ? 'winner' : ''}">
                <div class="bracket-team-left">
                  <span class="bracket-seed">${esc(m.team_b_seed || '')}</span>
                  <span class="bracket-team-name">${esc(m.team_b_name)}</span>
                </div>
                <span class="bracket-score">${isLive ? m.live_score_b : m.sets_won_b}</span>
              </div>
            </div>`;
          }).join('')}
        </div>
      </div>
    `).join('');

        const allKoMatches = (p.matches || []).map(m => renderScheduleRow(m, bestOf)).join('');
        const koPink = VolleyApp.isWomen(p.category);
        const koMobileCards = (p.matches || []).map(m => renderMobileScheduleCard(m, bestOf, koPink)).join('');

    return `<div class="phase-section-card ${koPink ? 'theme-pink' : ''}">
      <div class="phase-royal-head">
        <div>
          <h3><i class="fa-solid fa-trophy"></i> Fase: ${esc(p.name)}</h3>
          <div class="phase-royal-sub">KNOCKOUT ${p.knockout_size} BESAR • ${esc(p.division)} • ${esc(p.category)} • BO${bestOf}</div>
        </div>
        <button type="button" class="btn btn-danger btn-sm" onclick="deletePhase(${p.id}, ${JSON.stringify(p.name).replace(/"/g, '&quot;')})"><i class="fa-solid fa-trash"></i> Hapus Fase</button>
      </div>
      <div class="phase-body">
        <div class="standings-title">BAGAN PERTANDINGAN (KNOCKOUT BRACKET)</div>
        <div class="pub-swipe-hint">← Geser bagan ke samping untuk melihat semua babak →</div>
        <div class="bracket-scroll" style="margin-bottom:24px;">
          <div class="bracket-grid">${bracketHtml}</div>
        </div>

        <div style="font-size:12.5px;font-weight:800;text-transform:uppercase;color:#312783;margin:8px 0 10px;">Jadwal &amp; Hasil Knockout (Pemenang Otomatis Lolos ke Babak Berikutnya):</div>
        <div class="pub-desktop-only table-scroll">
          <table class="schedule-table">
            <thead>
              <tr>
                <th>No</th>
                <th>Waktu</th>
                <th>GOR / Lapangan</th>
                <th>Team A vs Team B (Klik Skor Untuk Input)</th>
              </tr>
            </thead>
            <tbody>${allKoMatches}</tbody>
          </table>
        </div>
        <div class="pub-mobile-only pub-sched-list">${koMobileCards}</div>
      </div>
    </div>`;
  }).join('');

  requestAnimationFrame(() => VolleyApp.drawBracketLines());
}

async function loadTeamsMaster() {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/teams.php?action=list');
    const json = await res.json();
    teamsMaster = json.data || [];
    document.getElementById('teams-datalist').innerHTML = teamsMaster
      .map(t => `<option value="${VolleyApp.esc(t.name)}">${VolleyApp.esc(t.code)} — ${VolleyApp.esc(t.division)} (${VolleyApp.esc(t.category)})</option>`)
      .join('');
  } catch (err) {
    console.error(err);
  }
}

async function loadTournamentDetail() {
  const { esc, mediaUrl, renderLogo, statusBadge } = VolleyApp;
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/tournaments.php?action=detail&id=' + TOURNAMENT_ID + '&t=' + Date.now());
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    tournamentData = json.data;

    const leftLogo = tournamentData.logo_left
      ? `<img src="${esc(mediaUrl(tournamentData.logo_left))}" class="tourney-banner-logo" alt="Logo Kiri">`
      : renderLogo('', tournamentData.name.slice(0, 3), 64);
    const rightLogo = tournamentData.logo_right
      ? `<img src="${esc(mediaUrl(tournamentData.logo_right))}" class="tourney-banner-logo" alt="Logo Kanan">`
      : '';

    const bannerEl = document.getElementById('tourney-header');
    bannerEl.classList.toggle('theme-pink', VolleyApp.isWomen(tournamentData.division));
    bannerEl.innerHTML = `
      ${leftLogo}
      <div class="tourney-banner-center">
        <h2>${esc(tournamentData.name)}</h2>
        <div class="tourney-banner-meta">
          Provinsi: <strong>${esc(tournamentData.province)}</strong> | GOR: <strong>${esc(tournamentData.venue)}</strong> | Periode: <strong>${esc(tournamentData.start_date)} s/d ${esc(tournamentData.end_date)}</strong>
        </div>
        <div style="margin-top:8px;display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
          <span class="badge ${tournamentData.division === 'Women' ? 'badge-putri' : 'badge-putra'}">${esc(tournamentData.division)}</span>
          <span class="badge badge-indigo">${esc(tournamentData.category)}</span>
          ${statusBadge(tournamentData.status)}
        </div>
      </div>
      ${rightLogo}
    `;

    renderPhases();
    requestAnimationFrame(() => VolleyApp.drawBracketLines());
  } catch (err) {
    const bannerEl = document.getElementById('tourney-header');
    bannerEl.classList.toggle('theme-pink', VolleyApp.isWomen(tournamentData.division));
    bannerEl.innerHTML = `<span style="color:#dc2626;font-weight:700;">Error: ${esc(err.message)}</span>`;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  initGroupBuilder();
  loadTeamsMaster();
  loadTournamentDetail();
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
