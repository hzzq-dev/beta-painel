(() => {
  const CFG = window.OPEC_CFG || {};
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const $ = (id) => document.getElementById(id);

  const COLUMN_WIDTHS_CM = {
    1: 5.71,
    2: 12.52,
    3: 19.31,
    4: 26.10,
  };

  const MIN_HEIGHT_CM = 1.0;
  const MAX_HEIGHT_CM = 36.0;
  const MIN_FONT_PT = 6.0;

  const DEFAULT_CREST_SVG = `
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200">
      <defs>
        <linearGradient id="gGold" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stop-color="#facc15"/>
          <stop offset="100%" stop-color="#ca8a04"/>
        </linearGradient>
      </defs>
      <polygon points="100,10 123,70 188,70 135,108 155,170 100,132 45,170 65,108 12,70 77,70"
               fill="#15803d" stroke="#eab308" stroke-width="6" stroke-linejoin="round"/>
      <rect x="96" y="130" width="8" height="46" rx="2" fill="#dc2626"/>
      <rect x="84" y="142" width="32" height="6" rx="2" fill="url(#gGold)"/>
      <path d="M52,152 C28,128 24,84 48,54" fill="none" stroke="#166534" stroke-width="7" stroke-linecap="round"/>
      <path d="M148,152 C172,128 176,84 152,54" fill="none" stroke="#166534" stroke-width="7" stroke-linecap="round"/>
      <circle cx="100" cy="96" r="34" fill="#1d4ed8" stroke="#facc15" stroke-width="5"/>
      <g fill="#ffffff">
        <circle cx="100" cy="78" r="3.2"/>
        <circle cx="100" cy="112" r="3.8"/>
        <circle cx="85" cy="94" r="3"/>
        <circle cx="115" cy="92" r="3"/>
        <circle cx="106" cy="102" r="2.2"/>
      </g>
      <path d="M36,158 Q100,186 164,158 L158,176 Q100,202 42,176 Z" fill="#1e3a8a" stroke="#facc15" stroke-width="2.5"/>
      <text x="100" y="177" text-anchor="middle" fill="#fef08a" font-family="Arial, sans-serif" font-size="11" font-weight="bold">REPÚBLICA FEDERATIVA DO BRASIL</text>
    </svg>
  `;

  // =========================================================================
  // UTILITÁRIOS COMPARTILHADOS (PNG pHYs + JPEG JFIF DPI REAL)
  // =========================================================================
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const cmToPx = (cm, dpi) => Math.max(1, Math.round((cm / 2.54) * dpi));
  const pxToCm = (px, dpi) => (px / dpi) * 2.54;
  const mmToPx = (mm, dpi) => (mm / 25.4) * dpi;
  const ptToPx = (pt, dpi) => pt * (dpi / 72);
  const formatCm = (val) => Number(val || 0).toFixed(2).replace('.', ',');
  const slugify = (s) => String(s || 'edital')
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .toLowerCase().replace(/[^a-z0-9._-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 70) || 'edital';

  const CRC_TABLE = (() => {
    const t = new Uint32Array(256);
    for (let n = 0; n < 256; n++) {
      let c = n;
      for (let k = 0; k < 8; k++) c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
      t[n] = c >>> 0;
    }
    return t;
  })();

  function crc32(bytes) {
    let crc = 0xffffffff;
    for (let i = 0; i < bytes.length; i++) crc = CRC_TABLE[(crc ^ bytes[i]) & 0xff] ^ (crc >>> 8);
    return (crc ^ 0xffffffff) >>> 0;
  }

  function injectPngDpi(pngBytes, dpi) {
    const view = new DataView(pngBytes.buffer, pngBytes.byteOffset, pngBytes.byteLength);
    const ihdrLength = view.getUint32(8, false);
    const ihdrEnd = 8 + 4 + 4 + ihdrLength + 4;

    const ppm = Math.round(dpi / 0.0254);
    const phys = new Uint8Array(21);
    const pv = new DataView(phys.buffer);
    pv.setUint32(0, 9, false);
    phys[4] = 0x70; phys[5] = 0x48; phys[6] = 0x59; phys[7] = 0x73;
    pv.setUint32(8, ppm, false);
    pv.setUint32(12, ppm, false);
    phys[16] = 1;
    pv.setUint32(17, crc32(phys.subarray(4, 17)), false);

    const rest = [];
    let offset = ihdrEnd;
    while (offset < pngBytes.length) {
      const len = view.getUint32(offset, false);
      const type = String.fromCharCode(pngBytes[offset + 4], pngBytes[offset + 5], pngBytes[offset + 6], pngBytes[offset + 7]);
      const chunkLen = 4 + 4 + len + 4;
      if (type !== 'pHYs') rest.push(pngBytes.subarray(offset, offset + chunkLen));
      offset += chunkLen;
    }

    const total = ihdrEnd + phys.length + rest.reduce((acc, c) => acc + c.length, 0);
    const out = new Uint8Array(total);
    let pos = 0;
    out.set(pngBytes.subarray(0, ihdrEnd), pos); pos += ihdrEnd;
    out.set(phys, pos); pos += phys.length;
    for (const c of rest) { out.set(c, pos); pos += c.length; }
    return out;
  }

  function injectJpegDpi(jpgBytes, dpi) {
    if (jpgBytes.length < 20 || jpgBytes[0] !== 0xff || jpgBytes[1] !== 0xd8) return jpgBytes;
    const out = new Uint8Array(jpgBytes);
    const isJfif = out[2] === 0xff && out[3] === 0xe0
      && out[6] === 0x4a && out[7] === 0x46 && out[8] === 0x49 && out[9] === 0x46 && out[10] === 0x00;

    if (isJfif) {
      out[13] = 1;
      out[14] = (dpi >> 8) & 0xff;
      out[15] = dpi & 0xff;
      out[16] = (dpi >> 8) & 0xff;
      out[17] = dpi & 0xff;
      return out;
    }

    const app0 = new Uint8Array([
      0xff, 0xe0, 0x00, 0x10,
      0x4a, 0x46, 0x49, 0x46, 0x00,
      0x01, 0x01, 0x01,
      (dpi >> 8) & 0xff, dpi & 0xff,
      (dpi >> 8) & 0xff, dpi & 0xff,
      0x00, 0x00,
    ]);
    const merged = new Uint8Array(jpgBytes.length + app0.length);
    merged.set(jpgBytes.subarray(0, 2), 0);
    merged.set(app0, 2);
    merged.set(jpgBytes.subarray(2), 2 + app0.length);
    return merged;
  }

  let toastTimer = null;
  function showToast(msg, isErr = false) {
    const box = $('toast');
    const txt = $('toastMsg');
    if (!box || !txt) return;
    txt.textContent = msg;
    box.style.background = isErr ? '#991b1b' : '#0f172a';
    box.classList.remove('hidden');
    box.classList.add('flex');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      box.classList.add('hidden');
      box.classList.remove('flex');
    }, 3400);
  }

  // =========================================================================
  // ESTADO GLOBAL COMPARTILHADO ENTRE ABAS
  // =========================================================================
  const app = {
    cfg: CFG,
    csrf,
    columnWidths: COLUMN_WIDTHS_CM,
    editais: [],
    calhaus: [],
    activeTab: CFG.initialTab || 'gerador',
    listeners: [],
    composerHooks: {},
    utils: { $, esc, cmToPx, pxToCm, mmToPx, ptToPx, formatCm, slugify, injectPngDpi, injectJpegDpi, showToast },
    onUpdate(fn) { this.listeners.push(fn); },
    notify() {
      const eBadge = $('badgeEditaisCount');
      const cBadge = $('badgeCalhausCount');
      if (eBadge) eBadge.textContent = String(this.editais.length);
      if (cBadge) cBadge.textContent = String(this.calhaus.length);
      renderEditaisList();
      this.listeners.forEach((fn) => { try { fn(); } catch (e) { console.error(e); } });
    },
    switchTab(tab) {
      if (!['gerador', 'lista', 'montador', 'calhaus'].includes(tab)) tab = 'gerador';
      this.activeTab = tab;
      document.querySelectorAll('[data-opec-tab]').forEach((el) => {
        el.classList.toggle('is-active', el.dataset.opecTab === tab);
      });
      document.querySelectorAll('[data-opec-panel]').forEach((el) => {
        el.classList.toggle('is-active', el.dataset.opecPanel === tab);
      });
      try {
        const u = new URL(window.location.href);
        u.searchParams.set('aba', tab);
        window.history.replaceState({}, '', u.toString());
      } catch (_) {}
      if (tab === 'gerador') setTimeout(() => applyCanvasZoom(), 30);
      if (tab === 'montador' && typeof this.composerHooks.onShow === 'function') {
        setTimeout(() => this.composerHooks.onShow(), 30);
      }
    },
  };
  window.OPEC_APP = app;

  // Intercepta clique nas abas da sub-barra para trocar sem recarregar a página
  document.querySelectorAll('[data-opec-tab]').forEach((link) => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      app.switchTab(link.dataset.opecTab);
    });
  });

  // =========================================================================
  // ESTADO E DOM DO GERADOR DE EDITAIS
  // =========================================================================
  const el = {
    canvas: $('editalCanvas'),
    editalEditBadge: $('editalEditBadge'),
    metaTitle: $('metaTitle'),
    metaClient: $('metaClient'),
    metaRunDates: $('metaRunDates'),
    metaStatus: $('metaStatus'),
    selectCols: $('selectCols'),
    warn1Col: $('warn1Col'),
    btnHeightAuto: $('btnHeightAuto'),
    btnHeightManual: $('btnHeightManual'),
    autoHeightInfo: $('autoHeightInfo'),
    manualHeightBox: $('manualHeightBox'),
    inputHeightCm: $('inputHeightCm'),
    inputFontSize: $('inputFontSize'),
    selectFontFamily: $('selectFontFamily'),
    inputLineHeight: $('inputLineHeight'),
    inputBorderPt: $('inputBorderPt'),
    inputPaddingMm: $('inputPaddingMm'),
    inputBgColor: $('inputBgColor'),
    chkDefaultCrest: $('chkDefaultCrest'),
    inputLogoFile: $('inputLogoFile'),
    btnRemoveLogo: $('btnRemoveLogo'),
    inputLogoHeightMm: $('inputLogoHeightMm'),
    logoHeightVal: $('logoHeightVal'),
    inputHeader: $('inputHeader'),
    inputTitle: $('inputTitle'),
    inputBody: $('inputBody'),
    inputDate: $('inputDate'),
    inputSignName: $('inputSignName'),
    inputSignRole: $('inputSignRole'),
    techCm: $('techCm'),
    techPx: $('techPx'),
    techDpi: $('techDpi'),
    rulerWidth: $('rulerWidth'),
    rulerHeight: $('rulerHeight'),
    overflowAlert: $('overflowAlert'),
    overflowAlertText: $('overflowAlertText'),
    btnNewEdital: $('btnNewEdital'),
    btnSaveEdital: $('btnSaveEdital'),
    btnSaveAndCompose: $('btnSaveAndCompose'),
    btnDownload: $('btnDownload'),
    btnZoomIn: $('btnZoomIn'),
    btnZoomOut: $('btnZoomOut'),
    btnZoomFit: $('btnZoomFit'),
    zoomLabel: $('zoomLabel'),
    previewScroll: $('previewScroll'),
  };

  const ctx = el.canvas.getContext('2d');
  const defaults = {
    header: el.inputHeader.value,
    title: el.inputTitle.value,
    body: el.inputBody.value,
    date: el.inputDate.value,
    signName: el.inputSignName.value,
    signRole: el.inputSignRole.value,
  };

  const gen = {
    id: null,
    cols: 2,
    heightMode: 'auto',
    manualHeightCm: 5.0,
    computedHeightCm: 9.5,
    dpi: 300,
    fontSizePt: 8.5,
    fontFamily: 'Arial, sans-serif',
    lineHeight: 1.2,
    borderPt: 3,
    paddingMm: 3,
    bgColor: '#FFFF99',
    useDefaultCrest: true,
    customLogoImg: null,
    customLogoDataUrl: null,
    defaultCrestImg: null,
    logoHeightMm: 15,
    zoomMode: 'fit',
    lastWidthPx: 0,
    lastHeightPx: 0,
  };

  function loadDefaultCrest() {
    const img = new Image();
    const blob = new Blob([DEFAULT_CREST_SVG], { type: 'image/svg+xml;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    img.onload = () => {
      gen.defaultCrestImg = img;
      URL.revokeObjectURL(url);
      renderEdital();
    };
    img.src = url;
  }

  function parseParagraphTokens(paragraph) {
    const parts = paragraph.split(/(\*\*.*?\*\*)/g);
    const tokens = [];
    for (const part of parts) {
      if (!part) continue;
      const isBold = part.startsWith('**') && part.endsWith('**') && part.length > 4;
      const cleanText = isBold ? part.slice(2, -2) : part;
      const words = cleanText.trim().split(/\s+/).filter(Boolean);
      for (const w of words) tokens.push({ text: w, bold: isBold });
    }
    return tokens;
  }

  function splitLongToken(token, maxWidth, fontPx, fontFamily) {
    ctx.font = `${token.bold ? 'bold ' : ''}${fontPx}px ${fontFamily}`;
    if (ctx.measureText(token.text).width <= maxWidth) return [token];
    const pieces = [];
    let current = '';
    for (const ch of token.text) {
      if (ctx.measureText(current + ch).width > maxWidth && current.length > 0) {
        pieces.push({ text: current, bold: token.bold });
        current = ch;
      } else {
        current += ch;
      }
    }
    if (current) pieces.push({ text: current, bold: token.bold });
    return pieces;
  }

  function wrapRichTokens(rawTokens, maxWidth, fontPx, fontFamily) {
    const tokens = [];
    for (const t of rawTokens) tokens.push(...splitLongToken(t, maxWidth, fontPx, fontFamily));
    const lines = [];
    let currentLine = [];
    let currentWidth = 0;

    ctx.font = `${fontPx}px ${fontFamily}`;
    const spaceWidth = ctx.measureText(' ').width;

    for (const token of tokens) {
      ctx.font = `${token.bold ? 'bold ' : ''}${fontPx}px ${fontFamily}`;
      const wordWidth = ctx.measureText(token.text).width;
      if (currentLine.length === 0) {
        currentLine.push({ ...token, width: wordWidth });
        currentWidth = wordWidth;
      } else if (currentWidth + spaceWidth + wordWidth <= maxWidth) {
        currentLine.push({ ...token, width: wordWidth });
        currentWidth += spaceWidth + wordWidth;
      } else {
        lines.push({ tokens: currentLine, isLastLine: false });
        currentLine = [{ ...token, width: wordWidth }];
        currentWidth = wordWidth;
      }
    }
    if (currentLine.length > 0) lines.push({ tokens: currentLine, isLastLine: true });
    return lines;
  }

  function wrapSimpleText(text, maxWidth, fontPx, fontFamily, isBold) {
    ctx.font = `${isBold ? 'bold ' : ''}${fontPx}px ${fontFamily}`;
    const words = text.trim().split(/\s+/).filter(Boolean);
    const lines = [];
    let current = '';
    for (const word of words) {
      const test = current ? `${current} ${word}` : word;
      if (ctx.measureText(test).width <= maxWidth || !current) current = test;
      else { lines.push(current); current = word; }
    }
    if (current) lines.push(current);
    return lines;
  }

  function drawRichLine(line, x, y, maxWidth, fontPx, fontFamily) {
    const tokens = line.tokens;
    if (!tokens.length) return;
    ctx.font = `${fontPx}px ${fontFamily}`;
    const normalSpace = ctx.measureText(' ').width;
    let gap = normalSpace;
    if (!line.isLastLine && tokens.length > 1) {
      const totalW = tokens.reduce((sum, t) => sum + t.width, 0);
      gap = (maxWidth - totalW) / (tokens.length - 1);
    }
    let cursorX = x;
    for (const t of tokens) {
      ctx.font = `${t.bold ? 'bold ' : ''}${fontPx}px ${fontFamily}`;
      ctx.textAlign = 'left';
      ctx.fillText(t.text, cursorX, y);
      cursorX += t.width + gap;
    }
  }

  function renderEdital() {
    const dpi = gen.dpi;
    const widthCm = COLUMN_WIDTHS_CM[gen.cols] || 12.52;
    const widthPx = cmToPx(widthCm, dpi);
    const borderPx = ptToPx(gen.borderPt, dpi);
    const paddingPx = mmToPx(gen.paddingMm, dpi);
    const contentX = borderPx + paddingPx;
    const contentWidth = Math.max(50, widthPx - 2 * (borderPx + paddingPx));

    const bodyFontPx = ptToPx(Math.max(MIN_FONT_PT, gen.fontSizePt), dpi);
    const headerFontPx = bodyFontPx * 1.12;
    const titleFontPx = bodyFontPx * 1.12;
    const signNameFontPx = bodyFontPx * 1.05;
    const lineH = bodyFontPx * gen.lineHeight;
    const headerLineH = headerFontPx * (gen.lineHeight * 0.98);

    const activeLogo = gen.customLogoImg || (gen.useDefaultCrest ? gen.defaultCrestImg : null);
    const logoH = activeLogo ? mmToPx(gen.logoHeightMm, dpi) : 0;

    const headerWrapped = [];
    for (const raw of el.inputHeader.value.split('\n').map((l) => l.trim()).filter(Boolean)) {
      headerWrapped.push(...wrapSimpleText(raw, contentWidth, headerFontPx, gen.fontFamily, true));
    }

    const titleText = el.inputTitle.value.trim();
    const titleWrapped = titleText ? wrapSimpleText(titleText, contentWidth, titleFontPx, gen.fontFamily, true) : [];

    const bodyLines = [];
    for (const para of el.inputBody.value.split('\n')) {
      const trimmed = para.trim();
      if (!trimmed) { bodyLines.push({ empty: true }); continue; }
      bodyLines.push(...wrapRichTokens(parseParagraphTokens(trimmed), contentWidth, bodyFontPx, gen.fontFamily));
    }

    const dateText = el.inputDate.value.trim();
    const signName = el.inputSignName.value.trim();
    const signRole = el.inputSignRole.value.trim();

    let yCursor = borderPx + paddingPx;
    if (activeLogo) yCursor += logoH + bodyFontPx * 0.45;
    if (headerWrapped.length) yCursor += headerWrapped.length * headerLineH + bodyFontPx * 0.25;
    if (titleWrapped.length) yCursor += titleWrapped.length * headerLineH + bodyFontPx * 0.45;
    for (const line of bodyLines) yCursor += line.empty ? lineH * 0.5 : lineH;
    if (dateText) yCursor += bodyFontPx * 0.2 + lineH;
    if (signName) yCursor += bodyFontPx * 0.15 + lineH;
    if (signRole) yCursor += lineH;

    const requiredHeightCm = pxToCm(Math.ceil(yCursor + paddingPx + borderPx), dpi);
    let finalHeightCm = requiredHeightCm;
    let overflowMsg = '';

    if (gen.heightMode === 'auto') {
      finalHeightCm = Math.max(MIN_HEIGHT_CM, requiredHeightCm);
      if (finalHeightCm > MAX_HEIGHT_CM) {
        overflowMsg = `Altura automática (${formatCm(finalHeightCm)} cm) ultrapassa o limite de 36 cm!`;
        finalHeightCm = MAX_HEIGHT_CM;
      }
    } else {
      finalHeightCm = Math.min(MAX_HEIGHT_CM, Math.max(MIN_HEIGHT_CM, gen.manualHeightCm));
      if (requiredHeightCm > finalHeightCm + 0.05) {
        overflowMsg = `Texto cortado! Conteúdo precisa de ${formatCm(requiredHeightCm)} cm (manual: ${formatCm(finalHeightCm)} cm).`;
      }
    }

    gen.computedHeightCm = Number(finalHeightCm.toFixed(2));
    const finalHeightPx = cmToPx(finalHeightCm, dpi);
    gen.lastWidthPx = widthPx;
    gen.lastHeightPx = finalHeightPx;

    if (overflowMsg) {
      el.overflowAlertText.textContent = overflowMsg;
      el.overflowAlert.classList.remove('hidden');
      el.overflowAlert.classList.add('inline-flex');
    } else {
      el.overflowAlert.classList.add('hidden');
      el.overflowAlert.classList.remove('inline-flex');
    }

    el.canvas.width = widthPx;
    el.canvas.height = finalHeightPx;
    ctx.fillStyle = gen.bgColor;
    ctx.fillRect(0, 0, widthPx, finalHeightPx);
    ctx.fillStyle = '#000000';
    ctx.textBaseline = 'top';

    let drawY = borderPx + paddingPx;
    const centerX = widthPx / 2;

    if (activeLogo && activeLogo.naturalWidth > 0) {
      const logoW = logoH * (activeLogo.naturalWidth / activeLogo.naturalHeight);
      ctx.drawImage(activeLogo, centerX - logoW / 2, drawY, logoW, logoH);
      drawY += logoH + bodyFontPx * 0.45;
    }
    if (headerWrapped.length) {
      ctx.font = `bold ${headerFontPx}px ${gen.fontFamily}`;
      ctx.textAlign = 'center';
      for (const line of headerWrapped) { ctx.fillText(line, centerX, drawY); drawY += headerLineH; }
      drawY += bodyFontPx * 0.25;
    }
    if (titleWrapped.length) {
      ctx.font = `bold ${titleFontPx}px ${gen.fontFamily}`;
      ctx.textAlign = 'center';
      for (const line of titleWrapped) { ctx.fillText(line, centerX, drawY); drawY += headerLineH; }
      drawY += bodyFontPx * 0.45;
    }
    for (const line of bodyLines) {
      if (line.empty) { drawY += lineH * 0.5; continue; }
      drawRichLine(line, contentX, drawY, contentWidth, bodyFontPx, gen.fontFamily);
      drawY += lineH;
    }
    if (dateText) {
      drawY += bodyFontPx * 0.2;
      ctx.font = `${bodyFontPx}px ${gen.fontFamily}`;
      ctx.textAlign = 'right';
      ctx.fillText(dateText, contentX + contentWidth, drawY);
      drawY += lineH;
    }
    if (signName) {
      drawY += bodyFontPx * 0.15;
      ctx.font = `bold ${signNameFontPx}px ${gen.fontFamily}`;
      ctx.textAlign = 'center';
      ctx.fillText(signName, centerX, drawY);
      drawY += lineH;
    }
    if (signRole) {
      ctx.font = `${bodyFontPx}px ${gen.fontFamily}`;
      ctx.textAlign = 'center';
      ctx.fillText(signRole, centerX, drawY);
    }
    if (borderPx > 0) {
      ctx.strokeStyle = '#000000';
      ctx.lineWidth = borderPx;
      const half = borderPx / 2;
      ctx.strokeRect(half, half, widthPx - borderPx, finalHeightPx - borderPx);
    }

    el.techCm.textContent = `${formatCm(widthCm)} × ${formatCm(finalHeightCm)} cm`;
    el.techPx.textContent = `${widthPx} × ${finalHeightPx} px`;
    el.techDpi.textContent = `${dpi} DPI`;
    el.rulerWidth.textContent = `${formatCm(widthCm)} cm (${widthPx} px)`;
    el.rulerHeight.textContent = `${formatCm(finalHeightCm)} cm (${finalHeightPx} px)`;
    applyCanvasZoom();
  }

  function applyCanvasZoom() {
    const w = gen.lastWidthPx || 1000;
    const h = gen.lastHeightPx || 800;
    const scale = gen.zoomMode === 'fit'
      ? Math.min(Math.max(240, el.previewScroll.clientWidth - 110) / w, Math.max(220, el.previewScroll.clientHeight - 110) / h, 1)
      : gen.zoomMode;
    el.canvas.style.width = `${Math.round(w * scale)}px`;
    el.canvas.style.height = `${Math.round(h * scale)}px`;
    el.zoomLabel.textContent = `${Math.round(scale * 100)}%`;
  }

  function setHeightMode(mode, skipAutoCopy = false) {
    gen.heightMode = mode;
    const isAuto = mode === 'auto';
    el.btnHeightAuto.className = isAuto
      ? 'px-2.5 py-1 rounded-md bg-white text-slate-900 shadow-sm transition cursor-pointer'
      : 'px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition cursor-pointer';
    el.btnHeightManual.className = !isAuto
      ? 'px-2.5 py-1 rounded-md bg-white text-slate-900 shadow-sm transition cursor-pointer'
      : 'px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition cursor-pointer';
    el.autoHeightInfo.classList.toggle('hidden', !isAuto);
    el.manualHeightBox.classList.toggle('hidden', isAuto);
    if (!isAuto && !skipAutoCopy) {
      gen.manualHeightCm = Math.min(MAX_HEIGHT_CM, Math.max(MIN_HEIGHT_CM, parseFloat(gen.computedHeightCm.toFixed(1))));
      el.inputHeightCm.value = gen.manualHeightCm.toFixed(1);
    }
    renderEdital();
  }

  function updateEditBadge() {
    if (gen.id) {
      el.editalEditBadge.textContent = `Editando #${gen.id}`;
      el.editalEditBadge.className = 'text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300 px-2 py-0.5 rounded-full';
    } else {
      el.editalEditBadge.textContent = 'Novo Edital';
      el.editalEditBadge.className = 'text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 px-2 py-0.5 rounded-full';
    }
  }

  function resetGenerator() {
    gen.id = null;
    gen.cols = 2;
    gen.heightMode = 'auto';
    gen.manualHeightCm = 5.0;
    gen.dpi = 300;
    gen.fontSizePt = 8.5;
    gen.fontFamily = 'Arial, sans-serif';
    gen.lineHeight = 1.2;
    gen.borderPt = 3;
    gen.paddingMm = 3;
    gen.bgColor = '#FFFF99';
    gen.useDefaultCrest = true;
    gen.customLogoImg = null;
    gen.customLogoDataUrl = null;
    gen.logoHeightMm = 15;

    el.metaTitle.value = '';
    el.metaClient.value = '';
    el.metaRunDates.value = '';
    el.metaStatus.value = 'rascunho';
    el.selectCols.value = '2';
    el.warn1Col.classList.add('hidden');
    el.inputHeightCm.value = '5.0';
    document.querySelectorAll('input[name="dpi"]').forEach((r) => { r.checked = Number(r.value) === 300; });
    el.inputFontSize.value = '8.5';
    el.selectFontFamily.value = 'Arial, sans-serif';
    el.inputLineHeight.value = '1.2';
    el.inputBorderPt.value = '3';
    el.inputPaddingMm.value = '3';
    el.inputBgColor.value = '#FFFF99';
    el.chkDefaultCrest.checked = true;
    el.inputLogoFile.value = '';
    el.inputLogoHeightMm.value = '15';
    el.logoHeightVal.textContent = '15 mm';
    el.inputHeader.value = defaults.header;
    el.inputTitle.value = defaults.title;
    el.inputBody.value = defaults.body;
    el.inputDate.value = defaults.date;
    el.inputSignName.value = defaults.signName;
    el.inputSignRole.value = defaults.signRole;

    updateEditBadge();
    setHeightMode('auto', true);
  }

  function loadEditalIntoGenerator(edital) {
    if (!edital) return;
    if (edital.source_type === 'upload') {
      openUploadEdit(edital);
      return;
    }

    const c = edital.config || {};
    gen.id = edital.id;
    gen.cols = Number(edital.cols) || 2;
    gen.dpi = Number(edital.dpi) || 300;
    gen.heightMode = c.heightMode === 'manual' ? 'manual' : 'auto';
    gen.manualHeightCm = Number(c.manualHeightCm || edital.height_cm || 5);
    gen.fontSizePt = Number(c.fontSizePt || 8.5);
    gen.fontFamily = c.fontFamily || 'Arial, sans-serif';
    gen.lineHeight = Number(c.lineHeight || 1.2);
    gen.borderPt = c.borderPt !== undefined ? Number(c.borderPt) : 3;
    gen.paddingMm = c.paddingMm !== undefined ? Number(c.paddingMm) : 3;
    gen.bgColor = c.bgColor || '#FFFF99';
    gen.useDefaultCrest = c.useDefaultCrest !== undefined ? Boolean(c.useDefaultCrest) : true;
    gen.logoHeightMm = Number(c.logoHeightMm || 15);
    gen.customLogoImg = null;
    gen.customLogoDataUrl = c.customLogoDataUrl || null;

    el.metaTitle.value = edital.title || '';
    el.metaClient.value = edital.client_name || '';
    el.metaRunDates.value = edital.run_dates || '';
    el.metaStatus.value = edital.status || 'rascunho';
    el.selectCols.value = String(gen.cols);
    el.warn1Col.classList.toggle('hidden', gen.cols !== 1);
    el.inputHeightCm.value = gen.manualHeightCm.toFixed(1);
    document.querySelectorAll('input[name="dpi"]').forEach((r) => { r.checked = Number(r.value) === gen.dpi; });
    el.inputFontSize.value = String(gen.fontSizePt);
    el.selectFontFamily.value = gen.fontFamily;
    el.inputLineHeight.value = String(gen.lineHeight);
    el.inputBorderPt.value = String(gen.borderPt);
    el.inputPaddingMm.value = String(gen.paddingMm);
    el.inputBgColor.value = gen.bgColor;
    el.chkDefaultCrest.checked = gen.useDefaultCrest;
    el.inputLogoFile.value = '';
    el.inputLogoHeightMm.value = String(gen.logoHeightMm);
    el.logoHeightVal.textContent = `${gen.logoHeightMm} mm`;

    el.inputHeader.value = c.header ?? '';
    el.inputTitle.value = c.title ?? '';
    el.inputBody.value = c.body ?? '';
    el.inputDate.value = c.date ?? '';
    el.inputSignName.value = c.signName ?? '';
    el.inputSignRole.value = c.signRole ?? '';

    updateEditBadge();
    setHeightMode(gen.heightMode, true);

    if (gen.customLogoDataUrl) {
      const img = new Image();
      img.onload = () => { gen.customLogoImg = img; renderEdital(); };
      img.src = gen.customLogoDataUrl;
    }

    app.switchTab('gerador');
    showToast(`Edital #${edital.id} carregado para edição.`);
  }

  async function saveCurrentEdital(openComposerAfter = false) {
    renderEdital();
    const titleVal = (el.metaTitle.value || '').trim() || (el.inputTitle.value || '').trim() || `Edital ${gen.cols}x${gen.computedHeightCm}cm`;
    el.metaTitle.value = titleVal;

    const btn = openComposerAfter ? el.btnSaveAndCompose : el.btnSaveEdital;
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    try {
      const payload = {
        id: gen.id || null,
        title: titleVal,
        client_name: (el.metaClient.value || '').trim() || null,
        run_dates: (el.metaRunDates.value || '').trim() || null,
        status: el.metaStatus.value || 'rascunho',
        source_type: 'generator',
        cols: gen.cols,
        height_cm: gen.computedHeightCm,
        dpi: gen.dpi,
        config: {
          heightMode: gen.heightMode,
          manualHeightCm: gen.manualHeightCm,
          fontSizePt: gen.fontSizePt,
          fontFamily: gen.fontFamily,
          lineHeight: gen.lineHeight,
          borderPt: gen.borderPt,
          paddingMm: gen.paddingMm,
          bgColor: gen.bgColor,
          useDefaultCrest: gen.useDefaultCrest,
          logoHeightMm: gen.logoHeightMm,
          customLogoDataUrl: gen.customLogoDataUrl,
          header: el.inputHeader.value,
          title: el.inputTitle.value,
          body: el.inputBody.value,
          date: el.inputDate.value,
          signName: el.inputSignName.value,
          signRole: el.inputSignRole.value,
        },
        artwork_data_url: el.canvas.toDataURL('image/png'),
      };

      const res = await fetch(CFG.saveEditalUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });

      if (!res.ok) {
        let msg = 'Erro ao salvar o edital.';
        try { const j = await res.json(); if (j.message) msg = j.message; } catch (_) {}
        showToast(msg, true);
        return null;
      }

      const json = await res.json();
      const saved = json.edital;
      gen.id = saved.id;
      updateEditBadge();

      const idx = app.editais.findIndex((x) => Number(x.id) === Number(saved.id));
      if (idx >= 0) app.editais[idx] = saved;
      else app.editais.unshift(saved);
      app.notify();

      showToast(`Edital #${saved.id} salvo na lista OPEC!`);
      if (openComposerAfter && typeof app.composerHooks.openWithEdital === 'function') {
        app.composerHooks.openWithEdital(saved.id);
      }
      return saved;
    } catch (err) {
      console.error(err);
      showToast('Falha de comunicação ao salvar o edital.', true);
      return null;
    } finally {
      btn.disabled = false;
      btn.textContent = origText;
    }
  }

  function downloadGeneratorPng() {
    el.canvas.toBlob(async (blob) => {
      if (!blob) { showToast('Erro ao gerar PNG.', true); return; }
      const finalBytes = injectPngDpi(new Uint8Array(await blob.arrayBuffer()), gen.dpi);
      const url = URL.createObjectURL(new Blob([finalBytes], { type: 'image/png' }));
      const base = slugify(el.metaTitle.value || `edital_${gen.cols}x${gen.computedHeightCm}`);
      const filename = `${base}_${gen.cols}col_${gen.dpi}dpi.png`;
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(() => URL.revokeObjectURL(url), 1000);
      showToast(`Exportado: ${filename} (${gen.dpi} DPI reais)`);
    }, 'image/png');
  }

  // =========================================================================
  // ABA 2: EDITAIS SALVOS + UPLOAD DE ARTE PRONTA
  // =========================================================================
  let editingUploadId = null;

  function openUploadEdit(edital) {
    editingUploadId = edital ? edital.id : null;
    $('uploadReadyCard').classList.remove('hidden');
    $('upTitle').value = edital?.title || '';
    $('upClient').value = edital?.client_name || '';
    $('upRunDates').value = edital?.run_dates || '';
    $('upCols').value = String(edital?.cols || 2);
    $('upHeightCm').value = String(edital?.height_cm || 5.0);
    $('upFile').value = '';
    $('upAutoHeight').checked = !edital;
    $('btnUploadReadySubmit').textContent = edital ? `Atualizar Arte #${edital.id}` : 'Salvar Arte na Lista';
    app.switchTab('lista');
    $('upTitle').focus();
  }

  async function submitUploadReady() {
    const title = ($('upTitle').value || '').trim();
    const file = $('upFile').files?.[0] || null;
    if (!title) { showToast('Informe o título da arte.', true); $('upTitle').focus(); return; }
    if (!editingUploadId && !file) { showToast('Selecione o arquivo da arte (PNG/JPG/WebP).', true); return; }

    const btn = $('btnUploadReadySubmit');
    btn.disabled = true;
    btn.textContent = 'Enviando...';

    try {
      const fd = new FormData();
      if (editingUploadId) fd.append('id', String(editingUploadId));
      fd.append('title', title);
      fd.append('client_name', ($('upClient').value || '').trim());
      fd.append('run_dates', ($('upRunDates').value || '').trim());
      fd.append('status', 'pronto');
      fd.append('source_type', 'upload');
      fd.append('cols', $('upCols').value);
      fd.append('height_cm', $('upHeightCm').value || '5');
      fd.append('dpi', '300');
      fd.append('auto_height_from_image', $('upAutoHeight').checked ? '1' : '0');
      if (file) fd.append('artwork_file', file);

      const res = await fetch(CFG.saveEditalUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: fd,
      });

      if (!res.ok) {
        let msg = 'Erro ao enviar arte pronta.';
        try { const j = await res.json(); if (j.message) msg = j.message; } catch (_) {}
        showToast(msg, true);
        return;
      }

      const { edital } = await res.json();
      const idx = app.editais.findIndex((x) => Number(x.id) === Number(edital.id));
      if (idx >= 0) app.editais[idx] = edital;
      else app.editais.unshift(edital);
      editingUploadId = null;
      $('uploadReadyCard').classList.add('hidden');
      app.notify();
      showToast(`Arte "${edital.title}" salva na lista!`);
    } catch (err) {
      console.error(err);
      showToast('Erro ao enviar arquivo.', true);
    } finally {
      btn.disabled = false;
      btn.textContent = 'Salvar Arte na Lista';
    }
  }

  function renderEditaisList() {
    const box = $('editaisListContainer');
    if (!box) return;

    const q = ($('listSearch')?.value || '').toLowerCase().trim();
    const stFilter = $('listStatusFilter')?.value || '';
    const colFilter = $('listColsFilter')?.value || '';

    const filtered = app.editais.filter((ed) => {
      if (stFilter && ed.status !== stFilter) return false;
      if (colFilter && String(ed.cols) !== colFilter) return false;
      if (q) {
        const hay = `${ed.id} ${ed.title} ${ed.client_name || ''} ${ed.run_dates || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    if (!filtered.length) {
      box.innerHTML = `<div class="col-span-full bg-white border border-dashed border-slate-300 rounded-xl p-10 text-center text-sm text-slate-500">
        Nenhum edital encontrado. Crie um no <strong>Gerador de Editais</strong> ou clique em <strong>+ Subir Arte Pronta do Cliente</strong>.
      </div>`;
      return;
    }

    const stMeta = {
      rascunho: { label: 'Rascunho', cls: 'bg-slate-100 text-slate-700 border-slate-200' },
      pronto: { label: 'Pronto p/ Jornal', cls: 'bg-amber-100 text-amber-800 border-amber-300' },
      publicado: { label: 'Publicado', cls: 'bg-emerald-100 text-emerald-800 border-emerald-300' },
    };

    box.innerHTML = filtered.map((ed) => {
      const st = stMeta[ed.status] || stMeta.rascunho;
      const isUp = ed.source_type === 'upload';
      const thumb = ed.artwork_url
        ? `<img src="${esc(ed.artwork_url)}?v=${encodeURIComponent(ed.updated_at || '')}" alt="${esc(ed.title)}" class="max-h-40 max-w-full object-contain shadow-sm border border-slate-200 bg-white" />`
        : `<div class="text-xs text-slate-400">Sem prévia</div>`;

      return `
        <article class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm flex flex-col">
          <div class="h-44 preview-grid p-3 flex items-center justify-center border-b border-slate-200 relative">
            ${thumb}
            <span class="absolute top-2 left-2 text-[10px] font-bold px-2 py-0.5 rounded-full border ${isUp ? 'bg-indigo-100 text-indigo-800 border-indigo-200' : 'bg-slate-900 text-amber-300 border-slate-800'}">
              ${isUp ? 'Arte Pronta' : 'Gerador'}
            </span>
            <span class="absolute top-2 right-2 text-[10px] font-bold px-2 py-0.5 rounded-full border ${st.cls}">
              ${st.label}
            </span>
          </div>
          <div class="p-3.5 flex-1 flex flex-col justify-between gap-3">
            <div class="space-y-1">
              <div class="text-sm font-bold text-slate-900 leading-snug">#${ed.id} — ${esc(ed.title)}</div>
              <div class="text-xs text-slate-600 flex flex-wrap gap-x-3 gap-y-0.5">
                <span><strong>Formato:</strong> ${ed.cols} col (${formatCm(ed.width_cm)} × ${formatCm(ed.height_cm)} cm)</span>
                ${ed.client_name ? `<span><strong>Cliente:</strong> ${esc(ed.client_name)}</span>` : ''}
                ${ed.run_dates ? `<span><strong>Datas:</strong> ${esc(ed.run_dates)}</span>` : ''}
              </div>
            </div>
            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
              <button type="button" data-ed-compose="${ed.id}" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] px-2.5 py-1.5 rounded-lg cursor-pointer">
                Montar c/ Calhau
              </button>
              <button type="button" data-ed-edit="${ed.id}" class="bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] px-2.5 py-1.5 rounded-lg cursor-pointer">
                Editar
              </button>
              <button type="button" data-ed-dup="${ed.id}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] px-2 py-1.5 rounded-lg cursor-pointer" title="Duplicar">
                Dup.
              </button>
              ${ed.artwork_url ? `<a href="${esc(ed.artwork_url)}" download="${esc(slugify(ed.title))}.png" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] px-2 py-1.5 rounded-lg">PNG</a>` : ''}
              <button type="button" data-ed-del="${ed.id}" class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] px-2 py-1.5 rounded-lg cursor-pointer" title="Excluir">
                ✕
              </button>
            </div>
          </div>
        </article>`;
    }).join('');
  }

  async function duplicateEdital(id) {
    const res = await fetch(`${CFG.editalBaseUrl}/${id}/duplicar`, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    });
    if (!res.ok) { showToast('Erro ao duplicar edital.', true); return; }
    const { edital } = await res.json();
    app.editais.unshift(edital);
    app.notify();
    showToast(`Cópia #${edital.id} criada.`);
  }

  async function deleteEdital(id) {
    if (!confirm('Excluir este edital permanentemente?')) return;
    const res = await fetch(`${CFG.editalBaseUrl}/${id}`, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    });
    if (!res.ok) { showToast('Erro ao excluir edital.', true); return; }
    app.editais = app.editais.filter((x) => Number(x.id) !== Number(id));
    if (Number(gen.id) === Number(id)) { gen.id = null; updateEditBadge(); }
    app.notify();
    showToast('Edital excluído.');
  }

  // =========================================================================
  // EVENTOS DO GERADOR E DA LISTA
  // =========================================================================
  el.selectCols.addEventListener('change', (e) => {
    gen.cols = parseInt(e.target.value, 10) || 2;
    el.warn1Col.classList.toggle('hidden', gen.cols !== 1);
    renderEdital();
  });
  el.btnHeightAuto.addEventListener('click', () => setHeightMode('auto'));
  el.btnHeightManual.addEventListener('click', () => setHeightMode('manual'));
  el.inputHeightCm.addEventListener('input', (e) => {
    const val = parseFloat(e.target.value);
    if (!isNaN(val)) {
      gen.manualHeightCm = Math.min(MAX_HEIGHT_CM, Math.max(MIN_HEIGHT_CM, val));
      renderEdital();
    }
  });
  document.querySelectorAll('.preset-h').forEach((btn) => {
    btn.addEventListener('click', () => {
      const h = parseFloat(btn.dataset.presetH);
      gen.manualHeightCm = h;
      el.inputHeightCm.value = h.toFixed(1);
      renderEdital();
    });
  });
  document.querySelectorAll('input[name="dpi"]').forEach((r) => {
    r.addEventListener('change', (e) => { gen.dpi = parseInt(e.target.value, 10) || 300; renderEdital(); });
  });
  el.inputFontSize.addEventListener('input', (e) => {
    const val = parseFloat(e.target.value);
    if (!isNaN(val) && val >= MIN_FONT_PT && val <= 24) { gen.fontSizePt = val; renderEdital(); }
  });
  el.inputFontSize.addEventListener('blur', (e) => {
    let val = parseFloat(e.target.value);
    if (isNaN(val) || val < MIN_FONT_PT) val = MIN_FONT_PT;
    if (val > 24) val = 24;
    e.target.value = String(val);
    gen.fontSizePt = val;
    renderEdital();
  });
  el.selectFontFamily.addEventListener('change', (e) => { gen.fontFamily = e.target.value; renderEdital(); });
  el.inputLineHeight.addEventListener('input', (e) => {
    const val = parseFloat(e.target.value);
    if (!isNaN(val) && val >= 1.0 && val <= 2.5) { gen.lineHeight = val; renderEdital(); }
  });
  el.inputBorderPt.addEventListener('input', (e) => {
    const val = parseFloat(e.target.value);
    if (!isNaN(val) && val >= 0) { gen.borderPt = val; renderEdital(); }
  });
  el.inputPaddingMm.addEventListener('input', (e) => {
    const val = parseFloat(e.target.value);
    if (!isNaN(val) && val >= 0) { gen.paddingMm = val; renderEdital(); }
  });
  el.inputBgColor.addEventListener('input', (e) => { gen.bgColor = e.target.value; renderEdital(); });
  document.querySelectorAll('.preset-bg').forEach((btn) => {
    btn.addEventListener('click', () => { gen.bgColor = btn.dataset.bg; el.inputBgColor.value = gen.bgColor; renderEdital(); });
  });
  el.chkDefaultCrest.addEventListener('change', (e) => {
    gen.useDefaultCrest = e.target.checked;
    if (gen.useDefaultCrest) { gen.customLogoImg = null; gen.customLogoDataUrl = null; el.inputLogoFile.value = ''; }
    renderEdital();
  });
  el.inputLogoFile.addEventListener('change', (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
      const img = new Image();
      img.onload = () => {
        gen.customLogoImg = img;
        gen.customLogoDataUrl = ev.target.result;
        gen.useDefaultCrest = false;
        el.chkDefaultCrest.checked = false;
        renderEdital();
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  });
  el.btnRemoveLogo.addEventListener('click', () => {
    gen.customLogoImg = null;
    gen.customLogoDataUrl = null;
    gen.useDefaultCrest = false;
    el.chkDefaultCrest.checked = false;
    el.inputLogoFile.value = '';
    renderEdital();
  });
  el.inputLogoHeightMm.addEventListener('input', (e) => {
    gen.logoHeightMm = parseInt(e.target.value, 10) || 15;
    el.logoHeightVal.textContent = `${gen.logoHeightMm} mm`;
    renderEdital();
  });
  [el.inputHeader, el.inputTitle, el.inputBody, el.inputDate, el.inputSignName, el.inputSignRole].forEach((inp) => {
    inp.addEventListener('input', renderEdital);
  });

  el.btnNewEdital.addEventListener('click', () => { resetGenerator(); showToast('Novo edital iniciado.'); });
  el.btnSaveEdital.addEventListener('click', () => saveCurrentEdital(false));
  el.btnSaveAndCompose.addEventListener('click', () => saveCurrentEdital(true));
  el.btnDownload.addEventListener('click', downloadGeneratorPng);

  el.btnZoomFit.addEventListener('click', () => { gen.zoomMode = 'fit'; applyCanvasZoom(); });
  el.btnZoomIn.addEventListener('click', () => {
    const cur = gen.zoomMode === 'fit' ? (parseFloat(el.canvas.style.width) / (gen.lastWidthPx || 1)) : gen.zoomMode;
    gen.zoomMode = Math.min(2.0, +(cur + 0.15).toFixed(2));
    applyCanvasZoom();
  });
  el.btnZoomOut.addEventListener('click', () => {
    const cur = gen.zoomMode === 'fit' ? (parseFloat(el.canvas.style.width) / (gen.lastWidthPx || 1)) : gen.zoomMode;
    gen.zoomMode = Math.max(0.15, +(cur - 0.15).toFixed(2));
    applyCanvasZoom();
  });
  window.addEventListener('resize', () => { if (gen.zoomMode === 'fit') applyCanvasZoom(); });

  // Eventos da Aba Lista
  ['listSearch', 'listStatusFilter', 'listColsFilter'].forEach((id) => {
    const node = $(id);
    if (node) node.addEventListener(id === 'listSearch' ? 'input' : 'change', renderEditaisList);
  });
  $('btnToggleUploadReady')?.addEventListener('click', () => {
    const card = $('uploadReadyCard');
    if (card.classList.contains('hidden')) openUploadEdit(null);
    else card.classList.add('hidden');
  });
  $('btnCloseUploadReady')?.addEventListener('click', () => { editingUploadId = null; $('uploadReadyCard').classList.add('hidden'); });
  $('btnUploadReadySubmit')?.addEventListener('click', submitUploadReady);
  $('btnListNewGenerator')?.addEventListener('click', () => { resetGenerator(); app.switchTab('gerador'); });

  $('editaisListContainer')?.addEventListener('click', (e) => {
    const compBtn = e.target.closest('[data-ed-compose]');
    if (compBtn && typeof app.composerHooks.openWithEdital === 'function') {
      app.composerHooks.openWithEdital(Number(compBtn.dataset.edCompose));
      return;
    }
    const editBtn = e.target.closest('[data-ed-edit]');
    if (editBtn) {
      const ed = app.editais.find((x) => Number(x.id) === Number(editBtn.dataset.edEdit));
      if (ed) loadEditalIntoGenerator(ed);
      return;
    }
    const dupBtn = e.target.closest('[data-ed-dup]');
    if (dupBtn) { duplicateEdital(Number(dupBtn.dataset.edDup)); return; }
    const delBtn = e.target.closest('[data-ed-del]');
    if (delBtn) { deleteEdital(Number(delBtn.dataset.edDel)); }
  });

  // =========================================================================
  // BOOTSTRAP INICIAL
  // =========================================================================
  async function init() {
    loadDefaultCrest();
    renderEdital();

    try {
      const res = await fetch(CFG.bootstrapUrl, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      app.editais = Array.isArray(data.editais) ? data.editais : [];
      app.calhaus = Array.isArray(data.calhaus) ? data.calhaus : [];
      app.notify();

      if (CFG.initialEditalId) {
        const found = app.editais.find((x) => Number(x.id) === Number(CFG.initialEditalId));
        if (found) loadEditalIntoGenerator(found);
      }
      app.switchTab(app.activeTab);
    } catch (err) {
      console.error(err);
      showToast('Falha ao carregar dados do módulo OPEC.', true);
    }
  }

  init();
})();
