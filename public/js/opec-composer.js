(() => {
  const app = window.OPEC_APP;
  if (!app) return;

  const {
    $, esc, cmToPx, formatCm, slugify,
    injectPngDpi, injectJpegDpi, showToast,
  } = app.utils;
  const CFG = app.cfg;
  const csrf = app.csrf;
  const COL_W = app.columnWidths;

  const DEFAULT_GUTTER_CM = 0.5;
  const imgCache = new Map();

  const comp = {
    targetCols: 4,
    dpi: 300,
    heightMode: 'auto',
    manualHeightCm: 5.0,
    bgColor: '#FFFFFF',
    gutterCm: DEFAULT_GUTTER_CM,
    selectedEditalIds: [],
    calhauSide: 'left',
    calhauFit: 'cover',
    selectedCalhauId: null,
    manualCalhauPin: false,
    zoomMode: 'fit',
    lastWidthPx: 0,
    lastHeightPx: 0,
    computedHeightCm: 5.0,
  };

  const el = {
    canvas: $('compCanvas'),
    techCm: $('compTechCm'),
    techPx: $('compTechPx'),
    techDpi: $('compTechDpi'),
    rulerWidth: $('compRulerWidth'),
    rulerHeight: $('compRulerHeight'),
    alert: $('compAlert'),
    alertText: $('compAlertText'),
    targetCols: $('compTargetCols'),
    dpi: $('compDpi'),
    heightMode: $('compHeightMode'),
    manualHeightWrap: $('compManualHeightWrap'),
    manualHeightCm: $('compManualHeightCm'),
    filename: $('compFilename'),
    bgColor: $('compBgColor'),
    gutterCm: $('compGutterCm'),
    addEditalSel: $('compAddEditalSel'),
    btnAddEdital: $('btnCompAddEdital'),
    selectedEditais: $('compSelectedEditais'),
    remainingInfo: $('compRemainingInfo'),
    calhauSide: $('compCalhauSide'),
    calhauFit: $('compCalhauFit'),
    calhauRanking: $('compCalhauRanking'),
    btnAutoPick: $('btnCompAutoPick'),
    btnDownloadJpg: $('btnCompDownloadJpg'),
    btnDownloadPng: $('btnCompDownloadPng'),
    btnGoCalhaus: $('btnGoCalhausFromComp'),
    zoomOut: $('compZoomOut'),
    zoomLabel: $('compZoomLabel'),
    zoomIn: $('compZoomIn'),
    zoomFit: $('compZoomFit'),
    previewScroll: $('compPreviewScroll'),

    // Biblioteca de Calhaus
    calhauFilesInput: $('calhauFilesInput'),
    calhauUploadCols: $('calhauUploadCols'),
    calhauUploadHeight: $('calhauUploadHeight'),
    btnUploadCalhaus: $('btnUploadCalhaus'),
    calhauUploadStatus: $('calhauUploadStatus'),
    calhauSearch: $('calhauSearch'),
    calhauFilterCols: $('calhauFilterCols'),
    calhausGrid: $('calhausGrid'),
  };

  if (!el.canvas) return;
  const ctx = el.canvas.getContext('2d');

  // =========================================================================
  // CARREGAMENTO DE IMAGENS COM CACHE
  // =========================================================================
  function loadImageCached(url) {
    if (!url) return Promise.resolve(null);
    const existing = imgCache.get(url);
    if (existing) return existing;

    const p = new Promise((resolve) => {
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => resolve(img);
      img.onerror = () => { imgCache.delete(url); resolve(null); };
      img.src = url;
    });
    imgCache.set(url, p);
    return p;
  }

  function drawImageFitted(img, dx, dy, dw, dh, mode) {
    if (!img || !img.naturalWidth || !img.naturalHeight) return;
    const iw = img.naturalWidth;
    const ih = img.naturalHeight;
    const imgRatio = iw / ih;
    const boxRatio = dw / dh;

    if (mode === 'stretch' || Math.abs(imgRatio - boxRatio) / boxRatio < 0.02) {
      ctx.drawImage(img, dx, dy, dw, dh);
      return;
    }

    if (mode === 'cover') {
      let sx = 0, sy = 0, sw = iw, sh = ih;
      if (imgRatio > boxRatio) {
        sw = ih * boxRatio;
        sx = (iw - sw) / 2;
      } else {
        sh = iw / boxRatio;
        sy = (ih - sh) / 2;
      }
      ctx.drawImage(img, sx, sy, sw, sh, dx, dy, dw, dh);
      return;
    }

    // contain (sem cortes e sem distorcer)
    let rw = dw, rh = dh;
    if (imgRatio > boxRatio) {
      rh = dw / imgRatio;
    } else {
      rw = dh * imgRatio;
    }
    const rx = dx + (dw - rw) / 2;
    const ry = dy + (dh - rh) / 2;
    ctx.drawImage(img, rx, ry, rw, rh);
  }

  // =========================================================================
  // CÁLCULO DE SLOT E RANKING INTELIGENTE DE CALHAUS
  // =========================================================================
  function getSelectedEditais() {
    return comp.selectedEditalIds
      .map((id) => app.editais.find((e) => Number(e.id) === Number(id)))
      .filter(Boolean);
  }

  function computeStripMetrics() {
    const editais = getSelectedEditais();
    const usedCols = editais.reduce((sum, e) => sum + (Number(e.cols) || 2), 0);
    const remCols = Math.max(0, comp.targetCols - usedCols);
    const overflowCols = usedCols > comp.targetCols;

    let heightCm = comp.manualHeightCm;
    if (comp.heightMode === 'auto') {
      if (editais.length > 0) {
        heightCm = Math.max(...editais.map((e) => Number(e.height_cm) || 5.0));
      } else {
        heightCm = 5.0;
      }
    }
    heightCm = Math.min(36.0, Math.max(1.0, Number(heightCm) || 5.0));
    comp.computedHeightCm = Number(heightCm.toFixed(2));

    const totalWidthCm = COL_W[comp.targetCols] || 26.10;
    const remWidthCm = remCols > 0 ? (COL_W[remCols] || 0) : 0;

    return { editais, usedCols, remCols, overflowCols, heightCm: comp.computedHeightCm, totalWidthCm, remWidthCm };
  }

  function rankCalhaus(remCols, heightCm) {
    const active = app.calhaus.filter((c) => c.is_active !== false);
    if (!remCols || remCols < 1 || !active.length) return [];

    const slotW = COL_W[remCols] || COL_W[2];
    const slotRatio = slotW / Math.max(1, heightCm);

    return active.map((c) => {
      const cRatio = (c.width_px > 0 && c.height_px > 0)
        ? (c.width_px / c.height_px)
        : (Number(c.aspect_ratio) || ((COL_W[c.cols] || 12.52) / Math.max(1, Number(c.height_cm) || 5)));

      const ratioDiff = Math.max(cRatio / slotRatio, slotRatio / cRatio);
      const colDiff = Math.abs((Number(c.cols) || 2) - remCols);
      const colPenalty = colDiff * 0.38;
      const hPenalty = c.height_cm
        ? (Math.abs(Number(c.height_cm) - heightCm) / Math.max(1, heightCm)) * 0.08
        : 0.04;

      const rawPenalty = (ratioDiff - 1) * 1.15 + colPenalty + hPenalty;
      const score = Math.max(5, Math.min(100, Math.round(100 / (1 + rawPenalty))));

      return {
        calhau: c,
        score,
        exactCols: colDiff === 0,
        ratioDiff,
        pixels: (Number(c.width_px) || 0) * (Number(c.height_px) || 0),
      };
    }).sort((a, b) => {
      if (b.score !== a.score) return b.score - a.score;
      if (a.exactCols !== b.exactCols) return a.exactCols ? -1 : 1;
      return b.pixels - a.pixels;
    });
  }

  function autoPickCalhau(force = false) {
    const m = computeStripMetrics();
    if (comp.calhauSide === 'none' || m.remCols < 1) {
      if (force) comp.selectedCalhauId = null;
      return;
    }
    const ranked = rankCalhaus(m.remCols, m.heightCm);
    if (!ranked.length) {
      comp.selectedCalhauId = null;
      return;
    }
    const currentValid = ranked.some((r) => Number(r.calhau.id) === Number(comp.selectedCalhauId));
    if (force || !comp.manualCalhauPin || !currentValid) {
      comp.selectedCalhauId = ranked[0].calhau.id;
      if (force) {
        comp.manualCalhauPin = false;
        showToast(`Melhor calhau selecionado: ${ranked[0].calhau.name} (${ranked[0].score}% de encaixe)`);
      }
    }
  }

  function suggestFilename(editais) {
    if (!editais.length) return `faixa_${comp.targetCols}col_${comp.computedHeightCm}cm`;
    const first = editais[0];
    const hStr = String(comp.computedHeightCm).replace(/\.0+$/, '').replace('.', ',');
    const base = slugify(first.client_name || first.title || 'edital');
    const dt = first.run_dates ? '_' + slugify(first.run_dates) : '';
    return `${base}_${first.cols}x${hStr}${dt}`;
  }

  // =========================================================================
  // RENDERIZAÇÃO DA UI DO MONTADOR + CANVAS COMPOSTO
  // =========================================================================
  function populateEditalDropdown() {
    if (!el.addEditalSel) return;
    const opts = ['<option value="">Selecione um edital salvo...</option>'];
    app.editais.forEach((ed) => {
      opts.push(`<option value="${ed.id}">#${ed.id} — ${esc(ed.title)} (${ed.cols} col × ${formatCm(ed.height_cm)} cm)</option>`);
    });
    el.addEditalSel.innerHTML = opts.join('');
  }

  function renderSelectedEditaisUI(m) {
    if (!m.editais.length) {
      el.selectedEditais.innerHTML = '<div class="text-xs text-slate-500 italic bg-white border border-dashed border-slate-300 rounded-lg px-3 py-2.5 text-center">Nenhum edital adicionado à faixa ainda.</div>';
    } else {
      el.selectedEditais.innerHTML = m.editais.map((ed, idx) => `
        <div class="bg-white border border-slate-200 rounded-lg px-2.5 py-2 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-xs font-bold text-slate-900 truncate">#${ed.id} — ${esc(ed.title)}</div>
            <div class="text-[11px] text-slate-500">${ed.cols} col (${formatCm(ed.width_cm)} × ${formatCm(ed.height_cm)} cm)${ed.run_dates ? ' · ' + esc(ed.run_dates) : ''}</div>
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <button type="button" data-comp-mv="${idx}:-1" ${idx === 0 ? 'disabled' : ''} class="px-1.5 py-0.5 text-[11px] font-bold bg-slate-100 hover:bg-slate-200 rounded border border-slate-200 disabled:opacity-40 cursor-pointer">←</button>
            <button type="button" data-comp-mv="${idx}:1" ${idx === m.editais.length - 1 ? 'disabled' : ''} class="px-1.5 py-0.5 text-[11px] font-bold bg-slate-100 hover:bg-slate-200 rounded border border-slate-200 disabled:opacity-40 cursor-pointer">→</button>
            <button type="button" data-comp-rm="${idx}" class="px-1.5 py-0.5 text-[11px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 rounded border border-rose-200 cursor-pointer">✕</button>
          </div>
        </div>`).join('');
    }

    if (m.overflowCols) {
      el.remainingInfo.className = 'text-xs bg-rose-50 border border-rose-300 rounded-lg px-3 py-2 text-rose-800 font-semibold';
      el.remainingInfo.innerHTML = `Os editais somam <strong>${m.usedCols} colunas</strong>, ultrapassando a faixa de <strong>${comp.targetCols} colunas</strong>. Remova um edital ou aumente a largura da faixa.`;
    } else if (m.remCols === 0 && m.editais.length > 0) {
      el.remainingInfo.className = 'text-xs bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2 text-emerald-800 font-semibold';
      el.remainingInfo.innerHTML = `Faixa fechada em <strong>${comp.targetCols} colunas (${formatCm(m.totalWidthCm)} cm)</strong> apenas com editais — não precisa de calhau.`;
    } else {
      el.remainingInfo.className = 'text-xs bg-indigo-50 border border-indigo-200 rounded-lg px-3 py-2 text-indigo-900 font-medium';
      el.remainingInfo.innerHTML = `Editais ocupam <strong>${m.usedCols} col</strong> → espaço para Calhau: <strong>${m.remCols} col (${formatCm(m.remWidthCm)} × ${formatCm(m.heightCm)} cm)</strong>.`;
    }
  }

  function renderCalhauRankingUI(m, ranked) {
    if (comp.calhauSide === 'none') {
      el.calhauRanking.innerHTML = '<div class="text-xs text-slate-500 bg-white border border-slate-200 rounded-lg p-3">Calhau desativado para esta faixa.</div>';
      return;
    }
    if (m.remCols < 1) {
      el.calhauRanking.innerHTML = '<div class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg p-3">Sem espaço restante — todos os espaços da faixa já estão ocupados por editais.</div>';
      return;
    }
    if (!ranked.length) {
      el.calhauRanking.innerHTML = '<div class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">Nenhum calhau ativo cadastrado ainda. Clique em <strong>+ Subir calhaus</strong> para enviar seus arquivos.</div>';
      return;
    }

    el.calhauRanking.innerHTML = ranked.map((item, idx) => {
      const c = item.calhau;
      const isSel = Number(c.id) === Number(comp.selectedCalhauId);
      const badgeCls = item.score >= 85
        ? 'bg-emerald-100 text-emerald-800 border-emerald-300'
        : (item.score >= 65 ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-rose-100 text-rose-800 border-rose-300');

      return `
        <button type="button" data-pick-calhau="${c.id}"
          class="w-full text-left rounded-lg border p-2 flex items-center gap-2.5 transition cursor-pointer ${isSel ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-500' : 'border-slate-200 bg-white hover:border-slate-400'}">
          <img src="${esc(c.file_url)}" alt="${esc(c.name)}" class="w-16 h-11 object-contain bg-slate-100 border border-slate-200 rounded shrink-0" />
          <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-1">
              <span class="text-xs font-bold text-slate-900 truncate">${esc(c.name)}</span>
              <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full border shrink-0 ${badgeCls}">
                ${item.score}%${idx === 0 ? ' ★' : ''}
              </span>
            </div>
            <div class="text-[11px] text-slate-500 flex flex-wrap gap-x-2">
              <span>${c.cols} col (${formatCm(c.width_cm)} × ${formatCm(c.height_cm || 0)} cm)</span>
              ${c.width_px ? `<span>${c.width_px}×${c.height_px}px</span>` : ''}
            </div>
          </div>
        </button>`;
    }).join('');
  }

  let renderSeq = 0;

  async function renderComposer() {
    const seq = ++renderSeq;
    const m = computeStripMetrics();
    const ranked = rankCalhaus(m.remCols, m.heightCm);
    autoPickCalhau(false);

    renderSelectedEditaisUI(m);
    renderCalhauRankingUI(m, ranked);

    const dpi = comp.dpi;
    const widthPx = cmToPx(m.totalWidthCm, dpi);
    const heightPx = cmToPx(m.heightCm, dpi);
    comp.lastWidthPx = widthPx;
    comp.lastHeightPx = heightPx;

    const chosenCalhauObj = (comp.calhauSide !== 'none' && m.remCols > 0)
      ? ranked.find((r) => Number(r.calhau.id) === Number(comp.selectedCalhauId)) || null
      : null;

    // Alertas de qualidade / proporção
    let warn = '';
    if (m.overflowCols) {
      warn = `Soma dos editais (${m.usedCols} col) excede a faixa de ${comp.targetCols} col.`;
    } else if (chosenCalhauObj && chosenCalhauObj.ratioDiff > 1.45) {
      warn = `Calhau "${chosenCalhauObj.calhau.name}" tem proporção bem diferente do espaço (${chosenCalhauObj.score}% encaixe). Considere outro calhau ou ajuste "Inteiro".`;
    } else if (comp.calhauSide !== 'none' && m.remCols > 0 && !chosenCalhauObj) {
      warn = `Espaço de ${m.remCols} col livre para calhau — suba calhaus na aba Biblioteca de Calhaus.`;
    }

    if (warn) {
      el.alertText.textContent = warn;
      el.alert.classList.remove('hidden');
      el.alert.classList.add('inline-flex');
    } else {
      el.alert.classList.add('hidden');
      el.alert.classList.remove('inline-flex');
    }

    // Monta a lista ordenada de blocos horizontais
    const blocks = [];
    const editalBlocks = m.editais.map((ed) => ({
      kind: 'edital',
      cols: Number(ed.cols) || 2,
      widthCm: COL_W[ed.cols] || 12.52,
      url: ed.artwork_url ? `${ed.artwork_url}?v=${encodeURIComponent(ed.updated_at || '')}` : null,
      label: ed.title,
    }));

    const calhauBlock = (comp.calhauSide !== 'none' && m.remCols > 0)
      ? {
          kind: 'calhau',
          cols: m.remCols,
          widthCm: m.remWidthCm,
          url: chosenCalhauObj?.calhau?.file_url || null,
          label: chosenCalhauObj?.calhau?.name || `Calhau ${m.remCols} col`,
        }
      : null;

    if (calhauBlock && comp.calhauSide === 'left') blocks.push(calhauBlock);
    blocks.push(...editalBlocks);
    if (calhauBlock && comp.calhauSide === 'right') blocks.push(calhauBlock);

    // Pré-carrega todas as imagens em paralelo
    const loadedImgs = await Promise.all(blocks.map((b) => loadImageCached(b.url)));
    if (seq !== renderSeq) return; // descarta render ultrapassado

    // Calcula espaço fixo exato entre blocos (padrão 0,5 cm) e distribui a largura útil na faixa
    const totalBlocksCols = blocks.reduce((s, b) => s + b.cols, 0);
    const sumBlocksW = blocks.reduce((s, b) => s + b.widthCm, 0);
    const gutterCm = Math.max(0, Number(comp.gutterCm ?? DEFAULT_GUTTER_CM));
    const gutterPx = Math.round((gutterCm / 2.54) * dpi);
    const totalGutterPx = blocks.length > 1 ? gutterPx * (blocks.length - 1) : 0;
    const availPx = Math.max(1, widthPx - totalGutterPx);

    // Desenho no Canvas
    el.canvas.width = widthPx;
    el.canvas.height = heightPx;
    ctx.fillStyle = comp.bgColor || '#FFFFFF';
    ctx.fillRect(0, 0, widthPx, heightPx);

    if (!blocks.length) {
      ctx.strokeStyle = '#94a3b8';
      ctx.lineWidth = Math.max(2, Math.round(dpi / 75));
      ctx.setLineDash([Math.round(dpi / 15), Math.round(dpi / 20)]);
      ctx.strokeRect(10, 10, widthPx - 20, heightPx - 20);
      ctx.setLineDash([]);
      ctx.fillStyle = '#64748b';
      ctx.font = `bold ${Math.round(dpi * 0.16)}px Inter, Arial, sans-serif`;
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('Selecione um edital salvo ao lado para montar a faixa', widthPx / 2, heightPx / 2);
    } else {
      let curX = 0;
      blocks.forEach((b, i) => {
        const dx = curX;
        let dw;
        if (totalBlocksCols === comp.targetCols) {
          dw = (i === blocks.length - 1)
            ? Math.max(1, widthPx - dx)
            : Math.max(1, Math.round(availPx * (b.widthCm / sumBlocksW)));
        } else {
          dw = cmToPx(b.widthCm, dpi);
        }
        const img = loadedImgs[i];

        if (img) {
          if (b.kind === 'calhau') {
            drawImageFitted(img, dx, 0, dw, heightPx, comp.calhauFit);
          } else {
            const imgRatio = img.naturalWidth / img.naturalHeight;
            const boxRatio = dw / heightPx;
            const ratioDiff = Math.abs(imgRatio - boxRatio) / boxRatio;
            if (ratioDiff <= 0.12) {
              ctx.drawImage(img, dx, 0, dw, heightPx);
            } else {
              const fitH = Math.min(heightPx, dw / imgRatio);
              const fitW = (dw / imgRatio > heightPx) ? (heightPx * imgRatio) : dw;
              const rx = dx + (dw - fitW) / 2;
              const ry = (heightPx - fitH) / 2;
              ctx.drawImage(img, rx, ry, fitW, fitH);
            }
          }
        } else {
          ctx.fillStyle = '#f1f5f9';
          ctx.fillRect(dx, 0, dw, heightPx);
          ctx.strokeStyle = '#94a3b8';
          ctx.lineWidth = Math.max(2, Math.round(dpi / 90));
          ctx.setLineDash([Math.round(dpi / 18), Math.round(dpi / 24)]);
          ctx.strokeRect(dx + 4, 4, dw - 8, heightPx - 8);
          ctx.setLineDash([]);
          ctx.fillStyle = '#475569';
          ctx.font = `bold ${Math.max(18, Math.round(dpi * 0.14))}px Inter, Arial, sans-serif`;
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.fillText(
            b.kind === 'calhau'
              ? `ESPAÇO CALHAU (${b.cols} col — ${formatCm(b.widthCm)} × ${formatCm(m.heightCm)} cm)`
              : b.label,
            dx + dw / 2,
            heightPx / 2
          );
        }

        curX += dw + gutterPx;
      });
    }

    el.techCm.textContent = `${formatCm(m.totalWidthCm)} × ${formatCm(m.heightCm)} cm`;
    el.techPx.textContent = `${widthPx} × ${heightPx} px`;
    el.techDpi.textContent = `${dpi} DPI`;
    el.rulerWidth.textContent = `${formatCm(m.totalWidthCm)} cm (${widthPx} px)`;
    el.rulerHeight.textContent = `${formatCm(m.heightCm)} cm (${heightPx} px)`;

    applyCompZoom();
  }

  function applyCompZoom() {
    const w = comp.lastWidthPx || 2000;
    const h = comp.lastHeightPx || 600;
    const scale = comp.zoomMode === 'fit'
      ? Math.min(
          Math.max(260, el.previewScroll.clientWidth - 110) / w,
          Math.max(200, el.previewScroll.clientHeight - 110) / h,
          1
        )
      : comp.zoomMode;
    el.canvas.style.width = `${Math.round(w * scale)}px`;
    el.canvas.style.height = `${Math.round(h * scale)}px`;
    el.zoomLabel.textContent = `${Math.round(scale * 100)}%`;
  }

  function exportComposed(format) {
    const isJpg = format === 'jpg';
    const mime = isJpg ? 'image/jpeg' : 'image/png';
    const ext = isJpg ? 'jpg' : 'png';
    const base = slugify(el.filename.value || suggestFilename(getSelectedEditais()));
    const filename = `${base}.${ext}`;

    el.canvas.toBlob(async (blob) => {
      if (!blob) { showToast('Erro ao gerar a imagem da faixa.', true); return; }
      const rawBytes = new Uint8Array(await blob.arrayBuffer());
      const finalBytes = isJpg
        ? injectJpegDpi(rawBytes, comp.dpi)
        : injectPngDpi(rawBytes, comp.dpi);

      const url = URL.createObjectURL(new Blob([finalBytes], { type: mime }));
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(() => URL.revokeObjectURL(url), 1000);
      showToast(`Faixa exportada: ${filename} (${comp.dpi} DPI reais)`);
    }, mime, isJpg ? 0.95 : undefined);
  }

  // =========================================================================
  // ABA 4: BIBLIOTECA DE CALHAUS (UPLOAD EM LOTE + EDIÇÃO)
  // =========================================================================
  async function uploadCalhausBatch() {
    const files = Array.from(el.calhauFilesInput.files || []);
    if (!files.length) { showToast('Selecione uma ou mais imagens de calhau.', true); return; }

    el.btnUploadCalhaus.disabled = true;
    el.btnUploadCalhaus.textContent = `Enviando ${files.length} arquivo(s)...`;
    el.calhauUploadStatus.textContent = 'Processando imagens e detectando medidas...';

    try {
      const fd = new FormData();
      files.forEach((f) => fd.append('files[]', f));
      fd.append('cols', el.calhauUploadCols.value || 'auto');
      if (el.calhauUploadHeight.value) fd.append('height_cm', el.calhauUploadHeight.value);

      const res = await fetch(CFG.calhauUploadUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: fd,
      });

      if (!res.ok) {
        let msg = 'Erro ao enviar calhaus.';
        try { const j = await res.json(); if (j.message) msg = j.message; } catch (_) {}
        showToast(msg, true);
        el.calhauUploadStatus.textContent = msg;
        return;
      }

      const data = await res.json();
      const created = Array.isArray(data.calhaus) ? data.calhaus : [];
      app.calhaus.push(...created);
      el.calhauFilesInput.value = '';
      el.calhauUploadStatus.textContent = `${created.length} calhau(s) adicionado(s) com sucesso!`;
      app.notify();
      showToast(`${created.length} calhau(s) cadastrado(s)!`);
    } catch (err) {
      console.error(err);
      showToast('Falha no upload dos calhaus.', true);
      el.calhauUploadStatus.textContent = 'Erro de comunicação no upload.';
    } finally {
      el.btnUploadCalhaus.disabled = false;
      el.btnUploadCalhaus.textContent = 'Enviar Calhaus Selecionados';
    }
  }

  function renderCalhausGrid() {
    if (!el.calhausGrid) return;
    const q = (el.calhauSearch?.value || '').toLowerCase().trim();
    const colF = el.calhauFilterCols?.value || '';

    const list = app.calhaus.filter((c) => {
      if (colF && String(c.cols) !== colF) return false;
      if (q && !`${c.name} ${c.cols}x${c.height_cm}`.toLowerCase().includes(q)) return false;
      return true;
    });

    if (!list.length) {
      el.calhausGrid.innerHTML = `<div class="col-span-full border border-dashed border-slate-300 rounded-xl p-10 text-center text-sm text-slate-500">
        Nenhum calhau encontrado. Selecione vários arquivos acima e clique em <strong>Enviar Calhaus Selecionados</strong>.
      </div>`;
      return;
    }

    el.calhausGrid.innerHTML = list.map((c) => `
      <div class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50 flex flex-col" data-calhau-card="${c.id}">
        <div class="h-36 preview-grid p-3 flex items-center justify-center border-b border-slate-200 relative">
          <img src="${esc(c.file_url)}" alt="${esc(c.name)}" class="max-h-32 max-w-full object-contain shadow-sm bg-white border border-slate-200" />
          <span class="absolute top-2 right-2 text-[10px] font-bold px-2 py-0.5 rounded-full border ${c.is_active ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-200 text-slate-600 border-slate-300'}">
            ${c.is_active ? 'Ativo' : 'Inativo'}
          </span>
        </div>
        <div class="p-3 space-y-2.5 bg-white flex-1">
          <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">Nome</label>
            <input type="text" data-cf-name value="${esc(c.name)}" class="w-full rounded-md border border-slate-300 px-2.5 py-1 text-xs font-semibold" />
          </div>
          <div class="grid grid-cols-2 gap-2">
            <div>
              <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">Colunas</label>
              <select data-cf-cols class="w-full rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold">
                <option value="1" ${Number(c.cols) === 1 ? 'selected' : ''}>1 col (5,71 cm)</option>
                <option value="2" ${Number(c.cols) === 2 ? 'selected' : ''}>2 col (12,52 cm)</option>
                <option value="3" ${Number(c.cols) === 3 ? 'selected' : ''}>3 col (19,31 cm)</option>
                <option value="4" ${Number(c.cols) === 4 ? 'selected' : ''}>4 col (26,10 cm)</option>
              </select>
            </div>
            <div>
              <label class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">Altura (cm)</label>
              <input type="number" step="0.1" min="1" max="36" data-cf-height value="${c.height_cm ?? ''}" class="w-full rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold" />
            </div>
          </div>
          <div class="flex items-center justify-between text-[11px] text-slate-500">
            <span>${c.width_px || '?'} × ${c.height_px || '?'} px</span>
            <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700 cursor-pointer">
              <input type="checkbox" data-cf-active ${c.is_active ? 'checked' : ''} class="accent-indigo-600" />
              Ativo p/ escolha
            </label>
          </div>
          <div class="flex gap-2 pt-1.5 border-t border-slate-100">
            <button type="button" data-calhau-save="${c.id}" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs py-1.5 rounded-lg cursor-pointer">Salvar</button>
            <button type="button" data-calhau-del="${c.id}" class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs px-3 py-1.5 rounded-lg cursor-pointer">Excluir</button>
          </div>
        </div>
      </div>`).join('');
  }

  async function saveCalhauCard(id, card) {
    const payload = {
      name: (card.querySelector('[data-cf-name]').value || '').trim() || 'Calhau',
      cols: parseInt(card.querySelector('[data-cf-cols]').value, 10) || 2,
      height_cm: card.querySelector('[data-cf-height]').value ? parseFloat(card.querySelector('[data-cf-height]').value) : null,
      is_active: Boolean(card.querySelector('[data-cf-active]').checked),
    };

    const res = await fetch(`${CFG.calhauBaseUrl}/${id}`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: JSON.stringify(payload),
    });
    if (!res.ok) { showToast('Erro ao atualizar calhau.', true); return; }
    const { calhau } = await res.json();
    const idx = app.calhaus.findIndex((x) => Number(x.id) === Number(calhau.id));
    if (idx >= 0) app.calhaus[idx] = calhau;
    app.notify();
    showToast(`Calhau "${calhau.name}" atualizado.`);
  }

  async function deleteCalhau(id) {
    if (!confirm('Excluir este calhau permanentemente?')) return;
    const res = await fetch(`${CFG.calhauBaseUrl}/${id}`, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    });
    if (!res.ok) { showToast('Erro ao excluir calhau.', true); return; }
    app.calhaus = app.calhaus.filter((x) => Number(x.id) !== Number(id));
    if (Number(comp.selectedCalhauId) === Number(id)) {
      comp.selectedCalhauId = null;
      comp.manualCalhauPin = false;
    }
    app.notify();
    showToast('Calhau excluído.');
  }

  // =========================================================================
  // HOOKS E EVENTOS
  // =========================================================================
  app.composerHooks.openWithEdital = (editalId) => {
    const ed = app.editais.find((x) => Number(x.id) === Number(editalId));
    if (!ed) return;
    comp.selectedEditalIds = [ed.id];
    comp.manualCalhauPin = false;
    if (ed.cols >= comp.targetCols) {
      comp.targetCols = Math.min(4, Math.max(ed.cols, 4));
      el.targetCols.value = String(comp.targetCols);
    }
    el.filename.value = suggestFilename([ed]);
    app.switchTab('montador');
    renderComposer();
  };

  app.composerHooks.onShow = () => {
    renderComposer();
  };

  app.onUpdate(() => {
    comp.selectedEditalIds = comp.selectedEditalIds.filter((id) =>
      app.editais.some((e) => Number(e.id) === Number(id))
    );
    populateEditalDropdown();
    renderCalhausGrid();
    renderComposer();
  });

  el.targetCols.addEventListener('change', (e) => {
    comp.targetCols = parseInt(e.target.value, 10) || 4;
    comp.manualCalhauPin = false;
    renderComposer();
  });
  el.dpi.addEventListener('change', (e) => {
    comp.dpi = parseInt(e.target.value, 10) || 300;
    renderComposer();
  });
  el.heightMode.addEventListener('change', (e) => {
    comp.heightMode = e.target.value;
    const isManual = comp.heightMode === 'manual';
    el.manualHeightWrap.classList.toggle('hidden', !isManual);
    if (isManual) {
      comp.manualHeightCm = comp.computedHeightCm;
      el.manualHeightCm.value = comp.manualHeightCm.toFixed(1);
    }
    comp.manualCalhauPin = false;
    renderComposer();
  });
  el.manualHeightCm.addEventListener('input', (e) => {
    const val = parseFloat(e.target.value);
    if (!isNaN(val) && val >= 1 && val <= 36) {
      comp.manualHeightCm = val;
      comp.manualCalhauPin = false;
      renderComposer();
    }
  });
  el.bgColor.addEventListener('input', (e) => { comp.bgColor = e.target.value; renderComposer(); });
  el.gutterCm?.addEventListener('input', (e) => {
    const val = parseFloat(e.target.value);
    if (!isNaN(val) && val >= 0 && val <= 3) { comp.gutterCm = val; renderComposer(); }
  });

  el.btnAddEdital.addEventListener('click', () => {
    const id = parseInt(el.addEditalSel.value, 10);
    if (!id) return;
    comp.selectedEditalIds.push(id);
    comp.manualCalhauPin = false;
    if (!el.filename.value.trim()) el.filename.value = suggestFilename(getSelectedEditais());
    renderComposer();
  });

  el.selectedEditais.addEventListener('click', (e) => {
    const rm = e.target.closest('[data-comp-rm]');
    if (rm) {
      comp.selectedEditalIds.splice(Number(rm.dataset.compRm), 1);
      comp.manualCalhauPin = false;
      renderComposer();
      return;
    }
    const mv = e.target.closest('[data-comp-mv]');
    if (mv) {
      const [iStr, dStr] = mv.dataset.compMv.split(':');
      const i = Number(iStr); const j = i + Number(dStr);
      if (j < 0 || j >= comp.selectedEditalIds.length) return;
      [comp.selectedEditalIds[i], comp.selectedEditalIds[j]] = [comp.selectedEditalIds[j], comp.selectedEditalIds[i]];
      renderComposer();
    }
  });

  el.calhauSide.addEventListener('change', (e) => { comp.calhauSide = e.target.value; renderComposer(); });
  el.calhauFit.addEventListener('change', (e) => { comp.calhauFit = e.target.value; renderComposer(); });
  el.btnAutoPick.addEventListener('click', () => { autoPickCalhau(true); renderComposer(); });
  el.btnGoCalhaus.addEventListener('click', () => app.switchTab('calhaus'));

  el.calhauRanking.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-pick-calhau]');
    if (!btn) return;
    comp.selectedCalhauId = Number(btn.dataset.pickCalhau);
    comp.manualCalhauPin = true;
    renderComposer();
  });

  el.btnDownloadJpg.addEventListener('click', () => exportComposed('jpg'));
  el.btnDownloadPng.addEventListener('click', () => exportComposed('png'));

  el.zoomFit.addEventListener('click', () => { comp.zoomMode = 'fit'; applyCompZoom(); });
  el.zoomIn.addEventListener('click', () => {
    const cur = comp.zoomMode === 'fit' ? (parseFloat(el.canvas.style.width) / (comp.lastWidthPx || 1)) : comp.zoomMode;
    comp.zoomMode = Math.min(2.0, +(cur + 0.15).toFixed(2));
    applyCompZoom();
  });
  el.zoomOut.addEventListener('click', () => {
    const cur = comp.zoomMode === 'fit' ? (parseFloat(el.canvas.style.width) / (comp.lastWidthPx || 1)) : comp.zoomMode;
    comp.zoomMode = Math.max(0.15, +(cur - 0.15).toFixed(2));
    applyCompZoom();
  });
  window.addEventListener('resize', () => { if (comp.zoomMode === 'fit') applyCompZoom(); });

  // Eventos da Biblioteca de Calhaus
  el.btnUploadCalhaus.addEventListener('click', uploadCalhausBatch);
  el.calhauSearch?.addEventListener('input', renderCalhausGrid);
  el.calhauFilterCols?.addEventListener('change', renderCalhausGrid);
  el.calhausGrid?.addEventListener('click', (e) => {
    const saveBtn = e.target.closest('[data-calhau-save]');
    if (saveBtn) {
      const card = saveBtn.closest('[data-calhau-card]');
      saveCalhauCard(Number(saveBtn.dataset.calhauSave), card);
      return;
    }
    const delBtn = e.target.closest('[data-calhau-del]');
    if (delBtn) deleteCalhau(Number(delBtn.dataset.calhauDel));
  });

  // Render inicial caso bootstrap já tenha rodado
  populateEditalDropdown();
  renderCalhausGrid();
  renderComposer();
})();
