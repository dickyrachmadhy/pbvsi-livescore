<?php
$pageTitle = 'Dashboard — Live Score Pertandingan';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';

$stats = ['tournaments' => 0, 'teams' => 0, 'live' => 0, 'scheduled' => 0, 'finished' => 0];
$dbError = '';
try {
    $pdo = getDB();
    $stats['tournaments'] = (int)$pdo->query("SELECT COUNT(*) FROM tournaments")->fetchColumn();
    $stats['teams'] = (int)$pdo->query("SELECT COUNT(*) FROM teams")->fetchColumn();
    $stats['live'] = (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE status = 'live'")->fetchColumn();
    $stats['scheduled'] = (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE status = 'scheduled'")->fetchColumn();
    $stats['finished'] = (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE status = 'finished'")->fetchColumn();
} catch (Exception $e) {
    $dbError = $e->getMessage();
}
?>

<?php if ($dbError): ?>
  <div class="card" style="border-left:4px solid #dc2626;background:#fef2f2;color:#991b1b;">
    <strong><i class="fa-solid fa-triangle-exclamation"></i> Database Belum Terhubung</strong>
    <p style="margin:6px 0 10px;"><?= htmlspecialchars($dbError) ?></p>
    <a href="<?= $basePrefix ?>/setup.php" class="btn btn-danger btn-sm">Buka Setup Database Otomatis</a>
  </div>
<?php endif; ?>

<div class="page-head">
  <div>
    <h1 class="page-title"><i class="fa-solid fa-tower-broadcast" style="color:#00A9E8;"></i> DASHBOARD LIVE SCORE</h1>
    <p class="page-subtitle">Ringkasan pertandingan real-time dari <code>data/livescore.json</code>.</p>
  </div>
  <div class="dash-hero-actions">
    <a href="<?= $basePrefix ?>/panel/livescore.php" class="btn btn-success btn-pill"><i class="fa-solid fa-sliders"></i> Operator Live</a>
    <a href="<?= $basePrefix ?>/panel/turnamen.php" class="btn btn-primary btn-pill"><i class="fa-solid fa-trophy"></i> Turnamen</a>
  </div>
</div>

<!-- KPI Summary Grid (2 columns on mobile, 4 columns on desktop) -->
<div class="kpi-grid">
  <div class="dash-kpi-card is-live">
    <div class="kpi-icon" style="background:#fee2e2;color:#dc2626;"><i class="fa-solid fa-circle-dot"></i></div>
    <div>
      <div class="kpi-val" id="kpi-live"><?= $stats['live'] ?></div>
      <div class="kpi-label">Match LIVE</div>
    </div>
  </div>
  <div class="dash-kpi-card is-indigo">
    <div class="kpi-icon" style="background:#e6f5fd;color:#312783;"><i class="fa-solid fa-trophy"></i></div>
    <div>
      <div class="kpi-val"><?= $stats['tournaments'] ?></div>
      <div class="kpi-label">Turnamen</div>
    </div>
  </div>
  <div class="dash-kpi-card is-cyan">
    <div class="kpi-icon" style="background:#e0f2fe;color:#0057A5;"><i class="fa-solid fa-users"></i></div>
    <div>
      <div class="kpi-val"><?= $stats['teams'] ?></div>
      <div class="kpi-label">Tim Terdaftar</div>
    </div>
  </div>
  <div class="dash-kpi-card is-green">
    <div class="kpi-icon" style="background:#dcfce7;color:#15803d;"><i class="fa-solid fa-circle-check"></i></div>
    <div>
      <div class="kpi-val"><?= $stats['finished'] ?></div>
      <div class="kpi-label">Selesai • <?= $stats['scheduled'] ?> Jadwal</div>
    </div>
  </div>
</div>

<!-- Live Matches Arena Panel -->
<div class="dash-live-panel">
  <div class="dash-live-head">
    <h3 class="dash-live-title">
      <span class="dot-live" style="background:#ff4d4f;box-shadow:0 0 8px #ff4d4f;"></span>
      Pertandingan LIVE
    </h3>
    <span id="last-sync-label" class="dash-sync-pill"><i class="fa-solid fa-rotate"></i> Sync...</span>
  </div>
  <div id="live-matches-box" class="dash-live-grid"></div>
</div>

<!-- Upcoming & Recent Grid -->
<div class="form-grid-2" style="gap:16px;">
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
      <h3 style="margin:0;font-size:14.5px;font-weight:800;"><i class="fa-regular fa-calendar-days" style="color:#0057A5;margin-right:6px;"></i>Jadwal Mendatang</h3>
      <a href="<?= $basePrefix ?>/panel/livescore.php" style="font-size:12px;font-weight:700;color:#0057A5;">Semua →</a>
    </div>
    <div id="upcoming-box" class="dash-list-stack"></div>
  </div>

  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
      <h3 style="margin:0;font-size:14.5px;font-weight:800;"><i class="fa-solid fa-flag-checkered" style="color:#16a34a;margin-right:6px;"></i>Hasil Terakhir</h3>
      <a href="<?= $basePrefix ?>/panel/turnamen.php" style="font-size:12px;font-weight:700;color:#0057A5;">Turnamen →</a>
    </div>
    <div id="recent-box" class="dash-list-stack"></div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const { esc, renderLogo, formatDateTimeShort, isWomen } = VolleyApp;

  async function loadDashboardLive() {
    try {
      const res = await fetch(window.VOLLEY_BASE + '/api/public.php?type=livescore&t=' + Date.now());
      const json = await res.json();

      document.getElementById('kpi-live').textContent = json.live_count || 0;
      document.getElementById('last-sync-label').innerHTML = '<i class="fa-solid fa-bolt"></i> ' + new Date(json.updated_at || Date.now()).toLocaleTimeString('id-ID');

      // LIVE MATCHES
      const liveBox = document.getElementById('live-matches-box');
      if (!json.live || !json.live.length) {
        liveBox.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:24px 12px;">
          <div style="font-size:14px;font-weight:800;margin-bottom:6px;">Belum ada pertandingan LIVE saat ini</div>
          <div style="font-size:12px;opacity:0.8;margin-bottom:12px;">Pilih jadwal pertandingan di Console Operator untuk mulai menayangkan skor.</div>
          <a href="${window.VOLLEY_BASE}/panel/livescore.php" class="btn btn-warning btn-sm btn-pill"><i class="fa-solid fa-play"></i> Pilih Jadwal Pertandingan</a>
        </div>`;
      } else {
        liveBox.innerHTML = json.live.map(m => {
          const pink = isWomen(m.category);
          const bo = Number(m.best_of) === 5 ? 'BO5' : 'BO3';
          const r = m.rules || {};
          let stateBadge = `<span class="badge badge-live" style="font-size:10px;padding:2px 8px;"><span class="dot-live"></span> SET ${m.current_set}</span>`;
          if (r.state === 'deuce') {
            stateBadge = `<span class="badge" style="background:#dc2626;color:#fff;font-size:10px;padding:2px 8px;"><i class="fa-solid fa-fire"></i> DEUCE</span>`;
          } else if (r.state === 'match_point' || r.state === 'set_point') {
            stateBadge = `<span class="badge" style="background:#facc15;color:#291F6C;font-size:10px;padding:2px 8px;"><i class="fa-solid fa-bolt"></i> ${esc(r.label)}</span>`;
          }

          const setsHtml = (m.set_scores || []).map((s, i) => `<span class="dash-set-pill">S${i+1}: ${s.a}-${s.b}</span>`).join('');
          const serveIcon = `<i class="fa-solid fa-volleyball" style="color:#facc15;font-size:11px;"></i>`;

          return `<div class="dash-lmc ${pink ? 'theme-pink' : ''}">
            <div class="dash-lmc-top">
              <span class="dash-lmc-tourney">${esc(m.tournament_name)} • ${esc(m.round_name)}</span>
              ${stateBadge}
            </div>

            <div class="dash-lmc-scores">
              <div class="dash-lmc-team">
                ${renderLogo(m.team_a.logo, m.team_a.code, 40)}
                <div class="dash-lmc-tname">${m.serving === 'A' ? serveIcon : ''}${esc(m.team_a.name)}</div>
                <div class="dash-lmc-pt">${m.team_a.score}</div>
              </div>

              <div class="dash-lmc-mid">
                <div class="dash-sets-chip">${m.team_a.sets} - ${m.team_b.sets}</div>
                <div style="font-size:10px;opacity:0.82;font-weight:700;">${bo} • ${esc(m.category)}</div>
              </div>

              <div class="dash-lmc-team">
                ${renderLogo(m.team_b.logo, m.team_b.code, 40)}
                <div class="dash-lmc-tname">${esc(m.team_b.name)}${m.serving === 'B' ? serveIcon : ''}</div>
                <div class="dash-lmc-pt">${m.team_b.score}</div>
              </div>
            </div>

            ${setsHtml ? `<div class="dash-set-history">${setsHtml}</div>` : ''}

            <div class="dash-lmc-actions">
              <a href="${window.VOLLEY_BASE}/panel/livescore.php?match_id=${m.id}" class="btn btn-warning btn-sm"><i class="fa-solid fa-pen-to-square"></i> Update Score</a>
              <a href="${window.VOLLEY_BASE}/scoreboard.php?match_id=${m.id}" target="_blank" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.14);color:#fff;border-color:rgba(255,255,255,0.3);"><i class="fa-solid fa-tv"></i> Layar TV</a>
            </div>
          </div>`;
        }).join('');
      }

      // UPCOMING
      const upBox = document.getElementById('upcoming-box');
      if (!json.upcoming || !json.upcoming.length) {
        upBox.innerHTML = '<div class="empty-state" style="padding:18px;">Tidak ada jadwal mendatang.</div>';
      } else {
        upBox.innerHTML = json.upcoming.map(m => {
          const pink = isWomen(m.category);
          return `<div class="dash-mini-card ${pink ? 'theme-pink' : ''}">
            <div class="dash-mini-top">
              <span>${esc(m.round_name)} • BO${m.best_of}</span>
              <span><i class="fa-regular fa-clock"></i> ${formatDateTimeShort(m.match_datetime)}</span>
            </div>
            <div class="dash-mini-vs">
              <div class="dash-mini-team">${renderLogo(m.team_a.logo, m.team_a.code, 26)}<span>${esc(m.team_a.name)}</span></div>
              <span class="dash-mini-score">VS</span>
              <div class="dash-mini-team right"><span>${esc(m.team_b.name)}</span>${renderLogo(m.team_b.logo, m.team_b.code, 26)}</div>
            </div>
            <div class="dash-mini-foot">
              <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(m.tournament_name)}</span>
              <a href="${window.VOLLEY_BASE}/panel/livescore.php?match_id=${m.id}" class="btn btn-primary btn-sm" style="padding:5px 10px;font-size:11px;"><i class="fa-solid fa-play"></i> Mulai</a>
            </div>
          </div>`;
        }).join('');
      }

      // RECENT
      const recBox = document.getElementById('recent-box');
      if (!json.recent || !json.recent.length) {
        recBox.innerHTML = '<div class="empty-state" style="padding:18px;">Belum ada hasil pertandingan.</div>';
      } else {
        recBox.innerHTML = json.recent.map(m => {
          const pink = isWomen(m.category);
          const sets = (m.set_scores || []).map(s => `${s.a}-${s.b}`).join(' · ');
          return `<div class="dash-mini-card ${pink ? 'theme-pink' : ''}">
            <div class="dash-mini-top">
              <span>${esc(m.round_name)} • BO${m.best_of}</span>
              <span class="badge badge-selesai" style="font-size:9.5px;padding:2px 7px;">SELESAI</span>
            </div>
            <div class="dash-mini-vs">
              <div class="dash-mini-team">${renderLogo(m.team_a.logo, m.team_a.code, 26)}<span>${esc(m.team_a.name)}</span></div>
              <span class="dash-mini-score">${m.team_a.sets} - ${m.team_b.sets}</span>
              <div class="dash-mini-team right"><span>${esc(m.team_b.name)}</span>${renderLogo(m.team_b.logo, m.team_b.code, 26)}</div>
            </div>
            <div class="dash-mini-foot">
              <span style="font-weight:700;">${esc(sets || m.tournament_name)}</span>
              <a href="${window.VOLLEY_BASE}/panel/detail_turnamen.php?id=${m.tournament_id}" class="btn btn-outline btn-sm" style="padding:5px 10px;font-size:11px;"><i class="fa-solid fa-eye"></i> Detail</a>
            </div>
          </div>`;
        }).join('');
      }
    } catch (err) {
      console.error(err);
    }
  }

  loadDashboardLive();
  setInterval(loadDashboardLive, 3000);
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
