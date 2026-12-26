<?php
$pageTitle = 'Manajemen Tim';
$activeNav = 'tim';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title"><i class="fa-solid fa-people-group" style="color:#0057A5;"></i> List Team Management</h1>
    <p class="page-subtitle">Kelola data tim, pemain, dan ofisial untuk turnamen.</p>
  </div>
  <button type="button" class="btn btn-primary btn-pill" onclick="openNewTeam()"><i class="fa-solid fa-plus"></i> New Team</button>
</div>

<div class="card">
  <div class="table-toolbar">
    <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:#475569;">
      Show
      <select id="team-limit" class="filter-select" style="width:74px;" onchange="renderTeamsTable()">
        <option value="10">10</option>
        <option value="25">25</option>
        <option value="50">50</option>
        <option value="100">100</option>
      </select>
      entries
    </div>
    <div style="font-size:12.5px;color:#64748b;" id="team-total-info"></div>
  </div>

  <div class="pub-desktop-only table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:120px;">Team Code</th>
          <th>Nama Tim</th>
          <th class="text-center" style="width:120px;">Divisi</th>
          <th class="text-center" style="width:120px;">Kategori</th>
          <th class="text-center" style="width:140px;">Warna Jersey</th>
          <th class="text-center" style="width:140px;">Pemain / Official</th>
          <th class="text-center" style="width:110px;">Action</th>
        </tr>
        <tr class="filter-row">
          <th><input type="text" id="tf-code" class="filter-input" placeholder="SEARCH DATA..."></th>
          <th><input type="text" id="tf-name" class="filter-input" placeholder="SEARCH DATA..."></th>
          <th>
            <select id="tf-division" class="filter-select">
              <option value="ALL">Semua Divisi</option>
              <option value="Senior">Senior</option>
              <option value="Junior">Junior</option>
              <option value="Youth">Youth</option>
              <option value="U-15">U-15</option>
              <option value="U-17">U-17</option>
            </select>
          </th>
          <th>
            <select id="tf-category" class="filter-select">
              <option value="ALL">Semua Kategori</option>
              <option value="Putra">Putra</option>
              <option value="Putri">Putri</option>
            </select>
          </th>
          <th class="text-center"><i class="fa-solid fa-shirt"></i></th>
          <th class="text-center"><i class="fa-solid fa-users"></i></th>
          <th class="text-center"><i class="fa-solid fa-gear"></i></th>
        </tr>
      </thead>
      <tbody id="teams-tbody">
        <tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b;">Memuat data tim...</td></tr>
      </tbody>
    </table>
  </div>

  <!-- Mobile VMS Quick Search + Team Cards -->
  <div class="pub-mobile-only">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
      <input type="text" class="filter-input" placeholder="Cari tim / kode..." oninput="document.getElementById('tf-name').value=this.value;loadTeams();">
      <select class="filter-select" onchange="document.getElementById('tf-category').value=this.value;loadTeams();">
        <option value="ALL">Semua Kategori</option>
        <option value="Putra">Putra</option>
        <option value="Putri">Putri</option>
      </select>
    </div>
    <div id="teams-mobile-list"><div class="empty-state" style="padding:20px;">Memuat data tim...</div></div>
  </div>
</div>

<!-- MODAL DATA TIM, DIVISI & KATEGORI (Matching Screenshot 7) -->
<div class="modal-overlay" id="team-modal">
  <div class="modal-box modal-xl">
    <div class="modal-header">
      <h3><i class="fa-solid fa-shield-halved"></i> Data Tim, Divisi &amp; Kategori</h3>
      <button type="button" class="modal-close" onclick="VolleyApp.closeModal('team-modal')">&times;</button>
    </div>
    <form id="team-form" enctype="multipart/form-data">
      <input type="hidden" name="id" id="tm-id" value="">
      <div class="modal-body">
        <div class="team-modal-grid">
          <!-- LEFT COLUMN -->
          <div class="team-left-panel">
            <h4 class="panel-section-title">Info Dasar &amp; Klasifikasi</h4>

            <label class="team-logo-picker" for="tm-logo-input">
              <div class="team-logo-circle" id="tm-logo-preview">
                <span style="font-size:11px;color:#64748b;font-weight:700;">LOGO</span>
              </div>
              <div>
                <div style="font-weight:800;font-size:13.5px;color:#0f172a;">Upload Logo</div>
                <div style="font-size:11.5px;color:#64748b;">Rasio 1:1 (PNG/JPG).</div>
              </div>
              <input type="file" name="logo" id="tm-logo-input" accept="image/*" style="display:none;" onchange="previewTeamLogo(this)">
            </label>

            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label">Divisi / KU <span class="req">*</span></label>
                <select name="division" id="tm-division" class="form-control">
                  <option value="Senior">Senior</option>
                  <option value="Junior">Junior</option>
                  <option value="Youth">Youth</option>
                  <option value="U-15">U-15</option>
                  <option value="U-17">U-17</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Kategori <span class="req">*</span></label>
                <select name="category" id="tm-category" class="form-control">
                  <option value="Putra">Putra (Men)</option>
                  <option value="Putri">Putri (Women)</option>
                </select>
              </div>
            </div>

            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label">Team Code <span class="req">*</span></label>
                <input type="text" name="code" id="tm-code" class="form-control" style="font-weight:800;color:var(--indigo);text-transform:uppercase;" placeholder="INA" required>
              </div>
              <div class="form-group">
                <label class="form-label">Country</label>
                <input type="text" name="country" id="tm-country" class="form-control" style="text-transform:uppercase;" placeholder="INA" value="INA">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Full Team Name <span class="req">*</span></label>
              <input type="text" name="name" id="tm-name" class="form-control" placeholder="Indonesia" required>
            </div>

            <h4 class="panel-section-title" style="margin-top:18px;">Warna Jersey</h4>
            <div class="form-grid-3">
              <div>
                <div style="font-size:10.5px;font-weight:800;text-align:center;color:#475569;margin-bottom:4px;">WARNA 1</div>
                <input type="text" name="jersey_color_1" id="tm-jc1" class="form-control" style="text-align:center;text-transform:uppercase;font-weight:700;padding:8px 6px;" placeholder="RED" oninput="updateJerseyPreview()">
              </div>
              <div>
                <div style="font-size:10.5px;font-weight:800;text-align:center;color:#475569;margin-bottom:4px;">WARNA 2</div>
                <input type="text" name="jersey_color_2" id="tm-jc2" class="form-control" style="text-align:center;text-transform:uppercase;font-weight:700;padding:8px 6px;" placeholder="WHITE" oninput="updateJerseyPreview()">
              </div>
              <div>
                <div style="font-size:10.5px;font-weight:800;text-align:center;color:#475569;margin-bottom:4px;">WARNA 3</div>
                <input type="text" name="jersey_color_3" id="tm-jc3" class="form-control" style="text-align:center;text-transform:uppercase;font-weight:700;padding:8px 6px;" placeholder="GREEN" oninput="updateJerseyPreview()">
              </div>
            </div>
            <div id="tm-jersey-preview" style="display:flex;justify-content:center;gap:10px;margin-top:10px;"></div>
            <div class="note-yellow">Note: Isi warna dengan Bahasa Inggris (Red, Navy, Black).</div>

            <div class="excel-dropzone" onclick="document.getElementById('csv-import-input').click()">
              <i class="fa-solid fa-file-excel" style="font-size:18px;margin-right:4px;"></i> Import Data Excel (.xlsx / .csv)
              <div style="font-size:11px;font-weight:500;color:#64748b;margin-top:4px;">Mendukung template eScore (Sheet: Team, Player, Official)</div>
              <input type="file" id="csv-import-input" accept=".xlsx,.csv,.txt" style="display:none;" onchange="handleExcelImport(this)">
            </div>
            <button type="button" class="btn btn-outline btn-sm" style="width:100%;margin-top:8px;" onclick="downloadSampleCsv()"><i class="fa-solid fa-download"></i> Download Template CSV</button>
          </div>

          <!-- RIGHT COLUMN -->
          <div>
            <!-- OFFICIALS -->
            <div class="roster-card">
              <div class="roster-card-head">
                <h4>OFFICIALS</h4>
                <div style="display:flex;align-items:center;gap:8px;">
                  <span class="badge badge-indigo" id="official-count-badge">0 Data</span>
                  <button type="button" class="btn btn-success btn-sm" onclick="addOfficialRow()">+ Tambah</button>
                </div>
              </div>
              <div class="roster-table-wrap">
                <table class="roster-table">
                  <thead>
                    <tr>
                      <th style="width:120px;">Jabatan</th>
                      <th style="width:90px;">Bench</th>
                      <th>Nama Lengkap</th>
                      <th style="width:42px;text-align:center;"><i class="fa-solid fa-gear"></i></th>
                    </tr>
                  </thead>
                  <tbody id="officials-tbody"></tbody>
                </table>
              </div>
            </div>

            <!-- PLAYERS -->
            <div class="roster-card">
              <div class="roster-card-head">
                <h4>PEMAIN</h4>
                <div style="display:flex;align-items:center;gap:8px;">
                  <span class="badge badge-aktif" id="player-count-badge">0 Data</span>
                  <button type="button" class="btn btn-success btn-sm" onclick="addPlayerRow()">+ Tambah</button>
                </div>
              </div>
              <div class="roster-table-wrap">
                <table class="roster-table">
                  <thead>
                    <tr>
                      <th style="width:44px;text-align:center;">Cap</th>
                      <th style="width:62px;">No</th>
                      <th style="width:74px;">Pos</th>
                      <th>Nama Lengkap</th>
                      <th style="width:125px;">Nama Jersey</th>
                      <th style="width:138px;">Tgl Lahir</th>
                      <th style="width:42px;text-align:center;"><i class="fa-solid fa-gear"></i></th>
                    </tr>
                  </thead>
                  <tbody id="players-tbody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer end" style="flex-wrap:wrap;">
        <div id="tm-error-msg" style="display:none;color:#dc2626;font-size:12.5px;font-weight:700;margin-right:auto;"></div>
        <button type="button" class="btn btn-outline" onclick="VolleyApp.closeModal('team-modal')"><i class="fa-solid fa-xmark"></i> Batal</button>
        <button type="submit" class="btn btn-primary" id="tm-save-btn"><i class="fa-solid fa-floppy-disk"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<script>
let allTeams = [];
let modalOfficials = [];
let modalPlayers = [];

function previewTeamLogo(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      const box = document.getElementById('tm-logo-preview');
      box.classList.add('has-logo');
      box.innerHTML = `<img src="${e.target.result}" alt="Logo">`;
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function updateJerseyPreview() {
  const c1 = document.getElementById('tm-jc1').value;
  const c2 = document.getElementById('tm-jc2').value;
  const c3 = document.getElementById('tm-jc3').value;
  document.getElementById('tm-jersey-preview').innerHTML = VolleyApp.renderJerseys(c1, c2, c3);
}

function renderOfficialsEditor() {
  document.getElementById('official-count-badge').textContent = modalOfficials.length + ' Data';
  const tbody = document.getElementById('officials-tbody');
  if (!modalOfficials.length) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#94a3b8;padding:12px;">Belum ada ofisial. Klik "+ Tambah".</td></tr>';
    return;
  }
  tbody.innerHTML = modalOfficials.map((o, i) => `
    <tr>
      <td><input class="roster-input" value="${VolleyApp.esc(o.role || '')}" placeholder="C / AC1" oninput="modalOfficials[${i}].role = this.value"></td>
      <td><input class="roster-input" style="text-align:center;color:#dc2626;" value="${VolleyApp.esc(o.bench || '')}" placeholder="C" oninput="modalOfficials[${i}].bench = this.value"></td>
      <td><input class="roster-input" value="${VolleyApp.esc(o.full_name || '')}" placeholder="Nama Lengkap" oninput="modalOfficials[${i}].full_name = this.value"></td>
      <td style="text-align:center;"><button type="button" class="btn-row-del" onclick="modalOfficials.splice(${i},1);renderOfficialsEditor();">&times;</button></td>
    </tr>
  `).join('');
}

function addOfficialRow() {
  modalOfficials.push({ role: 'AC', bench: 'AC', full_name: '' });
  renderOfficialsEditor();
}

function selectCaptain(idx, checked) {
  modalPlayers.forEach((p, i) => {
    p.is_captain = (i === idx && checked) ? 1 : 0;
  });
  renderPlayersEditor();
}

function renderPlayersEditor() {
  document.getElementById('player-count-badge').textContent = modalPlayers.length + ' Data';
  const tbody = document.getElementById('players-tbody');
  if (!modalPlayers.length) {
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:12px;">Belum ada pemain. Klik "+ Tambah" atau Import CSV.</td></tr>';
    return;
  }
  tbody.innerHTML = modalPlayers.map((p, i) => `
    <tr>
      <td style="text-align:center;">
        <input type="checkbox" style="width:17px;height:17px;accent-color:var(--indigo);cursor:pointer;" ${p.is_captain ? 'checked' : ''}
               onchange="selectCaptain(${i}, this.checked)">
      </td>
      <td><input type="number" class="roster-input" style="text-align:center;" value="${VolleyApp.esc(p.jersey_no || '')}" oninput="modalPlayers[${i}].jersey_no = this.value"></td>
      <td><input class="roster-input" style="text-align:center;text-transform:uppercase;" value="${VolleyApp.esc(p.position || '')}" placeholder="OH" oninput="modalPlayers[${i}].position = this.value"></td>
      <td><input class="roster-input" value="${VolleyApp.esc(p.full_name || '')}" placeholder="NAMA LENGKAP" oninput="modalPlayers[${i}].full_name = this.value"></td>
      <td><input class="roster-input" value="${VolleyApp.esc(p.jersey_name || '')}" placeholder="NAMA JERSEY" oninput="modalPlayers[${i}].jersey_name = this.value"></td>
      <td><input type="date" class="roster-input" value="${VolleyApp.esc(p.birth_date || '')}" oninput="modalPlayers[${i}].birth_date = this.value"></td>
      <td style="text-align:center;"><button type="button" class="btn-row-del" onclick="modalPlayers.splice(${i},1);renderPlayersEditor();">&times;</button></td>
    </tr>
  `).join('');
}

function addPlayerRow() {
  modalPlayers.push({ is_captain: 0, jersey_no: modalPlayers.length + 1, position: 'OH', full_name: '', jersey_name: '', birth_date: '' });
  renderPlayersEditor();
}

function downloadSampleCsv() {
  const csv = [
    'TYPE,ROLE_OR_NO,BENCH_OR_POS,FULL_NAME,JERSEY_NAME,BIRTH_DATE,CAPTAIN',
    'OFFICIAL,C,C,NAMA PELATIH KEPALA,,,' ,
    'OFFICIAL,AC1,AC1,NAMA ASISTEN PELATIH,,,',
    'PLAYER,1,MB,BUDI SANTOSO,BUDI,1999-05-12,0',
    'PLAYER,12,OP,RIVAN NURMULKI,RIVAN,1995-07-16,1'
  ].join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'template_roster_volleyball.csv';
  a.click();
}

async function handleExcelImport(input) {
  const file = input.files[0];
  if (!file) return;
  const fd = new FormData();
  fd.append('excel_file', file);
  VolleyApp.toast('Membaca file ' + file.name + '...', 'info');
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/import_team_excel.php', {
      method: 'POST',
      body: fd
    });
    const json = await res.json();
    if (!json.ok) throw new Error(json.message || 'Gagal membaca file Excel.');

    const d = json.data || {};
    // Auto-fill Team Info from Sheet 1 (Team) if present
    if (d.team) {
      if (d.team.code) document.getElementById('tm-code').value = d.team.code;
      if (d.team.name) document.getElementById('tm-name').value = d.team.name;
      if (d.team.country) document.getElementById('tm-country').value = d.team.country;
      document.getElementById('tm-jc1').value = d.team.jersey_color_1 || '';
      document.getElementById('tm-jc2').value = d.team.jersey_color_2 || '';
      document.getElementById('tm-jc3').value = d.team.jersey_color_3 || '';
      updateJerseyPreview();
    }

    // Replace or fill Officials & Players cleanly from Excel template
    if (Array.isArray(d.officials) && d.officials.length) {
      modalOfficials = d.officials;
    }
    if (Array.isArray(d.players) && d.players.length) {
      modalPlayers = d.players;
    }

    renderOfficialsEditor();
    renderPlayersEditor();
    VolleyApp.toast(json.message, 'success');
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  } finally {
    input.value = '';
  }
}

function openNewTeam() {
  document.getElementById('tm-error-msg').style.display = 'none';
  document.getElementById('team-form').reset();
  document.getElementById('tm-id').value = '';
  document.getElementById('tm-country').value = 'INA';
  const logoPrev = document.getElementById('tm-logo-preview');
  logoPrev.classList.remove('has-logo');
  logoPrev.innerHTML = '<span style="font-size:11px;color:#64748b;font-weight:700;">LOGO</span>';
  modalOfficials = [{ role: 'C', bench: 'C', full_name: '' }];
  modalPlayers = [];
  updateJerseyPreview();
  renderOfficialsEditor();
  renderPlayersEditor();
  VolleyApp.openModal('team-modal');
}

async function openEditTeam(id) {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/teams.php?action=detail&id=' + id);
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    const t = json.data;
    document.getElementById('tm-error-msg').style.display = 'none';
    document.getElementById('team-form').reset();
    document.getElementById('tm-id').value = t.id;
    document.getElementById('tm-division').value = t.division || 'Senior';
    document.getElementById('tm-category').value = t.category || 'Putra';
    document.getElementById('tm-code').value = t.code || '';
    document.getElementById('tm-country').value = t.country || 'INA';
    document.getElementById('tm-name').value = t.name || '';
    document.getElementById('tm-jc1').value = t.jersey_color_1 || '';
    document.getElementById('tm-jc2').value = t.jersey_color_2 || '';
    document.getElementById('tm-jc3').value = t.jersey_color_3 || '';

    const logoUrl = VolleyApp.mediaUrl(t.logo);
    const logoBox = document.getElementById('tm-logo-preview');
    if (logoUrl) {
      logoBox.classList.add('has-logo');
      logoBox.innerHTML = `<img src="${VolleyApp.esc(logoUrl)}" alt="Logo">`;
    } else {
      logoBox.classList.remove('has-logo');
      logoBox.innerHTML = `<span style="font-weight:900;color:var(--indigo);font-size:14px;">${VolleyApp.esc(t.code)}</span>`;
    }

    modalOfficials = (t.officials || []).map(o => ({ role: o.role, bench: o.bench, full_name: o.full_name }));
    modalPlayers = (t.players || []).map(p => ({
      is_captain: Number(p.is_captain),
      jersey_no: p.jersey_no,
      position: p.position,
      full_name: p.full_name,
      jersey_name: p.jersey_name,
      birth_date: p.birth_date || ''
    }));
    updateJerseyPreview();
    renderOfficialsEditor();
    renderPlayersEditor();
    VolleyApp.openModal('team-modal');
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  }
}

async function deleteTeam(id, name) {
  if (!confirm(`Hapus tim "${name}" beserta seluruh data pemain dan ofisialnya?`)) return;
  const fd = new FormData();
  fd.append('id', id);
  const res = await fetch(window.VOLLEY_BASE + '/api/teams.php?action=delete', { method: 'POST', body: fd });
  const json = await res.json();
  if (json.ok) {
    VolleyApp.toast(json.message, 'success');
    loadTeams();
  } else {
    VolleyApp.toast(json.message || 'Gagal menghapus tim', 'error');
  }
}

function renderTeamsTable() {
  const { esc, renderLogo, renderJerseys } = VolleyApp;
  const limit = parseInt(document.getElementById('team-limit').value, 10) || 10;
  const shown = allTeams.slice(0, limit);
  document.getElementById('team-total-info').textContent = `Menampilkan ${shown.length} dari ${allTeams.length} tim`;

  const tbody = document.getElementById('teams-tbody');
  const mList = document.getElementById('teams-mobile-list');
  if (!shown.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><strong>Tidak ada data tim ditemukan</strong>Klik "+ New Team" untuk menambahkan tim baru.</div></td></tr>';
    if (mList) mList.innerHTML = '<div class="empty-state"><strong>Tidak ada data tim</strong>Klik "+ New Team".</div>';
    return;
  }

  if (mList) {
    mList.innerHTML = '<div class="vms-card-list">' + shown.map(t => {
      const pink = VolleyApp.isWomen(t.category);
      const safeName = JSON.stringify(t.name).replace(/"/g, '&quot;');
      return `<div class="vms-item-card ${pink ? 'theme-pink' : ''}">
        <div class="vms-item-head">
          ${renderLogo(t.logo, t.code, 42)}
          <div style="min-width:0;flex:1;">
            <div class="vms-item-title">${esc(t.name)}</div>
            <div class="vms-item-sub">Kode: <strong>${esc(t.code)}</strong> • ${esc(t.division)}</div>
          </div>
          <span class="badge ${pink ? 'badge-putri' : 'badge-putra'}">${esc(t.category)}</span>
        </div>
        <div class="vms-item-meta" style="justify-content:space-between;">
          <div>
            <span class="badge badge-aktif">${t.player_count || 0} Pemain</span>
            <span class="badge badge-indigo">${t.official_count || 0} Ofisial</span>
          </div>
          ${renderJerseys(t.jersey_color_1, t.jersey_color_2, t.jersey_color_3)}
        </div>
        <div class="vms-item-actions">
          <button type="button" class="btn btn-primary btn-sm" style="flex:1;" onclick="openEditTeam(${t.id})"><i class="fa-solid fa-eye"></i> Detail &amp; Roster</button>
          <button type="button" class="btn btn-danger btn-sm" onclick="deleteTeam(${t.id}, ${safeName})"><i class="fa-solid fa-trash"></i></button>
        </div>
      </div>`;
    }).join('') + '</div>';
  }

  tbody.innerHTML = shown.map(t => `
    <tr class="${VolleyApp.isWomen(t.category) ? 'row-pink' : ''}">
      <td style="font-weight:900;color:var(--indigo);font-size:14px;">${esc(t.code)}</td>
      <td>
        <div class="cell-entity">
          ${renderLogo(t.logo, t.code, 34)}
          <span>${esc(t.name)}</span>
        </div>
      </td>
      <td class="text-center"><span class="badge badge-indigo">${esc(t.division)}</span></td>
      <td class="text-center"><span class="badge ${t.category === 'Putri' ? 'badge-putri' : 'badge-putra'}">${esc(t.category)}</span></td>
      <td class="text-center">${renderJerseys(t.jersey_color_1, t.jersey_color_2, t.jersey_color_3)}</td>
      <td class="text-center">
        <span class="badge badge-aktif">${t.player_count || 0}</span> /
        <span class="badge badge-indigo">${t.official_count || 0}</span>
      </td>
      <td class="text-center">
        <div class="action-group">
          <button type="button" class="btn-icon view" title="Edit &amp; Detail Tim" onclick="openEditTeam(${t.id})"><i class="fa-solid fa-eye"></i></button>
          <button type="button" class="btn-icon del" title="Hapus Tim" onclick="deleteTeam(${t.id}, ${JSON.stringify(t.name).replace(/"/g, '&quot;')})"><i class="fa-solid fa-trash"></i></button>
        </div>
      </td>
    </tr>
  `).join('');
}

async function loadTeams() {
  const params = new URLSearchParams({
    action: 'list',
    code: document.getElementById('tf-code').value.trim(),
    q: document.getElementById('tf-name').value.trim(),
    division: document.getElementById('tf-division').value,
    category: document.getElementById('tf-category').value
  });
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/teams.php?' + params.toString());
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    allTeams = json.data || [];
    renderTeamsTable();
  } catch (err) {
    document.getElementById('teams-tbody').innerHTML = `<tr><td colspan="7" style="color:#dc2626;text-align:center;padding:24px;">${VolleyApp.esc(err.message)}</td></tr>`;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const deb = VolleyApp.debounce(loadTeams, 220);
  document.getElementById('tf-code').addEventListener('input', deb);
  document.getElementById('tf-name').addEventListener('input', deb);
  document.getElementById('tf-division').addEventListener('change', loadTeams);
  document.getElementById('tf-category').addEventListener('change', loadTeams);

  document.getElementById('team-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('tm-save-btn');
    const errBox = document.getElementById('tm-error-msg');
    errBox.style.display = 'none';
    errBox.textContent = '';
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    try {
      const fd = new FormData(e.target);
      fd.append('officials_json', JSON.stringify(modalOfficials));
      fd.append('players_json', JSON.stringify(modalPlayers));
      const res = await fetch(window.VOLLEY_BASE + '/api/teams.php?action=save', { method: 'POST', body: fd });
      const rawText = await res.text();
      let json = null;
      try { json = JSON.parse(rawText); } catch (parseErr) { throw new Error('Server error: ' + rawText.slice(0, 180)); }
      if (!json.ok) throw new Error(json.message || 'Gagal menyimpan data tim.');
      VolleyApp.toast(json.message, 'success');
      VolleyApp.closeModal('team-modal');
      loadTeams();
    } catch (err) {
      errBox.textContent = '⚠️ ' + err.message;
      errBox.style.display = 'block';
      VolleyApp.toast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save';
    }
  });

  loadTeams();
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
