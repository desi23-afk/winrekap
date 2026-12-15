/* WINrekap — app.js
   Tema disimpan di Local Storage + ekspor leaderboard ke PNG. */

(function () {
  'use strict';

  var THEMES = ['light', 'dark', 'gaming', 'esports'];
  var STORAGE_KEY = 'winrekap-theme';
  var root = document.documentElement;

  function applyTheme(theme) {
    if (THEMES.indexOf(theme) === -1) {
      theme = 'light';
    }
    root.setAttribute('data-theme', theme);
    document.querySelectorAll('[data-theme-set]').forEach(function (button) {
      button.classList.toggle('active', button.getAttribute('data-theme-set') === theme);
    });
  }

  function savedTheme() {
    try {
      return localStorage.getItem(STORAGE_KEY) || 'light';
    } catch (error) {
      return 'light';
    }
  }

  function saveTheme(theme) {
    try {
      localStorage.setItem(STORAGE_KEY, theme);
    } catch (error) {
      /* Local Storage tidak tersedia: tema tetap berlaku di sesi ini. */
    }
  }

  applyTheme(savedTheme());

  document.querySelectorAll('[data-theme-set]').forEach(function (button) {
    button.addEventListener('click', function () {
      var theme = button.getAttribute('data-theme-set');
      applyTheme(theme);
      saveTheme(theme);
    });
  });

  // Tampilkan hasil tepat setelah submit berhasil (halaman hasil).
  var result = document.getElementById('hasil');
  if (result && window.location.hash === '#hasil') {
    result.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  /* ---------- Ekspor leaderboard ke PNG ---------- */
  var FONT = '"Segoe UI", "Helvetica Neue", Arial, sans-serif';
  var COLORS = {
    blue: '#1d4ed8',
    blueDark: '#0b3ca8',
    accent: '#2563eb',
    light: '#eef4ff',
    rowAlt: '#f7faff',
    border: '#d7e4ff',
    text: '#0f1f3d',
    muted: '#5b6b8c',
    white: '#ffffff'
  };

  function roundRect(ctx, x, y, w, h, r) {
    var radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.lineTo(x + w - radius, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
    ctx.lineTo(x + w, y + h - radius);
    ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
    ctx.lineTo(x + radius, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
    ctx.lineTo(x, y + radius);
    ctx.quadraticCurveTo(x, y, x + radius, y);
    ctx.closePath();
  }

  function fitText(ctx, text, maxWidth) {
    var value = String(text);
    if (ctx.measureText(value).width <= maxWidth) {
      return value;
    }
    while (value.length > 1 && ctx.measureText(value + '…').width > maxWidth) {
      value = value.slice(0, -1);
    }
    return value + '…';
  }

  function drawWrapped(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
    var words = String(text).split(/\s+/);
    var lines = [];
    var current = '';
    words.forEach(function (word) {
      var next = current === '' ? word : current + ' ' + word;
      if (ctx.measureText(next).width <= maxWidth || current === '') {
        current = next;
      } else {
        lines.push(current);
        current = word;
      }
    });
    if (current !== '') {
      lines.push(current);
    }
    if (lines.length > maxLines) {
      lines = lines.slice(0, maxLines);
      lines[maxLines - 1] = fitText(ctx, lines[maxLines - 1] + '…', maxWidth);
    }
    lines.forEach(function (line, index) {
      ctx.fillText(line, x, y + index * lineHeight);
    });
    return lines.length;
  }

  function renderBoard(data) {
    var W = 1080;
    var M = 64;
    var bandH = 250;
    var podiumTop = bandH + 36;
    var podiumH = 150;
    var tableTop = podiumTop + podiumH + 48;
    var headH = 54;
    var rowH = 74;
    var rows = data.teams.length;
    var footerH = 130;
    var H = tableTop + headH + rows * rowH + footerH;

    var canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    var ctx = canvas.getContext('2d');
    ctx.textBaseline = 'alphabetic';

    // Latar putih
    ctx.fillStyle = COLORS.white;
    ctx.fillRect(0, 0, W, H);

    // Header biru
    var gradient = ctx.createLinearGradient(0, 0, W, bandH);
    gradient.addColorStop(0, COLORS.blueDark);
    gradient.addColorStop(1, '#2f6bff');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, W, bandH);

    ctx.fillStyle = 'rgba(255,255,255,.92)';
    ctx.font = '700 22px ' + FONT;
    ctx.fillText('WINREKAP', M, 64);

    ctx.font = '600 18px ' + FONT;
    ctx.textAlign = 'right';
    ctx.fillStyle = 'rgba(255,255,255,.85)';
    ctx.fillText('LEADERBOARD', W - M, 64);
    ctx.textAlign = 'left';

    ctx.fillStyle = COLORS.white;
    ctx.font = '800 46px ' + FONT;
    var titleLines = drawWrapped(ctx, data.title, M, 126, W - 2 * M, 54, 2);

    var meta = [];
    if (data.time) {
      meta.push('Jam ' + data.time);
    }
    if (data.room) {
      meta.push('Room ' + data.room);
    }
    meta.push('1 kill = ' + data.kill + ' poin');
    ctx.font = '500 24px ' + FONT;
    ctx.fillStyle = 'rgba(255,255,255,.9)';
    ctx.fillText(meta.join('   ·   '), M, 126 + (titleLines - 1) * 54 + 52);

    // Highlight juara 1-3
    var gap = 24;
    var cardW = (W - 2 * M - 2 * gap) / 3;
    data.teams.slice(0, 3).forEach(function (team, index) {
      var x = M + index * (cardW + gap);
      ctx.fillStyle = COLORS.light;
      roundRect(ctx, x, podiumTop, cardW, podiumH, 20);
      ctx.fill();
      ctx.strokeStyle = COLORS.border;
      ctx.lineWidth = 2;
      ctx.stroke();

      ctx.fillStyle = COLORS.accent;
      roundRect(ctx, x, podiumTop, cardW, 8, 4);
      ctx.fill();

      ctx.fillStyle = COLORS.blue;
      ctx.font = '800 18px ' + FONT;
      ctx.fillText('JUARA ' + (index + 1), x + 22, podiumTop + 44);

      ctx.fillStyle = COLORS.text;
      ctx.font = '800 30px ' + FONT;
      ctx.fillText(fitText(ctx, team.nickname, cardW - 44), x + 22, podiumTop + 86);

      ctx.fillStyle = COLORS.muted;
      ctx.font = '600 22px ' + FONT;
      ctx.fillText(team.total_points + ' poin  ·  ' + team.total_kill + ' kill', x + 22, podiumTop + 122);
    });

    // Header tabel
    var col = {
      pos: M + 24,
      team: M + 96,
      m1: M + 372,
      m2: M + 502,
      m3: M + 632,
      kill: W - M - 130,
      point: W - M
    };

    ctx.fillStyle = '#e6efff';
    roundRect(ctx, M, tableTop, W - 2 * M, headH, 14);
    ctx.fill();

    ctx.fillStyle = COLORS.blueDark;
    ctx.font = '800 18px ' + FONT;
    ctx.textAlign = 'left';
    ctx.fillText('#', col.pos, tableTop + 35);
    ctx.fillText('TIM', col.team, tableTop + 35);
    ctx.textAlign = 'center';
    ctx.fillText('M1', col.m1, tableTop + 35);
    ctx.fillText('M2', col.m2, tableTop + 35);
    ctx.fillText('M3', col.m3, tableTop + 35);
    ctx.textAlign = 'right';
    ctx.fillText('TOTAL KILL', col.kill + 60, tableTop + 35);
    ctx.fillText('TOTAL POIN', col.point, tableTop + 35);
    ctx.textAlign = 'left';

    // Baris tim
    data.teams.forEach(function (team, index) {
      var y = tableTop + headH + index * rowH;
      var top3 = team.position <= 3;

      ctx.fillStyle = top3 ? COLORS.light : (index % 2 === 1 ? COLORS.rowAlt : COLORS.white);
      ctx.fillRect(M, y, W - 2 * M, rowH);

      ctx.strokeStyle = COLORS.border;
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(M, y + rowH);
      ctx.lineTo(W - M, y + rowH);
      ctx.stroke();

      if (top3) {
        ctx.fillStyle = COLORS.accent;
        ctx.fillRect(M, y, 6, rowH);
      }

      var mid = y + rowH / 2;

      // Peringkat
      ctx.textAlign = 'center';
      if (top3) {
        ctx.fillStyle = COLORS.accent;
        ctx.beginPath();
        ctx.arc(col.pos + 10, mid, 19, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = COLORS.white;
      } else {
        ctx.fillStyle = COLORS.muted;
      }
      ctx.font = '800 22px ' + FONT;
      ctx.fillText(String(team.position), col.pos + 10, mid + 8);
      ctx.textAlign = 'left';

      // Nickname
      ctx.fillStyle = COLORS.text;
      ctx.font = '700 24px ' + FONT;
      ctx.fillText(fitText(ctx, team.nickname, 240), col.team, mid + 8);

      // M1-M3: rank + kill
      [col.m1, col.m2, col.m3].forEach(function (cx, matchIndex) {
        var match = team.matches[matchIndex] || { rank: null, kill: 0 };
        ctx.textAlign = 'center';
        ctx.fillStyle = COLORS.text;
        ctx.font = '800 22px ' + FONT;
        ctx.fillText(match.rank === null ? '–' : '#' + match.rank, cx, mid - 2);

        ctx.fillStyle = COLORS.muted;
        ctx.font = '500 18px ' + FONT;
        ctx.fillText(match.kill + ' kill', cx, mid + 22);
      });
      ctx.textAlign = 'left';

      // Total
      ctx.textAlign = 'right';
      ctx.fillStyle = COLORS.text;
      ctx.font = '700 24px ' + FONT;
      ctx.fillText(String(team.total_kill), col.kill + 60, mid + 8);

      ctx.fillStyle = COLORS.blue;
      ctx.font = '800 28px ' + FONT;
      ctx.fillText(String(team.total_points), col.point, mid + 9);
      ctx.textAlign = 'left';
    });

    // Footer
    var footerY = tableTop + headH + rows * rowH + 46;
    ctx.strokeStyle = COLORS.border;
    ctx.beginPath();
    ctx.moveTo(M, footerY);
    ctx.lineTo(W - M, footerY);
    ctx.stroke();

    ctx.fillStyle = COLORS.muted;
    ctx.font = '600 20px ' + FONT;
    ctx.fillText('WINrekap — Rekap Cepat, Hasil Akurat.', M, footerY + 46);

    ctx.textAlign = 'right';
    ctx.font = '500 18px ' + FONT;
    ctx.fillText(data.teams.length + ' tim · ' + new Date().toLocaleDateString('id-ID'), W - M, footerY + 46);
    ctx.textAlign = 'left';

    return canvas;
  }

  function slug(text) {
    return String(text).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40) || 'turnamen';
  }

  // Dipakai juga oleh pengujian otomatis (tests) tanpa mengubah alur aplikasi.
  window.WINrekapExport = { render: renderBoard };

  var exportButton = document.getElementById('export-png');
  var exportData = document.getElementById('export-data');

  if (exportButton && exportData) {
    exportButton.addEventListener('click', function () {
      var data;
      try {
        data = JSON.parse(exportData.textContent);
      } catch (error) {
        return;
      }

      var label = exportButton.textContent;
      exportButton.disabled = true;
      exportButton.textContent = 'Menyiapkan…';

      try {
        var canvas = renderBoard(data);
        var filename = 'winrekap-' + slug(data.title) + '.png';
        var isIOS = /iP(hone|ad|od)/.test(navigator.userAgent);

        if (!canvas.toBlob || isIOS) {
          // Fallback HP: buka gambar agar bisa disimpan manual.
          var url = canvas.toDataURL('image/png');
          var win = window.open('', '_blank');
          if (win) {
            win.document.write('<title>' + filename + '</title><img alt="Leaderboard WINrekap" style="max-width:100%" src="' + url + '">');
            win.document.close();
          }
          return;
        }

        canvas.toBlob(function (blob) {
          var link = document.createElement('a');
          var objectUrl = URL.createObjectURL(blob);
          link.href = objectUrl;
          link.download = filename;
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
          setTimeout(function () { URL.revokeObjectURL(objectUrl); }, 2000);
        }, 'image/png');
      } finally {
        setTimeout(function () {
          exportButton.disabled = false;
          exportButton.textContent = label;
        }, 600);
      }
    });
  }

  /* ---------- Rekap Poin: tab match, pencarian, filter, draft ---------- */
  var rekapForm = document.querySelector('.rekap-form');

  if (rekapForm) {
    var DRAFT_KEY = 'winrekap-draft';
    var teamCards = Array.prototype.slice.call(document.querySelectorAll('.team-card[data-team]'));
    var tabButtons = Array.prototype.slice.call(document.querySelectorAll('.match-tab[data-match]'));
    var searchInput = document.getElementById('team-search');
    var filterSelect = document.getElementById('team-filter');
    var emptyNote = document.getElementById('filter-empty-note');
    var draftStatus = document.getElementById('draft-status');
    var activeMatch = 0;
    var saveTimer = null;
    var poinConfig = { placement: {}, kill: 1 };
    var poinEl = document.getElementById('poin-config');

    if (poinEl) {
      try {
        poinConfig = JSON.parse(poinEl.textContent);
      } catch (error) {
        /* pakai default 1 poin per kill */
      }
    }

    function matchInputs(card, matchIndex) {
      var team = card.getAttribute('data-team');
      return {
        rank: card.querySelector('[name="rank[' + team + '][' + matchIndex + ']"]'),
        kill: card.querySelector('[name="kill[' + team + '][' + matchIndex + ']"]')
      };
    }

    function teamNickname(card) {
      var team = card.getAttribute('data-team');
      var input = card.querySelector('[name="nickname[' + team + ']"]');
      return input ? input.value.trim() : '';
    }

    function isMatchFilled(card, matchIndex) {
      var inputs = matchInputs(card, matchIndex);
      if (teamNickname(card) === '') {
        return false;
      }
      return (inputs.rank && inputs.rank.value.trim() !== '') ||
             (inputs.kill && inputs.kill.value.trim() !== '');
    }

    function updateProgress() {
      [0, 1, 2].forEach(function (matchIndex) {
        var filled = 0;
        teamCards.forEach(function (card) {
          if (isMatchFilled(card, matchIndex)) {
            filled++;
          }
        });
        var label = document.querySelector('[data-progress="' + matchIndex + '"]');
        var bar = document.querySelector('[data-progress-bar="' + matchIndex + '"]');
        if (label) {
          label.textContent = filled;
        }
        if (bar) {
          bar.style.width = Math.round((filled / 12) * 100) + '%';
        }
      });
    }

    function updatePoints() {
      teamCards.forEach(function (card) {
        [0, 1, 2].forEach(function (matchIndex) {
          var output = card.querySelector('[data-match-points="' + matchIndex + '"]');
          if (!output) {
            return;
          }
          var inputs = matchInputs(card, matchIndex);
          var rank = inputs.rank ? inputs.rank.value.trim() : '';
          var kill = inputs.kill ? inputs.kill.value.trim() : '';

          if (rank === '' && kill === '') {
            output.textContent = '—';
            return;
          }
          if (!/^\d+$/.test(rank) || +rank < 1 || +rank > 12) {
            output.textContent = '—';
            return;
          }
          var killValue = /^\d+$/.test(kill) ? parseInt(kill, 10) : 0;
          var placement = poinConfig.placement[rank];
          var points = (placement === undefined ? 0 : Number(placement)) + killValue * Number(poinConfig.kill || 1);
          output.textContent = points + ' poin';
        });
      });
    }

    function applyFilter() {
      var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
      var mode = filterSelect ? filterSelect.value : 'all';
      var shown = 0;

      teamCards.forEach(function (card) {
        var filled = isMatchFilled(card, activeMatch);
        var matchQuery = query === '' || teamNickname(card).toLowerCase().indexOf(query) !== -1;
        var matchMode = mode === 'all' ||
          (mode === 'filled' && filled) ||
          (mode === 'empty' && !filled);
        var visible = matchQuery && matchMode;
        card.hidden = !visible;
        if (visible) {
          shown++;
        }
      });

      if (emptyNote) {
        emptyNote.hidden = shown !== 0;
      }
    }

    function setActiveMatch(matchIndex) {
      activeMatch = Math.max(0, Math.min(2, parseInt(matchIndex, 10) || 0));
      tabButtons.forEach(function (button) {
        var isActive = parseInt(button.getAttribute('data-match'), 10) === activeMatch;
        button.classList.toggle('active', isActive);
        button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
      teamCards.forEach(function (card) {
        Array.prototype.forEach.call(card.querySelectorAll('.match-panel'), function (panel) {
          panel.hidden = parseInt(panel.getAttribute('data-match'), 10) !== activeMatch;
        });
      });
    }

    function refreshAll() {
      updatePoints();
      updateProgress();
      applyFilter();
    }

    function isFormEmpty() {
      var empty = true;
      Array.prototype.forEach.call(rekapForm.querySelectorAll('input:not([type="hidden"])'), function (input) {
        if (input.value.trim() !== '') {
          empty = false;
        }
      });
      return empty;
    }

    function collectForm() {
      var data = { __match: activeMatch };
      Array.prototype.forEach.call(rekapForm.querySelectorAll('input[name]:not([type="hidden"])'), function (input) {
        data[input.name] = input.value;
      });
      return data;
    }

    function applyForm(data) {
      Object.keys(data).forEach(function (name) {
        if (name === '__match') {
          return;
        }
        var input = rekapForm.querySelector('[name="' + name + '"]');
        if (input) {
          input.value = data[name];
        }
      });
    }

    function readDraft() {
      try {
        return JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
      } catch (error) {
        return null;
      }
    }

    function saveDraft(withStatus) {
      try {
        localStorage.setItem(DRAFT_KEY, JSON.stringify(collectForm()));
        if (withStatus && draftStatus) {
          draftStatus.textContent = 'Draft tersimpan';
        }
      } catch (error) {
        if (withStatus && draftStatus) {
          draftStatus.textContent = 'Draft tidak dapat disimpan';
        }
      }
    }

    function scheduleSave() {
      if (draftStatus) {
        draftStatus.textContent = 'Menyimpan…';
      }
      clearTimeout(saveTimer);
      saveTimer = setTimeout(function () {
        saveDraft(true);
      }, 350);
    }

    // Pulihkan draft dari Local Storage bila form belum berisi apa pun.
    var draft = readDraft();
    if (draft && isFormEmpty()) {
      applyForm(draft);
    }
    setActiveMatch(draft && draft.__match !== undefined ? draft.__match : 0);
    refreshAll();
    if (!isFormEmpty()) {
      saveDraft(false);
    }

    tabButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        setActiveMatch(button.getAttribute('data-match'));
        refreshAll();
        saveDraft(false);
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', applyFilter);
    }
    if (filterSelect) {
      filterSelect.addEventListener('change', applyFilter);
    }

    rekapForm.addEventListener('input', function () {
      refreshAll();
      scheduleSave();
    });
    rekapForm.addEventListener('change', function () {
      refreshAll();
      scheduleSave();
    });

    var resetForm = document.getElementById('reset-rekap');
    if (resetForm) {
      resetForm.addEventListener('submit', function () {
        try {
          localStorage.removeItem(DRAFT_KEY);
        } catch (error) {
          /* abaikan */
        }
      });
    }

    function syncStickyTop() {
      var header = document.querySelector('.site-header');
      if (header) {
        document.documentElement.style.setProperty('--sticky-top', header.offsetHeight + 'px');
      }
    }
    syncStickyTop();
    window.addEventListener('resize', syncStickyTop);
  }
})();
