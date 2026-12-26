/* =====================================================================
   Exact FIVB / AVC 2013 International Volleyball Scoresheet Renderer
   Shared by panel/escorer.php (live tabs) & panel/scoresheet.php (A4 print)
   Supports both BO5 (Sets 1–4 regular + Set 5 deciding) and BO3 (Sets 1–2 regular + Set 3 deciding)
   ===================================================================== */

window.FivbSheet = (function () {
  const ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI'];

  const SLASH_SVG = '<svg class="fivb-slash-svg" viewBox="0 0 10 10" preserveAspectRatio="none" aria-hidden="true"><line x1="0" y1="10" x2="10" y2="0" stroke="#002b8a" stroke-width="1.6"/></svg>';
  const CROSS_SVG = '<svg class="fivb-cross-svg" viewBox="0 0 12 12" preserveAspectRatio="none" aria-hidden="true"><line x1="1" y1="1" x2="11" y2="11" stroke="#002b8a" stroke-width="1.5"/><line x1="11" y1="1" x2="1" y2="11" stroke="#002b8a" stroke-width="1.5"/></svg>';

  function esc(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function boxChars(str, len) {
    const clean = String(str || '').toUpperCase().replace(/\s+/g, '');
    const count = len || Math.max(3, Math.min(4, clean.length));
    let out = '';
    for (let i = 0; i < count; i++) {
      out += `<span class="fivb-chr">${esc(clean[i] || '')}</span>`;
    }
    return out;
  }

  function teamCodeBoxes(str) {
    const clean = String(str || '').toUpperCase().replace(/\s+/g, '');
    const count = Math.max(3, Math.min(4, clean.length || 3));
    return boxChars(clean, count);
  }

  function parseHM(str) {
    if (!str) return ['', ''];
    const m = String(str).match(/(\d{1,2}):(\d{2})/);
    return m ? [m[1].padStart(2, '0'), m[2].padStart(2, '0')] : ['', ''];
  }

  function diffMinutes(startStr, endStr) {
    const [sh, sm] = parseHM(startStr);
    const [eh, em] = parseHM(endStr);
    if (sh === '' || eh === '') return '';
    let d = (Number(eh) * 60 + Number(em)) - (Number(sh) * 60 + Number(sm));
    if (d < 0) d += 1440;
    return d;
  }

  function blueX(cond) {
    return cond ? '<span class="fivb-x">X</span>' : '';
  }

  function srCircle(letter, active) {
    return `<span class="fivb-circ xs ${active ? 'marked' : ''}">${letter}${active ? CROSS_SVG : ''}</span>`;
  }

  function getSetObj(m, setNo) {
    return ((m.escorer && m.escorer.sets) || {})[String(setNo)] || {
      set_no: setNo, start_time: '', end_time: '', first_serve: 'A',
      starting_a: ['', '', '', '', '', ''], starting_b: ['', '', '', '', '', ''],
      rotation_a: ['', '', '', '', '', ''], rotation_b: ['', '', '', '', '', ''],
      subs_a: [], subs_b: [], pairs_a: [], pairs_b: [],
      timeouts_a: [], timeouts_b: [], rounds_a: [], rounds_b: [], point_log: []
    };
  }

  function isDecidingSet(m, setNo, forceFlag) {
    if (typeof forceFlag === 'boolean') return forceFlag;
    const bo = Number(m.best_of) === 3 ? 3 : 5;
    return Number(setNo) === bo;
  }

  /* ---- 1. TITLE HEADER BOX ---- */
  function renderTitleBox(m, includeLogo, logoUrl) {
    const meta = (m.escorer && m.escorer.meta) || {};
    const isWomen = /(women|putri)/i.test(m.category || '');
    const cat = String(m.division || '');
    const isSenior = /senior/i.test(cat);
    const isJunior = /junior/i.test(cat);
    const isYouth = /(youth|u-)/i.test(cat);
    const bo = Number(m.best_of) === 3 ? 3 : 5;

    let dStr = '      ', tStr = '    ';
    if (m.match_datetime) {
      const dm = String(m.match_datetime).match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
      if (dm) {
        dStr = dm[3] + dm[2] + dm[1].slice(2);
        tStr = dm[4] + dm[5];
      }
    }

    const inner = `
      <table class="fivb-tbl fivb-title-tbl">
        <tr>
          <td colspan="6" class="left fivb-comp-row">
            <span class="fivb-lbl-b">Name of the Competition :</span>
            <span class="fivb-blue fivb-comp-name">${esc(m.tournament_name)}</span>
          </td>
        </tr>
        <tr>
          <td rowspan="2" colspan="3" class="left fivb-meta-td">
            <div class="fivb-meta-line">
              <span class="fivb-ml-grp">City <span class="fivb-field-box fivb-blue">${esc(meta.city || m.province)}</span></span>
              <span class="fivb-ml-grp" style="margin-left:auto;">Country Code : <span class="fivb-boxes">${boxChars(meta.country_code || 'INA', 3)}</span></span>
            </div>
            <div class="fivb-meta-line" style="margin-top:3px;">
              <span class="fivb-ml-grp">Hall <span class="fivb-field-box fivb-blue">${esc(meta.hall || m.venue)}</span></span>
              <span class="fivb-ml-grp">Pool/Phase <span class="fivb-field-box sm fivb-blue">${esc(m.round_name)}</span></span>
              <span class="fivb-ml-grp">Match N° <span class="fivb-boxes">${boxChars(String(m.match_no).padStart(2, ' '), 2)}</span></span>
            </div>
          </td>
          <td colspan="3" class="fivb-dt-td">
            <div class="fivb-dt-row">
              <div>
                <div class="fivb-dt-inline"><span>Date</span> <span class="fivb-boxes">${boxChars(dStr, 6)}</span></div>
                <div class="fivb-sub-lbl"><span>D</span><span>M</span><span>Y</span></div>
              </div>
              <div>
                <div class="fivb-dt-inline"><span>Time</span> <span class="fivb-boxes">${boxChars(tStr, 4)}</span></div>
                <div class="fivb-sub-lbl"><span>H</span><span>mn</span></div>
              </div>
            </div>
          </td>
        </tr>
        <tr>
          <td colspan="3" class="fivb-tm-td">
            <div class="fivb-teams-title">
              <span class="fivb-aob">A<br>or<br>B</span>
              <span class="fivb-circ">A</span>
              <span class="fivb-boxes big">${teamCodeBoxes(m.team_a_code)}</span>
              <span class="fivb-vs-lbl"><b>TEAMS</b><br>vs</span>
              <span class="fivb-boxes big">${teamCodeBoxes(m.team_b_code)}</span>
              <span class="fivb-circ">B</span>
              <span class="fivb-aob">A<br>or<br>B</span>
            </div>
          </td>
        </tr>
        <tr>
          <td colspan="2" class="left fivb-div-td">
            Division : Men <span class="fivb-chk">${blueX(!isWomen)}</span> Women <span class="fivb-chk">${blueX(isWomen)}</span>
          </td>
          <td colspan="4" class="left fivb-div-td">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
              <span>Category : Senior <span class="fivb-chk">${blueX(isSenior)}</span> Junior <span class="fivb-chk">${blueX(isJunior)}</span> Youth <span class="fivb-chk">${blueX(isYouth)}</span></span>
              <span class="fivb-bo-tag">BO${bo}</span>
            </div>
          </td>
        </tr>
      </table>`;

    if (!includeLogo) return inner;
    return `<div class="fivb-hdr-grid">
      <div>${inner}</div>
      <div class="fivb-logo-box"><img src="${esc(logoUrl)}" alt="Logo"></div>
    </div>`;
  }

  /* ---- 2. POINTS GRIDS (1–48 regular, 1–8 left deciding, 1–30 right deciding) ---- */
  function ptCell(n, score, isFinished, checkVoid, minStart) {
    const isHit = (n > (minStart || 0)) && (n <= score);
    const isVoid = checkVoid && isFinished && n > score;
    return `<div class="fivb-pt ${isHit ? 'slash' : (isVoid ? 'void' : '')}"><span>${n}</span>${isHit ? SLASH_SVG : ''}</div>`;
  }

  function renderPoints48(score, isFinished) {
    let cols = '';
    for (let c = 0; c < 4; c++) {
      cols += '<div class="fivb-ptcol">';
      for (let r = 1; r <= 12; r++) {
        cols += ptCell(c * 12 + r, score, isFinished, true, 0);
      }
      cols += '</div>';
    }
    return `<div class="fivb-pts4">${cols}</div>`;
  }

  function renderPoints30(score, isFinished, minStart) {
    let cols = '';
    for (let c = 0; c < 3; c++) {
      cols += '<div class="fivb-ptcol">';
      for (let r = 1; r <= 10; r++) {
        cols += ptCell(c * 10 + r, score, isFinished, false, minStart || 0);
      }
      cols += '</div>';
    }
    return `<div class="fivb-pts3">${cols}</div>`;
  }

  function renderPoints8(score) {
    let rows = '';
    for (let r = 1; r <= 8; r++) {
      rows += ptCell(r, score, false, false, 0);
    }
    return `<div class="fivb-pts1">${rows}</div>`;
  }

  function renderTimeoutBox(tos) {
    const t1 = (tos && tos[0]) ? `${tos[0].score_a} : ${tos[0].score_b}` : ':';
    const t2 = (tos && tos[1]) ? `${tos[1].score_a} : ${tos[1].score_b}` : ':';
    return `<div class="fivb-to-wrap">
      <div class="fivb-to-hdr">&ldquo;T&rdquo;</div>
      <div class="fivb-to-row fivb-blue">${t1}</div>
      <div class="fivb-to-row fivb-blue">${t2}</div>
    </div>`;
  }

  function buildTeamMatrix(code, sideLabel, startArr, subs, rounds, firstServe, isDeciding, isFinished, finalPts) {
    const maxRounds = isDeciding ? 3 : 4;
    const zoneRounds = [[], [], [], [], [], []];
    (rounds || []).forEach((rd, idx) => {
      const z = Math.max(0, Math.min(5, idx % 6));
      zoneRounds[z].push(rd);
    });
    const subRows = [0, 1, 2, 3, 4, 5].map(i => (subs || []).filter(x => Number(x.zone) === i + 1));

    const roundCells = [];
    for (let rRow = 0; rRow < maxRounds; rRow++) {
      let tds = '';
      for (let z = 0; z < 6; z++) {
        const rd = zoneRounds[z][rRow];
        const idx1 = rRow + 1;
        const idx2 = rRow + (isDeciding ? 4 : 5);
        let content = '';
        if (rd) {
          const pts = rd.points || [];
          const endNum = rd.ended !== undefined ? rd.ended : (pts.length ? pts[pts.length - 1] : '');
          const isFinal = isFinished && Number(endNum) === Number(finalPts) && Number(finalPts) > 0;
          content = `<span class="fivb-blue fivb-rnd-val ${isFinal ? 'circled' : ''}">${esc(endNum !== '' ? endNum : (sideLabel === firstServe ? '✓' : 'X'))}</span>`;
        } else if (rRow === 0 && z === 0 && firstServe !== sideLabel && (rounds || []).length > 0) {
          content = '<span class="fivb-blue fivb-rnd-val">X</span>';
        }
        tds += `<td class="fivb-rnd-cell"><span class="rn-l">${idx1}</span><span class="rn-r">${idx2}</span>${content}</td>`;
      }
      roundCells.push(tds);
    }

    return {
      startTds: [0, 1, 2, 3, 4, 5].map(i => `<td class="fivb-start-num fivb-blue">${esc(startArr[i] || '')}</td>`).join(''),
      subNumTds: [0, 1, 2, 3, 4, 5].map(i => `<td class="fivb-sub-num fivb-blue">${subRows[i][0] ? esc(subRows[i][0].in) : ''}</td>`).join(''),
      subSc1Tds: [0, 1, 2, 3, 4, 5].map(i => `<td class="fivb-sub-sc">${subRows[i][0] ? `<span class="fivb-blue">${subRows[i][0].score_a}</span>:<span class="fivb-blue">${subRows[i][0].score_b}</span>` : ':'}</td>`).join(''),
      subSc2Tds: [0, 1, 2, 3, 4, 5].map(i => `<td class="fivb-sub-sc">${subRows[i][1] ? `<span class="fivb-blue">${subRows[i][1].score_a}</span>:<span class="fivb-blue">${subRows[i][1].score_b}</span>` : ':'}</td>`).join(''),
      roundTds: roundCells
    };
  }

  /* ---- 3. UNIFIED SET BOX (1 single HTML <table> so legend, I–VI, subs, rounds, Points & "T" align 100%) ---- */
  function renderSetBox(m, setNo, withLeftLegend, forceDeciding) {
    const isDeciding = isDecidingSet(m, setNo, forceDeciding);
    const maxRounds = isDeciding ? 3 : 4;
    const dataRowCount = 5 + maxRounds; // I-VI + start + subNum + subSc1 + subSc2 + rounds
    const s = getSetObj(m, setNo);
    const fin = (m.set_scores || [])[setNo - 1];
    const isFin = Boolean(fin);
    const sA = fin ? Number(fin.a) : (Number(m.current_set) === setNo ? Number(m.live_score_a) : 0);
    const sB = fin ? Number(fin.b) : (Number(m.current_set) === setNo ? Number(m.live_score_b) : 0);

    // Per FIVB rule: odd sets (1,3,5) = A left / B right; even sets (2,4) = B left / A right
    const leftSide = (setNo % 2 === 0 && !isDeciding) ? 'B' : 'A';
    const rightSide = (leftSide === 'A') ? 'B' : 'A';

    const sideData = (side) => side === 'A'
      ? { code: m.team_a_code, start: s.starting_a, subs: s.subs_a, rounds: s.rounds_a, tos: s.timeouts_a, pts: sA }
      : { code: m.team_b_code, start: s.starting_b, subs: s.subs_b, rounds: s.rounds_b, tos: s.timeouts_b, pts: sB };

    const L = sideData(leftSide);
    const R = sideData(rightSide);
    const [sh, sm] = parseHM(s.start_time);
    const [eh, em] = parseHM(s.end_time);

    const LM = buildTeamMatrix(L.code, leftSide, L.start, L.subs, L.rounds, s.first_serve, isDeciding, isFin, L.pts);
    const RM = buildTeamMatrix(R.code, rightSide, R.start, R.subs, R.rounds, s.first_serve, isDeciding, isFin, R.pts);

    const leftHdr = `<th colspan="6" class="fivb-set-hdr">
      <div class="fivb-sh-wrap">
        <span class="fivb-time-lbl">START<br>time<br><span class="fivb-t-sub">H&nbsp;&nbsp;mn</span></span>
        <span class="fivb-tbox"><b class="fivb-blue">${sh || '&nbsp;&nbsp;'}</b>:<b class="fivb-blue">${sm || '&nbsp;&nbsp;'}</b></span>
        <span class="fivb-tname">TEAM</span>
        <span class="fivb-boxes sm">${teamCodeBoxes(L.code)}</span>
        <span class="fivb-circ sm">${leftSide}</span>
        <span class="fivb-sr">${srCircle('S', s.first_serve === leftSide)}${srCircle('R', s.first_serve !== leftSide)}</span>
      </div>
    </th>`;

    const rightHdr = `<th colspan="6" class="fivb-set-hdr">
      <div class="fivb-sh-wrap">
        <span class="fivb-sr">${srCircle('S', s.first_serve === rightSide)}${srCircle('R', s.first_serve !== rightSide)}</span>
        <span class="fivb-circ sm">${rightSide}</span>
        <span class="fivb-boxes sm">${teamCodeBoxes(R.code)}</span>
        <span class="fivb-tname">TEAM</span>
        <span class="fivb-tbox"><b class="fivb-blue">${eh || '&nbsp;&nbsp;'}</b>:<b class="fivb-blue">${em || '&nbsp;&nbsp;'}</b></span>
        <span class="fivb-time-lbl">END<br>time<br><span class="fivb-t-sub">H&nbsp;&nbsp;mn</span></span>
      </div>
    </th>`;

    const legCell = (html, cls, extraAttr) => withLeftLegend ? `<td ${extraAttr || ''} class="fivb-leg-cell ${cls || ''}">${html}</td>` : '';
    const legVert = (text, span) => withLeftLegend ? `<td rowspan="${span}" class="fivb-leg-v"><span>${text}</span></td>` : '';

    // Left Points column: 1..8 single col for deciding set (change at 8), 1..48 for regular sets
    const leftPtsHtml = isDeciding ? renderPoints8(L.pts) : renderPoints48(L.pts, isFin);
    const rightPtsHtml = isDeciding ? renderPoints30(R.pts, isFin, 0) : renderPoints48(R.pts, isFin);

    const romanTds = ROMAN.map(r => `<th class="fivb-roman">${r}</th>`).join('');
    let roundRowsHtml = '';
    for (let r = 0; r < maxRounds; r++) {
      const idx1 = r + 1;
      const idx2 = r + (isDeciding ? 4 : 5);
      const ord1 = idx1 === 1 ? '1<sup>st</sup>' : (idx1 === 2 ? '2<sup>nd</sup>' : (idx1 === 3 ? '3<sup>rd</sup>' : `${idx1}<sup>th</sup>`));
      const ord2 = `${idx2}<sup>th</sup>`;
      roundRowsHtml += `<tr class="fivb-r-rnd">
        ${r === 0 ? legVert('Service<br>rounds', maxRounds) : ''}
        ${legCell(`${ord1} | ${ord2}`, 'fivb-leg-rnd')}
        ${LM.roundTds[r]}
        ${RM.roundTds[r]}
      </tr>`;
    }

    // Explicit colgroup so table-layout:fixed keeps legend, SET strip, I-VI zones & Points mathematically proportional
    const legCols = withLeftLegend ? '<col class="cg-leg-v"><col class="cg-leg-lbl">' : '';
    const zCols = '<col class="cg-z"><col class="cg-z"><col class="cg-z"><col class="cg-z"><col class="cg-z"><col class="cg-z">';
    const colGroupHtml = `<colgroup>${legCols}<col class="cg-set">${zCols}<col class="cg-pts ${isDeciding ? 'narrow' : ''}">${zCols}<col class="cg-pts ${isDeciding ? 'med' : ''}"></colgroup>`;

    return `<table class="fivb-tbl fivb-set-tbl ${isDeciding ? 'is-deciding' : 'is-regular'} ${withLeftLegend ? 'has-leg' : ''}">
      ${colGroupHtml}
      <tr class="fivb-r-hdr">
        ${withLeftLegend ? '<td colspan="2" class="fivb-leg-spacer"></td>' : ''}
        <th rowspan="${dataRowCount + 1}" class="fivb-set-vert">S<br>E<br>T<br>${setNo}</th>
        ${leftHdr}
        <th class="fivb-pts-hdr ${isDeciding ? 'narrow' : ''}">Points</th>
        ${rightHdr}
        <th class="fivb-pts-hdr ${isDeciding ? 'med' : ''}">Points</th>
      </tr>
      <tr class="fivb-r-ord">
        ${legVert('Team line-up', 5)}
        ${legCell('Service order')}
        ${romanTds}
        <td rowspan="${dataRowCount}" class="fivb-pts-td"><div class="fivb-pts-flex">${leftPtsHtml}${renderTimeoutBox(L.tos)}</div></td>
        ${romanTds}
        <td rowspan="${dataRowCount}" class="fivb-pts-td"><div class="fivb-pts-flex">${rightPtsHtml}${renderTimeoutBox(R.tos)}</div></td>
      </tr>
      <tr class="fivb-r-start">
        ${legCell('N° of Starting<br>players')}
        ${LM.startTds}
        ${RM.startTds}
      </tr>
      <tr class="fivb-r-sub">
        ${legCell('Substitutes<br><small>N° of Player</small>')}
        ${LM.subNumTds}
        ${RM.subNumTds}
      </tr>
      <tr class="fivb-r-subsc">
        ${legCell('Score<br>at change', '', 'rowspan="2"')}
        ${LM.subSc1Tds}
        ${RM.subSc1Tds}
      </tr>
      <tr class="fivb-r-subsc">
        ${LM.subSc2Tds}
        ${RM.subSc2Tds}
      </tr>
      ${roundRowsHtml}
    </table>`;
  }

  /* ---- 4. CHANGE SIDE + POINTS AT CHANGE (Deciding Set: SET 5 for BO5 / SET 3 for BO3) ---- */
  function renderChangeSideBox(m, setNo) {
    const decNo = setNo || (Number(m.best_of) === 3 ? 3 : 5);
    const sD = getSetObj(m, decNo);
    const finD = (m.set_scores || [])[decNo - 1];
    const plog = sD.point_log || [];
    const changeEvt = plog.find(ev => Number(ev.score_a) === 8 || Number(ev.score_b) === 8);
    const chgA = changeEvt ? Number(changeEvt.score_a) : '';
    const chgB = changeEvt ? Number(changeEvt.score_b) : '';
    const curA = finD ? Number(finD.a) : (Number(m.current_set) === decNo ? Number(m.live_score_a) : 0);

    // After side change in deciding set, Team A sits on the right side (Change side box)
    const chgPtsHtml = renderPoints30(changeEvt ? curA : 0, Boolean(finD), changeEvt ? chgA : 0);
    const romanTds = ROMAN.map(r => `<th class="fivb-roman">${r}</th>`).join('');
    const maxRounds = 3;
    const dataRowCount = 5 + maxRounds;

    const roundRowsHtml = [0, 1, 2].map(rRow => {
      const tds = [0, 1, 2, 3, 4, 5].map(() =>
        `<td class="fivb-rnd-cell"><span class="rn-l">${rRow + 1}</span><span class="rn-r">${rRow + 4}</span></td>`
      ).join('');
      return `<tr class="fivb-r-rnd">${tds}</tr>`;
    }).join('');

    return `<table class="fivb-tbl fivb-set-tbl is-deciding fivb-change-tbl">
      <colgroup><col class="cg-chg"><col class="cg-z"><col class="cg-z"><col class="cg-z"><col class="cg-z"><col class="cg-z"><col class="cg-z"><col class="cg-pts med"></colgroup>
      <tr class="fivb-r-hdr">
        <th rowspan="${dataRowCount + 1}" class="fivb-change-vert">C<br>h<br>a<br>n<br>g<br>e<br>&nbsp;<br>s<br>i<br>d<br>e</th>
        <th colspan="6" class="fivb-set-hdr">
          <div class="fivb-sh-wrap">
            <span class="fivb-tname">TEAM</span>
            <span class="fivb-circ sm">${changeEvt ? 'A' : '&nbsp;'}</span>
            <span class="fivb-pac-lbl">POINTS AT CHANGE</span>
            <span class="fivb-pac-box fivb-blue">${chgA !== '' ? `${chgA}:${chgB}` : ''}</span>
          </div>
        </th>
        <th class="fivb-pts-hdr med">Points</th>
      </tr>
      <tr class="fivb-r-ord">
        ${romanTds}
        <td rowspan="${dataRowCount}" class="fivb-pts-td"><div class="fivb-pts-flex">${chgPtsHtml}${renderTimeoutBox([])}</div></td>
      </tr>
      <tr class="fivb-r-start">${[0, 1, 2, 3, 4, 5].map(() => `<td class="fivb-start-num"></td>`).join('')}</tr>
      <tr class="fivb-r-sub">${[0, 1, 2, 3, 4, 5].map(() => `<td class="fivb-sub-num"></td>`).join('')}</tr>
      <tr class="fivb-r-subsc">${[0, 1, 2, 3, 4, 5].map(() => `<td class="fivb-sub-sc">:</td>`).join('')}</tr>
      <tr class="fivb-r-subsc">${[0, 1, 2, 3, 4, 5].map(() => `<td class="fivb-sub-sc">:</td>`).join('')}</tr>
      ${roundRowsHtml}
    </table>`;
  }

  /* ---- 5. RESULTS BOX (adapts to BO3 = 3 rows, BO5 = 5 rows) ---- */
  function renderResultsBox(m) {
    const bo = Number(m.best_of) === 3 ? 3 : 5;
    const setList = bo === 3 ? [1, 2, 3] : [1, 2, 3, 4, 5];
    let totToA = 0, totToB = 0, totSubA = 0, totSubB = 0, totPtA = 0, totPtB = 0, totDur = 0;

    const rows = setList.map(sn => {
      const fin = (m.set_scores || [])[sn - 1];
      const sr = getSetObj(m, sn);
      const toA = (sr.timeouts_a || []).length;
      const toB = (sr.timeouts_b || []).length;
      const sbA = (sr.subs_a || []).length;
      const sbB = (sr.subs_b || []).length;
      const dur = fin ? diffMinutes(sr.start_time, sr.end_time) : '';
      if (fin) {
        totToA += toA; totToB += toB;
        totSubA += sbA; totSubB += sbB;
        totPtA += Number(fin.a); totPtB += Number(fin.b);
        if (dur !== '') totDur += Number(dur);
      }
      const wA = fin ? (fin.a > fin.b ? 1 : 0) : '';
      const wB = fin ? (fin.b > fin.a ? 1 : 0) : '';
      return `<tr>
        <td class="fivb-blue">${fin ? toA : ''}</td>
        <td class="fivb-blue">${fin ? sbA : ''}</td>
        <td class="fivb-blue">${wA}</td>
        <td class="fivb-blue">${fin ? fin.a : ''}</td>
        <td class="bold">${sn} ( <span class="fivb-blue">${dur !== '' ? dur : '&nbsp;&nbsp;'}</span> )</td>
        <td class="fivb-blue">${fin ? fin.b : ''}</td>
        <td class="fivb-blue">${wB}</td>
        <td class="fivb-blue">${fin ? sbB : ''}</td>
        <td class="fivb-blue">${fin ? toB : ''}</td>
      </tr>`;
    }).join('');

    const s1 = getSetObj(m, 1);
    const lastSetNo = Math.max(1, (m.set_scores || []).length);
    const sLast = getSetObj(m, lastSetNo);
    const [sh, sm] = parseHM(s1.start_time || (m.match_datetime ? m.match_datetime.slice(11, 16) : ''));
    const [eh, em] = parseHM(m.status === 'finished' ? sLast.end_time : '');
    const mDur = (m.status === 'finished' && s1.start_time && sLast.end_time) ? diffMinutes(s1.start_time, sLast.end_time) : '';
    const dH = mDur !== '' ? String(Math.floor(mDur / 60)).padStart(2, '0') : '';
    const dM = mDur !== '' ? String(mDur % 60).padStart(2, '0') : '';

    return `<table class="fivb-tbl fivb-results-tbl">
      <tr><th colspan="9" class="fivb-box-hdr">RESULTS</th></tr>
      <tr>
        <th colspan="9" style="padding:2px 3px;">
          <div style="display:flex;align-items:center;justify-content:center;gap:4px;">
            <span class="fivb-res-team-lbl">TEAM</span>
            <span class="fivb-boxes sm">${teamCodeBoxes(m.team_a_code)}</span>
            <span class="fivb-circ sm">A</span>
            <span class="fivb-circ sm">B</span>
            <span class="fivb-boxes sm">${teamCodeBoxes(m.team_b_code)}</span>
            <span class="fivb-res-team-lbl">TEAM</span>
          </div>
        </th>
      </tr>
      <tr class="fivb-res-sub">
        <th>&ldquo;T&rdquo;</th><th>S</th><th>W</th><th>P<br><small>(Points)</small></th>
        <th>SET <small>(Duration)</small></th>
        <th>P<br><small>(Points)</small></th><th>W</th><th>S</th><th>&ldquo;T&rdquo;</th>
      </tr>
      ${rows}
      <tr class="bold">
        <td class="fivb-blue">${totToA}</td>
        <td class="fivb-blue">${totSubA}</td>
        <td class="fivb-blue">${m.sets_won_a}</td>
        <td class="fivb-blue">${totPtA}</td>
        <td class="fivb-res-dur">Total Set Duration<br>( <b class="fivb-blue">${totDur || '&nbsp;&nbsp;'}</b> mn )</td>
        <td class="fivb-blue">${totPtB}</td>
        <td class="fivb-blue">${m.sets_won_b}</td>
        <td class="fivb-blue">${totSubB}</td>
        <td class="fivb-blue">${totToB}</td>
      </tr>
      <tr>
        <td colspan="3" class="fivb-res-time">Match Starting Time<br><b class="fivb-blue">${sh || '__'}</b> h <b class="fivb-blue">${sm || '__'}</b> mn</td>
        <td colspan="3" class="fivb-res-time">Match Ending Time<br><b class="fivb-blue">${eh || '__'}</b> h <b class="fivb-blue">${em || '__'}</b> mn</td>
        <td colspan="3" class="fivb-res-time">Total Match Duration<br><b class="fivb-blue">${dH || '__'}</b> h <b class="fivb-blue">${dM || '__'}</b> mn</td>
      </tr>
      <tr>
        <td colspan="9" style="padding:3px 6px;">
          <div style="display:flex;align-items:center;justify-content:space-around;">
            <b class="fivb-winner-lbl">WINNER</b>
            <span class="fivb-boxes">${teamCodeBoxes(m.status === 'finished' ? (m.winner_side === 'A' ? m.team_a_code : m.team_b_code) : '')}</span>
            <b class="fivb-blue fivb-winner-sc">${m.sets_won_a} : ${m.sets_won_b}</b>
          </div>
        </td>
      </tr>
    </table>`;
  }

  /* ---- 6. SANCTIONS BOX ---- */
  function renderSanctionsBox(m, interactive) {
    const list = (m.escorer && m.escorer.sanctions) || [];
    const impA = !!(m.escorer && m.escorer.improper_a);
    const impB = !!(m.escorer && m.escorer.improper_b);
    let rows = '';
    for (let i = 0; i < 10; i++) {
      const sc = list[i];
      rows += `<tr>
        <td class="fivb-blue">${sc && sc.type === 'W' ? esc(sc.player) : ''}</td>
        <td class="fivb-blue">${sc && sc.type === 'P' ? esc(sc.player) : ''}</td>
        <td class="fivb-blue">${sc && sc.type === 'E' ? esc(sc.player) : ''}</td>
        <td class="fivb-blue">${sc && sc.type === 'D' ? esc(sc.player) : ''}</td>
        <td class="fivb-blue">${sc ? esc(sc.side) : ''}</td>
        <td class="fivb-blue">${sc ? esc(sc.set) : ''}</td>
        <td class="fivb-blue">${sc ? esc(sc.score) : ':'}</td>
      </tr>`;
    }
    return `<table class="fivb-tbl fivb-sanc-tbl">
      <tr>
        <th colspan="4" class="fivb-box-hdr">SANCTIONS</th>
        <th colspan="3" class="fivb-imp-th">
          <b>IMPROPER REQUEST</b><br>
          TEAM <span class="fivb-circ xs ${impA ? 'marked' : ''}" ${interactive ? `style="cursor:pointer;" onclick="esAction('toggle_improper',{side:'A'})"` : ''}>A${impA ? CROSS_SVG : ''}</span>
          :
          TEAM <span class="fivb-circ xs ${impB ? 'marked' : ''}" ${interactive ? `style="cursor:pointer;" onclick="esAction('toggle_improper',{side:'B'})"` : ''}>B${impB ? CROSS_SVG : ''}</span>
        </th>
      </tr>
      <tr class="fivb-res-sub">
        <th>W<br><small>(Warning)</small></th>
        <th>P<br><small>(Penalty)</small></th>
        <th>E<br><small>(Expulsion)</small></th>
        <th>D<br><small>(Disqual.)</small></th>
        <th>A<br>or<br>B</th>
        <th>SET</th>
        <th>SCORE</th>
      </tr>
      ${rows}
      <tr>
        <td colspan="7" class="left fivb-sanc-legend">
          <b>To record sanctions:</b> Put the corresponding abbreviation (<b>N°</b> for player, <b>C</b>= Coach, <b>AC¹/AC²</b>= Assistant Coaches, <b>T</b>= Team Therapist, <b>M</b>= Medical Doctor) or <b>D</b> for Delay sanctions, in the appropriate column and indicate the team, the set and the score at the moment of the sanction.
        </td>
      </tr>
    </table>`;
  }

  /* ---- 7. REMARKS BOX ---- */
  function renderRemarksBox(m, editable) {
    const txt = (m.escorer && m.escorer.remarks) || '';
    if (editable) {
      return `<div class="fivb-remarks-box">
        <div class="fivb-remarks-hdr">REMARKS</div>
        <textarea id="es-remarks-txt" class="fivb-remarks-input" rows="7" placeholder="Catatan resmi wasit / scorer...">${esc(txt)}</textarea>
      </div>
      <div style="text-align:right;margin-top:8px;">
        <button type="button" class="btn btn-primary btn-sm" onclick="saveRemarks()"><i class="fa-solid fa-floppy-disk"></i> Simpan Remarks</button>
      </div>`;
    }
    return `<div class="fivb-remarks-box print">
      <div class="fivb-remarks-hdr">REMARKS</div>
      <div class="fivb-remarks-lines fivb-blue">${esc(txt)}</div>
    </div>`;
  }

  /* ---- 8. APPROVAL BOX ---- */
  function renderApprovalBox(m, interactive) {
    const refs = ((m.escorer && m.escorer.meta) || {}).referees || {};
    const app = (m.escorer && m.escorer.approval) || {};
    const sig = (k, label) => {
      const img = app[k] ? `<img src="${app[k]}" class="fivb-sig-img" alt="sig">` : '';
      if (!interactive) return img;
      return `<div style="min-height:22px;cursor:pointer;" onclick="promptSignature('${k}','${esc(label)}')" title="Klik untuk tanda tangan">${img || '<span style="color:#cbd5e1;font-size:8px;">[Sign]</span>'}</div>`;
    };
    return `<table class="fivb-tbl fivb-app-tbl">
      <tr><th colspan="4" class="fivb-box-hdr">APPROVAL</th></tr>
      <tr class="fivb-res-sub"><th style="width:68px;">Referees</th><th>Name</th><th style="width:52px;">Country</th><th style="width:110px;">Signature</th></tr>
      <tr><td><b>1<sup>st</sup></b></td><td class="left fivb-blue">${esc(refs.R1 || '')}</td><td class="fivb-blue">${esc(refs.R1_country || '')}</td><td>${sig('R1_sig', '1st Referee')}</td></tr>
      <tr><td><b>2<sup>nd</sup></b></td><td class="left fivb-blue">${esc(refs.R2 || '')}</td><td class="fivb-blue">${esc(refs.R2_country || '')}</td><td>${sig('R2_sig', '2nd Referee')}</td></tr>
      <tr><td>Challenge</td><td class="left fivb-blue">${esc(refs.RC || '')}</td><td class="fivb-blue">${esc(refs.RC_country || '')}</td><td>${sig('RC_sig', 'Challenge Ref')}</td></tr>
      <tr><td><b>3<sup>rd</sup></b></td><td class="left fivb-blue">${esc(refs.R3 || '')}</td><td class="fivb-blue">${esc(refs.R3_country || '')}</td><td>${sig('R3_sig', '3rd Referee')}</td></tr>
      <tr><td>Scorer</td><td class="left fivb-blue">${esc(refs.SC || '')}</td><td class="fivb-blue">${esc(refs.SC_country || '')}</td><td>${sig('SC_sig', 'Scorer')}</td></tr>
      <tr><td style="font-size:7px;">Assistant Scorer</td><td class="left fivb-blue">${esc(refs.ASC || '')}</td><td class="fivb-blue">${esc(refs.ASC_country || '')}</td><td>${sig('ASC_sig', 'Asst Scorer')}</td></tr>
      <tr>
        <td colspan="4" style="padding:0;">
          <table class="fivb-inner-tbl">
            <tr>
              <td class="left fivb-blue" style="width:42%;">${esc(refs.L1 || '')} <b style="float:right;color:#000;">1</b></td>
              <td rowspan="2" style="width:16%;font-weight:700;font-size:8px;">Line<br>Judges</td>
              <td class="left fivb-blue" style="width:42%;"><b style="color:#000;">2</b> ${esc(refs.L2 || '')}</td>
            </tr>
            <tr>
              <td class="left fivb-blue">${esc(refs.L3 || '')} <b style="float:right;color:#000;">3</b></td>
              <td class="left fivb-blue"><b style="color:#000;">4</b> ${esc(refs.L4 || '')}</td>
            </tr>
            <tr>
              <td>${sig('CAP_A_sig', 'Captain A')} <span class="fivb-circ xs" style="float:right;">A</span></td>
              <td style="font-weight:700;font-size:8px;">Team<br>Captains</td>
              <td><span class="fivb-circ xs" style="float:left;">B</span> ${sig('CAP_B_sig', 'Captain B')}</td>
            </tr>
            <tr>
              <td class="left"><b>TD</b> <span class="fivb-blue">${esc(refs.TD || '')}</span></td>
              <td style="font-weight:700;">RD</td>
              <td class="left fivb-blue">${esc(refs.RD || '')}</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>`;
  }

  /* ---- 9. ROSTER + OFFICIALS + SIGNATURES BOX (Right column flush with deciding set row!) ---- */
  function renderPrintRosterBox(m) {
    const pA = (m.roster_a.players || []).filter(p => String(p.position).toUpperCase() !== 'L');
    const pB = (m.roster_b.players || []).filter(p => String(p.position).toUpperCase() !== 'L');
    const lA = (m.roster_a.players || []).filter(p => String(p.position).toUpperCase() === 'L');
    const lB = (m.roster_b.players || []).filter(p => String(p.position).toUpperCase() === 'L');
    const oA = m.roster_a.officials || [];
    const oB = m.roster_b.officials || [];
    const findOff = (arr, code) => (arr.find(x => String(x.bench || x.role).toUpperCase() === code) || {}).full_name || '-';

    let rows = '';
    for (let i = 0; i < 12; i++) {
      rows += `<tr>
        <td class="fivb-rn fivb-blue">${pA[i] ? (Number(pA[i].is_captain) ? `<span class="fivb-circ xs">${pA[i].jersey_no}</span>` : pA[i].jersey_no) : ''}</td>
        <td class="left fivb-blue fivb-rname">${pA[i] ? esc(pA[i].full_name) : ''}</td>
        <td class="fivb-rn fivb-blue">${pB[i] ? (Number(pB[i].is_captain) ? `<span class="fivb-circ xs">${pB[i].jersey_no}</span>` : pB[i].jersey_no) : ''}</td>
        <td class="left fivb-blue fivb-rname">${pB[i] ? esc(pB[i].full_name) : ''}</td>
      </tr>`;
    }

    const offRows = ['C', 'AC1', 'AC2', 'T', 'M'].map(code => `<tr>
      <td class="left fivb-blue fivb-off-a">${esc(findOff(oA, code))}</td>
      <th class="fivb-off-c">${code}</th>
      <td class="left fivb-blue fivb-off-b">${esc(findOff(oB, code))}</td>
    </tr>`).join('');

    return `<table class="fivb-tbl fivb-print-roster">
      <tr>
        <th colspan="4" class="fivb-pr-hdr">
          <div style="display:flex;align-items:center;justify-content:center;gap:4px;">
            <span class="fivb-circ xs">A</span>
            <span class="fivb-boxes sm">${teamCodeBoxes(m.team_a_code)}</span>
            <b style="font-size:7px;">TEAMS</b>
            <span class="fivb-boxes sm">${teamCodeBoxes(m.team_b_code)}</span>
            <span class="fivb-circ xs">B</span>
          </div>
        </th>
      </tr>
      <tr class="fivb-res-sub"><th style="width:16px;">N°</th><th>Name of the player</th><th style="width:16px;">N°</th><th>Name of the player</th></tr>
      ${rows}
      <tr><th colspan="4" class="fivb-pr-sec">LIBERO PLAYERS (&ldquo;L&rdquo;)</th></tr>
      ${[0, 1].map(i => `<tr>
        <td class="fivb-rn fivb-blue">${lA[i] ? lA[i].jersey_no : ''}</td><td class="left fivb-blue fivb-rname">${lA[i] ? esc(lA[i].full_name) : ''}</td>
        <td class="fivb-rn fivb-blue">${lB[i] ? lB[i].jersey_no : ''}</td><td class="left fivb-blue fivb-rname">${lB[i] ? esc(lB[i].full_name) : ''}</td>
      </tr>`).join('')}
      <tr><th colspan="4" class="fivb-pr-sec">OFFICIALS</th></tr>
      <tr><td colspan="4" style="padding:0;"><table class="fivb-inner-tbl fivb-off-tbl">${offRows}</table></td></tr>
      <tr><th colspan="4" class="fivb-pr-sec">SIGNATURES</th></tr>
      <tr>
        <td colspan="2" class="left fivb-pr-sig">Team Captain</td>
        <td colspan="2" class="left fivb-pr-sig">Team Captain</td>
      </tr>
      <tr>
        <td colspan="2" class="left fivb-pr-sig">Coach</td>
        <td colspan="2" class="left fivb-pr-sig">Coach</td>
      </tr>
    </table>`;
  }

  return {
    renderTitleBox,
    renderSetBox,
    renderChangeSideBox,
    renderResultsBox,
    renderSanctionsBox,
    renderRemarksBox,
    renderApprovalBox,
    renderPrintRosterBox
  };
})();
