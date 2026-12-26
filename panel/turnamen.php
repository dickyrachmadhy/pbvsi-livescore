<?php
$pageTitle = 'Manajemen Turnamen';
$activeNav = 'turnamen';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title"><i class="fa-solid fa-trophy" style="color:#0057A5;"></i> LIST TURNAMEN</h1>
    <p class="page-subtitle">Kelola daftar kejuaraan dan turnamen bola voli.</p>
  </div>
  <button type="button" class="btn btn-primary btn-pill" onclick="openCreateTournament()"><i class="fa-solid fa-plus"></i> Buat Turnamen Baru</button>
</div>

<div class="card">
  <div class="table-toolbar">
    <div style="display:flex;align-items:center;gap:8px;font-weight:700;font-size:13.5px;color:#312783;">
      <span><i class="fa-solid fa-filter" style="color:#0057A5;"></i> Filter Status:</span>
    </div>
    <select id="global-status-filter" class="filter-select" style="width:180px;">
      <option value="Aktif">Aktif</option>
      <option value="ALL">Semua Status</option>
      <option value="Akan Datang">Akan Datang</option>
      <option value="Selesai">Selesai</option>
      <option value="Draft">Draft</option>
    </select>
  </div>

  <div class="pub-desktop-only table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Kejuaraan</th>
          <th>Provinsi / GOR</th>
          <th>Start Date</th>
          <th>End Date</th>
          <th>Divisi</th>
          <th>Category</th>
          <th class="text-center">Status</th>
          <th class="text-center">Action</th>
        </tr>
        <tr class="filter-row">
          <th><input type="text" id="filter-q" class="filter-input" placeholder="Cari turnamen..."></th>
          <th><input type="text" id="filter-prov" class="filter-input" placeholder="Cari provinsi / GOR..."></th>
          <th colspan="2"><input type="text" id="filter-date" class="filter-input" placeholder="Cari tanggal (YYYY-MM-DD)..."></th>
          <th colspan="2" style="text-align:center;font-size:11.5px;color:#94a3b8;">Divisi &amp; Kategori</th>
          <th>
            <select id="filter-status-col" class="filter-select">
              <option value="ALL">Semua Status</option>
              <option value="Aktif">Aktif</option>
              <option value="Akan Datang">Akan Datang</option>
              <option value="Selesai">Selesai</option>
              <option value="Draft">Draft</option>
            </select>
          </th>
          <th class="text-center"><i class="fa-solid fa-gear"></i></th>
        </tr>
      </thead>
      <tbody id="tournament-tbody">
        <tr><td colspan="8" style="text-align:center;padding:30px;color:#64748b;">Memuat daftar turnamen...</td></tr>
      </tbody>
    </table>
  </div>

  <!-- Mobile VMS Tournament Cards -->
  <div class="pub-mobile-only" id="tournament-mobile-list">
    <div class="empty-state" style="padding:20px;">Memuat daftar turnamen...</div>
  </div>
</div>

<!-- MODAL CREATE / EDIT TURNAMEN (Matching Screenshots 2 & 3) -->
<div class="modal-overlay" id="tournament-modal">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="t-modal-title">Buat Turnamen Baru</h3>
      <button type="button" class="modal-close" onclick="VolleyApp.closeModal('tournament-modal')">&times;</button>
    </div>
    <form id="tournament-form" enctype="multipart/form-data">
      <input type="hidden" name="id" id="t-id" value="">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Nama Kejuaraan / Turnamen <span class="req">*</span></label>
          <input type="text" name="name" id="t-name" class="form-control" placeholder="Contoh: Kejuaraan Bola Voli Antar Klub 2026" required>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">Provinsi <span class="req">*</span></label>
            <input type="text" name="province" id="t-province" class="form-control" placeholder="DKI Jakarta" required>
          </div>
          <div class="form-group">
            <label class="form-label">Nama GOR / Venue <span class="req">*</span></label>
            <input type="text" name="venue" id="t-venue" class="form-control" placeholder="GOR Bulungan" required>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">Start Date / Tanggal Mulai <span class="req">*</span></label>
            <input type="date" name="start_date" id="t-start" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">End Date / Tanggal Selesai <span class="req">*</span></label>
            <input type="date" name="end_date" id="t-end" class="form-control" required>
          </div>
        </div>

        <!-- Division (Bullet: Man / Women) -->
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">Division <span class="req">*</span></label>
            <div class="bullet-group">
              <label class="bullet-pill"><input type="radio" name="division" value="Man" checked> Man</label>
              <label class="bullet-pill"><input type="radio" name="division" value="Women"> Women</label>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Status Turnamen</label>
            <select name="status" id="t-status" class="form-control">
              <option value="Aktif">Aktif (Berjalan)</option>
              <option value="Akan Datang">Akan Datang</option>
              <option value="Selesai">Selesai</option>
              <option value="Draft">Draft</option>
            </select>
          </div>
        </div>

        <!-- Category (Bullet: Senior / Junior / Youth) -->
        <div class="form-group">
          <label class="form-label">Category <span class="req">*</span></label>
          <div class="bullet-group">
            <label class="bullet-pill"><input type="radio" name="category" value="Senior" checked> Senior</label>
            <label class="bullet-pill"><input type="radio" name="category" value="Junior"> Junior</label>
            <label class="bullet-pill"><input type="radio" name="category" value="Youth"> Youth</label>
          </div>
        </div>

        <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">

        <div class="form-group" style="margin-bottom:4px;">
          <label class="form-label"><i class="fa-regular fa-image" style="color:#0057A5;"></i> Upload Logo Turnamen (Opsional)</label>
          <div class="upload-logos-box">
            <div class="upload-slot">
              <div class="upload-slot-title">Logo Kiri (TopLeft)</div>
              <input type="file" name="logo_left" id="t-logo-left" accept="image/*" onchange="previewLogo(this, 'prev-left')">
              <div class="upload-preview" id="prev-left"><span class="upload-preview-empty">Preview</span></div>
            </div>
            <div class="upload-slot">
              <div class="upload-slot-title">Logo Banner (Banner)</div>
              <input type="file" name="logo_banner" id="t-logo-banner" accept="image/*" onchange="previewLogo(this, 'prev-banner')">
              <div class="upload-preview wide" id="prev-banner"><span class="upload-preview-empty">Preview</span></div>
            </div>
            <div class="upload-slot">
              <div class="upload-slot-title">Logo Kanan (TopRight)</div>
              <input type="file" name="logo_right" id="t-logo-right" accept="image/*" onchange="previewLogo(this, 'prev-right')">
              <div class="upload-preview" id="prev-right"><span class="upload-preview-empty">Preview</span></div>
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer equal">
        <button type="submit" class="btn btn-primary" id="t-save-btn"><i class="fa-solid fa-floppy-disk"></i> Save Tournament</button>
        <button type="button" class="btn btn-outline" onclick="VolleyApp.closeModal('tournament-modal')"><i class="fa-solid fa-xmark"></i> Batal</button>
      </div>
    </form>
  </div>
</div>

<script>
let tournamentsCache = [];

function previewLogo(input, boxId) {
  const box = document.getElementById(boxId);
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => { box.innerHTML = `<img src="${e.target.result}" alt="Preview">`; };
    reader.readAsDataURL(input.files[0]);
  }
}

function setPreview(boxId, path) {
  const box = document.getElementById(boxId);
  const url = VolleyApp.mediaUrl(path);
  box.innerHTML = url ? `<img src="${VolleyApp.esc(url)}" alt="Logo">` : '<span class="upload-preview-empty">Preview</span>';
}

function openCreateTournament() {
  document.getElementById('t-modal-title').textContent = 'Buat Turnamen Baru';
  document.getElementById('tournament-form').reset();
  document.getElementById('t-id').value = '';
  document.querySelector('input[name="division"][value="Man"]').checked = true;
  document.querySelector('input[name="category"][value="Senior"]').checked = true;
  setPreview('prev-left', '');
  setPreview('prev-banner', '');
  setPreview('prev-right', '');
  VolleyApp.openModal('tournament-modal');
}

function openEditTournament(id) {
  const t = tournamentsCache.find(x => Number(x.id) === Number(id));
  if (!t) return;
  document.getElementById('t-modal-title').textContent = 'Edit Detail Turnamen';
  document.getElementById('tournament-form').reset();
  document.getElementById('t-id').value = t.id;
  document.getElementById('t-name').value = t.name || '';
  document.getElementById('t-province').value = t.province || '';
  document.getElementById('t-venue').value = t.venue || '';
  document.getElementById('t-start').value = t.start_date || '';
  document.getElementById('t-end').value = t.end_date || '';
  document.getElementById('t-status').value = t.status || 'Aktif';

  const divEl = document.querySelector(`input[name="division"][value="${t.division || 'Man'}"]`);
  if (divEl) divEl.checked = true;
  const catEl = document.querySelector(`input[name="category"][value="${t.category || 'Senior'}"]`);
  if (catEl) catEl.checked = true;

  setPreview('prev-left', t.logo_left);
  setPreview('prev-banner', t.logo_banner);
  setPreview('prev-right', t.logo_right);
  VolleyApp.openModal('tournament-modal');
}

async function deleteTournament(id, name) {
  if (!confirm(`Hapus turnamen "${name}" beserta seluruh fase dan jadwalnya?`)) return;
  const fd = new FormData();
  fd.append('id', id);
  const res = await fetch(window.VOLLEY_BASE + '/api/tournaments.php?action=delete', { method: 'POST', body: fd });
  const json = await res.json();
  if (json.ok) {
    VolleyApp.toast(json.message, 'success');
    loadTournaments();
  } else {
    VolleyApp.toast(json.message || 'Gagal menghapus turnamen', 'error');
  }
}

async function loadTournaments() {
  const statusTop = document.getElementById('global-status-filter').value;
  const statusCol = document.getElementById('filter-status-col').value;
  const status = (statusCol !== 'ALL') ? statusCol : statusTop;
  const q = document.getElementById('filter-q').value.trim();
  const prov = document.getElementById('filter-prov').value.trim();
  const date = document.getElementById('filter-date').value.trim();

  const params = new URLSearchParams({ action: 'list', status, q, province: prov, date });
  const tbody = document.getElementById('tournament-tbody');
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/tournaments.php?' + params.toString());
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    tournamentsCache = json.data || [];

    const mList = document.getElementById('tournament-mobile-list');
    if (!tournamentsCache.length) {
      tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><strong>Belum ada turnamen ditemukan</strong>Klik "+ Buat Turnamen Baru" atau ubah filter status.</div></td></tr>';
      if (mList) mList.innerHTML = '<div class="empty-state"><strong>Belum ada turnamen ditemukan</strong>Klik "+ Buat Turnamen Baru".</div>';
      return;
    }

    const { esc, renderLogo, statusBadge, isWomen } = VolleyApp;
    if (mList) {
      mList.innerHTML = '<div class="vms-card-list">' + tournamentsCache.map(t => {
        const pink = isWomen(t.division);
        const safeName = JSON.stringify(t.name).replace(/"/g, '&quot;');
        return `<div class="vms-item-card ${pink ? 'theme-pink' : ''}">
          <div class="vms-item-head">
            ${renderLogo(t.logo_left, t.name.slice(0, 3), 42)}
            <div style="min-width:0;flex:1;">
              <div class="vms-item-title">${esc(t.name)}</div>
              <div class="vms-item-sub"><i class="fa-solid fa-location-dot" style="color:#0057A5;"></i> ${esc(t.province)} • ${esc(t.venue)}</div>
            </div>
            ${statusBadge(t.status)}
          </div>
          <div class="vms-item-meta">
            <span class="badge ${pink ? 'badge-putri' : 'badge-putra'}">${esc(t.division)}</span>
            <span class="badge badge-indigo">${esc(t.category)}</span>
            <span class="vms-date-chip"><i class="fa-regular fa-calendar"></i> ${esc(t.start_date)} s/d ${esc(t.end_date)}</span>
          </div>
          <div class="vms-item-actions">
            <button type="button" class="btn btn-warning btn-sm" onclick="openEditTournament(${t.id})"><i class="fa-solid fa-pen-to-square"></i> Edit</button>
            <a href="${window.VOLLEY_BASE}/panel/detail_turnamen.php?id=${t.id}" class="btn btn-primary btn-sm"><i class="fa-solid fa-eye"></i> Detail</a>
            <button type="button" class="btn btn-danger btn-sm" onclick="deleteTournament(${t.id}, ${safeName})"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>`;
      }).join('') + '</div>';
    }
    tbody.innerHTML = tournamentsCache.map(t => {
      const divBadge = t.division === 'Women'
        ? '<span class="badge badge-putri">Women</span>'
        : '<span class="badge badge-putra">Man</span>';
      return `<tr class="${VolleyApp.isWomen(t.division) ? 'row-pink' : ''}">
        <td>
          <div class="cell-entity">
            ${renderLogo(t.logo_left, t.name.slice(0, 3), 34)}
            <div>
              <div style="font-weight:800;color:#0f172a;">${esc(t.name)}</div>
              <div style="font-size:11.5px;color:#64748b;font-weight:500;">${t.phase_count || 0} Fase • ${t.match_count || 0} Pertandingan ${t.live_count > 0 ? '<span class="badge badge-live" style="padding:1px 6px;font-size:10px;margin-left:4px;">LIVE</span>' : ''}</div>
            </div>
          </div>
        </td>
        <td><strong>${esc(t.province)}</strong><br><span style="font-size:12px;color:#64748b;">${esc(t.venue)}</span></td>
        <td style="white-space:nowrap;">${esc(t.start_date)}</td>
        <td style="white-space:nowrap;">${esc(t.end_date)}</td>
        <td>${divBadge}</td>
        <td><span class="badge badge-indigo">${esc(t.category)}</span></td>
        <td class="text-center">${statusBadge(t.status)}</td>
        <td class="text-center">
          <div class="action-group">
            <button type="button" class="btn-icon edit" title="Edit Turnamen" onclick="openEditTournament(${t.id})"><i class="fa-solid fa-pen-to-square"></i></button>
            <a href="${window.VOLLEY_BASE}/panel/detail_turnamen.php?id=${t.id}" class="btn-icon view" title="Detail &amp; Fase Turnamen"><i class="fa-solid fa-eye"></i></a>
            <button type="button" class="btn-icon del" title="Hapus Turnamen" onclick="deleteTournament(${t.id}, ${JSON.stringify(t.name).replace(/"/g, '&quot;')})"><i class="fa-solid fa-trash"></i></button>
          </div>
        </td>
      </tr>`;
    }).join('');
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="8" style="color:#dc2626;text-align:center;padding:24px;">Error: ${VolleyApp.esc(err.message)}</td></tr>`;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const debounced = VolleyApp.debounce(loadTournaments, 220);
  document.getElementById('global-status-filter').addEventListener('change', () => {
    document.getElementById('filter-status-col').value = 'ALL';
    loadTournaments();
  });
  document.getElementById('filter-status-col').addEventListener('change', loadTournaments);
  document.getElementById('filter-q').addEventListener('input', debounced);
  document.getElementById('filter-prov').addEventListener('input', debounced);
  document.getElementById('filter-date').addEventListener('input', debounced);

  document.getElementById('tournament-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('t-save-btn');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    try {
      const fd = new FormData(e.target);
      const isEdit = Boolean(fd.get('id'));
      const res = await fetch(window.VOLLEY_BASE + '/api/tournaments.php?action=' + (isEdit ? 'update' : 'create'), {
        method: 'POST',
        body: fd
      });
      const json = await res.json();
      if (!json.ok) throw new Error(json.message);
      VolleyApp.toast(json.message, 'success');
      VolleyApp.closeModal('tournament-modal');
      loadTournaments();
    } catch (err) {
      VolleyApp.toast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save Tournament';
    }
  });

  loadTournaments();
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
