<?php
/**
 * One-click Database Auto-Installer & JSON Synchronizer
 * Visit http://localhost/LiveScores/setup.php to import schema + seed data and generate JSON files.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/sync.php';

$messages = [];
$errors = [];

try {
    $dsnNoDb = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsnNoDb, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $messages[] = 'Koneksi MySQL (phpMyAdmin) berhasil: <code>' . DB_USER . '@' . DB_HOST . ':' . DB_PORT . '</code>';

    if (isset($_POST['run_install']) || isset($_GET['auto'])) {
        $sqlFile = __DIR__ . '/database/volleyball_livescore.sql';
        $sql = file_get_contents($sqlFile);
        $pdo->exec($sql);
        $messages[] = 'Database <code>' . DB_NAME . '</code> beserta seluruh tabel dan data contoh berhasil diimport!';

        $res = syncAllJson();
        $messages[] = 'File JSON terpisah berhasil dibuat: '
            . '<code>data/tournaments.json</code> (' . $res['tournaments']['count'] . ' turnamen), '
            . '<code>data/teams.json</code> (' . $res['teams']['count'] . ' tim), '
            . '<code>data/livescore.json</code> (' . $res['livescore']['live_count'] . ' live match).';
    }
} catch (Exception $e) {
    $errors[] = $e->getMessage();
}

$dbExists = false;
$tableStats = [];
try {
    $db = getDB();
    $dbExists = true;
    foreach (['tournaments', 'teams', 'team_players', 'team_officials', 'tournament_phases', 'phase_groups', 'group_teams', 'matches'] as $tbl) {
        $cnt = (int)$db->query("SELECT COUNT(*) FROM `$tbl`")->fetchColumn();
        $tableStats[$tbl] = $cnt;
    }
} catch (Exception $e) {
    // DB not installed yet
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup Database — Live Score Volleyball Profesional</title>
<link rel="icon" type="image/png" href="uploads/logo_pbvsi.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Inter', sans-serif; background: #eef2f6; color: #1e293b; margin: 0; padding: 32px 16px; }
  .card { max-width: 720px; margin: 0 auto; background: #fff; border-radius: 16px; box-shadow: 0 12px 32px rgba(46,35,117,0.12); overflow: hidden; }
  .head { background: #2e2375; color: #fff; padding: 24px 28px; }
  .head h1 { margin: 0; font-size: 22px; }
  .head p { margin: 6px 0 0; opacity: 0.85; font-size: 14px; }
  .body { padding: 24px 28px; }
  .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 14px; font-size: 14px; }
  .alert.ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
  .alert.err { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
  table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px; }
  th, td { text-align: left; padding: 9px 12px; border-bottom: 1px solid #e2e8f0; }
  th { background: #f8fafc; color: #475569; font-weight: 600; }
  .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
  .btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 20px; border-radius: 10px; font-weight: 600; font-size: 14px; text-decoration: none; border: none; cursor: pointer; }
  .btn-primary { background: #2e2375; color: #fff; }
  .btn-success { background: #16a34a; color: #fff; }
  .btn-outline { background: #fff; color: #2e2375; border: 1.5px solid #cbd5e1; }
  code { background: rgba(15,23,42,0.06); padding: 2px 6px; border-radius: 4px; font-size: 13px; }
</style>
</head>
<body>
<div class="card">
  <div class="head" style="display:flex;align-items:center;gap:14px;">
    <img src="uploads/logo_pbvsi.png" alt="PBVSI Logo" style="width:48px;height:48px;border-radius:50%;background:#fff;padding:2px;object-fit:contain;flex-shrink:0;">
    <div>
      <h1>Setup Database Volleyball Live Score</h1>
      <p>Integrasi otomatis MySQL phpMyAdmin (<code>root</code> / password kosong) &amp; sinkronisasi file JSON ringan.</p>
    </div>
  </div>
  <div class="body">
    <?php foreach ($messages as $m): ?>
      <div class="alert ok"><?= $m ?></div>
    <?php endforeach; ?>
    <?php foreach ($errors as $e): ?>
      <div class="alert err"><strong>Error:</strong> <?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <?php if ($dbExists): ?>
      <p><strong>Status Database:</strong> <code><?= DB_NAME ?></code> sudah aktif.</p>
      <table>
        <thead><tr><th>Tabel</th><th>Jumlah Data</th></tr></thead>
        <tbody>
          <?php foreach ($tableStats as $tbl => $cnt): ?>
            <tr><td><code><?= $tbl ?></code></td><td><strong><?= $cnt ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p>Database belum tersedia atau belum terhubung. Pastikan Apache &amp; MySQL pada WAMP64 sudah menyala (ikon hijau).</p>
    <?php endif; ?>

    <form method="post" onsubmit="return confirm('Proses ini akan menginstall ulang database &amp; mengisi data contoh. Lanjutkan?');">
      <div class="actions">
        <button type="submit" name="run_install" value="1" class="btn btn-primary">Install / Reset Database &amp; Sync JSON</button>
        <a href="index.php" class="btn btn-success">Buka Website Live Score</a>
        <a href="panel/turnamen.php" class="btn btn-outline">Buka Admin Panel</a>
      </div>
    </form>

    <p style="margin-top:20px;font-size:13px;color:#64748b;">
      File SQL manual untuk phpMyAdmin: <code>database/volleyball_livescore.sql</code><br>
      File JSON terpisah: <code>data/tournaments.json</code>, <code>data/teams.json</code>, <code>data/livescore.json</code>
    </p>
  </div>
</div>
</body>
</html>
