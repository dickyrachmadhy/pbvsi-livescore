<?php
/**
 * Official International Volleyball Scoresheet Print Output (A4 Landscape)
 * Exact FIVB / AVC 2013 layout powered by shared assets/js/fivb-sheet.js & assets/css/fivb-sheet.css
 */
require __DIR__ . '/includes/auth.php';
requireAdminLogin();
$basePrefix = getBaseUrlPrefix();
$matchId = (int)($_GET['match_id'] ?? 0);
if ($matchId <= 0) {
    echo 'ID pertandingan tidak valid.';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Official Scoresheet #<?= $matchId ?></title>
  <link rel="icon" type="image/png" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/fivb-sheet.css?v=4">
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 10px;
      font-family: Arial, Helvetica, sans-serif;
      background: #e5e7eb;
      color: #000;
    }
    .toolbar {
      display: flex;
      gap: 8px;
      justify-content: flex-end;
      max-width: 287mm;
      margin: 0 auto 8px;
    }
    .toolbar button, .toolbar a {
      background: #312783;
      color: #fff;
      border: none;
      border-radius: 6px;
      padding: 7px 14px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
    }
    .toolbar .back {
      background: #fff;
      color: #312783;
      border: 1.5px solid #312783;
    }
    .fivb-mid-stack {
      display: flex;
      flex-direction: column;
      gap: 3px;
    }
  </style>
</head>
<body>

<div class="toolbar no-print">
  <a href="<?= $basePrefix ?>/panel/escorer.php?match_id=<?= $matchId ?>" class="back">&larr; Kembali ke e-Scorer</a>
  <button type="button" onclick="window.print()">Print / Save PDF (A4 Landscape)</button>
</div>

<div class="fivb-print-page" id="sheet-root">Memuat Official Scoresheet...</div>

<script src="<?= $basePrefix ?>/assets/js/fivb-sheet.js?v=3"></script>
<script>
const MATCH_ID = <?= $matchId ?>;
const BASE = <?= json_encode($basePrefix) ?>;

function formatNow() {
  const d = new Date();
  const p = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}`;
}

function renderSheet(m) {
  const logoPath = m.tournament_banner || m.tournament_logo || '';
  const logoSrc = logoPath ? `${BASE}/${logoPath}` : `${BASE}/uploads/logo_pbvsi.png`;
  const bo = Number(m.best_of) === 3 ? 3 : 5;
  const page = document.getElementById('sheet-root');
  page.classList.toggle('is-bo3', bo === 3);

  const middleRows = bo === 3
    ? `
      <div class="fivb-print-row2">
        ${FivbSheet.renderSetBox(m, 1, true, false)}
        ${FivbSheet.renderSetBox(m, 2, false, false)}
      </div>
      <div class="fivb-print-row3">
        ${FivbSheet.renderSetBox(m, 3, true, true)}
        ${FivbSheet.renderChangeSideBox(m, 3)}
        ${FivbSheet.renderPrintRosterBox(m)}
      </div>`
    : `
      <div class="fivb-print-row2">
        ${FivbSheet.renderSetBox(m, 1, true, false)}
        ${FivbSheet.renderSetBox(m, 2, false, false)}
      </div>
      <div class="fivb-print-row2">
        ${FivbSheet.renderSetBox(m, 3, true, false)}
        ${FivbSheet.renderSetBox(m, 4, false, false)}
      </div>
      <div class="fivb-print-row3">
        ${FivbSheet.renderSetBox(m, 5, true, true)}
        ${FivbSheet.renderChangeSideBox(m, 5)}
        ${FivbSheet.renderPrintRosterBox(m)}
      </div>`;

  page.innerHTML = `
    ${FivbSheet.renderTitleBox(m, true, logoSrc)}
    ${middleRows}
    <div class="fivb-print-bot">
      ${FivbSheet.renderSanctionsBox(m, false)}
      <div class="fivb-mid-stack">
        ${FivbSheet.renderRemarksBox(m, false)}
        ${FivbSheet.renderApprovalBox(m, false)}
      </div>
      ${FivbSheet.renderResultsBox(m)}
    </div>

    <div class="fivb-print-footer">
      <span>EScore : Standard (FIVB/AVC Official Layout &bull; BO${bo})</span>
      <span>${formatNow()}</span>
      <span>PBVSI / avcescore</span>
    </div>
  `;
}

fetch(`${BASE}/api/escorer.php?action=load&id=${MATCH_ID}&t=${Date.now()}`)
  .then(r => r.json())
  .then(j => {
    if (!j.ok) throw new Error(j.message);
    renderSheet(j.data);
  })
  .catch(e => {
    document.getElementById('sheet-root').textContent = 'Error: ' + e.message;
  });
</script>
</body>
</html>
