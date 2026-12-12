(function () {
  const __CFG = window.STUDIO_CONFIG || {};
  const PRODUCTS = Array.isArray(__CFG.products) ? __CFG.products : [];
  const INITIAL_ID = __CFG.initialId ?? null;
  const UPLOAD_URL = __CFG.uploadUrl || '';
  const SAVE_URL = __CFG.saveUrl || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;

  const W = 1280, H = 720;
  const canvas = new fabric.Canvas('studioCanvas', {
    width: W,
    height: H,
    backgroundColor: '#1e1b4b',
    preserveObjectStacking: true,
  });

  let currentProduct = PRODUCTS.find((p) => Number(p.id) === Number(INITIAL_ID)) || PRODUCTS[0] || null;
  let slides = [];
  let activeIdx = 0;

  function setStatus(msg) {
    const el = document.getElementById('statusMsg');
    if (el) el.textContent = msg;
  }

  function storageUrl(path) {
    if (!path) return '';
    const str = String(path);
    if (/^(https?:\/\/|data:image\/)/i.test(str)) return str;
    return '/storage/' + str.replace(/^\/+/, '');
  }

  function scaleCanvasToFit() {
    const area = document.querySelector('.canvas-area');
    if (!area) return;
    const maxW = Math.max(320, area.clientWidth - 36);
    const maxH = Math.max(200, area.clientHeight - 64);
    const zoom = Math.min(maxW / W, maxH / H, 1);
    canvas.setZoom(zoom);
    canvas.setDimensions({ width: Math.round(W * zoom), height: Math.round(H * zoom) });
  }

  function makeDefaultSlide(index, bgPath = null, title = null) {
    return {
      title: title || `Lâmina ${index + 1}`,
      subtitle: '',
      body: '',
      layout: 'canvas_16_9',
      background_image: bgPath,
      canvas_json: null,
    };
  }

  function loadProductSlides(prod) {
    currentProduct = prod;
    if (!prod) { slides = []; activeIdx = 0; return; }
    const existing = Array.isArray(prod.ready_slides) ? prod.ready_slides : [];
    if (existing.length) {
      slides = JSON.parse(JSON.stringify(existing));
    } else {
      slides = [makeDefaultSlide(0, null, `${prod.name} — Capa`)];
    }
    activeIdx = 0;
    renderThumbnails();
    loadSlideIntoCanvas(0);
  }

  function snapshotCurrentSlide() {
    const s = slides[activeIdx];
    if (!s) return;
    const prevZoom = canvas.getZoom();
    canvas.setZoom(1);
    canvas.setDimensions({ width: W, height: H });
    s.canvas_json = canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'studioLink', 'studioMask', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']);
    canvas.setZoom(prevZoom);
    canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });
  }

  let studioFontsPromise = null;
  function ensureStudioFontsLoaded() {
    if (studioFontsPromise) return studioFontsPromise;
    studioFontsPromise = (async () => {
      if (!document.fonts) return;
      const specs = [
        '400 17px Montserrat',
        '500 17px Montserrat',
        '600 17px Montserrat',
        '700 17px Montserrat',
        '800 17px Montserrat',
        '400 17px Inter',
        '600 17px Inter',
        '700 17px Inter',
        '400 17px "Roboto Condensed"',
        '500 17px "Roboto Condensed"',
        '700 17px "Roboto Condensed"',
      ];
      try {
        await Promise.race([
          Promise.all([
            document.fonts.ready,
            ...specs.map((f) => document.fonts.load(f).catch(() => {})),
          ]),
          new Promise((r) => setTimeout(r, 2500)),
        ]);
      } catch (_) {}
      if (fabric.util && typeof fabric.util.clearFabricFontCache === 'function') {
        fabric.util.clearFabricFontCache();
      }
    })();
    return studioFontsPromise;
  }

  function reflowAllTextObjects() {
    if (fabric.util && typeof fabric.util.clearFabricFontCache === 'function') {
      fabric.util.clearFabricFontCache();
    }
    canvas.getObjects().forEach((o) => {
      if (o.type === 'textbox' || o.type === 'i-text' || o.type === 'text') {
        o.set({ objectCaching: false, dirty: true });
        if (typeof o.initDimensions === 'function') o.initDimensions();
        if (typeof o.setCoords === 'function') o.setCoords();
      }
    });
    canvas.renderAll();
  }

  function applyBackgroundImageToCanvas(imgPath) {
    return new Promise((resolve) => {
      if (!imgPath) {
        canvas.setBackgroundImage(null, () => {
          canvas.requestRenderAll();
          resolve();
        });
        return;
      }
      let settled = false;
      const finish = () => {
        if (settled) return;
        settled = true;
        resolve();
      };
      const guardTimer = setTimeout(finish, 4000);
      const url = storageUrl(imgPath);
      fabric.Image.fromURL(url, (img) => {
        clearTimeout(guardTimer);
        if (!img) {
          finish();
          return;
        }
        const imgW = img.width || W;
        const imgH = img.height || H;
        const scale = Math.max(W / imgW, H / imgH);
        const scaledW = imgW * scale;
        const scaledH = imgH * scale;
        img.set({
          scaleX: scale,
          scaleY: scale,
          originX: 'left',
          originY: 'top',
          left: Math.round((W - scaledW) / 2),
          top: Math.round((H - scaledH) / 2),
        });
        canvas.setBackgroundImage(img, () => {
          canvas.requestRenderAll();
          renderThumbnails();
          finish();
        });
      }, { crossOrigin: 'anonymous' });
    });
  }

  let canvasLoadSeq = 0;
  let isLoadingSlideCanvas = false;

  function loadSlideIntoCanvas(idx) {
    activeIdx = Math.max(0, Math.min(slides.length - 1, idx));
    const s = slides[activeIdx];
    if (!s) return Promise.resolve();

    const mySeq = ++canvasLoadSeq;
    document.getElementById('slideTitleInput').value = s.title || '';
    const prevZoom = canvas.getZoom();

    isLoadingSlideCanvas = true;
    return (async () => {
      try {
      await ensureStudioFontsLoaded();
      if (mySeq !== canvasLoadSeq) return;

      canvas.setZoom(1);
      canvas.setDimensions({ width: W, height: H });
      canvas.clear();
      canvas.backgroundColor = '#1e1b4b';

      const finishBg = async () => {
        if (mySeq !== canvasLoadSeq) return;
        if (s.background_image) {
          await applyBackgroundImageToCanvas(s.background_image);
        }
        if (mySeq !== canvasLoadSeq) return;
        reflowAllTextObjects();
        canvas.setZoom(prevZoom);
        canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });
        canvas.renderAll();
        syncInspectorFromActive();
        renderThumbnails();
      };

      if (s.canvas_json && typeof s.canvas_json === 'object' && Array.isArray(s.canvas_json.objects)) {
        const cleanJson = Object.assign({}, s.canvas_json);
        delete cleanJson.backgroundImage;

        await new Promise((resolve) => {
          canvas.loadFromJSON(cleanJson, () => {
            if (mySeq !== canvasLoadSeq) {
              resolve();
              return;
            }
            if (cleanJson.background) {
              canvas.backgroundColor = cleanJson.background;
            }
            const loadedObjs = canvas.getObjects().slice();
            loadedObjs.forEach((o) => {
              const isText = o.type === 'i-text' || o.type === 'textbox' || ('editable' in o);
              if (isText) {
                const objIndex = canvas.getObjects().indexOf(o);
                const sx = o.scaleX || 1;
                const sy = o.scaleY || 1;
                const rawW = (o.width || 420) * sx;
                const cleanW = Math.max(140, Math.min(W - 80, Math.round(rawW)));
                const cleanFontSize = (o.type === 'i-text' && Math.abs(sy - 1) > 0.08)
                  ? Math.max(12, Math.min(120, Math.round((o.fontSize || 28) * sy)))
                  : (o.fontSize || 28);
                const tb = new fabric.Textbox(o.text || '', {
                  left: o.left ?? 80,
                  top: o.top ?? 80,
                  width: cleanW,
                  fontFamily: o.fontFamily || 'Montserrat',
                  fontSize: cleanFontSize,
                  fontWeight: o.fontWeight || 'normal',
                  fontStyle: o.fontStyle || 'normal',
                  fill: o.fill || '#ffffff',
                  textAlign: o.textAlign || 'left',
                  charSpacing: o.charSpacing || 0,
                  lineHeight: o.lineHeight || 1.16,
                  angle: o.angle || 0,
                  opacity: o.opacity ?? 1,
                  styles: o.styles ? JSON.parse(JSON.stringify(o.styles)) : {},
                  underline: Boolean(o.underline),
                  linethrough: Boolean(o.linethrough),
                  studioLink: o.studioLink || '',
                  lockMovementX: Boolean(o.lockMovementX),
                  lockMovementY: Boolean(o.lockMovementY),
                  lockScalingX: Boolean(o.lockScalingX),
                  lockScalingY: Boolean(o.lockScalingY),
                  lockRotation: Boolean(o.lockRotation),
                  hasControls: o.hasControls !== false,
                  splitByGrapheme: false,
                  objectCaching: false,
                  selectable: true,
                  evented: true,
                  editable: true,
                });
                tb.setControlsVisibility({ mt: false, mb: false, tl: false, tr: false, bl: false, br: false });
                canvas.remove(o);
                canvas.insertAt(tb, objIndex >= 0 ? objIndex : canvas.getObjects().length, false);
              } else {
                o.set({ selectable: true, evented: true });
                if (o.type === 'image' && o.studioMask && o.studioMask !== 'none' && typeof applyImageMask === 'function') {
                  applyImageMask(o, o.studioMask, true);
                }
              }
            });
            resolve();
          });
        });

        await finishBg();
      } else {
        const titleObj = new fabric.Textbox(s.title || 'TÍTULO DO PLANO', {
          left: 80,
          top: 90,
          width: 720,
          fontFamily: 'Montserrat',
          fontSize: 44,
          fontWeight: '800',
          fill: '#ffffff',
          objectCaching: false,
        });
        titleObj.setControlsVisibility({ mt: false, mb: false, tl: false, tr: false, bl: false, br: false });
        canvas.add(titleObj);
        await finishBg();
      }
      } finally {
        if (mySeq === canvasLoadSeq) {
          isLoadingSlideCanvas = false;
        }
      }
    })();
  }

  function renderThumbnails() {
    const list = document.getElementById('slidesList');
    if (!list) return;
    list.innerHTML = slides.map((s, i) => {
      const thumbRaw = s.preview_image || s.image_data_url || s.background_image || null;
      const thumbSrc = thumbRaw ? storageUrl(thumbRaw) : '';
      return `
      <div class="slide-thumb ${i === activeIdx ? 'active' : ''}" data-sidx="${i}">
        <div class="slide-thumb-ratio">
          ${thumbSrc ? `<img src="${thumbSrc}" alt="" />` : `<span>Lâmina ${i + 1}</span>`}
        </div>
        <div class="slide-thumb-title">${i + 1}. ${s.title || 'Sem título'}</div>
      </div>
    `;
    }).join('');

    list.querySelectorAll('[data-sidx]').forEach((el) => {
      el.addEventListener('click', () => {
        snapshotCurrentSlide();
        loadSlideIntoCanvas(Number(el.dataset.sidx));
      });
    });
  }

  let savedTextSel = { obj: null, start: 0, end: 0 };

  function isTextObject(obj) {
    return Boolean(obj && ['textbox', 'i-text', 'text'].includes(obj.type));
  }

  function normalizeHexColor(val) {
    if (typeof val !== 'string') return null;
    const s = val.trim();
    if (/^#[0-9a-f]{6}$/i.test(s)) return s.toLowerCase();
    if (/^#[0-9a-f]{3}$/i.test(s)) {
      return ('#' + s[1] + s[1] + s[2] + s[2] + s[3] + s[3]).toLowerCase();
    }
    const m = s.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
    if (m) {
      const h = (n) => Math.max(0, Math.min(255, Number(n))).toString(16).padStart(2, '0');
      return '#' + h(m[1]) + h(m[2]) + h(m[3]);
    }
    return null;
  }

  function updateTextSelectionBadge(obj, range) {
    const badge = document.getElementById('textSelScopeBadge');
    const label = document.getElementById('textSelScopeLabel');
    if (!badge || !label) return;
    if (obj && range && range.end > range.start) {
      const snippet = (obj.text || '').slice(range.start, range.end).replace(/\s+/g, ' ').trim();
      const short = snippet.length > 14 ? snippet.slice(0, 14) + '…' : snippet;
      const count = range.end - range.start;
      label.textContent = short ? `Trecho: "${short}" (${count})` : `Trecho (${count} caract.)`;
      badge.style.display = 'flex';
    } else {
      badge.style.display = 'none';
    }
  }

  function getActiveTextRange(obj) {
    if (!isTextObject(obj)) return null;
    const len = (obj.text || '').length;
    if (obj.isEditing && typeof obj.selectionStart === 'number' && typeof obj.selectionEnd === 'number' && obj.selectionEnd > obj.selectionStart) {
      const start = Math.max(0, Math.min(len, obj.selectionStart));
      const end = Math.max(start, Math.min(len, obj.selectionEnd));
      if (end > start) {
        savedTextSel = { obj, start, end };
        return { start, end };
      }
    }
    const ti = document.getElementById('objTextInput');
    if (ti && document.activeElement === ti && ti.selectionEnd > ti.selectionStart && ti.value === (obj.text || '')) {
      const start = Math.max(0, Math.min(len, ti.selectionStart));
      const end = Math.max(start, Math.min(len, ti.selectionEnd));
      if (end > start) {
        savedTextSel = { obj, start, end };
        return { start, end };
      }
    }
    if (savedTextSel.obj === obj && savedTextSel.end > savedTextSel.start) {
      const start = Math.max(0, Math.min(len, savedTextSel.start));
      const end = Math.max(start, Math.min(len, savedTextSel.end));
      if (end > start) return { start, end };
    }
    return null;
  }

  function clearSavedTextSel(objToKeep) {
    if (!objToKeep || savedTextSel.obj !== objToKeep) {
      savedTextSel = { obj: null, start: 0, end: 0 };
    }
    updateTextSelectionBadge(null, null);
  }

  function clearStylePropFromAllChars(obj, prop) {
    if (!obj || !obj.styles || typeof obj.styles !== 'object') return;
    Object.keys(obj.styles).forEach((lineIdx) => {
      const lineMap = obj.styles[lineIdx];
      if (!lineMap || typeof lineMap !== 'object') return;
      Object.keys(lineMap).forEach((charIdx) => {
        if (lineMap[charIdx] && prop in lineMap[charIdx]) {
          delete lineMap[charIdx][prop];
          if (Object.keys(lineMap[charIdx]).length === 0) delete lineMap[charIdx];
        }
      });
      if (Object.keys(lineMap).length === 0) delete obj.styles[lineIdx];
    });
  }

  function getEffectiveTextStyle(obj, range) {
    if (!isTextObject(obj)) return {};
    if (range && range.end > range.start && typeof obj.getSelectionStyles === 'function') {
      const list = obj.getSelectionStyles(range.start, range.end, true) || [];
      if (list.length > 0) {
        const first = list[0] || {};
        return {
          fontFamily: first.fontFamily ?? obj.fontFamily,
          fontSize: first.fontSize ?? obj.fontSize,
          fill: first.fill ?? obj.fill,
          fontWeight: first.fontWeight ?? obj.fontWeight,
          fontStyle: first.fontStyle ?? obj.fontStyle,
          underline: Boolean(first.underline ?? obj.underline),
          linethrough: Boolean(first.linethrough ?? obj.linethrough),
          studioLink: first.studioLink ?? obj.studioLink ?? '',
        };
      }
    }
    return {
      fontFamily: obj.fontFamily,
      fontSize: obj.fontSize,
      fill: obj.fill,
      fontWeight: obj.fontWeight,
      fontStyle: obj.fontStyle,
      underline: Boolean(obj.underline),
      linethrough: Boolean(obj.linethrough),
      studioLink: obj.studioLink || '',
    };
  }

  function applyTextStyleProp(obj, prop, value, recordHistory) {
    if (!obj) return;
    if (!isTextObject(obj)) {
      obj.set(prop, value);
      canvas.requestRenderAll();
      if (recordHistory && typeof captureHistoryState === 'function') captureHistoryState();
      return;
    }
    const range = getActiveTextRange(obj);
    if (range && range.end > range.start) {
      const styleObj = {};
      styleObj[prop] = value;
      obj.setSelectionStyles(styleObj, range.start, range.end);
      obj.dirty = true;
      if (typeof obj.initDimensions === 'function') obj.initDimensions();
      obj.setCoords();
      savedTextSel = { obj, start: range.start, end: range.end };
    } else {
      clearStylePropFromAllChars(obj, prop);
      obj.set(prop, value);
      obj.dirty = true;
      if (typeof obj.initDimensions === 'function') obj.initDimensions();
      obj.setCoords();
    }
    canvas.requestRenderAll();
    if (recordHistory && typeof captureHistoryState === 'function') captureHistoryState();
  }

  function applyTextCaseTransform(mode) {
    const obj = canvas.getActiveObject();
    if (!isTextObject(obj)) return;
    const full = String(obj.text || '');
    if (!full) return;

    const transformStr = (s) => {
      if (mode === 'upper') return s.toLocaleUpperCase('pt-BR');
      if (mode === 'lower') return s.toLocaleLowerCase('pt-BR');
      return s.toLocaleLowerCase('pt-BR').replace(/(^|[\s\n\r\t(\["'\/\-–—])(\p{L})/gu, (m, sep, ch) => sep + ch.toLocaleUpperCase('pt-BR'));
    };

    const range = getActiveTextRange(obj);
    const stylesBackup = obj.styles ? JSON.parse(JSON.stringify(obj.styles)) : null;
    let nextText = full;

    if (range && range.end > range.start) {
      const before = full.slice(0, range.start);
      const mid = full.slice(range.start, range.end);
      const after = full.slice(range.end);
      const converted = transformStr(mid);
      nextText = before + converted + after;
      savedTextSel = { obj, start: range.start, end: range.start + converted.length };
    } else {
      nextText = transformStr(full);
    }

    obj.set('text', nextText);
    if (stylesBackup && nextText.length === full.length) {
      obj.styles = stylesBackup;
    }
    if (obj.isEditing && obj.hiddenTextarea) {
      obj.hiddenTextarea.value = nextText;
      if (range && range.end > range.start) {
        obj.selectionStart = savedTextSel.start;
        obj.selectionEnd = savedTextSel.end;
        obj.hiddenTextarea.selectionStart = savedTextSel.start;
        obj.hiddenTextarea.selectionEnd = savedTextSel.end;
      }
    }
    obj.dirty = true;
    if (typeof obj.initDimensions === 'function') obj.initDimensions();
    obj.setCoords();
    canvas.requestRenderAll();
    syncInspectorFromActive();
    if (typeof captureHistoryState === 'function') captureHistoryState();
  }

  const STUDIO_MASK_LABELS = {
    none: 'Original',
    rounded: 'Arredondado',
    pill: 'Pílula',
    circle: 'Círculo',
    oval: 'Oval',
    triangle: 'Triângulo',
    diamond: 'Losango',
    hexagon: 'Hexágono',
    star: 'Estrela',
    parallelogram: 'Inclinado',
  };

  function buildImageMaskClipPath(img, kind) {
    if (!img || !kind || kind === 'none') return null;
    const w = img.width || 100;
    const h = img.height || 100;
    const sx = Math.abs(img.scaleX || 1);
    const sy = Math.abs(img.scaleY || 1);
    const baseOpts = { originX: 'center', originY: 'center', left: 0, top: 0 };

    if (kind === 'rounded') {
      const r = Math.round(Math.min(w, h) * 0.14);
      return new fabric.Rect(Object.assign({ width: w, height: h, rx: r, ry: r }, baseOpts));
    }
    if (kind === 'pill') {
      const r = Math.min(w, h) / 2;
      return new fabric.Rect(Object.assign({ width: w, height: h, rx: r, ry: r }, baseOpts));
    }
    if (kind === 'circle') {
      const visualSide = Math.min(w * sx, h * sy);
      return new fabric.Ellipse(Object.assign({ rx: (visualSide / 2) / sx, ry: (visualSide / 2) / sy }, baseOpts));
    }
    if (kind === 'oval') {
      return new fabric.Ellipse(Object.assign({ rx: w / 2, ry: h / 2 }, baseOpts));
    }
    if (kind === 'triangle') {
      return new fabric.Polygon([
        { x: 0, y: -h / 2 },
        { x: w / 2, y: h / 2 },
        { x: -w / 2, y: h / 2 },
      ], baseOpts);
    }
    if (kind === 'diamond') {
      return new fabric.Polygon([
        { x: 0, y: -h / 2 },
        { x: w / 2, y: 0 },
        { x: 0, y: h / 2 },
        { x: -w / 2, y: 0 },
      ], baseOpts);
    }
    if (kind === 'hexagon') {
      const inset = Math.min(w * 0.25, Math.min(w, h) * 0.25);
      return new fabric.Polygon([
        { x: -w / 2 + inset, y: -h / 2 },
        { x: w / 2 - inset, y: -h / 2 },
        { x: w / 2, y: 0 },
        { x: w / 2 - inset, y: h / 2 },
        { x: -w / 2 + inset, y: h / 2 },
        { x: -w / 2, y: 0 },
      ], baseOpts);
    }
    if (kind === 'parallelogram') {
      const dx = Math.min(w * 0.25, Math.min(w, h) * 0.25);
      return new fabric.Polygon([
        { x: -w / 2 + dx, y: -h / 2 },
        { x: w / 2, y: -h / 2 },
        { x: w / 2 - dx, y: h / 2 },
        { x: -w / 2, y: h / 2 },
      ], baseOpts);
    }
    if (kind === 'star') {
      const raw = [];
      for (let i = 0; i < 10; i++) {
        const ang = (-90 + i * 36) * Math.PI / 180;
        const rad = i % 2 === 0 ? 1 : 0.382;
        raw.push({ x: Math.cos(ang) * rad, y: Math.sin(ang) * rad });
      }
      const xs = raw.map((p) => p.x), ys = raw.map((p) => p.y);
      const minX = Math.min(...xs), maxX = Math.max(...xs);
      const minY = Math.min(...ys), maxY = Math.max(...ys);
      const pts = raw.map((p) => ({
        x: ((p.x - minX) / (maxX - minX) - 0.5) * w,
        y: ((p.y - minY) / (maxY - minY) - 0.5) * h,
      }));
      return new fabric.Polygon(pts, baseOpts);
    }
    return null;
  }

  function applyImageMask(img, maskKind, silent) {
    if (!img || img.type !== 'image') return;
    const kind = STUDIO_MASK_LABELS[maskKind] ? maskKind : 'none';
    img.set('studioMask', kind === 'none' ? '' : kind);
    img.set('clipPath', buildImageMaskClipPath(img, kind));
    img.dirty = true;
    img.setCoords();
    if (!silent) {
      canvas.requestRenderAll();
      syncInspectorFromActive();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      setStatus(kind === 'none' ? 'Máscara removida.' : ('Máscara aplicada: ' + STUDIO_MASK_LABELS[kind]));
    }
  }

  function syncInspectorFromActive() {
    const obj = canvas.getActiveObject();
    const textInput = document.getElementById('objTextInput');
    const fontFamily = document.getElementById('objFontFamily');
    const fontSize = document.getElementById('objFontSize');
    const fillColor = document.getElementById('objFillColor');
    const textAlign = document.getElementById('objTextAlign');
    const charSpacingEl = document.getElementById('objCharSpacing');
    const lineHeightEl = document.getElementById('objLineHeight');
    const boldBtn = document.getElementById('btnToggleBold');
    const italicBtn = document.getElementById('btnToggleItalic');
    const underlineBtn = document.getElementById('btnToggleUnderline');
    const strikeBtn = document.getElementById('btnToggleStrike');

    const linkInput = document.getElementById('objLinkUrl');
    const linkHint = document.getElementById('objLinkScopeHint');
    const btnOpenLink = document.getElementById('btnOpenLink');
    const btnRemoveLink = document.getElementById('btnRemoveLink');
    const tbLinkBtn = document.getElementById('tbLink');

    if (!obj) {
      clearSavedTextSel();
      if (linkInput && document.activeElement !== linkInput) linkInput.value = '';
      if (linkHint) { linkHint.textContent = 'Selecione um elemento'; linkHint.classList.remove('is-range'); }
      if (btnOpenLink) btnOpenLink.disabled = true;
      if (btnRemoveLink) btnRemoveLink.disabled = true;
      if (tbLinkBtn) tbLinkBtn.classList.remove('active');
      if (textInput) textInput.value = '';
      if (charSpacingEl) charSpacingEl.value = 0;
      if (lineHeightEl) lineHeightEl.value = 1.16;
      [boldBtn, italicBtn, underlineBtn, strikeBtn].forEach((b) => b && b.classList.remove('active'));
      const maskBoxEmpty = document.getElementById('imgMaskBox');
      if (maskBoxEmpty) maskBoxEmpty.style.display = 'none';
      const cornerRow = document.getElementById('rectCornerRow');
      if (cornerRow) cornerRow.style.display = 'none';
      return;
    }

    if (savedTextSel.obj && savedTextSel.obj !== obj) {
      savedTextSel = { obj: null, start: 0, end: 0 };
    }

    const isTxt = isTextObject(obj);
    const range = isTxt ? getActiveTextRange(obj) : null;
    updateTextSelectionBadge(isTxt ? obj : null, range);

    if (textInput && document.activeElement !== textInput) {
      textInput.value = obj.text || '';
    }

    const eff = isTxt ? getEffectiveTextStyle(obj, range) : obj;
    if (eff.fontFamily && fontFamily) fontFamily.value = eff.fontFamily;
    if (eff.fontSize && fontSize) fontSize.value = Math.round(Number(eff.fontSize));
    const hex = normalizeHexColor(eff.fill);
    if (hex && fillColor) fillColor.value = hex;
    if (obj.textAlign && textAlign) textAlign.value = obj.textAlign;
    if (charSpacingEl) charSpacingEl.value = Number(obj.charSpacing ?? 0);
    if (lineHeightEl) lineHeightEl.value = Number(obj.lineHeight ?? 1.16);

    const isBold = eff.fontWeight === 'bold' || Number(eff.fontWeight) >= 600;
    const isItalic = eff.fontStyle === 'italic';
    const isUnderline = Boolean(eff.underline);
    const isStrike = Boolean(eff.linethrough);
    if (boldBtn) boldBtn.classList.toggle('active', Boolean(isBold));
    if (italicBtn) italicBtn.classList.toggle('active', Boolean(isItalic));
    if (underlineBtn) underlineBtn.classList.toggle('active', isUnderline);
    if (strikeBtn) strikeBtn.classList.toggle('active', isStrike);

    const cornerRow = document.getElementById('rectCornerRow');
    const cornerInput = document.getElementById('objCornerRadius');
    const isRect = obj.type === 'rect';
    if (cornerRow) cornerRow.style.display = isRect ? '' : 'none';
    if (isRect && cornerInput) {
      cornerInput.value = Number(obj.rx ?? 0);
    }

    const maskBox = document.getElementById('imgMaskBox');
    const maskLabel = document.getElementById('imgMaskLabel');
    const isImg = obj.type === 'image';
    if (maskBox) maskBox.style.display = isImg ? 'flex' : 'none';
    if (isImg) {
      const curMask = obj.studioMask && STUDIO_MASK_LABELS[obj.studioMask] ? obj.studioMask : 'none';
      if (maskLabel) maskLabel.textContent = STUDIO_MASK_LABELS[curMask] || 'Original';
      document.querySelectorAll('#imgMaskGrid [data-img-mask]').forEach((b) => {
        b.classList.toggle('active', b.dataset.imgMask === curMask);
      });
    }

    const activeLink = String((isTxt ? eff.studioLink : obj.studioLink) || '').trim();
    if (linkInput && document.activeElement !== linkInput) linkInput.value = activeLink;
    if (btnOpenLink) btnOpenLink.disabled = !activeLink;
    if (btnRemoveLink) btnRemoveLink.disabled = !activeLink;
    if (tbLinkBtn) tbLinkBtn.classList.toggle('active', Boolean(activeLink));
    if (linkHint) {
      const hasRange = Boolean(isTxt && range && range.end > range.start);
      linkHint.textContent = hasRange ? 'No trecho selecionado' : 'No elemento inteiro';
      linkHint.classList.toggle('is-range', hasRange);
    }
  }

  async function uploadFileToStorage(file) {
    const fd = new FormData();
    fd.append('file', file);
    const res = await fetch(UPLOAD_URL, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': CSRF },
      body: fd,
    });
    const data = await res.json();
    if (!res.ok || !data.path) throw new Error(data.message || 'Falha no upload');
    return data.path;
  }

  document.getElementById('planSelector').addEventListener('change', (e) => {
    const found = PRODUCTS.find((p) => Number(p.id) === Number(e.target.value));
    if (found) loadProductSlides(found);
  });

  document.getElementById('btnAddSlide').addEventListener('click', () => {
    snapshotCurrentSlide();
    slides.push(makeDefaultSlide(slides.length));
    loadSlideIntoCanvas(slides.length - 1);
  });

  document.getElementById('btnDupSlide').addEventListener('click', () => {
    snapshotCurrentSlide();
    const copySlide = JSON.parse(JSON.stringify(slides[activeIdx] || makeDefaultSlide(slides.length)));
    copySlide.title = (copySlide.title || 'Lâmina') + ' (Cópia)';
    slides.splice(activeIdx + 1, 0, copySlide);
    loadSlideIntoCanvas(activeIdx + 1);
  });

  document.getElementById('btnDelSlide').addEventListener('click', () => {
    if (slides.length <= 1) return;
    slides.splice(activeIdx, 1);
    loadSlideIntoCanvas(Math.max(0, activeIdx - 1));
  });

  document.getElementById('tbAddText')?.addEventListener('click', () => {
    const t = new fabric.Textbox('Novo texto', {
      left: 120,
      top: 180,
      width: 480,
      fontFamily: 'Montserrat',
      fontSize: 28,
      fontWeight: '700',
      fill: '#ffffff',
      splitByGrapheme: false,
    });
    t.setControlsVisibility({ mt: false, mb: false, tl: false, tr: false, bl: false, br: false });
    canvas.add(t);
    canvas.setActiveObject(t);
    canvas.renderAll();
    syncInspectorFromActive();
    if (typeof captureHistoryState === 'function') captureHistoryState();
  });

  document.getElementById('objCornerRadius')?.addEventListener('input', (e) => {
    const obj = canvas.getActiveObject();
    if (!obj || obj.type !== 'rect') return;
    const radius = Math.max(0, Number(e.target.value) || 0);
    obj.set({ rx: radius, ry: radius });
    canvas.requestRenderAll();
  });

  document.getElementById('btnSquareCorners')?.addEventListener('click', () => {
    const obj = canvas.getActiveObject();
    if (!obj || obj.type !== 'rect') return;
    obj.set({ rx: 0, ry: 0 });
    const cornerInput = document.getElementById('objCornerRadius');
    if (cornerInput) cornerInput.value = 0;
    canvas.requestRenderAll();
  });

  document.getElementById('imgUploadInput').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    try {
      setStatus('Enviando imagem...');
      const path = await uploadFileToStorage(file);
      fabric.Image.fromURL(storageUrl(path), (img) => {
        if (!img) return;
        const maxDim = 420;
        const sc = Math.min(maxDim / (img.width || maxDim), maxDim / (img.height || maxDim), 1);
        img.set({ left: 160, top: 140, scaleX: sc, scaleY: sc });
        canvas.add(img);
        canvas.setActiveObject(img);
        canvas.renderAll();
      }, { crossOrigin: 'anonymous' });
      setStatus('Imagem adicionada.');
    } catch (err) {
      setStatus(err.message);
    } finally {
      e.target.value = '';
    }
  });

  document.getElementById('bgUploadInput').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    if (!file || !slides[activeIdx]) return;
    try {
      setStatus('Enviando fundo da lâmina...');
      const path = await uploadFileToStorage(file);
      slides[activeIdx].background_image = path;
      applyBackgroundImageToCanvas(path);
      renderThumbnails();
      setStatus('Fundo aplicado.');
    } catch (err) {
      setStatus(err.message);
    } finally {
      e.target.value = '';
    }
  });

  document.getElementById('slideTitleInput').addEventListener('input', (e) => {
    if (!slides[activeIdx]) return;
    slides[activeIdx].title = e.target.value;
    renderThumbnails();
  });

  document.getElementById('slideBgColor').addEventListener('input', (e) => {
    canvas.backgroundColor = e.target.value;
    canvas.renderAll();
  });

  // Evita que botões de formatação tirem o foco/seleção do texto em edição no palco
  document.querySelectorAll('[data-keep-sel="1"]').forEach((btn) => {
    btn.addEventListener('mousedown', (e) => e.preventDefault());
  });

  document.getElementById('btnClearTextSel')?.addEventListener('click', () => {
    const obj = canvas.getActiveObject();
    savedTextSel = { obj: null, start: 0, end: 0 };
    if (obj && obj.isEditing) {
      obj.selectionEnd = obj.selectionStart;
      canvas.requestRenderAll();
    }
    syncInspectorFromActive();
  });

  const objTextInputEl = document.getElementById('objTextInput');
  const syncFromTextareaSelection = () => {
    const obj = canvas.getActiveObject();
    if (!isTextObject(obj) || !objTextInputEl) return;
    if (objTextInputEl.selectionEnd > objTextInputEl.selectionStart) {
      savedTextSel = { obj, start: objTextInputEl.selectionStart, end: objTextInputEl.selectionEnd };
    } else if (savedTextSel.obj === obj) {
      savedTextSel = { obj: null, start: 0, end: 0 };
    }
    syncInspectorFromActive();
  };
  objTextInputEl?.addEventListener('select', syncFromTextareaSelection);
  objTextInputEl?.addEventListener('mouseup', syncFromTextareaSelection);
  objTextInputEl?.addEventListener('keyup', syncFromTextareaSelection);

  objTextInputEl?.addEventListener('input', (e) => {
    const obj = canvas.getActiveObject();
    if (obj && typeof obj.set === 'function' && 'text' in obj) {
      obj.set('text', e.target.value);
      obj.dirty = true;
      if (typeof obj.initDimensions === 'function') obj.initDimensions();
      canvas.renderAll();
    }
  });

  document.getElementById('objFontFamily')?.addEventListener('change', (e) => {
    const obj = canvas.getActiveObject();
    if (obj && 'fontFamily' in obj) {
      applyTextStyleProp(obj, 'fontFamily', e.target.value, true);
      syncInspectorFromActive();
    }
  });

  const objFontSizeEl = document.getElementById('objFontSize');
  objFontSizeEl?.addEventListener('input', (e) => {
    const obj = canvas.getActiveObject();
    const sz = Number(e.target.value);
    if (obj && 'fontSize' in obj && sz >= 6) {
      applyTextStyleProp(obj, 'fontSize', sz, false);
    }
  });
  objFontSizeEl?.addEventListener('change', () => {
    if (typeof captureHistoryState === 'function') captureHistoryState();
  });

  const objFillColorEl = document.getElementById('objFillColor');
  objFillColorEl?.addEventListener('input', (e) => {
    const obj = canvas.getActiveObject();
    if (obj) applyTextStyleProp(obj, 'fill', e.target.value, false);
  });
  objFillColorEl?.addEventListener('change', () => {
    if (typeof captureHistoryState === 'function') captureHistoryState();
  });

  document.getElementById('objTextAlign')?.addEventListener('change', (e) => {
    const obj = canvas.getActiveObject();
    if (obj && 'textAlign' in obj) {
      obj.set('textAlign', e.target.value);
      canvas.renderAll();
      if (typeof captureHistoryState === 'function') captureHistoryState();
    }
  });

  const toggleBoldAction = () => {
    const obj = canvas.getActiveObject();
    if (!obj || !('fontWeight' in obj)) return;
    const range = getActiveTextRange(obj);
    const eff = getEffectiveTextStyle(obj, range);
    const isBold = eff.fontWeight === 'bold' || Number(eff.fontWeight) >= 600;
    applyTextStyleProp(obj, 'fontWeight', isBold ? 'normal' : 'bold', true);
    syncInspectorFromActive();
  };

  const toggleItalicAction = () => {
    const obj = canvas.getActiveObject();
    if (!obj || !('fontStyle' in obj)) return;
    const range = getActiveTextRange(obj);
    const eff = getEffectiveTextStyle(obj, range);
    applyTextStyleProp(obj, 'fontStyle', eff.fontStyle === 'italic' ? 'normal' : 'italic', true);
    syncInspectorFromActive();
  };

  const toggleUnderlineAction = () => {
    const obj = canvas.getActiveObject();
    if (!isTextObject(obj)) return;
    const range = getActiveTextRange(obj);
    const eff = getEffectiveTextStyle(obj, range);
    applyTextStyleProp(obj, 'underline', !eff.underline, true);
    syncInspectorFromActive();
  };

  const toggleStrikeAction = () => {
    const obj = canvas.getActiveObject();
    if (!isTextObject(obj)) return;
    const range = getActiveTextRange(obj);
    const eff = getEffectiveTextStyle(obj, range);
    applyTextStyleProp(obj, 'linethrough', !eff.linethrough, true);
    syncInspectorFromActive();
  };

  document.getElementById('btnToggleBold')?.addEventListener('click', toggleBoldAction);
  document.getElementById('btnToggleItalic')?.addEventListener('click', toggleItalicAction);
  document.getElementById('btnToggleUnderline')?.addEventListener('click', toggleUnderlineAction);
  document.getElementById('btnToggleStrike')?.addEventListener('click', toggleStrikeAction);

  document.querySelectorAll('[data-case]').forEach((btn) => {
    btn.addEventListener('click', () => applyTextCaseTransform(btn.dataset.case));
  });

  function normalizeStudioLinkUrl(raw) {
    const val = String(raw || '').trim();
    if (!val) return '';
    if (/^(https?:|mailto:|tel:)/i.test(val)) return val;
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) return 'mailto:' + val;
    return 'https://' + val.replace(/^\/+/, '');
  }

  function applyStudioLink(rawUrl) {
    const obj = canvas.getActiveObject();
    if (!obj) {
      setStatus('Selecione um elemento ou trecho de texto para inserir link.');
      return;
    }
    const url = normalizeStudioLinkUrl(rawUrl);
    const isTxt = isTextObject(obj);
    const range = isTxt ? getActiveTextRange(obj) : null;

    if (isTxt && range && range.end > range.start) {
      if (url) {
        obj.setSelectionStyles({ studioLink: url, underline: true }, range.start, range.end);
      } else {
        obj.setSelectionStyles({ studioLink: '', underline: false }, range.start, range.end);
      }
      obj.dirty = true;
      if (typeof obj.initDimensions === 'function') obj.initDimensions();
      obj.setCoords();
      savedTextSel = { obj, start: range.start, end: range.end };
      setStatus(url ? 'Link aplicado no trecho selecionado.' : 'Link removido do trecho.');
    } else {
      if (isTxt) clearStylePropFromAllChars(obj, 'studioLink');
      obj.set('studioLink', url);
      if (isTxt && url && !obj.underline) {
        obj.set('underline', true);
      } else if (isTxt && !url && obj.underline) {
        obj.set('underline', false);
      }
      obj.dirty = true;
      setStatus(url ? 'Link aplicado no elemento.' : 'Link removido do elemento.');
    }

    canvas.requestRenderAll();
    syncInspectorFromActive();
    if (typeof captureHistoryState === 'function') captureHistoryState();
  }

  function focusLinkInput() {
    const obj = canvas.getActiveObject();
    if (!obj) {
      setStatus('Selecione um elemento ou trecho de texto antes de inserir um link.');
      return;
    }
    document.querySelector('#inspectorTabs [data-itab="element"]')?.click();
    const inp = document.getElementById('objLinkUrl');
    if (inp) {
      inp.focus();
      inp.select();
    }
  }

  document.getElementById('tbLink')?.addEventListener('click', focusLinkInput);
  document.getElementById('btnApplyLink')?.addEventListener('click', () => {
    const inp = document.getElementById('objLinkUrl');
    applyStudioLink(inp ? inp.value : '');
  });
  document.getElementById('btnRemoveLink')?.addEventListener('click', () => {
    const inp = document.getElementById('objLinkUrl');
    if (inp) inp.value = '';
    applyStudioLink('');
  });
  document.getElementById('btnOpenLink')?.addEventListener('click', () => {
    const inp = document.getElementById('objLinkUrl');
    const url = normalizeStudioLinkUrl(inp ? inp.value : '');
    if (url) window.open(url, '_blank', 'noopener,noreferrer');
  });
  document.getElementById('objLinkUrl')?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      applyStudioLink(e.target.value);
    }
  });

  document.querySelectorAll('#imgMaskGrid [data-img-mask]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const obj = canvas.getActiveObject();
      if (!obj || obj.type !== 'image') return;
      applyImageMask(obj, btn.dataset.imgMask, false);
    });
  });

  canvas.on('object:modified', (opt) => {
    const t = opt?.target;
    if (t && t.type === 'image' && t.studioMask === 'circle') {
      applyImageMask(t, 'circle', true);
      canvas.requestRenderAll();
    }
  });

  document.getElementById('objCharSpacing')?.addEventListener('input', (e) => {
    const obj = canvas.getActiveObject();
    if (!obj || !('charSpacing' in obj)) return;
    const val = Number(e.target.value);
    obj.set('charSpacing', Number.isNaN(val) ? 0 : val);
    canvas.requestRenderAll();
  });

  document.getElementById('objLineHeight')?.addEventListener('input', (e) => {
    const obj = canvas.getActiveObject();
    if (!obj || !('lineHeight' in obj)) return;
    const val = Number(e.target.value);
    obj.set('lineHeight', Number.isNaN(val) || val <= 0 ? 1.16 : val);
    canvas.requestRenderAll();
  });

  document.getElementById('btnBringFront')?.addEventListener('click', () => {
    const obj = canvas.getActiveObject();
    if (obj) { obj.bringToFront(); canvas.renderAll(); }
  });

  document.getElementById('btnSendBack')?.addEventListener('click', () => {
    const obj = canvas.getActiveObject();
    if (obj) { obj.sendToBack(); canvas.renderAll(); }
  });

  const removeSelected = () => {
    const obj = canvas.getActiveObject();
    if (obj) { canvas.remove(obj); canvas.discardActiveObject(); canvas.renderAll(); syncInspectorFromActive(); }
  };

  document.getElementById('btnDelObj')?.addEventListener('click', removeSelected);

  // Eventos de seleção dentro do texto no palco (Fabric.js)
  canvas.on('text:selection:changed', (opt) => {
    const obj = opt?.target || canvas.getActiveObject();
    if (!isTextObject(obj)) return;
    if (obj.selectionEnd > obj.selectionStart) {
      savedTextSel = { obj, start: obj.selectionStart, end: obj.selectionEnd };
    } else if (!document.activeElement?.closest('.inspector')) {
      savedTextSel = { obj: null, start: 0, end: 0 };
    }
    syncInspectorFromActive();
  });

  canvas.on('text:changed', (opt) => {
    const obj = opt?.target || canvas.getActiveObject();
    if (!isTextObject(obj)) return;
    if (objTextInputEl && document.activeElement !== objTextInputEl) {
      objTextInputEl.value = obj.text || '';
    }
  });

  // Atalhos Ctrl+B / Ctrl+I / Ctrl+U (funcionam editando texto no palco, selecionado ou no textarea)
  document.addEventListener('keydown', (e) => {
    const activeObj = canvas.getActiveObject();
    const activeTag = document.activeElement?.tagName || '';
    const isEditingText = Boolean(activeObj && activeObj.isEditing);

    if ((e.ctrlKey || e.metaKey) && !e.altKey) {
      const k = (e.key || '').toLowerCase();
      const allowTextShortcut = isTextObject(activeObj) && (
        isEditingText
        || document.activeElement === objTextInputEl
        || !['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag)
      );
      if (k === 'k' && activeObj && (isEditingText || document.activeElement === objTextInputEl || !['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag))) {
        e.preventDefault();
        focusLinkInput();
        return;
      }
      if (allowTextShortcut && (k === 'b' || k === 'i' || k === 'u')) {
        e.preventDefault();
        if (k === 'b') toggleBoldAction();
        else if (k === 'i') toggleItalicAction();
        else if (k === 'u') toggleUnderlineAction();
        return;
      }
    }

    if ((e.key === 'Delete' || e.key === 'Backspace') && !['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag) && !isEditingText) {
      removeSelected();
    }
  });

  canvas.on('selection:created', syncInspectorFromActive);
  canvas.on('selection:updated', syncInspectorFromActive);
  canvas.on('selection:cleared', syncInspectorFromActive);

  canvas.on('mouse:down', (opt) => {
    const t = opt?.target;
    if (t && t.type === 'textbox') {
      t._dragStartW = t.width || 300;
    }
  });

  canvas.on('object:scaling', (opt) => {
    const t = opt?.target;
    if (!t || t.type !== 'textbox') return;
    const baseW = t._dragStartW || t.width || 300;
    const sx = t.scaleX || 1;
    const nextW = Math.max(120, Math.round(baseW * sx));
    t.set({
      width: nextW,
      scaleX: 1,
      scaleY: 1,
    });
    t.setCoords();
  });

  canvas.on('mouse:up', () => {
    const obj = canvas.getActiveObject();
    if (obj && obj.type === 'textbox') {
      delete obj._dragStartW;
    }
  });

  const undoStacks = {};
  const redoStacks = {};
  let isRestoringHistory = false;
  let guideVLine = null;
  let guideHLine = null;
  const SNAP_THRESHOLD = 8;

  function clearCenterGuides() {
    let changed = false;
    if (guideVLine) {
      canvas.remove(guideVLine);
      guideVLine = null;
      changed = true;
    }
    if (guideHLine) {
      canvas.remove(guideHLine);
      guideHLine = null;
      changed = true;
    }
    if (changed) {
      canvas.requestRenderAll();
    }
  }

  function showCenterGuides(showV, showH) {
    if (showV && !guideVLine) {
      guideVLine = new fabric.Line([W / 2, 0, W / 2, H], {
        stroke: '#f59e0b',
        strokeWidth: 1.5,
        strokeDashArray: [6, 4],
        selectable: false,
        evented: false,
        excludeFromExport: true,
      });
      canvas.add(guideVLine);
      guideVLine.bringToFront();
    } else if (!showV && guideVLine) {
      canvas.remove(guideVLine);
      guideVLine = null;
    }

    if (showH && !guideHLine) {
      guideHLine = new fabric.Line([0, H / 2, W, H / 2], {
        stroke: '#f59e0b',
        strokeWidth: 1.5,
        strokeDashArray: [6, 4],
        selectable: false,
        evented: false,
        excludeFromExport: true,
      });
      canvas.add(guideHLine);
      guideHLine.bringToFront();
    } else if (!showH && guideHLine) {
      canvas.remove(guideHLine);
      guideHLine = null;
    }

    canvas.requestRenderAll();
  }

  function captureHistoryState() {
    if (isRestoringHistory || !slides[activeIdx]) return;
    clearCenterGuides();
    const key = String(activeIdx);
    if (!undoStacks[key]) undoStacks[key] = [];
    const prevZoom = canvas.getZoom();
    canvas.setZoom(1);
    canvas.setDimensions({ width: W, height: H });
    const snap = {
      canvas_json: canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'studioLink', 'studioMask', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']),
      backgroundColor: canvas.backgroundColor || '#1e1b4b',
      background_image: slides[activeIdx].background_image || null,
    };
    canvas.setZoom(prevZoom);
    canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });

    const serialized = JSON.stringify(snap);
    const stack = undoStacks[key];
    if (stack.length > 0 && stack[stack.length - 1] === serialized) {
      return;
    }
    stack.push(serialized);
    if (stack.length > 40) stack.shift();
    redoStacks[key] = [];
  }

  function applyHistorySnapshot(serialized) {
    if (!serialized || !slides[activeIdx]) return;
    isRestoringHistory = true;
    clearCenterGuides();
    let snap = null;
    try {
      snap = JSON.parse(serialized);
    } catch (err) {
      isRestoringHistory = false;
      return;
    }

    slides[activeIdx].background_image = snap.background_image || null;
    const cleanJson = Object.assign({}, snap.canvas_json || {});
    delete cleanJson.backgroundImage;

    const prevZoom = canvas.getZoom();
    canvas.setZoom(1);
    canvas.setDimensions({ width: W, height: H });

    canvas.loadFromJSON(cleanJson, () => {
      canvas.backgroundColor = snap.backgroundColor || '#1e1b4b';
      canvas.getObjects().forEach((o) => {
        const isText = o.type === 'i-text' || o.type === 'textbox' || ('editable' in o);
        if (isText) {
          o.set({ selectable: true, evented: true, editable: true, scaleX: 1, scaleY: 1 });
          if (o.type === 'textbox') {
            o.setControlsVisibility({ mt: false, mb: false, tl: false, tr: false, bl: false, br: false });
          }
        } else {
          o.set({ selectable: true, evented: true });
        }
      });

      const finish = () => {
        canvas.setZoom(prevZoom);
        canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });
        syncInspectorFromActive();
        renderThumbnails();
        isRestoringHistory = false;
      };

      if (slides[activeIdx].background_image) {
        applyBackgroundImageToCanvas(slides[activeIdx].background_image);
        setTimeout(finish, 80);
      } else {
        canvas.renderAll();
        finish();
      }
    });
  }

  function undoLastChange() {
    const key = String(activeIdx);
    const stack = undoStacks[key] || [];
    if (stack.length <= 1) {
      setStatus('Nada para desfazer.');
      return;
    }
    const currentState = stack.pop();
    if (!redoStacks[key]) redoStacks[key] = [];
    redoStacks[key].push(currentState);
    const prevState = stack[stack.length - 1];
    applyHistorySnapshot(prevState);
    setStatus('Ação desfeita (Ctrl+Z).');
  }

  function redoLastChange() {
    const key = String(activeIdx);
    const rStack = redoStacks[key] || [];
    if (!rStack.length) return;
    const nextState = rStack.pop();
    if (!undoStacks[key]) undoStacks[key] = [];
    undoStacks[key].push(nextState);
    applyHistorySnapshot(nextState);
    setStatus('Ação refeita.');
  }

  canvas.on('object:scaling', (opt) => {
const target = opt?.target;
if (!target) return;
if (target.type === 'textbox') {
  const sx = target.scaleX || 1;
  const nextW = Math.max(120, Math.round((target.width || 300) * sx));
  target.set({
    width: nextW,
    scaleX: 1,
    scaleY: 1,
  });
  target.setCoords();
}
  });

  canvas.on('object:moving', (opt) => {
    const target = opt.target;
    if (!target || target === guideVLine || target === guideHLine) return;
    const center = target.getCenterPoint();
    const midX = W / 2;
    const midY = H / 2;

    const nearV = Math.abs(center.x - midX) <= SNAP_THRESHOLD;
    const nearH = Math.abs(center.y - midY) <= SNAP_THRESHOLD;

    if (nearV || nearH) {
      target.setPositionByOrigin(
        new fabric.Point(nearV ? midX : center.x, nearH ? midY : center.y),
        'center',
        'center'
      );
      target.setCoords();
    }
    showCenterGuides(nearV, nearH);
  });

  canvas.on('object:modified', (opt) => {
    const target = opt?.target;
    if (target && target.type === 'rect') {
      const sx = target.scaleX || 1;
      const sy = target.scaleY || 1;
      if (sx !== 1 || sy !== 1) {
        const newW = Math.max(10, Math.round((target.width || 100) * sx));
        const newH = Math.max(10, Math.round((target.height || 40) * sy));
        target.set({
          width: newW,
          height: newH,
          scaleX: 1,
          scaleY: 1,
        });
        target.setCoords();
      }
    }
    clearCenterGuides();
    captureHistoryState();
    syncInspectorFromActive();
  });

  canvas.on('mouse:up', () => {
    clearCenterGuides();
  });

  canvas.on('object:added', (opt) => {
    if (isRestoringHistory) return;
    if (opt.target && (opt.target === guideVLine || opt.target === guideHLine)) return;
    captureHistoryState();
  });

  canvas.on('object:removed', (opt) => {
    if (isRestoringHistory) return;
    if (opt.target && (opt.target === guideVLine || opt.target === guideHLine)) return;
    captureHistoryState();
  });

  canvas.on('text:changed', () => {
    if (isRestoringHistory) return;
    captureHistoryState();
  });

  const origLoadSlideIntoCanvas = loadSlideIntoCanvas;
  loadSlideIntoCanvas = function (idx) {
    return Promise.resolve(origLoadSlideIntoCanvas(idx)).then(() => {
      const key = String(activeIdx);
      if (!undoStacks[key] || undoStacks[key].length === 0) {
        captureHistoryState();
      }
    });
  };

  document.addEventListener('keydown', (e) => {
    const activeTag = document.activeElement?.tagName || '';
    const activeObj = canvas.getActiveObject();
    const isEditingCanvasText = Boolean(activeObj && activeObj.isEditing);
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag) || isEditingCanvasText) return;

    const isMod = e.ctrlKey || e.metaKey;
    if (!isMod) return;

    const k = (e.key || '').toLowerCase();
    if (k === 'z' && !e.shiftKey) {
      e.preventDefault();
      undoLastChange();
    } else if (k === 'y' || (k === 'z' && e.shiftKey)) {
      e.preventDefault();
      redoLastChange();
    }
  });

  document.getElementById('btnSavePlanStudio').addEventListener('click', async () => {
    if (!currentProduct) return;
    try {
      setStatus('Salvando lâminas prontas...');
      snapshotCurrentSlide();

      const prevZoom = canvas.getZoom();
      const savedIdx = activeIdx;
      const payloadSlides = [];

      await ensureStudioFontsLoaded();
      for (let i = 0; i < slides.length; i++) {
        await loadSlideIntoCanvas(i);
        canvas.discardActiveObject();
        canvas.setZoom(1);
        canvas.setDimensions({ width: W, height: H });
        reflowAllTextObjects();
        await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
        const dataUrl = canvas.toDataURL({ format: 'png', multiplier: 1.5 });
        payloadSlides.push({
          title: slides[i].title || `Lâmina ${i + 1}`,
          subtitle: slides[i].subtitle || '',
          body: slides[i].body || '',
          layout: 'canvas_16_9',
          background_image: slides[i].background_image || null,
          canvas_json: canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'studioLink', 'studioMask', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']),
          image_data_url: dataUrl,
        });
      }

      await loadSlideIntoCanvas(savedIdx);
      canvas.setZoom(prevZoom);
      canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });

      const res = await fetch(SAVE_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF,
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          plan_product_id: currentProduct.id,
          slides: payloadSlides,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.message || 'Erro ao salvar plano pronto');

      currentProduct.ready_slides = data.ready_slides;
      slides = JSON.parse(JSON.stringify(data.ready_slides));
      renderThumbnails();
      setStatus(`Salvo! ${slides.length} lâmina(s) pronta(s) no plano.`);
    } catch (err) {
      setStatus('Erro: ' + err.message);
    }
  });

        const IS_PROPOSAL_MODE = new URLSearchParams(window.location.search).get('mode') === 'proposal';
  let proposalDefaultVehicleId = null;
  const proposalInitialMap = new Map();
  const proposalDirtyKeys = new Set();
  let proposalHydrating = false;

  function ensurePropKey(s, idx) {
    if (!s._propKey) {
      s._propKey = 'pk_' + Date.now().toString(36) + '_' + idx + '_' + Math.random().toString(36).slice(2, 6);
    }
    return s._propKey;
  }

  function markActiveProposalSlideDirty() {
    if (!IS_PROPOSAL_MODE || proposalHydrating) return;
    const s = slides[activeIdx];
    if (!s) return;
    proposalDirtyKeys.add(ensurePropKey(s, activeIdx));
  }

  function dataUrlToBlob(dataUrl) {
    const parts = dataUrl.split(',');
    const mime = (parts[0].match(/:(.*?);/) || [])[1] || 'image/png';
    const bin = atob(parts[1]);
    const len = bin.length;
    const arr = new Uint8Array(len);
    for (let i = 0; i < len; i++) arr[i] = bin.charCodeAt(i);
    return new Blob([arr], { type: mime });
  }

  function initProposalStudioMode() {
    const backLink = document.querySelector('.topbar-left a.btn');
    if (backLink) {
      const closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'btn';
      closeBtn.textContent = '✕ Fechar';
      closeBtn.addEventListener('click', () => {
        window.parent.postMessage({ type: 'STUDIO_PROPOSAL_CLOSE' }, window.location.origin);
      });
      backLink.replaceWith(closeBtn);
    }

    const planSel = document.getElementById('planSelector');
    if (planSel) {
      planSel.style.display = 'none';
      const badge = document.createElement('span');
      badge.id = 'proposalModeBadge';
      badge.className = 'proposal-mode-badge';
      badge.textContent = 'Modo Proposta (não altera o plano cadastrado)';
      planSel.parentElement.insertBefore(badge, planSel.nextSibling);
    }

    const origSaveBtn = document.getElementById('btnSavePlanStudio');
    if (origSaveBtn) {
      origSaveBtn.style.display = 'none';
      const applyBtn = document.createElement('button');
      applyBtn.type = 'button';
      applyBtn.id = 'btnApplyProposalStudio';
      applyBtn.className = 'btn btn-primary';
      applyBtn.textContent = 'Aplicar na Proposta';
      origSaveBtn.parentElement.insertBefore(applyBtn, origSaveBtn.nextSibling);

      applyBtn.addEventListener('click', async () => {
        try {
          applyBtn.disabled = true;
          setStatus('Aplicando alterações na proposta...');
          snapshotCurrentSlide();

          const savedIdx = activeIdx;
          const prevZoom = canvas.getZoom();

          const indicesToRender = [];
          slides.forEach((s, idx) => {
            const key = ensurePropKey(s, idx);
            const init = proposalInitialMap.get(key);
            const jsonStr = JSON.stringify(s.canvas_json || null);
            const changed = !init
              || proposalDirtyKeys.has(key)
              || !s.preview_image
              || (s.title || '') !== init.title
              || (s.background_image || '') !== init.bg;
            if (changed) indicesToRender.push(idx);
          });

          // Renderiza o slide atualmente carregado primeiro para evitar reload desnecessário
          indicesToRender.sort((a, b) => (a === savedIdx ? -1 : b === savedIdx ? 1 : a - b));
          let loadedIdx = savedIdx;

          for (let k = 0; k < indicesToRender.length; k++) {
            const i = indicesToRender[k];
            setStatus(`Gerando lâmina ${k + 1} de ${indicesToRender.length}...`);

            await ensureStudioFontsLoaded();
            if (i !== loadedIdx) {
              proposalHydrating = true;
              await loadSlideIntoCanvas(i);
              proposalHydrating = false;
              loadedIdx = i;
            }

            canvas.discardActiveObject();
            canvas.setZoom(1);
            canvas.setDimensions({ width: W, height: H });
            reflowAllTextObjects();
            await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));

            let dataUrl = canvas.toDataURL({ format: 'png', multiplier: 1.5 });
            let blob = dataUrlToBlob(dataUrl);
            let ext = 'png';
            if (blob.size > 7 * 1024 * 1024) {
              dataUrl = canvas.toDataURL({ format: 'png', multiplier: 1.5 });
              blob = dataUrlToBlob(dataUrl);
              ext = 'jpg';
            }

            const file = new File([blob], `proposal-slide-${Date.now()}-${i}.${ext}`, { type: blob.type });
            const uploadedPath = await uploadFileToStorage(file);

            slides[i].preview_image = uploadedPath;
            slides[i].photos = [uploadedPath];
            slides[i].layout = 'canvas_16_9';
            slides[i].canvas_json = canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'studioLink', 'studioMask', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']);
            slides[i].custom_edited = true;
          }

          if (loadedIdx !== savedIdx) {
            proposalHydrating = true;
            await loadSlideIntoCanvas(savedIdx);
            proposalHydrating = false;
          }
          canvas.setZoom(prevZoom);
          canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });
          canvas.renderAll();

          const outSlides = slides.map((s, idx) => {
            const clean = Object.assign({}, s);
            delete clean._propKey;
            clean.uid = clean.uid || ('studio_prop_' + Date.now().toString(36) + '_' + idx + '_' + Math.random().toString(36).slice(2, 5));
            clean.type = clean.type || 'studio_slide';
            clean.enabled = clean.enabled !== false;
            clean.vehicle_id = clean.vehicle_id || proposalDefaultVehicleId;
            clean.layout = 'canvas_16_9';
            clean.title = clean.title || `Lâmina ${idx + 1}`;
            clean.photos = clean.preview_image ? [clean.preview_image] : (Array.isArray(clean.photos) ? clean.photos : []);
            return clean;
          });

          setStatus('Alterações aplicadas!');
          window.parent.postMessage({
            type: 'STUDIO_PROPOSAL_SAVE',
            slides: outSlides,
          }, window.location.origin);
        } catch (err) {
          setStatus('Erro ao aplicar: ' + err.message);
        } finally {
          applyBtn.disabled = false;
        }
      });
    }

    // Marca slide ativo como editado apenas em alterações reais do usuário
    ['object:modified', 'object:added', 'object:removed', 'text:changed'].forEach((ev) => {
      canvas.on(ev, () => {
        if (isLoadingSlideCanvas) return;
        markActiveProposalSlideDirty();
      });
    });
    document.addEventListener('click', (e) => {
      if (isLoadingSlideCanvas) return;
      if (e.target && e.target.closest('#objPropsBox button, #btnClearBg')) {
        markActiveProposalSlideDirty();
      }
    });
    document.addEventListener('input', (e) => {
      if (e.target && e.target.closest('aside, .toolbar, .inspector')) {
        markActiveProposalSlideDirty();
      }
    });
    document.addEventListener('change', (e) => {
      if (e.target && e.target.closest('aside, .toolbar, .inspector, .topbar')) {
        markActiveProposalSlideDirty();
      }
    });

    window.addEventListener('message', async (event) => {
      if (event.origin !== window.location.origin) return;
      const msg = event.data;
      if (!msg || msg.type !== 'STUDIO_PROPOSAL_INIT') return;

      proposalDefaultVehicleId = msg.defaultVehicleId || null;
      proposalInitialMap.clear();
      proposalDirtyKeys.clear();

      const incoming = Array.isArray(msg.slides) ? JSON.parse(JSON.stringify(msg.slides)) : [];
      slides = incoming.length ? incoming : [makeDefaultSlide(0, null, 'Lâmina 1')];

      slides.forEach((s, idx) => {
        // Evita fundo duplicado com texto chapado quando já existe canvas_json editável
        if (s.canvas_json && typeof s.canvas_json === 'object' && s.background_image && s.preview_image && s.background_image === s.preview_image) {
          s.background_image = null;
        }
        const key = ensurePropKey(s, idx);
        proposalInitialMap.set(key, {
          title: s.title || '',
          bg: s.background_image || '',
          jsonStr: JSON.stringify(s.canvas_json || null),
        });
      });

      const startIdx = Math.max(0, Math.min(slides.length - 1, Number(msg.activeIndex) || 0));
      const badge = document.getElementById('proposalModeBadge');
      if (badge && msg.proposalTitle) {
        badge.textContent = `Proposta: ${msg.proposalTitle} (não altera o plano original)`;
      }

      proposalHydrating = true;
      renderThumbnails();
      await ensureStudioFontsLoaded();
      await loadSlideIntoCanvas(startIdx);
      proposalHydrating = false;
      scaleCanvasToFit();
      setStatus('Edite à vontade — alterações valem somente para esta proposta.');
    });

    ensureStudioFontsLoaded().then(() => {
      window.parent.postMessage({ type: 'STUDIO_PROPOSAL_READY' }, window.location.origin);
    });
  }

  window.addEventListener('resize', scaleCanvasToFit);
  scaleCanvasToFit();
  if (IS_PROPOSAL_MODE) {
    initProposalStudioMode();
  } else {
    ensureStudioFontsLoaded().then(() => loadProductSlides(currentProduct));
  }

  // === PPTist Entrega 1: Toolbar, Context Menu, Atalhos, Zoom e Reordenação de Lâminas ===
  (function initPptistEntrega1() {
    let studioClipboard = null;
    const ctxMenu = document.getElementById('studioCtxMenu');
    const zoomLabel = document.getElementById('tbZoomLabel');
    const lockBtn = document.getElementById('tbLock');
    const ctxLockLabel = document.getElementById('ctxLockLabel');

    function updateZoomBadge() {
      if (!zoomLabel) return;
      const pct = Math.round((canvas.getZoom() || 1) * 100);
      zoomLabel.textContent = pct + '%';
    }

    function setManualZoom(nextZoom) {
      const z = Math.max(0.25, Math.min(2.0, Number(nextZoom) || 1));
      canvas.setZoom(z);
      canvas.setDimensions({ width: Math.round(W * z), height: Math.round(H * z) });
      canvas.renderAll();
      updateZoomBadge();
    }

    function isObjLocked(obj) {
      return Boolean(obj && obj.lockMovementX && obj.lockMovementY);
    }

    function updateLockUi() {
      const obj = canvas.getActiveObject();
      const locked = isObjLocked(obj);
      if (lockBtn) {
        lockBtn.classList.toggle('active', locked);
        lockBtn.title = locked ? 'Desbloquear elemento' : 'Bloquear elemento';
        lockBtn.innerHTML = locked
          ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>'
          : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.4-2"/></svg>';
      }
      if (ctxLockLabel) {
        ctxLockLabel.textContent = locked ? 'Desbloquear' : 'Bloquear';
      }
    }

    function toggleLockActive() {
      const obj = canvas.getActiveObject();
      if (!obj) return;
      const next = !isObjLocked(obj);
      obj.set({
        lockMovementX: next,
        lockMovementY: next,
        lockScalingX: next,
        lockScalingY: next,
        lockRotation: next,
        hasControls: !next,
        editable: !next,
      });
      canvas.renderAll();
      updateLockUi();
      if (typeof captureHistoryState === 'function') captureHistoryState();
    }

    function copyActive() {
      const obj = canvas.getActiveObject();
      if (!obj) return;
      obj.clone((cloned) => {
        studioClipboard = cloned;
        setStatus('Elemento copiado.');
      });
    }

    function pasteClipboard() {
      if (!studioClipboard) return;
      studioClipboard.clone((clonedObj) => {
        canvas.discardActiveObject();
        clonedObj.set({
          left: (clonedObj.left || 0) + 24,
          top: (clonedObj.top || 0) + 24,
          evented: true,
          selectable: true,
        });
        if (clonedObj.type === 'activeSelection') {
          clonedObj.canvas = canvas;
          clonedObj.forEachObject((o) => canvas.add(o));
          clonedObj.setCoords();
        } else {
          canvas.add(clonedObj);
        }
        studioClipboard.top = (studioClipboard.top || 0) + 24;
        studioClipboard.left = (studioClipboard.left || 0) + 24;
        canvas.setActiveObject(clonedObj);
        canvas.requestRenderAll();
        syncInspectorFromActive();
        if (typeof captureHistoryState === 'function') captureHistoryState();
      });
    }

    function duplicateActive() {
      const obj = canvas.getActiveObject();
      if (!obj) return;
      obj.clone((clonedObj) => {
        canvas.discardActiveObject();
        clonedObj.set({
          left: (clonedObj.left || 0) + 24,
          top: (clonedObj.top || 0) + 24,
          evented: true,
          selectable: true,
        });
        if (clonedObj.type === 'activeSelection') {
          clonedObj.canvas = canvas;
          clonedObj.forEachObject((o) => canvas.add(o));
          clonedObj.setCoords();
        } else {
          canvas.add(clonedObj);
        }
        canvas.setActiveObject(clonedObj);
        canvas.requestRenderAll();
        syncInspectorFromActive();
        if (typeof captureHistoryState === 'function') captureHistoryState();
      });
    }

    function deleteActiveSelection() {
      const active = canvas.getActiveObject();
      if (!active || isObjLocked(active)) return;
      if (active.type === 'activeSelection') {
        active.forEachObject((o) => {
          if (!isObjLocked(o)) canvas.remove(o);
        });
      } else {
        canvas.remove(active);
      }
      canvas.discardActiveObject();
      canvas.requestRenderAll();
      syncInspectorFromActive();
      if (typeof captureHistoryState === 'function') captureHistoryState();
    }

    function alignActive(mode) {
      const obj = canvas.getActiveObject();
      if (!obj || isObjLocked(obj)) return;
      const bw = obj.getScaledWidth();
      const bh = obj.getScaledHeight();
      if (mode === 'left') obj.set('left', 0);
      if (mode === 'centerH') obj.set('left', Math.round((W - bw) / 2));
      if (mode === 'right') obj.set('left', Math.round(W - bw));
      if (mode === 'top') obj.set('top', 0);
      if (mode === 'centerV') obj.set('top', Math.round((H - bh) / 2));
      if (mode === 'bottom') obj.set('top', Math.round(H - bh));
      obj.setCoords();
      canvas.requestRenderAll();
      if (typeof captureHistoryState === 'function') captureHistoryState();
    }

    // Toolbar listeners
    document.getElementById('tbUndo')?.addEventListener('click', () => {
      if (typeof undoLastChange === 'function') undoLastChange();
    });
    document.getElementById('tbRedo')?.addEventListener('click', () => {
      if (typeof redoLastChange === 'function') redoLastChange();
    });
    document.getElementById('tbDuplicate')?.addEventListener('click', duplicateActive);
    lockBtn?.addEventListener('click', toggleLockActive);

    document.querySelectorAll('#pptistToolbar [data-align]').forEach((btn) => {
      btn.addEventListener('click', () => alignActive(btn.dataset.align));
    });

    document.getElementById('tbZoomOut')?.addEventListener('click', () => setManualZoom((canvas.getZoom() || 1) - 0.1));
    document.getElementById('tbZoomIn')?.addEventListener('click', () => setManualZoom((canvas.getZoom() || 1) + 0.1));
    document.getElementById('tbZoomFit')?.addEventListener('click', () => {
      if (typeof scaleCanvasToFit === 'function') scaleCanvasToFit();
      updateZoomBadge();
    });
    zoomLabel?.addEventListener('click', () => {
      if (typeof scaleCanvasToFit === 'function') scaleCanvasToFit();
      updateZoomBadge();
    });

    canvas.on('selection:created', updateLockUi);
    canvas.on('selection:updated', updateLockUi);
    canvas.on('selection:cleared', updateLockUi);

    // Context Menu (botão direito no palco)
    function hideCtxMenu() {
      if (ctxMenu) ctxMenu.style.display = 'none';
    }
    const wrap = document.querySelector('.canvas-frame-wrap');
    if (wrap && ctxMenu) {
      wrap.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        const target = canvas.findTarget(e, false);
        if (target) {
          canvas.setActiveObject(target);
          canvas.requestRenderAll();
          syncInspectorFromActive();
        }
        updateLockUi();
        ctxMenu.style.display = 'block';
        const mw = ctxMenu.offsetWidth || 195;
        const mh = ctxMenu.offsetHeight || 220;
        const x = Math.min(window.innerWidth - mw - 8, e.clientX);
        const y = Math.min(window.innerHeight - mh - 8, e.clientY);
        ctxMenu.style.left = Math.max(8, x) + 'px';
        ctxMenu.style.top = Math.max(8, y) + 'px';
      });

      ctxMenu.querySelectorAll('[data-ctx]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const act = btn.dataset.ctx;
          hideCtxMenu();
          const obj = canvas.getActiveObject();
          if (act === 'copy') copyActive();
          else if (btn.dataset.align) {
            const mode = btn.dataset.align;
            if (obj && !(obj.lockMovementX && obj.lockMovementY)) {
              const bw = obj.getScaledWidth();
              const bh = obj.getScaledHeight();
              if (mode === 'centerH') obj.set('left', Math.round((W - bw) / 2));
              if (mode === 'centerV') obj.set('top', Math.round((H - bh) / 2));
              obj.setCoords();
              canvas.requestRenderAll();
              if (typeof captureHistoryState === 'function') captureHistoryState();
            }
          }
          else if (act === 'paste') pasteClipboard();
          else if (act === 'duplicate') duplicateActive();
          else if (act === 'front' && obj) { obj.bringToFront(); canvas.requestRenderAll(); }
          else if (act === 'back' && obj) { obj.sendToBack(); canvas.requestRenderAll(); }
          else if (act === 'lock') toggleLockActive();
          else if (act === 'delete') deleteActiveSelection();
        });
      });

      document.addEventListener('click', (e) => {
        if (!ctxMenu.contains(e.target)) hideCtxMenu();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') hideCtxMenu();
      });
    }

    // Atalhos de teclado estilo PPTist
    document.addEventListener('keydown', (e) => {
      const activeTag = document.activeElement?.tagName || '';
      const activeObj = canvas.getActiveObject();
      const isEditingText = Boolean(activeObj && activeObj.isEditing);
      if (['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag) || isEditingText) return;

      const isMod = e.ctrlKey || e.metaKey;
      const k = (e.key || '').toLowerCase();

      if (isMod && k === 'c') {
        e.preventDefault();
        copyActive();
      } else if (isMod && k === 'v') {
        e.preventDefault();
        pasteClipboard();
      } else if (isMod && k === 'd') {
        e.preventDefault();
        duplicateActive();
      } else if (isMod && k === 'a') {
        e.preventDefault();
        const objs = canvas.getObjects().filter((o) => o.selectable && !o.excludeFromExport);
        if (objs.length) {
          const sel = new fabric.ActiveSelection(objs, { canvas });
          canvas.setActiveObject(sel);
          canvas.requestRenderAll();
        }
      } else if (['arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k) && activeObj && !isObjLocked(activeObj)) {
        e.preventDefault();
        const step = e.shiftKey ? 10 : 1;
        if (k === 'arrowup') activeObj.top -= step;
        if (k === 'arrowdown') activeObj.top += step;
        if (k === 'arrowleft') activeObj.left -= step;
        if (k === 'arrowright') activeObj.left += step;
        activeObj.setCoords();
        canvas.requestRenderAll();
      }
    });

    // Reordenação de lâminas por Drag & Drop nas miniaturas
    let dragFromIdx = null;
    function bindSlideThumbDrag() {
      const list = document.getElementById('slidesList');
      if (!list) return;
      list.querySelectorAll('[data-sidx]').forEach((el) => {
        el.setAttribute('draggable', 'true');
        el.addEventListener('dragstart', (e) => {
          dragFromIdx = Number(el.dataset.sidx);
          el.classList.add('dragging');
          if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
        });
        el.addEventListener('dragend', () => {
          el.classList.remove('dragging');
          list.querySelectorAll('.drag-over').forEach((x) => x.classList.remove('drag-over'));
        });
        el.addEventListener('dragover', (e) => {
          e.preventDefault();
          el.classList.add('drag-over');
        });
        el.addEventListener('dragleave', () => {
          el.classList.remove('drag-over');
        });
        el.addEventListener('drop', (e) => {
          e.preventDefault();
          el.classList.remove('drag-over');
          const toIdx = Number(el.dataset.sidx);
          if (dragFromIdx === null || dragFromIdx === toIdx) return;
          snapshotCurrentSlide();
          const moved = slides.splice(dragFromIdx, 1)[0];
          slides.splice(toIdx, 0, moved);
          let nextActive = activeIdx;
          if (activeIdx === dragFromIdx) nextActive = toIdx;
          else if (dragFromIdx < activeIdx && toIdx >= activeIdx) nextActive--;
          else if (dragFromIdx > activeIdx && toIdx <= activeIdx) nextActive++;
          dragFromIdx = null;
          loadSlideIntoCanvas(nextActive);
        });
      });
    }

    const origRenderThumbs = renderThumbnails;
    renderThumbnails = function () {
      origRenderThumbs();
      bindSlideThumbDrag();
    };
    bindSlideThumbDrag();

    window.addEventListener('resize', () => setTimeout(updateZoomBadge, 60));
    setTimeout(updateZoomBadge, 250);
  })();

  // === PPTist v2: Formas, Alinhamento Justificado, Swatches & Camadas ===
  (function initPptistV2() {
    const shapePopover = document.getElementById('shapePopover');
    document.getElementById('tbShapeToggle')?.addEventListener('click', (e) => {
      e.stopPropagation();
      shapePopover?.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (shapePopover && !shapePopover.contains(e.target) && !e.target.closest('#tbShapeToggle')) {
        shapePopover.classList.remove('open');
      }
    });

    document.querySelectorAll('[data-shape]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const kind = btn.dataset.shape;
        shapePopover?.classList.remove('open');
        let created = null;
        if (kind === 'rect' || kind === 'round') {
          created = new fabric.Rect({
            left: 140,
            top: 200,
            width: 380,
            height: 76,
            rx: kind === 'round' ? 16 : 0,
            ry: kind === 'round' ? 16 : 0,
            fill: '#ec1e79',
          });
        } else if (kind === 'circle') {
          created = new fabric.Ellipse({
            left: 220,
            top: 180,
            rx: 90,
            ry: 90,
            fill: '#f97316',
          });
        } else if (kind === 'line') {
          created = new fabric.Rect({
            left: 120,
            top: 260,
            width: 460,
            height: 6,
            rx: 3,
            ry: 3,
            fill: '#ffffff',
          });
        }
        if (created) {
          canvas.add(created);
          canvas.setActiveObject(created);
          canvas.requestRenderAll();
          syncInspectorFromActive();
          if (typeof captureHistoryState === 'function') captureHistoryState();
        }
      });
    });
    document.getElementById('tbAddImage')?.addEventListener('click', () => {
      document.getElementById('imgUploadInput')?.click();
    });

    function applyTextAlignAll(alignVal) {
      const obj = canvas.getActiveObject();
      if (!obj) return;
      if (obj.type === 'activeSelection') {
        obj.forEachObject((o) => { if ('textAlign' in o) o.set('textAlign', alignVal); });
      } else if ('textAlign' in obj) {
        obj.set('textAlign', alignVal);
      }
      const sel = document.getElementById('objTextAlign');
      if (sel) sel.value = alignVal;
      document.querySelectorAll('[data-talign]').forEach((b) => {
        b.classList.toggle('active', b.dataset.talign === alignVal);
      });
      canvas.requestRenderAll();
      if (typeof captureHistoryState === 'function') captureHistoryState();
    }

    document.querySelectorAll('[data-talign]').forEach((btn) => {
      btn.addEventListener('click', () => applyTextAlignAll(btn.dataset.talign));
    });

    document.querySelectorAll('#bgSwatches [data-bg]').forEach((dot) => {
      dot.addEventListener('click', () => {
        const hex = dot.dataset.bg;
        const inp = document.getElementById('slideBgColor');
        if (inp) inp.value = hex;
        canvas.backgroundColor = hex;
        canvas.requestRenderAll();
        if (typeof captureHistoryState === 'function') captureHistoryState();
      });
    });

    function renderLayersList() {
      const box = document.getElementById('layersList');
      if (!box) return;
      const objs = canvas.getObjects().filter((o) => !o.excludeFromExport);
      const active = canvas.getActiveObject();
      const reversed = objs.map((obj, idx) => ({ obj, idx })).reverse();

      if (!reversed.length) {
        box.innerHTML = '<div class="layers-empty">Nenhum elemento nesta lâmina.</div>';
        return;
      }

      const escHtml = (str) => String(str || '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
      const icoEye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
      const icoEyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.9 4.2A10.9 10.9 0 0 1 12 4c6.5 0 10 8 10 8a18.5 18.5 0 0 1-2.2 3.2"/><path d="M6.6 6.6A18.7 18.7 0 0 0 2 12s3.5 8 10 8a10.4 10.4 0 0 0 5.4-1.6"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';
      const icoLocked = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';
      const icoUnlocked = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.4-2"/></svg>';
      const icoUp = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m18 15-6-6-6 6"/></svg>';
      const icoDown = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg>';

      box.innerHTML = reversed.map(({ obj, idx }) => {
        const isSel = obj === active;
        const locked = Boolean(obj.lockMovementX && obj.lockMovementY);
        const hidden = obj.visible === false;
        const label = obj.text
          ? obj.text.replace(/\s+/g, ' ').trim().slice(0, 22)
          : (obj.studioTable ? ('Tabela ' + obj.studioTable.rows + '×' + obj.studioTable.cols) : (obj.type === 'image' ? 'Imagem' : (obj.type === 'ellipse' ? 'Círculo' : (obj.type === 'rect' ? 'Forma' : (obj.type || 'Elemento')))));
        return `
          <div class="layer-row ${isSel ? 'selected' : ''}" data-lidx="${idx}">
            <span class="layer-name">${escHtml(label || 'Elemento')}</span>
            <span class="layer-actions">
              <button type="button" class="layer-btn ${hidden ? 'on' : ''}" data-lact="vis" data-lidx="${idx}" title="Ocultar/Mostrar">${hidden ? icoEyeOff : icoEye}</button>
              <button type="button" class="layer-btn ${locked ? 'on' : ''}" data-lact="lock" data-lidx="${idx}" title="Bloquear/Desbloquear">${locked ? icoLocked : icoUnlocked}</button>
              <button type="button" class="layer-btn" data-lact="up" data-lidx="${idx}" title="Subir camada">${icoUp}</button>
              <button type="button" class="layer-btn" data-lact="down" data-lidx="${idx}" title="Descer camada">${icoDown}</button>
            </span>
          </div>
        `;
      }).join('');

      box.querySelectorAll('.layer-row').forEach((row) => {
        row.addEventListener('click', (e) => {
          if (e.target.closest('[data-lact]')) return;
          const idx = Number(row.dataset.lidx);
          const target = objs[idx];
          if (target) {
            canvas.setActiveObject(target);
            canvas.requestRenderAll();
            syncInspectorFromActive();
            renderLayersList();
          }
        });
      });

      box.querySelectorAll('[data-lact]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const act = btn.dataset.lact;
          const idx = Number(btn.dataset.lidx);
          const target = objs[idx];
          if (!target) return;
          if (act === 'vis') {
            target.set('visible', target.visible === false ? true : false);
          } else if (act === 'lock') {
            const next = !(target.lockMovementX && target.lockMovementY);
            target.set({
              lockMovementX: next, lockMovementY: next,
              lockScalingX: next, lockScalingY: next,
              lockRotation: next, hasControls: !next, editable: !next,
            });
          } else if (act === 'up') {
            target.bringForward();
          } else if (act === 'down') {
            target.sendBackwards();
          }
          canvas.requestRenderAll();
          renderLayersList();
          if (typeof captureHistoryState === 'function') captureHistoryState();
        });
      });
    }

    const origSync = syncInspectorFromActive;
    syncInspectorFromActive = function () {
      origSync();
      const obj = canvas.getActiveObject();
      const curAlign = obj?.textAlign || '';
      document.querySelectorAll('[data-talign]').forEach((b) => {
        b.classList.toggle('active', Boolean(curAlign) && b.dataset.talign === curAlign);
      });
      renderLayersList();
    };

    ['object:added', 'object:removed', 'object:modified', 'selection:created', 'selection:updated', 'selection:cleared'].forEach((ev) => {
      canvas.on(ev, renderLayersList);
    });
    setTimeout(renderLayersList, 300);
  })();

  // === Troca de abas do inspetor lateral ===
  (function initInspectorTabs() {
    const btns = document.querySelectorAll('#inspectorTabs [data-itab]');
    const panes = {
      element: document.getElementById('pane-element'),
      design: document.getElementById('pane-design'),
      layers: document.getElementById('pane-layers'),
    };
    function activateTab(tabName) {
      btns.forEach((b) => b.classList.toggle('active', b.dataset.itab === tabName));
      Object.entries(panes).forEach(([k, el]) => {
        if (el) el.classList.toggle('active', k === tabName);
      });
    }
    btns.forEach((b) => b.addEventListener('click', () => activateTab(b.dataset.itab)));
    canvas.on('selection:created', () => activateTab('element'));
    canvas.on('selection:updated', () => activateTab('element'));
  })();

  // === PPTist Tables: Criação, Estilo, Edição de Células e Redimensionamento Limpo ===
  (function initStudioTables() {
    const origGroupToObj = fabric.Group.prototype.toObject;
    fabric.Group.prototype.toObject = function (propsToInclude) {
      return origGroupToObj.call(this, (propsToInclude || []).concat(['studioTable']));
    };

    const tablePopover = document.getElementById('tablePopover');
    const pickerEl = document.getElementById('tblGridPicker');
    const pickerLabel = document.getElementById('tblPickerLabel');
    const tablePropsBox = document.getElementById('tablePropsBox');
    const objPropsBox = document.getElementById('objPropsBox');
    const modal = document.getElementById('tableEditorModal');
    const editorGrid = document.getElementById('tblEditorGrid');

    let modalDraft = null;
    let modalTarget = null;

    function defaultTableData(rows, cols) {
      const out = [];
      for (let r = 0; r < rows; r++) {
        const row = [];
        for (let c = 0; c < cols; c++) {
          if (r === 0) row.push('Coluna ' + (c + 1));
          else row.push('Item ' + r + '.' + (c + 1));
        }
        out.push(row);
      }
      return out;
    }

    function normalizeTableCfg(raw) {
      const cfg = Object.assign({
        rows: 3,
        cols: 3,
        width: 780,
        rowHeight: 48,
        headerBg: '#5b117a',
        headerColor: '#ffffff',
        cellBg: '#ffffff',
        zebraBg: '#f3f4f6',
        textColor: '#1f2937',
        borderColor: '#cbd5e1',
        borderWidth: 1,
        fontSize: 16,
        fontFamily: 'Montserrat',
        textAlign: 'left',
        hasHeader: true,
        data: [],
      }, raw || {});

      cfg.rows = Math.max(1, Math.min(12, Number(cfg.rows) || 3));
      cfg.cols = Math.max(1, Math.min(8, Number(cfg.cols) || 3));
      cfg.width = Math.max(220, Math.min(1200, Number(cfg.width) || 780));
      cfg.rowHeight = Math.max(28, Math.min(140, Number(cfg.rowHeight) || 48));
      cfg.fontSize = Math.max(10, Math.min(48, Number(cfg.fontSize) || 16));
      cfg.borderWidth = Math.max(0, Math.min(6, Number(cfg.borderWidth ?? 1)));

      if (!Array.isArray(cfg.data)) cfg.data = [];
      while (cfg.data.length < cfg.rows) {
        cfg.data.push(new Array(cfg.cols).fill(''));
      }
      cfg.data = cfg.data.slice(0, cfg.rows).map((row) => {
        const arr = Array.isArray(row) ? row.slice(0, cfg.cols) : [];
        while (arr.length < cfg.cols) arr.push('');
        return arr.map((v) => String(v ?? ''));
      });
      return cfg;
    }

    function buildTableGroup(rawCfg, keepPosFrom) {
      const cfg = normalizeTableCfg(rawCfg);
      const colW = cfg.width / cfg.cols;
      const padX = 12;
      const padY = 8;

      const rowHeights = [];
      const textMatrix = [];

      for (let r = 0; r < cfg.rows; r++) {
        const isHeader = Boolean(cfg.hasHeader && r === 0);
        let maxH = cfg.rowHeight;
        const rowTexts = [];

        for (let c = 0; c < cfg.cols; c++) {
          const tb = new fabric.Textbox(cfg.data[r][c] || '', {
            width: Math.max(24, colW - padX * 2),
            fontFamily: cfg.fontFamily,
            fontSize: cfg.fontSize,
            fontWeight: isHeader ? '700' : '500',
            fill: isHeader ? cfg.headerColor : cfg.textColor,
            textAlign: cfg.textAlign || 'left',
            lineHeight: 1.18,
            splitByGrapheme: false,
            objectCaching: false,
          });
          tb.initDimensions();
          const needed = Math.ceil((tb.height || cfg.fontSize) + padY * 2);
          if (needed > maxH) maxH = needed;
          rowTexts.push(tb);
        }
        rowHeights.push(maxH);
        textMatrix.push(rowTexts);
      }

      cfg.rowHeights = rowHeights;
      const totalH = rowHeights.reduce((acc, h) => acc + h, 0);
      cfg.height = totalH;

      const items = [];
      let curY = 0;

      for (let r = 0; r < cfg.rows; r++) {
        const rh = rowHeights[r];
        const isHeader = Boolean(cfg.hasHeader && r === 0);
        const fill = isHeader ? cfg.headerBg : (r % 2 === 0 ? cfg.zebraBg : cfg.cellBg);

        for (let c = 0; c < cfg.cols; c++) {
          const cellX = c * colW;
          items.push(new fabric.Rect({
            left: cellX,
            top: curY,
            width: colW,
            height: rh,
            fill: fill,
            stroke: cfg.borderColor,
            strokeWidth: cfg.borderWidth,
            strokeUniform: true,
            objectCaching: false,
          }));

          const tb = textMatrix[r][c];
          const tbH = tb.height || cfg.fontSize;
          tb.set({
            left: cellX + padX,
            top: curY + Math.max(padY, (rh - tbH) / 2),
          });
          items.push(tb);
        }
        curY += rh;
      }

      const group = new fabric.Group(items, {
        left: keepPosFrom ? keepPosFrom.left : Math.round((W - cfg.width) / 2),
        top: keepPosFrom ? keepPosFrom.top : Math.round((H - totalH) / 2),
        angle: keepPosFrom ? (keepPosFrom.angle || 0) : 0,
        opacity: keepPosFrom ? (keepPosFrom.opacity ?? 1) : 1,
        studioTable: JSON.parse(JSON.stringify(cfg)),
        objectCaching: false,
      });
      return group;
    }

    function replaceActiveTable(nextCfg, targetObj) {
      const old = targetObj || canvas.getActiveObject();
      if (!old || !old.studioTable) return null;
      const idx = canvas.getObjects().indexOf(old);
      const rebuilt = buildTableGroup(nextCfg, old);
      canvas.remove(old);
      if (idx >= 0) canvas.insertAt(rebuilt, idx, false);
      else canvas.add(rebuilt);
      canvas.setActiveObject(rebuilt);
      canvas.requestRenderAll();
      syncTableInspector();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      return rebuilt;
    }

    // Grade 6x6 na barra superior
    if (pickerEl) {
      pickerEl.innerHTML = '';
      const cells = [];
      for (let r = 1; r <= 6; r++) {
        for (let c = 1; c <= 6; c++) {
          const cell = document.createElement('div');
          cell.className = 'tbl-grid-cell';
          cell.dataset.r = String(r);
          cell.dataset.c = String(c);
          cell.addEventListener('mouseenter', () => {
            if (pickerLabel) pickerLabel.textContent = `Inserir tabela (${r} × ${c})`;
            cells.forEach((el) => {
              el.classList.toggle('hi', Number(el.dataset.r) <= r && Number(el.dataset.c) <= c);
            });
          });
          cell.addEventListener('click', () => {
            tablePopover?.classList.remove('open');
            const grp = buildTableGroup({
              rows: r,
              cols: c,
              data: defaultTableData(r, c),
            });
            canvas.add(grp);
            canvas.setActiveObject(grp);
            canvas.requestRenderAll();
            syncTableInspector();
            if (typeof captureHistoryState === 'function') captureHistoryState();
          });
          cells.push(cell);
          pickerEl.appendChild(cell);
        }
      }
    }

    document.getElementById('tbTableToggle')?.addEventListener('click', (e) => {
      e.stopPropagation();
      document.getElementById('shapePopover')?.classList.remove('open');
      tablePopover?.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (tablePopover && !tablePopover.contains(e.target) && !e.target.closest('#tbTableWrap')) {
        tablePopover.classList.remove('open');
      }
    });

    function syncTableInspector() {
      const obj = canvas.getActiveObject();
      const isTable = Boolean(obj && obj.studioTable);
      if (tablePropsBox) tablePropsBox.style.display = isTable ? '' : 'none';
      if (objPropsBox) objPropsBox.style.display = isTable ? 'none' : '';
      if (!isTable) return;

      const cfg = normalizeTableCfg(obj.studioTable);
      const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
      setVal('tblHeaderBg', cfg.headerBg);
      setVal('tblHeaderColor', cfg.headerColor);
      setVal('tblCellBg', cfg.cellBg);
      setVal('tblZebraBg', cfg.zebraBg);
      setVal('tblTextColor', cfg.textColor);
      setVal('tblBorderColor', cfg.borderColor);
      setVal('tblFontFamily', cfg.fontFamily);
      setVal('tblFontSize', cfg.fontSize);
      setVal('tblTextAlign', cfg.textAlign);
      const hh = document.getElementById('tblHasHeader');
      if (hh) hh.checked = Boolean(cfg.hasHeader);
    }

    const origSyncTbl = syncInspectorFromActive;
    syncInspectorFromActive = function () {
      origSyncTbl();
      syncTableInspector();
    };

    // Listeners de estilo da tabela na aba Elemento
    const styleBindings = [
      ['tblHeaderBg', 'input', 'headerBg'],
      ['tblHeaderColor', 'input', 'headerColor'],
      ['tblCellBg', 'input', 'cellBg'],
      ['tblZebraBg', 'input', 'zebraBg'],
      ['tblTextColor', 'input', 'textColor'],
      ['tblBorderColor', 'input', 'borderColor'],
      ['tblFontFamily', 'change', 'fontFamily'],
      ['tblFontSize', 'input', 'fontSize'],
      ['tblTextAlign', 'change', 'textAlign'],
    ];
    styleBindings.forEach(([id, ev, prop]) => {
      document.getElementById(id)?.addEventListener(ev, (e) => {
        const obj = canvas.getActiveObject();
        if (!obj || !obj.studioTable) return;
        const cfg = normalizeTableCfg(obj.studioTable);
        cfg[prop] = prop === 'fontSize' ? (Number(e.target.value) || 16) : e.target.value;
        replaceActiveTable(cfg, obj);
      });
    });

    document.getElementById('tblHasHeader')?.addEventListener('change', (e) => {
      const obj = canvas.getActiveObject();
      if (!obj || !obj.studioTable) return;
      const cfg = normalizeTableCfg(obj.studioTable);
      cfg.hasHeader = Boolean(e.target.checked);
      replaceActiveTable(cfg, obj);
    });

    function mutateActiveTableDims(deltaR, deltaC) {
      const obj = canvas.getActiveObject();
      if (!obj || !obj.studioTable) return;
      const cfg = normalizeTableCfg(obj.studioTable);
      cfg.rows = Math.max(1, Math.min(12, cfg.rows + deltaR));
      cfg.cols = Math.max(1, Math.min(8, cfg.cols + deltaC));
      replaceActiveTable(cfg, obj);
    }

    document.getElementById('btnTblAddRow')?.addEventListener('click', () => mutateActiveTableDims(1, 0));
    document.getElementById('btnTblDelRow')?.addEventListener('click', () => mutateActiveTableDims(-1, 0));
    document.getElementById('btnTblAddCol')?.addEventListener('click', () => mutateActiveTableDims(0, 1));
    document.getElementById('btnTblDelCol')?.addEventListener('click', () => mutateActiveTableDims(0, -1));

    document.getElementById('btnTblBringFront')?.addEventListener('click', () => document.getElementById('btnBringFront')?.click());
    document.getElementById('btnTblSendBack')?.addEventListener('click', () => document.getElementById('btnSendBack')?.click());
    document.getElementById('btnTblDelObj')?.addEventListener('click', () => document.getElementById('btnDelObj')?.click());

    // Modal Editor de Células
    function renderModalGrid() {
      if (!editorGrid || !modalDraft) return;
      editorGrid.innerHTML = modalDraft.data.map((row, r) => {
        return '<tr>' + row.map((val, c) => {
          const safe = String(val ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
          return `<td><textarea data-mr="${r}" data-mc="${c}" rows="1">${safe}</textarea></td>`;
        }).join('') + '</tr>';
      }).join('');

      editorGrid.querySelectorAll('textarea').forEach((ta) => {
        ta.addEventListener('input', () => {
          const r = Number(ta.dataset.mr);
          const c = Number(ta.dataset.mc);
          if (modalDraft?.data?.[r]) modalDraft.data[r][c] = ta.value;
        });
      });
    }

    function openTableModal(targetObj) {
      const obj = targetObj || canvas.getActiveObject();
      if (!obj || !obj.studioTable) return;
      modalTarget = obj;
      modalDraft = normalizeTableCfg(JSON.parse(JSON.stringify(obj.studioTable)));
      renderModalGrid();
      modal?.classList.add('open');
    }

    function closeTableModal() {
      modal?.classList.remove('open');
      modalTarget = null;
      modalDraft = null;
    }

    document.getElementById('btnOpenTableEditor')?.addEventListener('click', () => openTableModal());
    document.getElementById('btnCloseTblModal')?.addEventListener('click', closeTableModal);
    document.getElementById('btnCancelTblModal')?.addEventListener('click', closeTableModal);
    document.getElementById('btnApplyTblModal')?.addEventListener('click', () => {
      if (modalTarget && modalDraft) {
        replaceActiveTable(modalDraft, modalTarget);
      }
      closeTableModal();
    });

    document.getElementById('btnModalAddRow')?.addEventListener('click', () => {
      if (!modalDraft) return;
      modalDraft.rows = Math.min(12, modalDraft.rows + 1);
      modalDraft = normalizeTableCfg(modalDraft);
      renderModalGrid();
    });
    document.getElementById('btnModalDelRow')?.addEventListener('click', () => {
      if (!modalDraft || modalDraft.rows <= 1) return;
      modalDraft.rows -= 1;
      modalDraft = normalizeTableCfg(modalDraft);
      renderModalGrid();
    });
    document.getElementById('btnModalAddCol')?.addEventListener('click', () => {
      if (!modalDraft) return;
      modalDraft.cols = Math.min(8, modalDraft.cols + 1);
      modalDraft = normalizeTableCfg(modalDraft);
      renderModalGrid();
    });
    document.getElementById('btnModalDelCol')?.addEventListener('click', () => {
      if (!modalDraft || modalDraft.cols <= 1) return;
      modalDraft.cols -= 1;
      modalDraft = normalizeTableCfg(modalDraft);
      renderModalGrid();
    });

    // Duplo clique no canvas abre o editor de células da tabela
    canvas.on('mouse:dblclick', (opt) => {
      const t = opt?.target;
      if (t && t.studioTable) {
        openTableModal(t);
      }
    });

    // Ao redimensionar tabela pelos cantos, reconstrói sem esticar a fonte
    canvas.on('object:modified', (opt) => {
      const t = opt?.target;
      if (!t || !t.studioTable) return;
      const sx = t.scaleX || 1;
      const sy = t.scaleY || 1;
      if (Math.abs(sx - 1) > 0.01 || Math.abs(sy - 1) > 0.01) {
        const cfg = normalizeTableCfg(t.studioTable);
        cfg.width = Math.max(220, Math.min(1200, Math.round((t.width || cfg.width) * sx)));
        cfg.rowHeight = Math.max(28, Math.min(140, Math.round(cfg.rowHeight * sy)));
        replaceActiveTable(cfg, t);
      }
    });
  })();
})();
