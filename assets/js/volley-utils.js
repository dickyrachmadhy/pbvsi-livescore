/* ============================================================
   Live Score Volleyball Profesional — Shared Client Utilities
   ============================================================ */

window.VolleyApp = (function () {
  const COLOR_MAP = {
    red: '#e11d48',
    crimson: '#dc2626',
    maroon: '#881337',
    blue: '#2563eb',
    navy: '#1e3a8a',
    royal: '#1d4ed8',
    sky: '#0ea5e9',
    lightblue: '#38bdf8',
    green: '#16a34a',
    darkgreen: '#14532d',
    lime: '#84cc16',
    yellow: '#facc15',
    gold: '#eab308',
    orange: '#f97316',
    purple: '#7c3aed',
    violet: '#8b5cf6',
    pink: '#ec4899',
    black: '#111827',
    white: '#ffffff',
    gray: '#64748b',
    grey: '#64748b',
    silver: '#cbd5e1',
    brown: '#78350f',
    cyan: '#06b6d4',
    teal: '#0d9488',
    // Indonesian color aliases
    merah: '#e11d48',
    biru: '#2563eb',
    birutua: '#1e3a8a',
    dongker: '#1e3a8a',
    hijau: '#16a34a',
    kuning: '#facc15',
    putih: '#ffffff',
    hitam: '#111827',
    coklat: '#78350f',
    ungu: '#7c3aed',
    oranye: '#f97316',
    jingga: '#f97316',
    abu: '#64748b',
    'abu-abu': '#64748b',
    merahmuda: '#ec4899',
    emas: '#eab308',
    perak: '#cbd5e1'
  };

  function esc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function isWomen(val) {
    return /(women|putri)/i.test(String(val || ''));
  }

  function resolveColor(name) {
    if (!name) return null;
    const key = String(name).trim().toLowerCase().replace(/\s+/g, '');
    if (!key) return null;
    if (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(key)) return key;
    return COLOR_MAP[key] || null;
  }

  function jerseyIcon(colorName, num = '8') {
    const hex = resolveColor(colorName);
    if (!hex) return '';
    const isLight = ['#ffffff', '#facc15', '#84cc16', '#cbd5e1'].includes(hex.toLowerCase());
    const textColor = isLight ? '#0f172a' : '#ffffff';
    const stroke = (hex.toLowerCase() === '#ffffff') ? '#cbd5e1' : 'rgba(0,0,0,0.22)';
    return `<svg class="jersey-svg" viewBox="0 0 36 38" title="${esc(colorName)}">
      <path d="M11 3 L25 3 L34 10 L29 17 L25 14 L25 35 L11 35 L11 14 L7 17 L2 10 Z" fill="${hex}" stroke="${stroke}" stroke-width="1.4"/>
      <text x="18" y="25" text-anchor="middle" font-size="11" font-weight="800" fill="${textColor}" font-family="Inter, sans-serif">${esc(num)}</text>
    </svg>`;
  }

  function renderJerseys(c1, c2, c3) {
    const items = [c1, c2, c3].filter(c => c && String(c).trim() !== '');
    if (!items.length) return '<span style="color:#94a3b8;font-size:12px;">-</span>';
    return `<div class="jersey-list">${items.map(c => jerseyIcon(c, '8')).join('')}</div>`;
  }

  function mediaUrl(path, basePrefix) {
    if (!path) return '';
    if (/^https?:\/\//i.test(path) || path.startsWith('data:')) return path;
    const prefix = (typeof basePrefix === 'string') ? basePrefix : (window.VOLLEY_BASE || '');
    return prefix + '/' + String(path).replace(/^\/+/, '');
  }

  function renderLogo(path, code, size = 34) {
    const url = mediaUrl(path);
    const label = esc((code || '?').slice(0, 4).toUpperCase());
    if (url) {
      return `<img src="${esc(url)}" alt="${label}" class="logo-thumb" style="width:${size}px;height:${size}px;" onerror="this.outerHTML='<span class=&quot;logo-fallback&quot; style=&quot;width:${size}px;height:${size}px;&quot;>${label}</span>'">`;
    }
    return `<span class="logo-fallback" style="width:${size}px;height:${size}px;font-size:${Math.max(9, Math.round(size * 0.28))}px;">${label}</span>`;
  }

  function statusBadge(status) {
    const map = {
      'Aktif': 'badge-aktif',
      'Akan Datang': 'badge-akan',
      'Selesai': 'badge-selesai',
      'Draft': 'badge-draft',
      'live': 'badge-live',
      'finished': 'badge-selesai',
      'scheduled': 'badge-akan'
    };
    const cls = map[status] || 'badge-gray';
    const label = status === 'live' ? '<span class="dot-live"></span> LIVE' : esc(status);
    return `<span class="badge ${cls}">${label}</span>`;
  }

  function toast(message, type = 'success') {
    let box = document.getElementById('toast-container');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toast-container';
      document.body.appendChild(box);
    }
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.textContent = message;
    box.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity 0.25s';
      setTimeout(() => el.remove(), 260);
    }, 3200);
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
  }

  function formatDateTimeShort(dt) {
    if (!dt) return '-';
    const norm = String(dt).replace(' ', 'T');
    const d = new Date(norm);
    if (isNaN(d.getTime())) return dt;
    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const yyyy = d.getFullYear();
    const hh = String(d.getHours()).padStart(2, '0');
    const mi = String(d.getMinutes()).padStart(2, '0');
    return `${dd}/${mm}/${yyyy} ${hh}:${mi}`;
  }

  function toDatetimeLocal(dt) {
    if (!dt) return '';
    return String(dt).replace(' ', 'T').slice(0, 16);
  }

  function debounce(fn, ms = 250) {
    let t;
    return function (...args) {
      clearTimeout(t);
      t = setTimeout(() => fn.apply(this, args), ms);
    };
  }

  function toggleSidebar() {
    if (window.innerWidth <= 991) {
      document.body.classList.toggle('sidebar-mobile-open');
    } else {
      document.body.classList.toggle('sidebar-collapsed');
    }
  }

  /**
   * Draw crisp orthogonal SVG connector lines between knockout bracket rounds.
   * Reads data-round, data-slot, and data-winner attributes on .bracket-match elements.
   */
  function drawBracketLines(root = document) {
    const grids = root.querySelectorAll('.bracket-grid');
    grids.forEach(grid => {
      const oldSvg = grid.querySelector('.bracket-svg-layer');
      if (oldSvg) oldSvg.remove();

      const rounds = Array.from(grid.querySelectorAll('.bracket-round'));
      if (rounds.length < 2) return;

      const gridRect = grid.getBoundingClientRect();
      const width = grid.scrollWidth;
      const height = grid.scrollHeight;
      if (!width || !height) return;

      const ns = 'http://www.w3.org/2000/svg';
      const svg = document.createElementNS(ns, 'svg');
      svg.setAttribute('class', 'bracket-svg-layer');
      svg.setAttribute('width', width);
      svg.setAttribute('height', height);
      svg.setAttribute('viewBox', `0 0 ${width} ${height}`);

      const relBox = (el) => {
        const r = el.getBoundingClientRect();
        return {
          left: r.left - gridRect.left + grid.scrollLeft,
          right: r.right - gridRect.left + grid.scrollLeft,
          top: r.top - gridRect.top + grid.scrollTop,
          bottom: r.bottom - gridRect.top + grid.scrollTop,
          midY: (r.top - gridRect.top + grid.scrollTop) + r.height / 2
        };
      };

      const makePath = (d, active) => {
        const p = document.createElementNS(ns, 'path');
        p.setAttribute('d', d);
        p.setAttribute('fill', 'none');
        p.setAttribute('stroke', active ? '#00A9E8' : '#7ea8cf');
        p.setAttribute('stroke-width', active ? '3' : '2.2');
        p.setAttribute('stroke-linecap', 'round');
        p.setAttribute('stroke-linejoin', 'round');
        return p;
      };

      const makeDot = (x, y, active) => {
        const c = document.createElementNS(ns, 'circle');
        c.setAttribute('cx', x);
        c.setAttribute('cy', y);
        c.setAttribute('r', active ? '4' : '3');
        c.setAttribute('fill', active ? '#00A9E8' : '#0057A5');
        return c;
      };

      for (let i = 0; i < rounds.length - 1; i++) {
        const curMatches = Array.from(rounds[i].querySelectorAll('.bracket-match'));
        const nextMatches = Array.from(rounds[i + 1].querySelectorAll('.bracket-match'));

        nextMatches.forEach((nextEl, nIdx) => {
          const nb = relBox(nextEl);
          const childA = curMatches[nIdx * 2];
          const childB = curMatches[nIdx * 2 + 1];

          [childA, childB].forEach(childEl => {
            if (!childEl) return;
            const cb = relBox(childEl);
            const x1 = cb.right;
            const y1 = cb.midY;
            const x2 = nb.left;
            const y2 = nb.midY;
            const midX = x1 + (x2 - x1) / 2;
            const active = childEl.dataset.finished === '1';

            const d = `M ${x1} ${y1} L ${midX} ${y1} L ${midX} ${y2} L ${x2} ${y2}`;
            svg.appendChild(makePath(d, active));
            svg.appendChild(makeDot(x1, y1, active));
            svg.appendChild(makeDot(x2, y2, active));
          });
        });
      }

      grid.insertBefore(svg, grid.firstChild);
    });
  }

  return {
    esc,
    isWomen,
    resolveColor,
    jerseyIcon,
    renderJerseys,
    mediaUrl,
    renderLogo,
    statusBadge,
    toast,
    openModal,
    closeModal,
    formatDateTimeShort,
    toDatetimeLocal,
    debounce,
    toggleSidebar,
    drawBracketLines
  };
})();

window.addEventListener('resize', () => {
  if (window.VolleyApp && window.VolleyApp.drawBracketLines) {
    window.VolleyApp.drawBracketLines();
  }
});

document.addEventListener('DOMContentLoaded', () => {
  const backdrop = document.getElementById('sidebar-backdrop');
  if (backdrop) {
    backdrop.addEventListener('click', () => {
      document.body.classList.remove('sidebar-mobile-open');
    });
  }
});
