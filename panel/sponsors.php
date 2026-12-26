<?php
$pageTitle = 'Sponsor & TV Board';
$activeNav = 'sponsors';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1 class="page-title"><i class="fa-solid fa-tv" style="color:#0057A5;"></i> SPONSOR &amp; TV SCOREBOARD</h1>
    <p class="page-subtitle">Import gambar logo sponsor untuk ditampilkan pada bar atas layar TV / LED Videotron.</p>
  </div>
  <a href="<?= $basePrefix ?>/scoreboard.php" target="_blank" class="btn btn-primary btn-pill"><i class="fa-solid fa-tv"></i> Buka Layar TV</a>
</div>

<div class="card">
  <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;">Preview Bar Sponsor Atas (Layar TV)</h3>
  <div style="background:linear-gradient(135deg,#dc2626 0 14%,#e2e8f0 14% 86%,#dc2626 86% 100%);padding:18px;border-radius:14px;display:flex;justify-content:center;">
    <div id="sponsor-preview-strip" style="background:#fff;padding:10px 24px;border-radius:14px;box-shadow:0 6px 20px rgba(0,0,0,0.14);display:flex;align-items:center;justify-content:center;gap:22px;flex-wrap:wrap;min-height:58px;min-width:260px;">
      <span style="color:#94a3b8;font-size:13px;font-weight:600;">Belum ada logo sponsor aktif</span>
    </div>
  </div>
</div>

<div class="card">
  <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;"><i class="fa-solid fa-cloud-arrow-up" style="color:#0057A5;margin-right:6px;"></i>Upload / Import Logo Sponsor</h3>
  <form id="sponsor-upload-form" enctype="multipart/form-data">
    <div class="form-grid-2" style="align-items:end;">
      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Pilih Gambar Logo Sponsor (bisa pilih banyak sekaligus)</label>
        <input type="file" name="logos[]" id="sponsor-files" class="form-control" accept="image/*" multiple required>
        <div style="font-size:11.5px;color:#64748b;margin-top:5px;">Format: PNG (disarankan transparan), JPG, WEBP, SVG. Maks. 5 MB/file.</div>
      </div>
      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Nama / Keterangan (Opsional)</label>
        <div style="display:flex;gap:10px;">
          <input type="text" name="name" id="sponsor-name" class="form-control" placeholder="Otomatis dari nama file jika kosong">
          <button type="submit" class="btn btn-primary" id="btn-upload-sponsor"><i class="fa-solid fa-upload"></i> Upload</button>
        </div>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <h3 style="margin:0 0 14px;font-size:15px;font-weight:800;">Daftar Logo Sponsor</h3>
  <div class="table-scroll">
    <table class="data-table" style="min-width:600px;">
      <thead>
        <tr>
          <th style="width:90px;" class="text-center">Urutan</th>
          <th style="width:140px;" class="text-center">Preview</th>
          <th>Nama Sponsor</th>
          <th style="width:120px;" class="text-center">Status</th>
          <th style="width:150px;" class="text-center">Action</th>
        </tr>
      </thead>
      <tbody id="sponsors-tbody">
        <tr><td colspan="5" style="text-align:center;padding:24px;color:#64748b;">Memuat logo sponsor...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<script>
async function loadSponsors() {
  const { esc, mediaUrl } = VolleyApp;
  const tbody = document.getElementById('sponsors-tbody');
  const strip = document.getElementById('sponsor-preview-strip');
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/sponsors.php?action=list&t=' + Date.now());
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    const list = json.data || [];

    const active = list.filter(s => Number(s.is_active) === 1);
    strip.innerHTML = active.length
      ? active.map(s => `<img src="${esc(mediaUrl(s.logo))}" alt="${esc(s.name)}" style="height:40px;max-width:160px;object-fit:contain;">`).join('')
      : '<span style="color:#94a3b8;font-size:13px;font-weight:600;">Belum ada logo sponsor aktif — upload gambar di bawah.</span>';

    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><strong>Belum ada logo sponsor</strong>Upload 1 atau beberapa gambar sponsor untuk ditampilkan di atas Layar TV.</div></td></tr>';
      return;
    }

    tbody.innerHTML = list.map(s => `
      <tr>
        <td class="text-center">
          <input type="number" class="form-control" style="width:68px;margin:0 auto;text-align:center;padding:6px;" value="${s.sort_order}" id="sp-ord-${s.id}">
        </td>
        <td class="text-center">
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:6px;display:inline-flex;align-items:center;justify-content:center;height:48px;min-width:90px;">
            <img src="${esc(mediaUrl(s.logo))}" alt="${esc(s.name)}" style="max-height:36px;max-width:110px;object-fit:contain;">
          </div>
        </td>
        <td>
          <input type="text" class="form-control" value="${esc(s.name)}" id="sp-name-${s.id}" style="padding:7px 10px;">
        </td>
        <td class="text-center">
          <button type="button" class="badge ${Number(s.is_active) === 1 ? 'badge-aktif' : 'badge-selesai'}" style="border:none;cursor:pointer;" onclick="toggleSponsor(${s.id})">
            ${Number(s.is_active) === 1 ? 'Aktif' : 'Nonaktif'}
          </button>
        </td>
        <td class="text-center">
          <div class="action-group">
            <button type="button" class="btn-icon view" title="Simpan Nama &amp; Urutan" onclick="saveSponsorMeta(${s.id})"><i class="fa-solid fa-floppy-disk"></i></button>
            <button type="button" class="btn-icon del" title="Hapus Sponsor" onclick="deleteSponsor(${s.id})"><i class="fa-solid fa-trash"></i></button>
          </div>
        </td>
      </tr>
    `).join('');
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="5" style="color:#dc2626;text-align:center;padding:20px;">${esc(err.message)}</td></tr>`;
  }
}

async function saveSponsorMeta(id) {
  const name = document.getElementById('sp-name-' + id).value;
  const sort_order = document.getElementById('sp-ord-' + id).value;
  const res = await fetch(window.VOLLEY_BASE + '/api/sponsors.php?action=update_name', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, name, sort_order })
  });
  const json = await res.json();
  VolleyApp.toast(json.message, json.ok ? 'success' : 'error');
  loadSponsors();
}

async function toggleSponsor(id) {
  const fd = new FormData();
  fd.append('id', id);
  const res = await fetch(window.VOLLEY_BASE + '/api/sponsors.php?action=toggle', { method: 'POST', body: fd });
  const json = await res.json();
  VolleyApp.toast(json.message, json.ok ? 'success' : 'error');
  loadSponsors();
}

async function deleteSponsor(id) {
  if (!confirm('Hapus logo sponsor ini?')) return;
  const fd = new FormData();
  fd.append('id', id);
  const res = await fetch(window.VOLLEY_BASE + '/api/sponsors.php?action=delete', { method: 'POST', body: fd });
  const json = await res.json();
  VolleyApp.toast(json.message, json.ok ? 'success' : 'error');
  loadSponsors();
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('sponsor-upload-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('btn-upload-sponsor');
    btn.disabled = true;
    btn.textContent = 'Mengunggah...';
    try {
      const fd = new FormData(e.target);
      const res = await fetch(window.VOLLEY_BASE + '/api/sponsors.php?action=upload', { method: 'POST', body: fd });
      const json = await res.json();
      if (!json.ok) throw new Error(json.message);
      VolleyApp.toast(json.message, 'success');
      e.target.reset();
      loadSponsors();
    } catch (err) {
      VolleyApp.toast(err.message, 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-upload"></i> Upload';
    }
  });
  loadSponsors();
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
