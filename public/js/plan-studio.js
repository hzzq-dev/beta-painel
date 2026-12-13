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

  // === Guard: evita falha em stylesToArray ao serializar textbox/i-text/text no Fabric ===
  (function __studioSafeTextToObjectPatch() {
    if (typeof fabric === 'undefined') return;
    [fabric.Textbox, fabric.IText, fabric.Text].forEach((Cls) => {
      if (!Cls || !Cls.prototype || typeof Cls.prototype.toObject !== 'function') return;
      if (Cls.prototype.__studioSafeToObj) return;
      const origToObject = Cls.prototype.toObject;
      Cls.prototype.toObject = function (propertiesToInclude) {
        try {
          prepareTextObjectForFabricSafe(this);
          return origToObject.call(this, propertiesToInclude);
        } catch (_) {
          const prevStyles = this.styles;
          try {
            this.styles = {};
            if (typeof this.initDimensions === 'function') this.initDimensions();
            return origToObject.call(this, propertiesToInclude);
          } catch (__) {
            this.styles = prevStyles || {};
            return {
              type: this.type || 'textbox',
              version: '5.3.0',
              left: Number(this.left) || 0,
              top: Number(this.top) || 0,
              width: Number(this.width) || 300,
              height: Number(this.height) || 60,
              scaleX: Number(this.scaleX) || 1,
              scaleY: Number(this.scaleY) || 1,
              angle: Number(this.angle) || 0,
              text: String(this.text ?? ''),
              fontFamily: this.fontFamily || 'Montserrat',
              fontSize: Number(this.fontSize) || 24,
              fill: this.fill || '#111827',
              styles: {},
            };
          }
        }
      };
      Cls.prototype.__studioSafeToObj = true;
    });
  })();
  function snapshotCurrentSlide() {
    try {

    const s = slides[activeIdx];
    if (!s) return;
    const prevZoom = canvas.getZoom();
    canvas.setZoom(1);
    canvas.setDimensions({ width: W, height: H });
    s.canvas_json = canvas.toJSON(['selectable', 'evented', 'editable', 'originX', 'originY', 'cropX', 'cropY', 'studioTable', 'studioLink', 'studioMask', 'studioShape', 'studioGroup', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']);
    canvas.setZoom(prevZoom);
    canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });
    } catch (_) {}
  }

  function syncFontFamilySelect(selectEl, rawFont) {
    if (!selectEl) return;
    Array.from(selectEl.querySelectorAll('option[data-temp-font="1"]')).forEach((el) => el.remove());
    const val = String(rawFont || '').trim();
    if (!val) return;

    const opts = Array.from(selectEl.options);
    const exact = opts.find((o) => o.value === val);
    if (exact) {
      selectEl.value = exact.value;
      return;
    }

    const primary = val.split(',')[0].replace(/["']/g, '').trim();
    if (primary) {
      const byPrimary = opts.find(
        (o) => o.value.split(',')[0].replace(/["']/g, '').trim().toLowerCase() === primary.toLowerCase()
      );
      if (byPrimary) {
        selectEl.value = byPrimary.value;
        return;
      }
    }

    const tempOpt = document.createElement('option');
    tempOpt.value = val;
    tempOpt.textContent = primary || val;
    tempOpt.dataset.tempFont = '1';
    selectEl.appendChild(tempOpt);
    selectEl.value = val;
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
        '400 17px Poppins',
        '700 17px Poppins',
        '400 17px Lato',
        '700 17px Lato',
        '400 17px Oswald',
        '700 17px Oswald',
        '400 17px "Playfair Display"',
        '700 17px "Playfair Display"',
        '400 17px "Open Sans"',
        '700 17px "Open Sans"',
        '400 17px Roboto',
        '700 17px Roboto',
        '400 17px Carlito',
        '700 17px Carlito',
        '400 17px Arimo',
        '700 17px Arimo',
        '400 17px Tinos',
        '700 17px Tinos',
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

  function sanitizeFabricTextStyles(textObj) {
    if (!textObj || typeof textObj !== 'object') return;
    const rawText = String(textObj.text ?? '');
    const lines = rawText.split(/\r?\n/);
    if (!textObj.styles || typeof textObj.styles !== 'object' || Array.isArray(textObj.styles)) {
      textObj.styles = {};
      return;
    }
    const cleanStyles = {};
    for (let lineIdx = 0; lineIdx < lines.length; lineIdx++) {
      const lineStr = lines[lineIdx] || '';
      const maxChars = Array.from(lineStr).length;
      const row = textObj.styles[lineIdx];
      if (!row || typeof row !== 'object' || Array.isArray(row)) continue;
      const cleanRow = {};
      Object.keys(row).forEach((chKey) => {
        const idx = Number(chKey);
        if (!Number.isInteger(idx) || idx < 0 || idx >= maxChars) return;
        const st = row[chKey];
        if (st && typeof st === 'object' && !Array.isArray(st)) {
          cleanRow[idx] = Object.assign({}, st);
        }
      });
      if (Object.keys(cleanRow).length > 0) {
        cleanStyles[lineIdx] = cleanRow;
      }
    }
    textObj.styles = cleanStyles;
  }

  function prepareTextObjectForFabricSafe(o) {
    if (!o || (o.type !== 'textbox' && o.type !== 'i-text' && o.type !== 'text')) return;
    if (typeof sanitizeFabricTextStyles === 'function') {
      sanitizeFabricTextStyles(o);
    }
    if (!o.styles || typeof o.styles !== 'object' || Array.isArray(o.styles)) {
      o.styles = {};
    }
    o.set({ objectCaching: false, dirty: true });
    if (typeof o.initDimensions === 'function') {
      try { o.initDimensions(); } catch (_) { o.styles = {}; }
    }
    if (typeof o.setCoords === 'function') {
      try { o.setCoords(); } catch (_) {}
    }
  }
  // === Corrige 'alphabetical' -> 'alphabetic' para evitar dezenas de milhares de warnings no Fabric ===
  (function __studioFixCanvasTextBaseline() {
    try {
      if (typeof CanvasRenderingContext2D === 'undefined') return;
      const desc = Object.getOwnPropertyDescriptor(CanvasRenderingContext2D.prototype, 'textBaseline');
      if (!desc || typeof desc.set !== 'function' || desc.set.__studioPatched) return;
      const origSet = desc.set;
      const patchedSet = function (val) {
        const nextVal = (val === 'alphabetical') ? 'alphabetic' : val;
        return origSet.call(this, nextVal);
      };
      patchedSet.__studioPatched = true;
      Object.defineProperty(CanvasRenderingContext2D.prototype, 'textBaseline', Object.assign({}, desc, {
        set: patchedSet,
      }));
    } catch (_) {}
  })();
  function reflowAllTextObjects() {
    const objs = (typeof canvas !== 'undefined' && canvas && typeof canvas.getObjects === 'function')
      ? canvas.getObjects()
      : [];

    objs.forEach((o) => {
      if (!o || (o.type !== 'textbox' && o.type !== 'i-text' && o.type !== 'text')) return;
      try {
        if (typeof sanitizeFabricTextStyles === 'function') sanitizeFabricTextStyles(o);
        if (!o.styles || typeof o.styles !== 'object' || Array.isArray(o.styles)) o.styles = {};
        if (typeof o.initDimensions === 'function') o.initDimensions();
        if (typeof o.setCoords === 'function') o.setCoords();
      } catch (_) {
        try {
          o.styles = {};
          if (typeof o.initDimensions === 'function') o.initDimensions();
          if (typeof o.setCoords === 'function') o.setCoords();
        } catch (__) {}
      }
    });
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
        const aspect = imgW / Math.max(1, imgH);
        const uniformScale = Math.max(W / imgW, H / imgH);
        const scaleX = uniformScale;
        const scaleY = uniformScale;
        const scaledW = imgW * scaleX;
        const scaledH = imgH * scaleY;
        img.set({
          scaleX: scaleX,
          scaleY: scaleY,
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
    const notesElLoad = document.getElementById('slideNotesInput');
    if (notesElLoad) notesElLoad.value = s.notes || '';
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
        try {
          if (s.background_image) {
            await applyBackgroundImageToCanvas(s.background_image);
          }
        } catch (_) {}
        if (mySeq !== canvasLoadSeq) return;
        try {
          if (typeof window.__studioRebuildImportedTables === 'function') window.__studioRebuildImportedTables();
        } catch (_) {}
        try {
          if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
          }
          reflowAllTextObjects();
        } catch (_) {}
        try {
          canvas.setZoom(prevZoom);
          canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });
          canvas.renderAll();
        } catch (_) {}
        try {
          syncInspectorFromActive();
        } catch (_) {}
        try {
          renderThumbnails();
        } catch (_) {}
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
                const cleanW = Math.max(40, Math.min(W - 24, Math.round(rawW)));
                const cleanFontSize = (o.type === 'i-text' && Math.abs(sy - 1) > 0.08)
                  ? Math.max(12, Math.min(120, Math.round((o.fontSize || 28) * sy)))
                  : (o.fontSize || 28);
                const normalizedText = String(o.text || '').replace(/(^|\n)(\s*)Ø(\s+)/g, '$1$2➢$3');
                const tb = new fabric.Textbox(normalizedText, {
                  originX: o.originX || 'left',
                  originY: o.originY || 'top',
                  left: o.left ?? 80,
                  top: o.top ?? 80,
                  width: cleanW,
                  fontFamily: o.fontFamily || 'Montserrat',
                  fontSize: cleanFontSize,
                  fontWeight: o.fontWeight || 'normal',
                  fontStyle: o.fontStyle || 'normal',
                  fill: o.fill || '#ffffff',
                  backgroundColor: o.backgroundColor || '',
                  textBackgroundColor: o.textBackgroundColor || '',
                  textAlign: o.textAlign || 'left',
                  charSpacing: o.charSpacing || 0,
                  lineHeight: o.lineHeight || 1.16,
                  angle: o.angle || 0,
                  flipX: Boolean(o.flipX),
                  flipY: Boolean(o.flipY),
                  visible: o.visible !== false,
                  opacity: o.opacity ?? 1,
                  shadow: o.shadow ? new fabric.Shadow(o.shadow) : null,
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
                o.set({
  selectable: true,
  evented: true,
  scaleX: typeof o.scaleX === 'number' ? o.scaleX : 1,
  scaleY: typeof o.scaleY === 'number' ? o.scaleY : 1,
  cropX: typeof o.cropX === 'number' ? o.cropX : 0,
  cropY: typeof o.cropY === 'number' ? o.cropY : 0,
});
                if (o.type === 'image' && o.studioMask && o.studioMask !== 'none' && typeof applyImageMask === 'function') {
                  applyImageMask(o, o.studioMask, true);
                } else if (o.type === 'group' && !o.studioTable && typeof o.getObjects === 'function') {
                  const rehydrateGroupMasks = (grp) => {
                    grp.getObjects().forEach((ch) => {
                      if (ch.type === 'image' && ch.studioMask && ch.studioMask !== 'none' && typeof applyImageMask === 'function') {
                        applyImageMask(ch, ch.studioMask, true);
                      } else if (ch.type === 'group' && !ch.studioTable && typeof ch.getObjects === 'function') {
                        rehydrateGroupMasks(ch);
                      }
                    });
                  };
                  rehydrateGroupMasks(o);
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
      const borderBoxEmpty = document.getElementById('objBorderBox');
      if (borderBoxEmpty) borderBoxEmpty.style.display = 'none';
      const opElEmpty = document.getElementById('objOpacity');
      const opValEmpty = document.getElementById('objOpacityVal');
      if (opElEmpty) opElEmpty.value = 100;
      if (opValEmpty) opValEmpty.textContent = '100%';
      const shChkEmpty = document.getElementById('objShadowEnabled');
      const shCtrlsEmpty = document.getElementById('objShadowControls');
      if (shChkEmpty) shChkEmpty.checked = false;
      if (shCtrlsEmpty) shCtrlsEmpty.style.display = 'none';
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
    if (eff.fontFamily && fontFamily) syncFontFamilySelect(fontFamily, eff.fontFamily);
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

    // Opacidade
    const opPct = Math.round(Math.max(0, Math.min(1, Number(obj.opacity ?? 1))) * 100);
    const opEl = document.getElementById('objOpacity');
    const opVal = document.getElementById('objOpacityVal');
    if (opEl && document.activeElement !== opEl) opEl.value = opPct;
    if (opVal) opVal.textContent = opPct + '%';

    // Borda (formas e imagens)
    const isShapeOrImg = ['rect', 'ellipse', 'circle', 'triangle', 'polygon', 'image'].includes(obj.type);
    const borderBox = document.getElementById('objBorderBox');
    if (borderBox) borderBox.style.display = isShapeOrImg ? 'flex' : 'none';
    if (isShapeOrImg) {
      const sw = Math.max(0, Math.round(Number(obj.strokeWidth ?? 0)));
      const sColorHex = normalizeHexColor(obj.stroke) || '#ffffff';
      const swEl = document.getElementById('objStrokeWidth');
      const scEl = document.getElementById('objStrokeColor');
      const shHint = document.getElementById('objStrokeHint');
      if (swEl && document.activeElement !== swEl) swEl.value = obj.stroke ? sw : 0;
      if (scEl && document.activeElement !== scEl) scEl.value = sColorHex;
      if (shHint) shHint.textContent = (obj.stroke && sw > 0) ? (sw + ' px') : 'Sem borda';
    }

    // Sombra projetada (textos, formas e imagens)
    const shObj = (obj.shadow && typeof obj.shadow === 'object') ? obj.shadow : null;
    const shChk = document.getElementById('objShadowEnabled');
    const shCtrls = document.getElementById('objShadowControls');
    if (shChk) shChk.checked = Boolean(shObj);
    if (shCtrls) shCtrls.style.display = shObj ? 'flex' : 'none';
    if (shObj) {
      const shCol = document.getElementById('objShadowColor');
      const shBlur = document.getElementById('objShadowBlur');
      const shX = document.getElementById('objShadowX');
      const shY = document.getElementById('objShadowY');
      const shHex = normalizeHexColor(shObj.color) || '#000000';
      if (shCol && document.activeElement !== shCol) shCol.value = shHex;
      if (shBlur && document.activeElement !== shBlur) shBlur.value = Math.round(Number(shObj.blur ?? 12));
      if (shX && document.activeElement !== shX) shX.value = Math.round(Number(shObj.offsetX ?? 0));
      if (shY && document.activeElement !== shY) shY.value = Math.round(Number(shObj.offsetY ?? 6));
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

  // === Controles de Opacidade, Borda e Sombra ===
  const objOpacityEl = document.getElementById('objOpacity');
  objOpacityEl?.addEventListener('input', (e) => {
    const obj = canvas.getActiveObject();
    if (!obj) return;
    const pct = Math.max(0, Math.min(100, Number(e.target.value) || 0));
    obj.set('opacity', Number((pct / 100).toFixed(2)));
    const lbl = document.getElementById('objOpacityVal');
    if (lbl) lbl.textContent = pct + '%';
    canvas.requestRenderAll();
  });
  objOpacityEl?.addEventListener('change', () => {
    if (typeof captureHistoryState === 'function') captureHistoryState();
  });

  function applyBorderFromInspector(recordHistory) {
    const obj = canvas.getActiveObject();
    if (!obj || !['rect', 'ellipse', 'circle', 'triangle', 'polygon', 'image'].includes(obj.type)) return;
    const sw = Math.max(0, Math.min(24, Number(document.getElementById('objStrokeWidth')?.value) || 0));
    const col = document.getElementById('objStrokeColor')?.value || '#ffffff';
    if (sw > 0) {
      obj.set({ stroke: col, strokeWidth: sw, strokeUniform: true });
    } else {
      obj.set({ stroke: null, strokeWidth: 0 });
    }
    const hint = document.getElementById('objStrokeHint');
    if (hint) hint.textContent = sw > 0 ? (sw + ' px') : 'Sem borda';
    obj.dirty = true;
    canvas.requestRenderAll();
    if (recordHistory && typeof captureHistoryState === 'function') captureHistoryState();
  }

  document.getElementById('objStrokeColor')?.addEventListener('input', () => {
    const swEl = document.getElementById('objStrokeWidth');
    if (swEl && (Number(swEl.value) || 0) === 0) swEl.value = 3;
    applyBorderFromInspector(false);
  });
  document.getElementById('objStrokeColor')?.addEventListener('change', () => applyBorderFromInspector(true));
  document.getElementById('objStrokeWidth')?.addEventListener('input', () => applyBorderFromInspector(false));
  document.getElementById('objStrokeWidth')?.addEventListener('change', () => applyBorderFromInspector(true));

  function hexToRgbaShadow(hex, alpha) {
    const h = normalizeHexColor(hex) || '#000000';
    const r = parseInt(h.slice(1, 3), 16);
    const g = parseInt(h.slice(3, 5), 16);
    const b = parseInt(h.slice(5, 7), 16);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
  }

  function applyShadowFromInspector(recordHistory) {
    const obj = canvas.getActiveObject();
    if (!obj) return;
    const enabled = Boolean(document.getElementById('objShadowEnabled')?.checked);
    const ctrls = document.getElementById('objShadowControls');
    if (ctrls) ctrls.style.display = enabled ? 'flex' : 'none';
    if (!enabled) {
      obj.set('shadow', null);
    } else {
      const colHex = document.getElementById('objShadowColor')?.value || '#000000';
      const blur = Math.max(0, Math.min(60, Number(document.getElementById('objShadowBlur')?.value ?? 12)));
      const ox = Math.max(-50, Math.min(50, Number(document.getElementById('objShadowX')?.value ?? 0)));
      const oy = Math.max(-50, Math.min(50, Number(document.getElementById('objShadowY')?.value ?? 6)));
      obj.set('shadow', new fabric.Shadow({
        color: hexToRgbaShadow(colHex, 0.45),
        blur,
        offsetX: ox,
        offsetY: oy,
        affectStroke: false,
      }));
    }
    obj.dirty = true;
    canvas.requestRenderAll();
    if (recordHistory && typeof captureHistoryState === 'function') captureHistoryState();
  }

  document.getElementById('objShadowEnabled')?.addEventListener('change', () => applyShadowFromInspector(true));
  ['objShadowColor', 'objShadowBlur', 'objShadowX', 'objShadowY'].forEach((id) => {
    const el = document.getElementById(id);
    el?.addEventListener('input', () => applyShadowFromInspector(false));
    el?.addEventListener('change', () => applyShadowFromInspector(true));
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
  let activeSmartGuides = [];
  const SNAP_THRESHOLD = 7;

  function clearCenterGuides() {
    if (activeSmartGuides.length > 0) {
      activeSmartGuides = [];
      canvas.requestRenderAll();
    }
  }

  function showCenterGuides() {
    canvas.requestRenderAll();
  }

  function computeAndSnapSmartGuides(target, pointerEv) {
    if (!target) return;
    // Segurar Alt desativa o snap magnético para ajuste livre
    if (pointerEv && pointerEv.altKey) {
      clearCenterGuides();
      return;
    }

    target.setCoords();
    const b = target.getBoundingRect(true, true);
    const mXs = [b.left, b.left + b.width / 2, b.left + b.width];
    const mYs = [b.top, b.top + b.height / 2, b.top + b.height];

    const vCandidates = [
      { pos: W / 2, y1: 0, y2: H, kind: 'slide' },
      { pos: 48, y1: 0, y2: H, kind: 'margin' },
      { pos: W - 48, y1: 0, y2: H, kind: 'margin' },
    ];
    const hCandidates = [
      { pos: H / 2, x1: 0, x2: W, kind: 'slide' },
      { pos: 40, x1: 0, x2: W, kind: 'margin' },
      { pos: H - 40, x1: 0, x2: W, kind: 'margin' },
    ];

    const activeMembers = (target.type === 'activeSelection' && typeof target.getObjects === 'function')
      ? target.getObjects()
      : [];

    canvas.getObjects().forEach((o) => {
      if (!o || o === target || o.excludeFromExport || o.visible === false) return;
      if (activeMembers.includes(o)) return;
      const ob = o.getBoundingRect(true, true);
      const y1 = Math.max(0, Math.min(b.top, ob.top) - 14);
      const y2 = Math.min(H, Math.max(b.top + b.height, ob.top + ob.height) + 14);
      const x1 = Math.max(0, Math.min(b.left, ob.left) - 14);
      const x2 = Math.min(W, Math.max(b.left + b.width, ob.left + ob.width) + 14);

      vCandidates.push(
        { pos: ob.left, y1, y2, kind: 'obj' },
        { pos: ob.left + ob.width / 2, y1, y2, kind: 'obj' },
        { pos: ob.left + ob.width, y1, y2, kind: 'obj' }
      );
      hCandidates.push(
        { pos: ob.top, x1, x2, kind: 'obj' },
        { pos: ob.top + ob.height / 2, x1, x2, kind: 'obj' },
        { pos: ob.top + ob.height, x1, x2, kind: 'obj' }
      );
    });

    let bestDx = null;
    let bestAbsX = SNAP_THRESHOLD + 0.001;
    for (let i = 0; i < mXs.length; i++) {
      for (let j = 0; j < vCandidates.length; j++) {
        const diff = vCandidates[j].pos - mXs[i];
        const ad = Math.abs(diff);
        if (ad < bestAbsX) {
          bestAbsX = ad;
          bestDx = diff;
        }
      }
    }

    let bestDy = null;
    let bestAbsY = SNAP_THRESHOLD + 0.001;
    for (let i = 0; i < mYs.length; i++) {
      for (let j = 0; j < hCandidates.length; j++) {
        const diff = hCandidates[j].pos - mYs[i];
        const ad = Math.abs(diff);
        if (ad < bestAbsY) {
          bestAbsY = ad;
          bestDy = diff;
        }
      }
    }

    if (bestDx !== null) target.set('left', (target.left || 0) + bestDx);
    if (bestDy !== null) target.set('top', (target.top || 0) + bestDy);
    if (bestDx !== null || bestDy !== null) target.setCoords();

    const snapped = target.getBoundingRect(true, true);
    const sXs = [snapped.left, snapped.left + snapped.width / 2, snapped.left + snapped.width];
    const sYs = [snapped.top, snapped.top + snapped.height / 2, snapped.top + snapped.height];

    const guides = [];
    const seenV = new Set();
    if (bestDx !== null) {
      vCandidates.forEach((c) => {
        if (sXs.some((x) => Math.abs(x - c.pos) <= 0.9)) {
          const key = Math.round(c.pos) + ':' + c.kind;
          if (!seenV.has(key)) {
            seenV.add(key);
            guides.push({ axis: 'v', pos: c.pos, a: c.y1, b: c.y2, kind: c.kind });
          }
        }
      });
    }
    const seenH = new Set();
    if (bestDy !== null) {
      hCandidates.forEach((c) => {
        if (sYs.some((y) => Math.abs(y - c.pos) <= 0.9)) {
          const key = Math.round(c.pos) + ':' + c.kind;
          if (!seenH.has(key)) {
            seenH.add(key);
            guides.push({ axis: 'h', pos: c.pos, a: c.x1, b: c.x2, kind: c.kind });
          }
        }
      });
    }

    activeSmartGuides = guides;
    canvas.requestRenderAll();
  }

  canvas.on('after:render', (opt) => {
    if (!activeSmartGuides.length) return;
    const ctx = opt?.ctx || canvas.getContext();
    if (!ctx) return;
    const vpt = canvas.viewportTransform || [1, 0, 0, 1, 0, 0];
    const invZ = 1 / (canvas.getZoom() || 1);

    ctx.save();
    ctx.transform(vpt[0], vpt[1], vpt[2], vpt[3], vpt[4], vpt[5]);
    ctx.lineWidth = 1.2 * invZ;

    activeSmartGuides.forEach((g) => {
      ctx.beginPath();
      if (g.kind === 'slide') {
        ctx.strokeStyle = '#f97316';
        ctx.setLineDash([6 * invZ, 4 * invZ]);
      } else if (g.kind === 'margin') {
        ctx.strokeStyle = '#38bdf8';
        ctx.setLineDash([4 * invZ, 4 * invZ]);
      } else {
        ctx.strokeStyle = '#ec1e79';
        ctx.setLineDash([]);
      }
      if (g.axis === 'v') {
        ctx.moveTo(g.pos, g.a);
        ctx.lineTo(g.pos, g.b);
      } else {
        ctx.moveTo(g.a, g.pos);
        ctx.lineTo(g.b, g.pos);
      }
      ctx.stroke();
    });

    ctx.restore();
  });

  function captureHistoryState() {
    if (isRestoringHistory || !slides[activeIdx]) return;
    clearCenterGuides();
    const key = String(activeIdx);
    if (!undoStacks[key]) undoStacks[key] = [];
    const prevZoom = canvas.getZoom();
    canvas.setZoom(1);
    canvas.setDimensions({ width: W, height: H });
    const snap = {
      canvas_json: canvas.toJSON(['selectable', 'evented', 'editable', 'originX', 'originY', 'cropX', 'cropY', 'studioTable', 'studioLink', 'studioMask', 'studioShape', 'studioGroup', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']),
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
          o.set({
  selectable: true,
  evented: true,
  scaleX: typeof o.scaleX === 'number' ? o.scaleX : 1,
  scaleY: typeof o.scaleY === 'number' ? o.scaleY : 1,
  cropX: typeof o.cropX === 'number' ? o.cropX : 0,
  cropY: typeof o.cropY === 'number' ? o.cropY : 0,
});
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
    if (!opt?.target || opt.target.excludeFromExport) return;
    computeAndSnapSmartGuides(opt.target, opt.e);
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
    if (opt.target && opt.target.excludeFromExport) return;
    captureHistoryState();
  });

  canvas.on('object:removed', (opt) => {
    if (isRestoringHistory) return;
    if (opt.target && opt.target.excludeFromExport) return;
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
          notes: slides[i].notes || '',
          layout: 'canvas_16_9',
          background_image: slides[i].background_image || null,
          canvas_json: canvas.toJSON(['selectable', 'evented', 'editable', 'originX', 'originY', 'cropX', 'cropY', 'studioTable', 'studioLink', 'studioMask', 'studioShape', 'studioGroup', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']),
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
              || (s.background_image || '') !== init.bg
              || jsonStr !== init.jsonStr;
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
            slides[i].canvas_json = canvas.toJSON(['selectable', 'evented', 'editable', 'originX', 'originY', 'cropX', 'cropY', 'studioTable', 'studioLink', 'studioMask', 'studioShape', 'studioGroup', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']);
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
            clean.notes = String(clean.notes || '');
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
    window.addEventListener('studio:batch-slides-dirty', (ev) => {
      const idxs = Array.isArray(ev?.detail?.indices) ? ev.detail.indices : [];
      idxs.forEach((idx) => {
        if (slides[idx]) proposalDirtyKeys.add(ensurePropKey(slides[idx], idx));
      });
    });
    document.addEventListener('click', (e) => {
      if (isLoadingSlideCanvas) return;
      if (e.target && e.target.closest('#objPropsBox button, #objAlignBox button, #btnClearBg, #btnClearBgImg')) {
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
        const common = { strokeUniform: true, studioShape: kind };

        if (kind === 'rect' || kind === 'round') {
          created = new fabric.Rect(Object.assign({
            left: 140, top: 200, width: 380, height: 84,
            rx: kind === 'round' ? 16 : 0, ry: kind === 'round' ? 16 : 0,
            fill: '#ec1e79',
          }, common));
        } else if (kind === 'pill') {
          created = new fabric.Rect(Object.assign({
            left: 160, top: 210, width: 320, height: 64,
            rx: 32, ry: 32,
            fill: '#5b117a',
          }, common));
        } else if (kind === 'circle') {
          created = new fabric.Ellipse(Object.assign({
            left: 220, top: 180, rx: 90, ry: 90,
            fill: '#f97316',
          }, common));
        } else if (kind === 'triangle') {
          created = new fabric.Triangle(Object.assign({
            left: 220, top: 180, width: 200, height: 174,
            fill: '#f97316',
          }, common));
        } else if (kind === 'diamond') {
          created = new fabric.Polygon([
            { x: 95, y: 0 }, { x: 190, y: 95 }, { x: 95, y: 190 }, { x: 0, y: 95 },
          ], Object.assign({ left: 220, top: 170, fill: '#5b117a' }, common));
        } else if (kind === 'hexagon') {
          created = new fabric.Polygon([
            { x: 52, y: 0 }, { x: 156, y: 0 }, { x: 208, y: 90 },
            { x: 156, y: 180 }, { x: 52, y: 180 }, { x: 0, y: 90 },
          ], Object.assign({ left: 220, top: 170, fill: '#ec1e79' }, common));
        } else if (kind === 'star') {
          const pts = [];
          for (let i = 0; i < 10; i++) {
            const ang = (-90 + i * 36) * Math.PI / 180;
            const r = i % 2 === 0 ? 95 : 38;
            pts.push({ x: 95 + Math.cos(ang) * r, y: 95 + Math.sin(ang) * r });
          }
          created = new fabric.Polygon(pts, Object.assign({ left: 220, top: 170, fill: '#f59e0b' }, common));
        } else if (kind === 'arrowRight') {
          created = new fabric.Polygon([
            { x: 0, y: 34 }, { x: 138, y: 34 }, { x: 138, y: 0 },
            { x: 220, y: 68 }, { x: 138, y: 136 }, { x: 138, y: 102 }, { x: 0, y: 102 },
          ], Object.assign({ left: 200, top: 200, fill: '#f97316' }, common));
        } else if (kind === 'arrowLeft') {
          created = new fabric.Polygon([
            { x: 220, y: 34 }, { x: 82, y: 34 }, { x: 82, y: 0 },
            { x: 0, y: 68 }, { x: 82, y: 136 }, { x: 82, y: 102 }, { x: 220, y: 102 },
          ], Object.assign({ left: 200, top: 200, fill: '#f97316' }, common));
        } else if (kind === 'parallelogram') {
          created = new fabric.Polygon([
            { x: 48, y: 0 }, { x: 280, y: 0 }, { x: 232, y: 96 }, { x: 0, y: 96 },
          ], Object.assign({ left: 180, top: 210, fill: '#5b117a' }, common));
        } else if (kind === 'line') {
          created = new fabric.Rect(Object.assign({
            left: 120, top: 260, width: 460, height: 6, rx: 3, ry: 3,
            fill: '#ffffff',
          }, common));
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
          : (obj.studioTable ? ('Tabela ' + obj.studioTable.rows + '×' + obj.studioTable.cols) : (obj.type === 'group' ? ('Grupo (' + (typeof obj.getObjects === 'function' ? obj.getObjects().length : 0) + ')') : (obj.type === 'image' ? 'Imagem' : (({ rect: 'Retângulo', round: 'Arredondado', pill: 'Pílula', circle: 'Círculo', triangle: 'Triângulo', diamond: 'Losango', hexagon: 'Hexágono', star: 'Estrela', arrowRight: 'Seta →', arrowLeft: 'Seta ←', parallelogram: 'Inclinado', line: 'Linha' })[obj.studioShape] || (obj.type === 'ellipse' ? 'Círculo' : (obj.type === 'triangle' ? 'Triângulo' : (obj.type === 'polygon' ? 'Forma' : (obj.type === 'rect' ? 'Forma' : (obj.type || 'Elemento')))))))));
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
      return origGroupToObj.call(this, (propsToInclude || []).concat(['studioTable', 'studioGroup', 'studioLink']));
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
    window.__studioRebuildImportedTables = function () {
      const objs = canvas.getObjects().slice();
      let rebuiltAny = false;
      objs.forEach((o) => {
        if (o && o.studioTable && (!o._objects || o._objects.length === 0)) {
          const idx = canvas.getObjects().indexOf(o);
          const grp = buildTableGroup(o.studioTable, o);
          canvas.remove(o);
          if (idx >= 0) canvas.insertAt(grp, idx, false);
          else canvas.add(grp);
          rebuiltAny = true;
        }
      });
      if (rebuiltAny) canvas.requestRenderAll();
    };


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

    function formatBrl(val) {
      const n = Number(val);
      if (Number.isNaN(n)) return 'R$ 0,00';
      return 'R$ ' + n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function insertTableFromConfig(rawCfg, statusText) {
      tablePopover?.classList.remove('open');
      const grp = buildTableGroup(rawCfg);
      canvas.add(grp);
      canvas.setActiveObject(grp);
      canvas.requestRenderAll();
      syncTableInspector();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      if (statusText) setStatus(statusText);
    }

    function buildPricingTableConfig() {
      const isProposalMode = new URLSearchParams(window.location.search).get('mode') === 'proposal';
      const rows = [['Item / Entrega', 'Qtd.', 'Valor Unit.', 'Subtotal']];
      let total = 0;

      if (!isProposalMode && currentProduct && Array.isArray(currentProduct.items) && currentProduct.items.length > 0) {
        const items = currentProduct.items.slice(0, 9);
        items.forEach((it) => {
          const qty = Number(it.quantity || 1);
          const unit = Number(it.unit_value || 0);
          const sub = qty * unit;
          total += sub;
          const qtyStr = (Number.isInteger(qty) ? String(qty) : qty.toLocaleString('pt-BR')) + (it.unit_label ? (' ' + it.unit_label) : '');
          rows.push([
            it.title || 'Entrega',
            qtyStr,
            unit > 0 ? formatBrl(unit) : '—',
            sub > 0 ? formatBrl(sub) : '—',
          ]);
        });
        const finalTotal = total > 0 ? total : Number(currentProduct.base_table_price || 0);
        rows.push(['INVESTIMENTO TOTAL', '', '', finalTotal > 0 ? formatBrl(finalTotal) : 'Sob consulta']);
      } else {
        const basePrice = (!isProposalMode && currentProduct && Number(currentProduct.base_table_price || 0) > 0)
          ? Number(currentProduct.base_table_price)
          : 0;
        if (basePrice > 0) {
          rows.push([currentProduct.name || 'Cota Principal', '1 ação', formatBrl(basePrice), formatBrl(basePrice)]);
          rows.push(['Entrega adicional', '1 un', 'R$ 0,00', 'R$ 0,00']);
          rows.push(['INVESTIMENTO TOTAL', '', '', formatBrl(basePrice)]);
        } else {
          rows.push(['Inserções / Spots', '30 inserções', 'R$ 350,00', 'R$ 10.500,00']);
          rows.push(['Ação Promocional / Digital', '1 ação', 'R$ 4.500,00', 'R$ 4.500,00']);
          rows.push(['INVESTIMENTO TOTAL', '', '', 'R$ 15.000,00']);
        }
      }

      return {
        rows: rows.length,
        cols: 4,
        width: 920,
        rowHeight: 46,
        headerBg: '#5b117a',
        headerColor: '#ffffff',
        cellBg: '#ffffff',
        zebraBg: '#f8fafc',
        textColor: '#0f172a',
        borderColor: '#cbd5e1',
        fontSize: 15,
        fontFamily: 'Montserrat',
        textAlign: 'left',
        hasHeader: true,
        data: rows,
      };
    }

    document.getElementById('btnInsertPricingTable')?.addEventListener('click', () => {
      insertTableFromConfig(buildPricingTableConfig(), 'Tabela de valores inserida (duplo clique para editar ou colar do Excel).');
    });

    document.getElementById('btnInsertScheduleTable')?.addEventListener('click', () => {
      insertTableFromConfig({
        rows: 4,
        cols: 3,
        width: 880,
        rowHeight: 46,
        headerBg: '#0f172a',
        headerColor: '#ffffff',
        cellBg: '#ffffff',
        zebraBg: '#f1f5f9',
        textColor: '#0f172a',
        borderColor: '#cbd5e1',
        fontSize: 15,
        fontFamily: 'Montserrat',
        textAlign: 'left',
        hasHeader: true,
        data: [
          ['Etapa / Fase', 'Entregas Previstas', 'Período / Prazo'],
          ['Pré-campanha', 'Chamadas de expectativa e alinhamento', 'Semana 1'],
          ['Execução', 'Veiculação principal e cobertura digital', 'Semanas 2 e 3'],
          ['Pós-venda', 'Relatório de entregas e checking', 'Semana 4'],
        ],
      }, 'Tabela de cronograma inserida (duplo clique para editar).');
    });

    const TABLE_THEMES = {
      pampa:   { headerBg: '#5b117a', headerColor: '#ffffff', cellBg: '#ffffff', zebraBg: '#f3f4f6', textColor: '#1f2937', borderColor: '#cbd5e1' },
      magenta: { headerBg: '#ec1e79', headerColor: '#ffffff', cellBg: '#ffffff', zebraBg: '#fdf2f8', textColor: '#1f2937', borderColor: '#fbcfe8' },
      orange:  { headerBg: '#ea580c', headerColor: '#ffffff', cellBg: '#ffffff', zebraBg: '#fff7ed', textColor: '#1f2937', borderColor: '#fed7aa' },
      slate:   { headerBg: '#0f172a', headerColor: '#ffffff', cellBg: '#ffffff', zebraBg: '#f1f5f9', textColor: '#0f172a', borderColor: '#cbd5e1' },
      clean:   { headerBg: '#e2e8f0', headerColor: '#0f172a', cellBg: '#ffffff', zebraBg: '#f8fafc', textColor: '#1e293b', borderColor: '#e2e8f0' },
    };

    document.querySelectorAll('#tblThemePresets [data-tbl-theme]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        const theme = TABLE_THEMES[btn.dataset.tblTheme];
        if (!obj || !obj.studioTable || !theme) return;
        const cfg = Object.assign(normalizeTableCfg(obj.studioTable), theme);
        replaceActiveTable(cfg, obj);
      });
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
      syncFontFamilySelect(document.getElementById('tblFontFamily'), cfg.fontFamily);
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
      const dimBadge = document.getElementById('tblModalDimBadge');
      if (dimBadge) dimBadge.textContent = `${modalDraft.rows} × ${modalDraft.cols}`;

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

        // Colar bloco direto do Excel / Google Sheets (TSV)
        ta.addEventListener('paste', (e) => {
          const raw = e.clipboardData?.getData('text/plain') || '';
          if (!raw.includes('\t') && !raw.includes('\n')) return;
          const parsedRows = raw.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n');
          if (parsedRows.length > 1 && parsedRows[parsedRows.length - 1] === '') parsedRows.pop();
          const matrix = parsedRows.map((line) => line.split('\t'));
          if (matrix.length <= 1 && (matrix[0]?.length || 0) <= 1) return;

          e.preventDefault();
          const startR = Number(ta.dataset.mr);
          const startC = Number(ta.dataset.mc);
          const needRows = Math.min(12, Math.max(modalDraft.rows, startR + matrix.length));
          const maxColsInPaste = Math.max(...matrix.map((row) => row.length));
          const needCols = Math.min(8, Math.max(modalDraft.cols, startC + maxColsInPaste));

          modalDraft.rows = needRows;
          modalDraft.cols = needCols;
          modalDraft = normalizeTableCfg(modalDraft);

          for (let dr = 0; dr < matrix.length && (startR + dr) < modalDraft.rows; dr++) {
            for (let dc = 0; dc < matrix[dr].length && (startC + dc) < modalDraft.cols; dc++) {
              modalDraft.data[startR + dr][startC + dc] = String(matrix[dr][dc] ?? '').trim();
            }
          }
          renderModalGrid();
          setStatus('Células coladas do Excel/Planilha.');
        });

        ta.addEventListener('keydown', (e) => {
          if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('btnApplyTblModal')?.click();
          } else if (e.key === 'Escape') {
            e.preventDefault();
            closeTableModal();
          }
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
  // === Fase 8: Transform (X/Y/L/A/° + Flip), Pincel, Conta-gotas, Pan/Zoom & Mini-barra Flutuante ===
  (function initPhase8PrecisionUx() {
    const posXEl = document.getElementById('objPosX');
    const posYEl = document.getElementById('objPosY');
    const dimWEl = document.getElementById('objDimW');
    const dimHEl = document.getElementById('objDimH');
    const angleEl = document.getElementById('objAngle');
    const flipHBtn = document.getElementById('btnFlipH');
    const flipVBtn = document.getElementById('btnFlipV');
    const lockAspectBtn = document.getElementById('btnLockAspect');
    let aspectLocked = true;

    lockAspectBtn?.addEventListener('click', () => {
      aspectLocked = !aspectLocked;
      lockAspectBtn.classList.toggle('active', aspectLocked);
    });

    function syncTransformUi() {
      const obj = canvas.getActiveObject();
      const disabled = !obj || obj.type === 'activeSelection';
      [posXEl, posYEl, dimWEl, dimHEl, angleEl, flipHBtn, flipVBtn].forEach((el) => {
        if (el) el.disabled = disabled;
      });
      if (disabled) {
        [posXEl, posYEl, dimWEl, dimHEl].forEach((el) => { if (el && document.activeElement !== el) el.value = ''; });
        if (angleEl && document.activeElement !== angleEl) angleEl.value = 0;
        flipHBtn?.classList.remove('active');
        flipVBtn?.classList.remove('active');
        return;
      }
      const sw = Math.round(obj.getScaledWidth());
      const sh = Math.round(obj.getScaledHeight());
      if (posXEl && document.activeElement !== posXEl) posXEl.value = Math.round(obj.left || 0);
      if (posYEl && document.activeElement !== posYEl) posYEl.value = Math.round(obj.top || 0);
      if (dimWEl && document.activeElement !== dimWEl) dimWEl.value = sw;
      if (dimHEl && document.activeElement !== dimHEl) {
        dimHEl.value = sh;
        dimHEl.disabled = isTextObject(obj);
      }
      if (angleEl && document.activeElement !== angleEl) angleEl.value = Math.round(obj.angle || 0);
      flipHBtn?.classList.toggle('active', Boolean(obj.flipX));
      flipVBtn?.classList.toggle('active', Boolean(obj.flipY));
    }

    function applyTransformField(field, rawVal, recordHistory) {
      const obj = canvas.getActiveObject();
      if (!obj || obj.type === 'activeSelection') return;
      const val = Number(rawVal);
      if (Number.isNaN(val)) return;

      if (field === 'x') {
        obj.set('left', val);
      } else if (field === 'y') {
        obj.set('top', val);
      } else if (field === 'angle') {
        obj.set('angle', ((val % 360) + 360) % 360);
      } else if (field === 'w' && val >= 4) {
        const curW = Math.max(1, obj.getScaledWidth());
        const curH = Math.max(1, obj.getScaledHeight());
        const ratio = val / curW;
        if (isTextObject(obj)) {
          obj.set({ width: Math.max(40, Math.round(val)), scaleX: 1, scaleY: 1 });
          if (typeof obj.initDimensions === 'function') obj.initDimensions();
        } else if (obj.type === 'rect') {
          const nextH = aspectLocked ? Math.max(4, Math.round(curH * ratio)) : curH;
          obj.set({ width: Math.round(val), height: nextH, scaleX: 1, scaleY: 1 });
        } else {
          const baseW = Math.max(1, obj.width || 1);
          const nextSX = val / baseW;
          if (aspectLocked) {
            obj.set({ scaleX: nextSX, scaleY: (obj.scaleY || 1) * ratio });
          } else {
            obj.set('scaleX', nextSX);
          }
          if (obj.type === 'image' && obj.studioMask === 'circle' && typeof applyImageMask === 'function') {
            applyImageMask(obj, 'circle', true);
          }
        }
      } else if (field === 'h' && val >= 4 && !isTextObject(obj)) {
        const curW = Math.max(1, obj.getScaledWidth());
        const curH = Math.max(1, obj.getScaledHeight());
        const ratio = val / curH;
        if (obj.type === 'rect') {
          const nextW = aspectLocked ? Math.max(4, Math.round(curW * ratio)) : curW;
          obj.set({ width: nextW, height: Math.round(val), scaleX: 1, scaleY: 1 });
        } else {
          const baseH = Math.max(1, obj.height || 1);
          const nextSY = val / baseH;
          if (aspectLocked) {
            obj.set({ scaleY: nextSY, scaleX: (obj.scaleX || 1) * ratio });
          } else {
            obj.set('scaleY', nextSY);
          }
          if (obj.type === 'image' && obj.studioMask === 'circle' && typeof applyImageMask === 'function') {
            applyImageMask(obj, 'circle', true);
          }
        }
      }

      obj.dirty = true;
      obj.setCoords();
      canvas.requestRenderAll();
      syncTransformUi();
      if (recordHistory) {
        if (obj.studioTable) {
          canvas.fire('object:modified', { target: obj });
        } else if (typeof captureHistoryState === 'function') {
          captureHistoryState();
        }
      }
    }

    [
      [posXEl, 'x'],
      [posYEl, 'y'],
      [dimWEl, 'w'],
      [dimHEl, 'h'],
      [angleEl, 'angle'],
    ].forEach(([el, key]) => {
      el?.addEventListener('input', (e) => applyTransformField(key, e.target.value, false));
      el?.addEventListener('change', (e) => applyTransformField(key, e.target.value, true));
    });

    flipHBtn?.addEventListener('click', () => {
      const obj = canvas.getActiveObject();
      if (!obj || obj.type === 'activeSelection') return;
      obj.set('flipX', !obj.flipX);
      obj.dirty = true;
      canvas.requestRenderAll();
      syncTransformUi();
      if (typeof captureHistoryState === 'function') captureHistoryState();
    });

    flipVBtn?.addEventListener('click', () => {
      const obj = canvas.getActiveObject();
      if (!obj || obj.type === 'activeSelection') return;
      obj.set('flipY', !obj.flipY);
      obj.dirty = true;
      canvas.requestRenderAll();
      syncTransformUi();
      if (typeof captureHistoryState === 'function') captureHistoryState();
    });

    ['selection:created', 'selection:updated', 'selection:cleared', 'object:moving', 'object:scaling', 'object:rotating', 'object:modified'].forEach((ev) => {
      canvas.on(ev, syncTransformUi);
    });
    setTimeout(syncTransformUi, 200);

    // === 2. Pincel de Formatação ===
    const painterBtn = document.getElementById('tbFormatPainter');
    const canvasArea = document.querySelector('.canvas-area');
    let painterStyle = null;

    function disarmPainter() {
      painterStyle = null;
      painterBtn?.classList.remove('active');
      canvasArea?.classList.remove('painter-mode');
    }

    painterBtn?.addEventListener('click', () => {
      if (painterStyle) {
        disarmPainter();
        setStatus('Pincel de formatação cancelado.');
        return;
      }
      const obj = canvas.getActiveObject();
      if (!obj || obj.type === 'activeSelection') {
        setStatus('Selecione um elemento para copiar o estilo.');
        return;
      }
      if (isTextObject(obj)) {
        const range = getActiveTextRange(obj);
        const eff = getEffectiveTextStyle(obj, range);
        painterStyle = {
          kind: 'text',
          fontFamily: eff.fontFamily,
          fontSize: eff.fontSize,
          fill: eff.fill,
          fontWeight: eff.fontWeight,
          fontStyle: eff.fontStyle,
          underline: eff.underline,
          linethrough: eff.linethrough,
          textAlign: obj.textAlign || 'left',
          charSpacing: obj.charSpacing || 0,
          lineHeight: obj.lineHeight || 1.16,
          opacity: obj.opacity ?? 1,
          shadow: obj.shadow ? JSON.parse(JSON.stringify(obj.shadow)) : null,
        };
      } else {
        painterStyle = {
          kind: 'shape',
          fill: obj.fill,
          stroke: obj.stroke || null,
          strokeWidth: obj.strokeWidth || 0,
          opacity: obj.opacity ?? 1,
          rx: obj.type === 'rect' ? (obj.rx || 0) : null,
          shadow: obj.shadow ? JSON.parse(JSON.stringify(obj.shadow)) : null,
          studioMask: obj.type === 'image' ? (obj.studioMask || 'none') : null,
        };
      }
      painterBtn.classList.add('active');
      canvasArea?.classList.add('painter-mode');
      setStatus('Pincel ativo: clique no elemento de destino (Shift mantém ativo · Esc cancela).');
    });

    canvas.on('mouse:down', (opt) => {
      if (!painterStyle) return;
      const target = opt?.target;
      if (!target || target.excludeFromExport) return;

      if (painterStyle.kind === 'text' && isTextObject(target)) {
        ['fontFamily', 'fontSize', 'fill', 'fontWeight', 'fontStyle', 'underline', 'linethrough'].forEach((prop) => {
          if (painterStyle[prop] !== undefined) {
            clearStylePropFromAllChars(target, prop);
            target.set(prop, painterStyle[prop]);
          }
        });
        target.set({
          textAlign: painterStyle.textAlign,
          charSpacing: painterStyle.charSpacing,
          lineHeight: painterStyle.lineHeight,
          opacity: painterStyle.opacity,
          shadow: painterStyle.shadow ? new fabric.Shadow(painterStyle.shadow) : null,
        });
        if (typeof target.initDimensions === 'function') target.initDimensions();
      } else if (painterStyle.kind === 'shape' && !isTextObject(target) && !target.studioTable) {
        if (target.type !== 'image' && typeof painterStyle.fill === 'string') {
          target.set('fill', painterStyle.fill);
        }
        target.set({
          stroke: painterStyle.stroke,
          strokeWidth: painterStyle.strokeWidth,
          strokeUniform: true,
          opacity: painterStyle.opacity,
          shadow: painterStyle.shadow ? new fabric.Shadow(painterStyle.shadow) : null,
        });
        if (target.type === 'rect' && painterStyle.rx !== null) {
          target.set({ rx: painterStyle.rx, ry: painterStyle.rx });
        }
        if (target.type === 'image' && painterStyle.studioMask && typeof applyImageMask === 'function') {
          applyImageMask(target, painterStyle.studioMask, true);
        }
      } else {
        if (typeof painterStyle.fill === 'string' && target.type !== 'image' && !target.studioTable) {
          if (isTextObject(target)) clearStylePropFromAllChars(target, 'fill');
          target.set('fill', painterStyle.fill);
        }
        target.set({
          opacity: painterStyle.opacity,
          shadow: painterStyle.shadow ? new fabric.Shadow(painterStyle.shadow) : null,
        });
      }

      target.dirty = true;
      target.setCoords();
      canvas.setActiveObject(target);
      canvas.requestRenderAll();
      syncInspectorFromActive();
      if (typeof captureHistoryState === 'function') captureHistoryState();

      if (!opt?.e?.shiftKey) {
        disarmPainter();
      }
      setStatus('Estilo aplicado.');
    });

    // === 3. Conta-gotas (EyeDropper API) ===
    document.getElementById('tbEyedropper')?.addEventListener('click', async () => {
      if (typeof window.EyeDropper !== 'function') {
        setStatus('Conta-gotas nativo disponível no Chrome/Edge.');
        document.getElementById('objFillColor')?.click();
        return;
      }
      try {
        const dropper = new window.EyeDropper();
        const res = await dropper.open();
        const hex = normalizeHexColor(res?.sRGBHex);
        if (!hex) return;
        const obj = canvas.getActiveObject();
        if (obj && !obj.studioTable && obj.type !== 'image') {
          applyTextStyleProp(obj, 'fill', hex, true);
          syncInspectorFromActive();
          setStatus('Cor aplicada: ' + hex.toUpperCase());
        } else {
          canvas.backgroundColor = hex;
          const bgInp = document.getElementById('slideBgColor');
          if (bgInp) bgInp.value = hex;
          canvas.requestRenderAll();
          if (typeof captureHistoryState === 'function') captureHistoryState();
          setStatus('Cor aplicada no fundo: ' + hex.toUpperCase());
        }
        navigator.clipboard?.writeText?.(hex.toUpperCase()).catch(() => {});
      } catch (_) {
        // Usuário cancelou com Esc
      }
    });

    // === 4. Navegação fluida: Ctrl + Scroll (Zoom) e Espaço + Arrastar (Pan) ===
    const stageEl = document.querySelector('.canvas-stage');
    const frameWrap = document.querySelector('.canvas-frame-wrap');
    const zoomLabelEl = document.getElementById('tbZoomLabel');
    let panX = 0;
    let panY = 0;
    let spaceHeld = false;
    let isPanning = false;
    let panStartX = 0;
    let panStartY = 0;
    let panOriginX = 0;
    let panOriginY = 0;

    function applyStagePan() {
      if (!frameWrap) return;
      frameWrap.style.transform = (panX === 0 && panY === 0) ? '' : `translate(${Math.round(panX)}px, ${Math.round(panY)}px)`;
    }

    function resetStagePan() {
      panX = 0;
      panY = 0;
      applyStagePan();
    }

    document.getElementById('tbZoomFit')?.addEventListener('click', resetStagePan);
    zoomLabelEl?.addEventListener('click', resetStagePan);
    document.getElementById('slidesList')?.addEventListener('click', resetStagePan);
    window.addEventListener('resize', resetStagePan);

    canvasArea?.addEventListener('wheel', (e) => {
      if (!e.ctrlKey && !e.metaKey) return;
      e.preventDefault();
      const cur = canvas.getZoom() || 1;
      const step = e.deltaY < 0 ? 0.1 : -0.1;
      const next = Math.max(0.25, Math.min(2.5, Number((cur + step).toFixed(2))));
      canvas.setZoom(next);
      canvas.setDimensions({ width: Math.round(W * next), height: Math.round(H * next) });
      canvas.requestRenderAll();
      if (zoomLabelEl) zoomLabelEl.textContent = Math.round(next * 100) + '%';
      hideFloatBar();
    }, { passive: false });

    window.__studioForceReleasePointer = function () {
      try {
        if (typeof stopSpacePan === 'function') stopSpacePan();
      } catch (_) {}
      try {
        if (typeof clearCenterGuides === 'function') clearCenterGuides();
      } catch (_) {}
      try {
        if (typeof canvas !== 'undefined' && canvas) {
          if (canvas._currentTransform) canvas._currentTransform = null;
          if (canvas.upperCanvasEl) canvas.upperCanvasEl.style.cursor = 'default';
          canvas.skipTargetFind = false;
          canvas.selection = true;
          canvas.requestRenderAll();
        }
      } catch (_) {}
    };

    ['mouseup', 'pointerup', 'pointercancel', 'blur'].forEach((evName) => {
      window.addEventListener(evName, () => {
        if (typeof window.__studioForceReleasePointer === 'function') {
          window.__studioForceReleasePointer();
        }
      });
    });

    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      const activeTag = document.activeElement?.tagName || '';
      const activeObj = (typeof canvas !== 'undefined' && canvas?.getActiveObject) ? canvas.getActiveObject() : null;
      if (['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag) || (activeObj && activeObj.isEditing)) {
        return;
      }
      if (typeof window.__studioForceReleasePointer === 'function') {
        window.__studioForceReleasePointer();
      }
      if (activeObj && !activeObj.isEditing && typeof canvas?.discardActiveObject === 'function') {
        canvas.discardActiveObject();
        canvas.requestRenderAll();
      }
    });

    function stopSpacePan() {
      if (!spaceHeld && !isPanning) return;
      spaceHeld = false;
      isPanning = false;
      stageEl?.classList.remove('pan-ready', 'pan-dragging');
      canvas.selection = true;
      canvas.skipTargetFind = false;
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && painterStyle) {
        disarmPainter();
        setStatus('Pincel cancelado.');
        return;
      }
      if (e.code !== 'Space' || e.repeat) return;
      const tag = document.activeElement?.tagName || '';
      const activeObj = canvas.getActiveObject();
      if (['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON'].includes(tag) || (activeObj && activeObj.isEditing)) return;
      e.preventDefault();
      spaceHeld = true;
      stageEl?.classList.add('pan-ready');
      canvas.selection = false;
      canvas.skipTargetFind = true;
    });

    document.addEventListener('keyup', (e) => {
      if (e.code === 'Space') stopSpacePan();
    });
    window.addEventListener('blur', stopSpacePan);

    stageEl?.addEventListener('mousedown', (e) => {
      if (!spaceHeld) return;
      e.preventDefault();
      isPanning = true;
      panStartX = e.clientX;
      panStartY = e.clientY;
      panOriginX = panX;
      panOriginY = panY;
      stageEl.classList.add('pan-dragging');
    });

    window.addEventListener('mousemove', (e) => {
      if (!isPanning) return;
      panX = panOriginX + (e.clientX - panStartX);
      panY = panOriginY + (e.clientY - panStartY);
      applyStagePan();
    });

    window.addEventListener('mouseup', () => {
      if (!isPanning) return;
      isPanning = false;
      stageEl?.classList.remove('pan-dragging');
    });

    // === 5. Mini-barra Flutuante ao Selecionar Trecho de Texto ===
    const floatBar = document.getElementById('studioFloatTextBar');
    const ftbColor = document.getElementById('ftbColor');
    const ftbBold = document.getElementById('ftbBold');
    const ftbItalic = document.getElementById('ftbItalic');
    const ftbUnderline = document.getElementById('ftbUnderline');
    const ftbStrike = document.getElementById('ftbStrike');

    function hideFloatBar() {
      floatBar?.classList.remove('open');
    }

    function updateFloatBar() {
      if (!floatBar) return;
      const obj = canvas.getActiveObject();
      if (!isTextObject(obj) || !obj.isEditing) {
        if (document.activeElement !== ftbColor) hideFloatBar();
        return;
      }
      const range = getActiveTextRange(obj);
      if (!range || range.end <= range.start) {
        hideFloatBar();
        return;
      }

      const eff = getEffectiveTextStyle(obj, range);
      const hex = normalizeHexColor(eff.fill);
      if (hex && ftbColor && document.activeElement !== ftbColor) ftbColor.value = hex;
      const isBold = eff.fontWeight === 'bold' || Number(eff.fontWeight) >= 600;
      ftbBold?.classList.toggle('active', Boolean(isBold));
      ftbItalic?.classList.toggle('active', eff.fontStyle === 'italic');
      ftbUnderline?.classList.toggle('active', Boolean(eff.underline));
      ftbStrike?.classList.toggle('active', Boolean(eff.linethrough));

      const rect = canvas.upperCanvasEl.getBoundingClientRect();
      const b = obj.getBoundingRect(true, true);
      const z = canvas.getZoom() || 1;
      const centerX = rect.left + (b.left + b.width / 2) * z;
      let topY = rect.top + b.top * z - 44;
      if (topY < 56) topY = rect.top + (b.top + b.height) * z + 10;

      floatBar.classList.add('open');
      const barW = floatBar.offsetWidth || 270;
      const leftX = Math.max(12, Math.min(window.innerWidth - barW - 12, centerX - barW / 2));
      floatBar.style.left = Math.round(leftX) + 'px';
      floatBar.style.top = Math.round(topY) + 'px';
    }

    floatBar?.querySelectorAll('[data-keep-sel="1"]').forEach((btn) => {
      btn.addEventListener('mousedown', (e) => e.preventDefault());
    });

    ftbColor?.addEventListener('input', (e) => {
      const obj = canvas.getActiveObject();
      if (obj) {
        applyTextStyleProp(obj, 'fill', e.target.value, false);
        syncInspectorFromActive();
      }
    });
    ftbColor?.addEventListener('change', () => {
      if (typeof captureHistoryState === 'function') captureHistoryState();
    });
    ftbBold?.addEventListener('click', () => { toggleBoldAction(); updateFloatBar(); });
    ftbItalic?.addEventListener('click', () => { toggleItalicAction(); updateFloatBar(); });
    ftbUnderline?.addEventListener('click', () => { toggleUnderlineAction(); updateFloatBar(); });
    ftbStrike?.addEventListener('click', () => { toggleStrikeAction(); updateFloatBar(); });
    document.getElementById('ftbUpper')?.addEventListener('click', () => { applyTextCaseTransform('upper'); updateFloatBar(); });
    document.getElementById('ftbLower')?.addEventListener('click', () => { applyTextCaseTransform('lower'); updateFloatBar(); });
    document.getElementById('ftbLink')?.addEventListener('click', () => { hideFloatBar(); focusLinkInput(); });

    canvas.on('text:selection:changed', updateFloatBar);
    canvas.on('text:editing:exited', () => {
      if (document.activeElement !== ftbColor) hideFloatBar();
    });
    canvas.on('selection:cleared', hideFloatBar);
    canvas.on('object:moving', hideFloatBar);
  })();
  // === Fase 9: Variáveis Dinâmicas, Notas do Apresentador e Modo Apresentação ===
  (function initPhase9ProposalAndPresent() {
    // 1. Notas do apresentador por lâmina
    const notesInput = document.getElementById('slideNotesInput');
    notesInput?.addEventListener('input', (e) => {
      if (!slides[activeIdx]) return;
      slides[activeIdx].notes = e.target.value;
    });

    // 2. Inserção rápida de variáveis dinâmicas ({{cliente}}, {{agencia}}, etc.)
    function insertVariableToken(token) {
      if (!token) return;
      const obj = canvas.getActiveObject();
      const ti = document.getElementById('objTextInput');

      if (isTextObject(obj)) {
        const curText = String(obj.text || '');
        if (obj.isEditing && typeof obj.selectionStart === 'number') {
          const s = obj.selectionStart;
          const e = typeof obj.selectionEnd === 'number' ? obj.selectionEnd : s;
          const next = curText.slice(0, s) + token + curText.slice(e);
          obj.set('text', next);
          const nextCaret = s + token.length;
          obj.selectionStart = nextCaret;
          obj.selectionEnd = nextCaret;
          if (obj.hiddenTextarea) {
            obj.hiddenTextarea.value = next;
            obj.hiddenTextarea.selectionStart = nextCaret;
            obj.hiddenTextarea.selectionEnd = nextCaret;
          }
        } else if (ti && document.activeElement === ti) {
          const s = ti.selectionStart ?? curText.length;
          const e = ti.selectionEnd ?? s;
          const next = curText.slice(0, s) + token + curText.slice(e);
          ti.value = next;
          obj.set('text', next);
          ti.selectionStart = ti.selectionEnd = s + token.length;
        } else {
          const sep = (curText.length > 0 && !/\s$/.test(curText)) ? ' ' : '';
          const next = curText + sep + token;
          obj.set('text', next);
        }
        obj.dirty = true;
        if (typeof obj.initDimensions === 'function') obj.initDimensions();
        obj.setCoords();
        canvas.requestRenderAll();
        syncInspectorFromActive();
        if (typeof captureHistoryState === 'function') captureHistoryState();
        setStatus('Variável inserida: ' + token);
        return;
      }

      // Se não há caixa de texto selecionada, cria uma pronta com a variável
      const tb = new fabric.Textbox(token, {
        left: 120,
        top: 160,
        width: 480,
        fontFamily: 'Montserrat',
        fontSize: 32,
        fontWeight: '700',
        fill: '#ffffff',
        splitByGrapheme: false,
        objectCaching: false,
      });
      tb.setControlsVisibility({ mt: false, mb: false, tl: false, tr: false, bl: false, br: false });
      canvas.add(tb);
      canvas.setActiveObject(tb);
      canvas.requestRenderAll();
      syncInspectorFromActive();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      setStatus('Caixa de texto criada com ' + token);
    }

    document.querySelectorAll('#proposalVarsBox [data-var]').forEach((chip) => {
      chip.addEventListener('mousedown', (e) => e.preventDefault());
      chip.addEventListener('click', () => insertVariableToken(chip.dataset.var));
    });

    // 3. Modo Apresentação em Tela Cheia
    const overlay = document.getElementById('studioPresentOverlay');
    const slideImg = document.getElementById('presentSlideImg');
    const loadingEl = document.getElementById('presentLoading');
    const counterEl = document.getElementById('presentCounter');
    const titleEl = document.getElementById('presentSlideTitle');
    const notesDrawer = document.getElementById('presentNotesDrawer');
    const notesBody = document.getElementById('presentNotesBody');
    const btnPrev = document.getElementById('btnPresentPrev');
    const btnNext = document.getElementById('btnPresentNext');
    const btnNotes = document.getElementById('btnPresentNotes');
    const btnFs = document.getElementById('btnPresentFullscreen');
    const btnExit = document.getElementById('btnPresentExit');
    const btnCloseNotes = document.getElementById('btnClosePresentNotes');

    let isPresenting = false;
    let presentIdx = 0;
    let returnSlideIdx = 0;
    let returnZoom = 1;
    let presentCache = new Map();
    let renderToken = 0;

    async function captureSlideFrame(idx) {
      if (presentCache.has(idx)) return presentCache.get(idx);
      if (idx !== activeIdx) {
        await loadSlideIntoCanvas(idx);
      }
      canvas.discardActiveObject();
      canvas.setZoom(1);
      canvas.setDimensions({ width: W, height: H });
      reflowAllTextObjects();
      await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
      const dataUrl = canvas.toDataURL({ format: 'png', multiplier: 1.5 });
      presentCache.set(idx, dataUrl);
      return dataUrl;
    }

    async function showPresentSlide(idx) {
      if (!isPresenting || !slides.length) return;
      const clamped = Math.max(0, Math.min(slides.length - 1, idx));
      presentIdx = clamped;
      const myToken = ++renderToken;
      const s = slides[presentIdx] || {};

      if (counterEl) counterEl.textContent = `${presentIdx + 1} / ${slides.length}`;
      if (titleEl) titleEl.textContent = s.title || `Lâmina ${presentIdx + 1}`;
      if (btnPrev) btnPrev.disabled = presentIdx <= 0;
      if (btnNext) btnNext.disabled = presentIdx >= slides.length - 1;

      const noteTxt = String(s.notes || '').trim();
      if (notesBody) {
        notesBody.textContent = noteTxt || 'Sem notas do apresentador para esta lâmina.';
        notesBody.classList.toggle('empty', !noteTxt);
      }
      btnNotes?.classList.toggle('has-notes', Boolean(noteTxt));

      if (presentCache.has(presentIdx)) {
        if (slideImg) slideImg.src = presentCache.get(presentIdx);
        loadingEl?.classList.remove('visible');
        return;
      }

      loadingEl?.classList.add('visible');
      try {
        const frame = await captureSlideFrame(presentIdx);
        if (!isPresenting || myToken !== renderToken) return;
        if (slideImg) slideImg.src = frame;
      } finally {
        if (myToken === renderToken) loadingEl?.classList.remove('visible');
      }
    }

    async function openPresentation() {
      if (!overlay || !slides.length || isPresenting) return;
      snapshotCurrentSlide();
      returnSlideIdx = activeIdx;
      returnZoom = canvas.getZoom() || 1;
      presentCache = new Map();
      isPresenting = true;

      overlay.classList.add('open');
      overlay.setAttribute('aria-hidden', 'false');
      await showPresentSlide(returnSlideIdx);
    }

    async function closePresentation() {
      if (!isPresenting) return;
      isPresenting = false;
      renderToken++;
      overlay?.classList.remove('open');
      overlay?.setAttribute('aria-hidden', 'true');
      notesDrawer?.classList.remove('open');
      btnNotes?.classList.remove('active');

      if (document.fullscreenElement === overlay) {
        document.exitFullscreen?.().catch(() => {});
      }

      await loadSlideIntoCanvas(returnSlideIdx);
      canvas.setZoom(returnZoom);
      canvas.setDimensions({ width: Math.round(W * returnZoom), height: Math.round(H * returnZoom) });
      canvas.renderAll();
      presentCache.clear();
    }

    function togglePresentFullscreen() {
      if (!overlay) return;
      if (document.fullscreenElement === overlay) {
        document.exitFullscreen?.().catch(() => {});
      } else {
        overlay.requestFullscreen?.().catch(() => {});
      }
    }

    function togglePresentNotes() {
      if (!notesDrawer) return;
      const next = !notesDrawer.classList.contains('open');
      notesDrawer.classList.toggle('open', next);
      btnNotes?.classList.toggle('active', next);
    }

    document.getElementById('btnPresentMode')?.addEventListener('click', openPresentation);
    btnPrev?.addEventListener('click', () => showPresentSlide(presentIdx - 1));
    btnNext?.addEventListener('click', () => showPresentSlide(presentIdx + 1));
    btnNotes?.addEventListener('click', togglePresentNotes);
    btnCloseNotes?.addEventListener('click', togglePresentNotes);
    btnFs?.addEventListener('click', togglePresentFullscreen);
    btnExit?.addEventListener('click', closePresentation);

    document.addEventListener('keydown', (e) => {
      if (e.key === 'F5' && !isPresenting) {
        e.preventDefault();
        openPresentation();
        return;
      }
      if (!isPresenting) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        closePresentation();
      } else if (e.key === 'ArrowRight' || e.key === 'PageDown' || e.key === ' ') {
        e.preventDefault();
        showPresentSlide(presentIdx + 1);
      } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
        e.preventDefault();
        showPresentSlide(presentIdx - 1);
      } else if (e.key.toLowerCase() === 'n') {
        e.preventDefault();
        togglePresentNotes();
      } else if (e.key.toLowerCase() === 'f') {
        e.preventDefault();
        togglePresentFullscreen();
      }
    });
  })();
  // === Fase 10: Alinhar & Distribuir Múltiplos, Agrupar/Desagrupar (Ctrl+G) e Fundo em Lote ===
  (function initPhase10MultiSelectAndBatch() {
    const scopeHint = document.getElementById('alignScopeHint');
    const alignBtns = Array.from(document.querySelectorAll('#objAlignBox [data-align-obj]'));
    const distBtns = Array.from(document.querySelectorAll('#objAlignBox [data-dist-obj]'));
    const btnGroup = document.getElementById('btnGroupObjs');
    const btnUngroup = document.getElementById('btnUngroupObjs');

    function syncAlignGroupUi() {
      const obj = canvas.getActiveObject();
      const isMulti = Boolean(obj && obj.type === 'activeSelection' && typeof obj.getObjects === 'function');
      const count = isMulti ? obj.getObjects().length : (obj ? 1 : 0);
      const isUserGroup = Boolean(obj && obj.type === 'group' && !obj.studioTable);

      alignBtns.forEach((b) => { b.disabled = count < 1; });
      distBtns.forEach((b) => { b.disabled = count < 3; });
      if (btnGroup) btnGroup.disabled = count < 2;
      if (btnUngroup) btnUngroup.disabled = !isUserGroup;

      if (scopeHint) {
        if (count === 0) scopeHint.textContent = 'Selecione';
        else if (isMulti) scopeHint.textContent = count + ' selecionados';
        else if (isUserGroup) scopeHint.textContent = 'Grupo selecionado';
        else scopeHint.textContent = 'Alinhar à lâmina';
      }
    }

    function alignSelection(mode) {
      const active = canvas.getActiveObject();
      if (!active) return;

      if (active.type === 'activeSelection' && typeof active.getObjects === 'function') {
        const objs = active.getObjects().slice();
        if (objs.length < 2) return;
        canvas.discardActiveObject();

        const boxes = objs.map((o) => {
          o.setCoords();
          return { obj: o, b: o.getBoundingRect(true, true) };
        });
        const minL = Math.min(...boxes.map((x) => x.b.left));
        const maxR = Math.max(...boxes.map((x) => x.b.left + x.b.width));
        const minT = Math.min(...boxes.map((x) => x.b.top));
        const maxB = Math.max(...boxes.map((x) => x.b.top + x.b.height));
        const midX = (minL + maxR) / 2;
        const midY = (minT + maxB) / 2;

        boxes.forEach(({ obj, b }) => {
          let dx = 0;
          let dy = 0;
          if (mode === 'left') dx = minL - b.left;
          else if (mode === 'centerH') dx = midX - (b.left + b.width / 2);
          else if (mode === 'right') dx = maxR - (b.left + b.width);
          else if (mode === 'top') dy = minT - b.top;
          else if (mode === 'centerV') dy = midY - (b.top + b.height / 2);
          else if (mode === 'bottom') dy = maxB - (b.top + b.height);

          if (dx !== 0) obj.set('left', (obj.left || 0) + dx);
          if (dy !== 0) obj.set('top', (obj.top || 0) + dy);
          obj.setCoords();
        });

        const nextSel = new fabric.ActiveSelection(objs, { canvas });
        canvas.setActiveObject(nextSel);
        canvas.requestRenderAll();
        syncInspectorFromActive();
        syncAlignGroupUi();
        if (typeof captureHistoryState === 'function') captureHistoryState();
        setStatus('Elementos alinhados.');
        return;
      }

      // Alinhamento de 1 objeto em relação à lâmina (1280 x 720)
      active.setCoords();
      const b = active.getBoundingRect(true, true);
      let dx = 0;
      let dy = 0;
      if (mode === 'left') dx = 0 - b.left;
      else if (mode === 'centerH') dx = (W / 2) - (b.left + b.width / 2);
      else if (mode === 'right') dx = W - (b.left + b.width);
      else if (mode === 'top') dy = 0 - b.top;
      else if (mode === 'centerV') dy = (H / 2) - (b.top + b.height / 2);
      else if (mode === 'bottom') dy = H - (b.top + b.height);

      if (dx !== 0) active.set('left', (active.left || 0) + dx);
      if (dy !== 0) active.set('top', (active.top || 0) + dy);
      active.setCoords();
      canvas.requestRenderAll();
      syncInspectorFromActive();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      setStatus('Elemento alinhado à lâmina.');
    }

    function distributeSelection(axis) {
      const active = canvas.getActiveObject();
      if (!active || active.type !== 'activeSelection' || typeof active.getObjects !== 'function') return;
      const objs = active.getObjects().slice();
      if (objs.length < 3) {
        setStatus('Selecione 3 ou mais elementos para distribuir.');
        return;
      }

      canvas.discardActiveObject();
      const items = objs.map((o) => {
        o.setCoords();
        return { obj: o, b: o.getBoundingRect(true, true) };
      });

      if (axis === 'h') {
        items.sort((a, b) => a.b.left - b.b.left);
        const firstLeft = items[0].b.left;
        const lastRight = items[items.length - 1].b.left + items[items.length - 1].b.width;
        const totalObjW = items.reduce((sum, it) => sum + it.b.width, 0);
        const gap = (lastRight - firstLeft - totalObjW) / (items.length - 1);
        let cursor = firstLeft + items[0].b.width + gap;
        for (let i = 1; i < items.length - 1; i++) {
          const dx = cursor - items[i].b.left;
          items[i].obj.set('left', (items[i].obj.left || 0) + dx);
          items[i].obj.setCoords();
          cursor += items[i].b.width + gap;
        }
      } else {
        items.sort((a, b) => a.b.top - b.b.top);
        const firstTop = items[0].b.top;
        const lastBottom = items[items.length - 1].b.top + items[items.length - 1].b.height;
        const totalObjH = items.reduce((sum, it) => sum + it.b.height, 0);
        const gap = (lastBottom - firstTop - totalObjH) / (items.length - 1);
        let cursor = firstTop + items[0].b.height + gap;
        for (let i = 1; i < items.length - 1; i++) {
          const dy = cursor - items[i].b.top;
          items[i].obj.set('top', (items[i].obj.top || 0) + dy);
          items[i].obj.setCoords();
          cursor += items[i].b.height + gap;
        }
      }

      const nextSel = new fabric.ActiveSelection(objs, { canvas });
      canvas.setActiveObject(nextSel);
      canvas.requestRenderAll();
      syncInspectorFromActive();
      syncAlignGroupUi();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      setStatus(axis === 'h' ? 'Distribuído horizontalmente.' : 'Distribuído verticalmente.');
    }

    function groupActiveSelection() {
      const active = canvas.getActiveObject();
      if (!active || active.type !== 'activeSelection' || typeof active.toGroup !== 'function') {
        setStatus('Selecione 2 ou mais elementos (Shift+clique) para agrupar.');
        return;
      }
      const grp = active.toGroup();
      grp.set({ studioGroup: true, objectCaching: false });
      grp.setCoords();
      canvas.setActiveObject(grp);
      canvas.requestRenderAll();
      syncInspectorFromActive();
      syncAlignGroupUi();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      setStatus('Elementos agrupados (100% editáveis no PowerPoint).');
    }

    function ungroupActiveSelection() {
      const active = canvas.getActiveObject();
      if (!active || active.type !== 'group' || active.studioTable || typeof active.toActiveSelection !== 'function') {
        setStatus('Selecione um grupo para desagrupar.');
        return;
      }
      const sel = active.toActiveSelection();
      if (sel && typeof sel.getObjects === 'function') {
        sel.getObjects().forEach((ch) => {
          ch.setCoords();
          if (ch.type === 'image' && ch.studioMask === 'circle' && typeof applyImageMask === 'function') {
            applyImageMask(ch, 'circle', true);
          }
        });
      }
      canvas.requestRenderAll();
      syncInspectorFromActive();
      syncAlignGroupUi();
      if (typeof captureHistoryState === 'function') captureHistoryState();
      setStatus('Grupo desfeito.');
    }

    alignBtns.forEach((btn) => btn.addEventListener('click', () => alignSelection(btn.dataset.alignObj)));
    distBtns.forEach((btn) => btn.addEventListener('click', () => distributeSelection(btn.dataset.distObj)));
    btnGroup?.addEventListener('click', groupActiveSelection);
    btnUngroup?.addEventListener('click', ungroupActiveSelection);

    // Atalhos Ctrl+G (agrupar) e Ctrl+Shift+G (desagrupar)
    document.addEventListener('keydown', (e) => {
      const activeTag = document.activeElement?.tagName || '';
      const activeObj = canvas.getActiveObject();
      const isEditingText = Boolean(activeObj && activeObj.isEditing);
      if (['INPUT', 'TEXTAREA', 'SELECT'].includes(activeTag) || isEditingText) return;
      if ((e.ctrlKey || e.metaKey) && !e.altKey && (e.key || '').toLowerCase() === 'g') {
        e.preventDefault();
        if (e.shiftKey) ungroupActiveSelection();
        else groupActiveSelection();
      }
    });

    ['selection:created', 'selection:updated', 'selection:cleared', 'object:modified'].forEach((ev) => {
      canvas.on(ev, syncAlignGroupUi);
    });
    setTimeout(syncAlignGroupUi, 220);

    // === Aplicar Fundo em Lote + Remover Arte de Fundo ===
    document.getElementById('btnClearBgImg')?.addEventListener('click', () => {
      if (!slides[activeIdx]) return;
      slides[activeIdx].background_image = null;
      canvas.setBackgroundImage(null, () => {
        canvas.requestRenderAll();
        renderThumbnails();
        if (typeof captureHistoryState === 'function') captureHistoryState();
      });
      setStatus('Imagem de fundo removida desta lâmina.');
    });

    function applyCurrentBgToSlides(skipCover) {
      if (!slides[activeIdx] || !slides.length) return;
      snapshotCurrentSlide();
      const bgImg = slides[activeIdx].background_image || null;
      const bgColor = (typeof canvas.backgroundColor === 'string' && canvas.backgroundColor) ? canvas.backgroundColor : '#1e1b4b';
      const dirtyIndices = [];

      slides.forEach((s, idx) => {
        if (skipCover && idx === 0) return;
        s.background_image = bgImg;
        if (s.canvas_json && typeof s.canvas_json === 'object') {
          s.canvas_json.background = bgColor;
          delete s.canvas_json.backgroundImage;
        }
        dirtyIndices.push(idx);
      });

      if (dirtyIndices.length === 0) {
        setStatus('Nenhuma lâmina interna encontrada para aplicar o fundo.');
        return;
      }

      window.dispatchEvent(new CustomEvent('studio:batch-slides-dirty', { detail: { indices: dirtyIndices } }));
      renderThumbnails();
      setStatus(`Fundo aplicado em ${dirtyIndices.length} lâmina(s)${skipCover ? ' (capa preservada)' : ''}.`);
    }

    document.getElementById('btnApplyBgAll')?.addEventListener('click', () => applyCurrentBgToSlides(false));
    document.getElementById('btnApplyBgInner')?.addEventListener('click', () => applyCurrentBgToSlides(true));
  })();
  // === Fase 11: Galeria de Logos das Emissoras & Gerador de QR Code Clicável ===
  (function initPhase11LogosAndQr() {
    const vehicles = Array.isArray(window.STUDIO_CONFIG?.vehicles) ? window.STUDIO_CONFIG.vehicles : [];
    const logosPopover = document.getElementById('logosPopover');
    const logosGrid = document.getElementById('vehicleLogosGrid');
    const bgsSection = document.getElementById('vehicleBgsSection');
    const bgsList = document.getElementById('vehicleBgsList');

    // 1. Popular Galeria de Logos e Fundos das Emissoras
    if (logosGrid) {
      const withLogo = vehicles.filter((v) => v.logo_path);
      if (withLogo.length === 0) {
        logosGrid.innerHTML = '<div style="grid-column:1/-1;font-size:11.5px;color:var(--muted);padding:6px 0;">Nenhum logo cadastrado nos veículos.</div>';
      } else {
        logosGrid.innerHTML = '';
        withLogo.forEach((v) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'logo-asset-card';
          btn.title = 'Inserir logo: ' + v.name;
          btn.innerHTML = `<div class="logo-asset-thumb"><img src="${storageUrl(v.logo_path)}" alt="${v.name}" /></div><span>${v.name}</span>`;
          btn.addEventListener('click', () => {
            logosPopover?.classList.remove('open');
            fabric.Image.fromURL(storageUrl(v.logo_path), (img) => {
              if (!img) {
                setStatus('Não foi possível carregar o logo de ' + v.name);
                return;
              }
              const maxW = 240;
              const maxH = 140;
              const sc = Math.min(maxW / (img.width || maxW), maxH / (img.height || maxH), 1);
              img.set({
                left: Math.round((W - (img.width || maxW) * sc) / 2),
                top: 48,
                scaleX: sc,
                scaleY: sc,
              });
              canvas.add(img);
              canvas.setActiveObject(img);
              canvas.requestRenderAll();
              syncInspectorFromActive();
              if (typeof captureHistoryState === 'function') captureHistoryState();
              setStatus('Logo inserido: ' + v.name);
            }, { crossOrigin: 'anonymous' });
          });
          logosGrid.appendChild(btn);
        });
      }
    }

    if (bgsList && bgsSection) {
      const bgItems = [];
      vehicles.forEach((v) => {
        if (v.pptx_cover_image_path) bgItems.push({ label: v.name + ' (Capa)', path: v.pptx_cover_image_path });
        if (v.pptx_bg_image_path) bgItems.push({ label: v.name + ' (Fundo)', path: v.pptx_bg_image_path });
      });
      if (bgItems.length > 0) {
        bgsSection.style.display = '';
        bgsList.innerHTML = '';
        bgItems.forEach((item) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'logo-bg-item';
          btn.title = 'Aplicar como fundo da lâmina atual';
          btn.innerHTML = `<img src="${storageUrl(item.path)}" alt="${item.label}" /><span>${item.label}</span>`;
          btn.addEventListener('click', () => {
            logosPopover?.classList.remove('open');
            if (!slides[activeIdx]) return;
            slides[activeIdx].background_image = item.path;
            applyBackgroundImageToCanvas(item.path);
            renderThumbnails();
            window.dispatchEvent(new CustomEvent('studio:batch-slides-dirty', { detail: { indices: [activeIdx] } }));
            setStatus('Fundo aplicado: ' + item.label);
          });
          bgsList.appendChild(btn);
        });
      }
    }

    document.getElementById('tbLogosToggle')?.addEventListener('click', (e) => {
      e.stopPropagation();
      document.getElementById('shapePopover')?.classList.remove('open');
      document.getElementById('tablePopover')?.classList.remove('open');
      logosPopover?.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (logosPopover && !logosPopover.contains(e.target) && !e.target.closest('#tbLogosWrap')) {
        logosPopover.classList.remove('open');
      }
    });

    // 2. Gerador de QR Code Clicável (ISO/IEC 18004 local)
    const qrModal = document.getElementById('qrGeneratorModal');
    const qrPreviewCanvas = document.getElementById('qrPreviewCanvas');
    const qrResolvedHint = document.getElementById('qrResolvedUrlHint');
    const qrUrlInput = document.getElementById('qrUrlInput');
    const qrWaPhone = document.getElementById('qrWaPhone');
    const qrWaMsg = document.getElementById('qrWaMsg');
    const qrMailTo = document.getElementById('qrMailTo');
    const qrMailSubj = document.getElementById('qrMailSubj');
    const qrFgColor = document.getElementById('qrFgColor');
    const qrBgColor = document.getElementById('qrBgColor');
    const qrTransparentBg = document.getElementById('qrTransparentBg');
    const qrCaptionInput = document.getElementById('qrCaptionInput');
    const qrCaptionColor = document.getElementById('qrCaptionColor');
    const btnInsertQr = document.getElementById('btnInsertQrCode');

    let qrMode = 'url';

    function resolveQrPayload() {
      if (qrMode === 'whatsapp') {
        let digits = String(qrWaPhone?.value || '').replace(/\D+/g, '');
        if (!digits) return '';
        if (digits.length === 10 || digits.length === 11) digits = '55' + digits;
        const msg = String(qrWaMsg?.value || '').trim();
        return 'https://wa.me/' + digits + (msg ? ('?text=' + encodeURIComponent(msg)) : '');
      }
      if (qrMode === 'email') {
        const mail = String(qrMailTo?.value || '').trim();
        if (!mail) return '';
        const subj = String(qrMailSubj?.value || '').trim();
        return 'mailto:' + mail + (subj ? ('?subject=' + encodeURIComponent(subj)) : '');
      }
      return normalizeStudioLinkUrl(qrUrlInput?.value || '');
    }

    function encodeUtf8BytesForQr(str) {
      const bytes = new TextEncoder().encode(str);
      let bin = '';
      for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
      return bin;
    }

    function drawQrToCanvas(targetCanvas, payload, sizePx) {
      const ctx = targetCanvas.getContext('2d');
      if (!ctx) return false;
      targetCanvas.width = sizePx;
      targetCanvas.height = sizePx;
      ctx.clearRect(0, 0, sizePx, sizePx);

      if (!payload || typeof window.qrcode !== 'function') {
        return false;
      }

      const fg = qrFgColor?.value || '#0f172a';
      const bg = qrBgColor?.value || '#ffffff';
      const transparent = Boolean(qrTransparentBg?.checked);

      const qr = window.qrcode(0, 'M');
      qr.addData(encodeUtf8BytesForQr(payload), 'Byte');
      qr.make();

      const count = qr.getModuleCount();
      const quiet = 3;
      const totalModules = count + quiet * 2;
      const cell = Math.floor(sizePx / totalModules);
      const actualSize = cell * totalModules;
      const offset = Math.floor((sizePx - actualSize) / 2);

      if (!transparent) {
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, sizePx, sizePx);
      }

      ctx.fillStyle = fg;
      for (let r = 0; r < count; r++) {
        for (let c = 0; c < count; c++) {
          if (qr.isDark(r, c)) {
            ctx.fillRect(offset + (c + quiet) * cell, offset + (r + quiet) * cell, cell, cell);
          }
        }
      }
      return true;
    }

    function refreshQrPreview() {
      const url = resolveQrPayload();
      const ok = qrPreviewCanvas ? drawQrToCanvas(qrPreviewCanvas, url || 'https://beta.hzzq.com.br', 220) : false;
      if (qrResolvedHint) {
        qrResolvedHint.textContent = url || 'Digite um endereço, WhatsApp ou e-mail';
      }
      if (btnInsertQr) btnInsertQr.disabled = !url || !ok;
    }

    function switchQrMode(mode) {
      qrMode = mode;
      document.querySelectorAll('#qrModeTabs [data-qr-mode]').forEach((t) => {
        t.classList.toggle('active', t.dataset.qrMode === mode);
      });
      const panes = { url: 'qrPaneUrl', whatsapp: 'qrPaneWhatsapp', email: 'qrPaneEmail' };
      Object.entries(panes).forEach(([k, id]) => {
        const el = document.getElementById(id);
        if (el) el.style.display = k === mode ? 'flex' : 'none';
      });
      refreshQrPreview();
    }

    const QR_PRESETS = {
      classic: { fg: '#0f172a', bg: '#ffffff', transp: false, cap: '#ffffff' },
      white:   { fg: '#ffffff', bg: '#0f172a', transp: true,  cap: '#ffffff' },
      pampa:   { fg: '#5b117a', bg: '#ffffff', transp: false, cap: '#ffffff' },
      magenta: { fg: '#ec1e79', bg: '#ffffff', transp: false, cap: '#ffffff' },
    };

    document.querySelectorAll('#qrModeTabs [data-qr-mode]').forEach((btn) => {
      btn.addEventListener('click', () => switchQrMode(btn.dataset.qrMode));
    });

    document.querySelectorAll('#qrStylePresets [data-qr-preset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const p = QR_PRESETS[btn.dataset.qrPreset];
        if (!p) return;
        document.querySelectorAll('#qrStylePresets [data-qr-preset]').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        if (qrFgColor) qrFgColor.value = p.fg;
        if (qrBgColor) qrBgColor.value = p.bg;
        if (qrTransparentBg) qrTransparentBg.checked = p.transp;
        if (qrCaptionColor) qrCaptionColor.value = p.cap;
        refreshQrPreview();
      });
    });

    [qrUrlInput, qrWaPhone, qrWaMsg, qrMailTo, qrMailSubj, qrFgColor, qrBgColor, qrTransparentBg].forEach((el) => {
      el?.addEventListener('input', refreshQrPreview);
      el?.addEventListener('change', refreshQrPreview);
    });

    function openQrModal() {
      logosPopover?.classList.remove('open');
      document.getElementById('shapePopover')?.classList.remove('open');
      document.getElementById('tablePopover')?.classList.remove('open');
      qrModal?.classList.add('open');
      refreshQrPreview();
      setTimeout(() => {
        if (qrMode === 'url') qrUrlInput?.focus();
        else if (qrMode === 'whatsapp') qrWaPhone?.focus();
        else qrMailTo?.focus();
      }, 40);
    }

    function closeQrModal() {
      qrModal?.classList.remove('open');
    }

    document.getElementById('tbQrCode')?.addEventListener('click', openQrModal);
    document.getElementById('btnCloseQrModal')?.addEventListener('click', closeQrModal);
    document.getElementById('btnCancelQrModal')?.addEventListener('click', closeQrModal);
    qrModal?.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeQrModal();
    });

    btnInsertQr?.addEventListener('click', async () => {
      const payload = resolveQrPayload();
      if (!payload) return;
      try {
        btnInsertQr.disabled = true;
        setStatus('Gerando QR Code em alta definição...');

        const off = document.createElement('canvas');
        if (!drawQrToCanvas(off, payload, 600)) {
          throw new Error('Falha ao codificar QR Code.');
        }

        const blob = await new Promise((resolve, reject) => {
          off.toBlob((b) => (b ? resolve(b) : reject(new Error('Falha ao gerar PNG do QR Code.'))), 'image/png');
        });
        const file = new File([blob], `studio-qr-${Date.now()}.png`, { type: 'image/png' });
        const uploadedPath = await uploadFileToStorage(file);

        const caption = String(qrCaptionInput?.value || '').trim();
        const capColor = qrCaptionColor?.value || '#ffffff';

        await new Promise((resolve) => {
          fabric.Image.fromURL(storageUrl(uploadedPath), (img) => {
            if (!img) {
              resolve();
              return;
            }
            const targetSize = 200;
            const sc = targetSize / (img.width || targetSize);
            const leftPos = Math.round((W - targetSize) / 2);
            const topPos = Math.round((H - targetSize) / 2);

            img.set({
              left: leftPos,
              top: topPos,
              scaleX: sc,
              scaleY: sc,
              studioLink: payload,
            });

            if (caption) {
              const capTb = new fabric.Textbox(caption, {
                left: leftPos - 20,
                top: topPos + targetSize + 10,
                width: targetSize + 40,
                fontFamily: 'Montserrat',
                fontSize: 16,
                fontWeight: '700',
                fill: capColor,
                textAlign: 'center',
                studioLink: payload,
                splitByGrapheme: false,
                objectCaching: false,
              });
              const grp = new fabric.Group([img, capTb], {
                studioGroup: true,
                studioLink: payload,
                objectCaching: false,
              });
              canvas.add(grp);
              canvas.setActiveObject(grp);
            } else {
              canvas.add(img);
              canvas.setActiveObject(img);
            }

            canvas.requestRenderAll();
            syncInspectorFromActive();
            if (typeof captureHistoryState === 'function') captureHistoryState();
            setStatus('QR Code clicável inserido na lâmina.');
            resolve();
          }, { crossOrigin: 'anonymous' });
        });

        closeQrModal();
      } catch (err) {
        setStatus('Erro ao gerar QR Code: ' + (err?.message || err));
      } finally {
        btnInsertQr.disabled = false;
      }
    });
  })();
  // === Fase 12: Importador de PowerPoint (.pptx) — Apenas no Cadastro de Planos Prontos ===
  (function initPhase12PptxImport() {
    const isProposalMode = new URLSearchParams(window.location.search).get('mode') === 'proposal';
    const openBtn = document.getElementById('btnOpenImportPptx');
    if (isProposalMode) {
      if (openBtn) openBtn.style.display = 'none';
      return;
    }

    const importUrl = window.STUDIO_CONFIG?.importPptxUrl;
    const modal = document.getElementById('importPptxModal');
    const fileInput = document.getElementById('importPptxFileInput');
    const dropzone = document.getElementById('importPptxDropzone');
    const fileNameEl = document.getElementById('importPptxFileName');
    const statusEl = document.getElementById('importPptxStatus');
    const btnConfirm = document.getElementById('btnConfirmImportPptx');

    let selectedFile = null;

    function setModalStatus(msg, isErr) {
      if (!statusEl) return;
      statusEl.textContent = msg || '';
      statusEl.classList.toggle('err', Boolean(isErr));
    }

    function selectPptxFile(file) {
      if (!file) return;
      if (!/\.pptx$/i.test(file.name)) {
        setModalStatus('Selecione um arquivo válido com extensão .pptx.', true);
        selectedFile = null;
        if (btnConfirm) btnConfirm.disabled = true;
        return;
      }
      selectedFile = file;
      if (fileNameEl) {
        const mb = (file.size / (1024 * 1024)).toFixed(2);
        fileNameEl.textContent = `${file.name} (${mb} MB)`;
      }
      setModalStatus('Pronto para converter em lâminas editáveis.', false);
      if (btnConfirm) btnConfirm.disabled = false;
    }

    function openImportModal() {
      selectedFile = null;
      if (fileInput) fileInput.value = '';
      if (fileNameEl) fileNameEl.textContent = 'Clique ou arraste um arquivo .pptx aqui';
      setModalStatus('', false);
      if (btnConfirm) btnConfirm.disabled = true;
      modal?.classList.add('open');
    }

    function closeImportModal() {
      modal?.classList.remove('open');
    }

    openBtn?.addEventListener('click', openImportModal);
    document.getElementById('btnCloseImportPptx')?.addEventListener('click', closeImportModal);
    document.getElementById('btnCancelImportPptx')?.addEventListener('click', closeImportModal);
    modal?.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeImportModal();
    });

    fileInput?.addEventListener('change', (e) => {
      const f = e.target.files?.[0];
      if (f) selectPptxFile(f);
    });

    dropzone?.addEventListener('dragover', (e) => {
      e.preventDefault();
      dropzone.classList.add('dragover');
    });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
    dropzone?.addEventListener('drop', (e) => {
      e.preventDefault();
      dropzone.classList.remove('dragover');
      const f = e.dataTransfer?.files?.[0];
      if (f) selectPptxFile(f);
    });

    btnConfirm?.addEventListener('click', async () => {
      if (!selectedFile || !importUrl) return;
      try {
        btnConfirm.disabled = true;
        setModalStatus('Convertendo slides, imagens, textos e formas do PowerPoint...', false);
        setStatus('Importando arquivo .pptx...');

        const fd = new FormData();
        fd.append('pptx_file', selectedFile);
        if (currentProduct?.vehicle_id) {
          fd.append('vehicle_id', String(currentProduct.vehicle_id));
        }

        const res = await fetch(importUrl, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json',
          },
          body: fd,
        });

        const payload = await res.json().catch(() => ({}));
        if (!res.ok || !Array.isArray(payload.slides) || payload.slides.length === 0) {
          throw new Error(payload.message || 'Não foi possível importar lâminas deste .pptx.');
        }

        const mode = document.querySelector('input[name="importPptxMode"]:checked')?.value || 'append';
        snapshotCurrentSlide();

        const incoming = payload.slides;
        let firstImportedIdx = 0;

        if (mode === 'replace') {
          slides = incoming;
          firstImportedIdx = 0;
        } else {
          const onlyBlank = slides.length === 1
            && !slides[0].background_image
            && (!slides[0].canvas_json?.objects || slides[0].canvas_json.objects.length === 0);
          if (onlyBlank) {
            slides = incoming;
            firstImportedIdx = 0;
          } else {
            firstImportedIdx = slides.length;
            slides = slides.concat(incoming);
          }
        }

        renderThumbnails();
        await loadSlideIntoCanvas(firstImportedIdx);
        renderThumbnails();

        const totalObjs = incoming.reduce((acc, s) => acc + (s.canvas_json?.objects?.length || 0), 0);
        setStatus(`PPTX importado: ${incoming.length} lâmina(s) e ${totalObjs} elemento(s) editáveis.`);
        closeImportModal();
      } catch (err) {
        setModalStatus(err?.message || 'Erro ao importar .pptx.', true);
        setStatus('Erro na importação do PPTX.');
      } finally {
        if (btnConfirm) btnConfirm.disabled = !selectedFile;
      }
    });
  })();
})();
