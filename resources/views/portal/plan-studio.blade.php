<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Estúdio Visual 16:9 — Rede Pampa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@400;500;600;700;800&family=Roboto+Condensed:wght@400;500;700&display=swap" rel="stylesheet" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
  <style>
    :root {
      --bg-app: #070b14;
      --bg-panel: rgba(15, 23, 42, 0.92);
      --bg-card: #131c31;
      --bg-card-hover: #1a2642;
      --border: rgba(148, 163, 184, 0.14);
      --border-strong: rgba(148, 163, 184, 0.25);
      --text: #f8fafc;
      --muted: #94a3b8;
      --accent: #f97316;
      --accent-hover: #ea580c;
      --accent-soft: rgba(249, 115, 22, 0.14);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: var(--bg-app);
      color: var(--text);
      height: 100vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      -webkit-font-smoothing: antialiased;
    }
    .topbar {
      height: 60px;
      background: var(--bg-panel);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 18px;
      gap: 12px;
      z-index: 10;
    }
    .topbar-left, .topbar-right { display: flex; align-items: center; gap: 8px; }
    .brand-pill {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      color: #fdba74;
      background: var(--accent-soft);
      border: 1px solid rgba(249, 115, 22, 0.3);
      padding: 5px 10px;
      border-radius: 999px;
      white-space: nowrap;
    }
    select, input[type="text"], input[type="number"], textarea {
      background: var(--bg-card);
      color: var(--text);
      border: 1px solid var(--border);
      border-radius: 9px;
      padding: 8px 11px;
      font-size: 12.5px;
      font-family: inherit;
      transition: border-color .15s, box-shadow .15s, background .15s;
      width: 100%;
    }
    .topbar select { width: auto; max-width: 280px; }
    select:focus, input[type="text"]:focus, input[type="number"]:focus, textarea:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.16);
    }
    .btn {
      border: 1px solid var(--border-strong);
      background: var(--bg-card);
      color: var(--text);
      border-radius: 9px;
      padding: 8px 13px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      transition: all .15s ease;
      white-space: nowrap;
    }
    .btn:hover { background: var(--bg-card-hover); border-color: rgba(248, 250, 252, 0.28); transform: translateY(-1px); }
    .btn:active { transform: translateY(0); }
    .btn-primary {
      background: linear-gradient(135deg, #f97316, #ea580c);
      border-color: transparent;
      color: #fff;
      box-shadow: 0 6px 20px rgba(234, 88, 12, 0.35);
    }
    .btn-primary:hover { background: linear-gradient(135deg, #fb923c, #ea580c); box-shadow: 0 8px 24px rgba(234, 88, 12, 0.45); }
    .btn-danger {
      background: rgba(127, 29, 29, 0.35);
      border-color: rgba(248, 113, 113, 0.3);
      color: #fca5a5;
    }
    .btn-danger:hover { background: rgba(153, 27, 27, 0.6); color: #fecaca; }

    .workspace {
      flex: 1;
      display: grid;
      grid-template-columns: 228px 1fr 312px;
      min-height: 0;
    }
    .sidebar-slides {
      background: var(--bg-panel);
      border-right: 1px solid var(--border);
      padding: 14px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .sidebar-header {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--muted);
      padding: 0 2px;
    }
    .slide-thumb {
      background: var(--bg-card);
      border: 1.5px solid var(--border);
      border-radius: 12px;
      padding: 8px;
      cursor: pointer;
      transition: all .16s ease;
    }
    .slide-thumb:hover { border-color: var(--border-strong); background: var(--bg-card-hover); }
    .slide-thumb.active {
      border-color: var(--accent);
      background: rgba(249, 115, 22, 0.08);
      box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.14);
    }
    .slide-thumb-ratio {
      width: 100%;
      aspect-ratio: 16/9;
      background: #090e1a;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      color: var(--muted);
      overflow: hidden;
      margin-bottom: 7px;
      border: 1px solid rgba(255,255,255,0.05);
    }
    .slide-thumb-ratio img { width: 100%; height: 100%; object-fit: cover; }
    .slide-thumb-title { font-size: 11.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #e2e8f0; }

    .canvas-area {
      background-color: var(--bg-app);
      background-image: radial-gradient(rgba(148, 163, 184, 0.12) 1px, transparent 1px);
      background-size: 20px 20px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 24px;
      gap: 14px;
      overflow: hidden;
    }
    .canvas-frame-wrap {
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 25px 70px rgba(0, 0, 0, 0.72), 0 0 0 1px rgba(255, 255, 255, 0.08);
      line-height: 0;
    }
    .canvas-hint {
      font-size: 11.5px;
      color: var(--muted);
      background: rgba(15, 23, 42, 0.75);
      border: 1px solid var(--border);
      padding: 6px 14px;
      border-radius: 999px;
    }

    .inspector {
      background: var(--bg-panel);
      border-left: 1px solid var(--border);
      padding: 14px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .panel-box {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .panel-title {
      font-size: 10.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.07em;
      color: var(--muted);
    }
    .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 7px; }
    label.field-label {
      font-size: 11px;
      font-weight: 500;
      color: #cbd5e1;
      display: flex;
      flex-direction: column;
      gap: 5px;
    }
    input[type="color"] {
      width: 100%;
      height: 36px;
      padding: 3px;
      border-radius: 9px;
      border: 1px solid var(--border);
      background: #0b1120;
      cursor: pointer;
    }
    .file-pill {
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 36px;
      border-radius: 9px;
      border: 1px dashed var(--border-strong);
      background: rgba(15, 23, 42, 0.55);
      font-size: 11.5px;
      font-weight: 600;
      color: #e2e8f0;
      cursor: pointer;
      transition: all .15s ease;
    }
    .file-pill:hover { border-color: var(--accent); color: #fdba74; background: var(--accent-soft); }
    .file-pill input[type="file"] { display: none; }
  </style>
</head>
<body>
  <div class="topbar">
    <div class="topbar-left">
      <a href="{{ route('portal.planning.index') }}" class="btn">← Propostas</a>
      <span class="brand-pill">16:9 Studio</span>
      <select id="planSelector">
        @foreach ($products as $p)
          <option value="{{ $p->id }}" {{ ($selectedProduct && $selectedProduct->id === $p->id) ? 'selected' : '' }}>
            {{ $p->name }} {{ $p->vehicle ? '(' . $p->vehicle->name . ')' : '' }}
          </option>
        @endforeach
      </select>
      <button type="button" id="btnAddSlide" class="btn">+ Lâmina</button>
      <button type="button" id="btnDupSlide" class="btn">Duplicar</button>
      <button type="button" id="btnDelSlide" class="btn btn-danger">Excluir</button>
    </div>
    <div class="topbar-right">
      <span id="statusMsg" style="font-size:12px;color:#94a3b8;"></span>
      <button type="button" id="btnSavePlanStudio" class="btn btn-primary">Salvar Plano Pronto</button>
    </div>
  </div>

  <div class="workspace">
    <aside class="sidebar-slides">
      <div class="sidebar-header">Lâminas do Plano</div>
      <div id="slidesList" style="display:flex;flex-direction:column;gap:10px;"></div>
    </aside>

    <main class="canvas-area">
      <div class="canvas-frame-wrap">
        <canvas id="studioCanvas" width="1280" height="720"></canvas>
      </div>
      <div class="canvas-hint">Arraste · Redimensione nos cantos · Duplo clique no texto · Delete para remover</div>
    </main>

    <aside class="inspector">
      <div class="panel-box">
        <div class="panel-title">Inserir na Lâmina</div>
        <div class="row-3">
          <button type="button" id="btnAddText" class="btn">+ Texto</button>
          <button type="button" id="btnAddRect" class="btn">+ Faixa</button>
          <label class="file-pill">
            + Imagem
            <input type="file" id="imgUploadInput" accept="image/*" />
          </label>
        </div>
      </div>

      <div class="panel-box">
        <div class="panel-title">Lâmina &amp; Fundo</div>
        <label class="field-label">
          Título interno da lâmina
          <input type="text" id="slideTitleInput" />
        </label>
        <div class="row-2">
          <label class="field-label">
            Cor de fundo
            <input type="color" id="slideBgColor" value="#1e1b4b" />
          </label>
          <label class="field-label">
            Imagem de fundo
            <span class="file-pill">
              Escolher arte
              <input type="file" id="bgUploadInput" accept="image/*" />
            </span>
          </label>
        </div>
      </div>

      <div class="panel-box" id="objPropsBox">
        <div class="panel-title">Elemento Selecionado</div>
        <label class="field-label">
          Conteúdo do texto
          <textarea id="objTextInput" rows="2"></textarea>
        </label>
        <div class="row-2">
          <label class="field-label">
            Fonte
            <select id="objFontFamily">
              <option value="Montserrat">Montserrat</option>
              <option value="Roboto Condensed">Roboto Condensed</option>
              <option value="Inter">Inter</option>
              <option value="Arial">Arial</option>
            </select>
          </label>
          <label class="field-label">
            Tamanho (px)
            <input type="number" id="objFontSize" min="10" max="140" value="32" />
          </label>
        </div>
        <div class="row-2">
          <label class="field-label">
            Cor / Preenchimento
            <input type="color" id="objFillColor" value="#ffffff" />
          </label>
          <label class="field-label">
            Alinhamento
            <select id="objTextAlign">
              <option value="left">Esquerda</option>
              <option value="center">Centro</option>
              <option value="right">Direita</option>
            </select>
          </label>
        </div>
        <div class="row-2">
          <button type="button" class="btn-mini" id="btnToggleBold" style="font-weight:700;">Negrito (B)</button>
          <button type="button" class="btn-mini" id="btnToggleItalic" style="font-style:italic;">Itálico (I)</button>
        </div>
        <div class="row-2">
          <label class="field-label">
            Espaço letras
            <input type="number" id="objCharSpacing" step="10" min="-200" max="800" value="0" />
          </label>
          <label class="field-label">
            Espaço linhas
            <input type="number" id="objLineHeight" step="0.05" min="0.7" max="3" value="1.16" />
          </label>
        </div>
        <div class="row-2" id="rectCornerRow" style="display:none;">
          <label class="field-label">
            Raio cantos (px)
            <input type="number" id="objCornerRadius" step="1" min="0" max="120" value="0" />
          </label>
          <button type="button" class="btn-mini" id="btnSquareCorners">Sem arredondar (0)</button>
        </div>
        <div class="row-3">
          <button type="button" id="btnBringFront" class="btn">Frente</button>
          <button type="button" id="btnSendBack" class="btn">Trás</button>
          <button type="button" id="btnDelObj" class="btn btn-danger">Remover</button>
        </div>
      </div>
    </aside>
  </div>

  <script>
    (function () {
      const PRODUCTS = <?php echo json_encode($products->map(function ($p) {
          return [
              'id' => $p->id,
              'name' => $p->name,
              'ready_slides' => $p->ready_slides ?? [],
          ];
      })->values()->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
      const INITIAL_ID = {{ $selectedProduct ? $selectedProduct->id : 'null' }};
      const UPLOAD_URL = "{{ route('portal.planning.api.upload_asset') }}";
      const SAVE_URL = "{{ route('portal.planning.api.studio.save') }}";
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
        s.canvas_json = canvas.toJSON(['selectable', 'evented']);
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

      function loadSlideIntoCanvas(idx) {
        activeIdx = Math.max(0, Math.min(slides.length - 1, idx));
        const s = slides[activeIdx];
        if (!s) return Promise.resolve();

        const mySeq = ++canvasLoadSeq;
        document.getElementById('slideTitleInput').value = s.title || '';
        const prevZoom = canvas.getZoom();

        return (async () => {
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

        if (!obj) {
          textInput.value = '';
          if (charSpacingEl) charSpacingEl.value = 0;
          if (lineHeightEl) lineHeightEl.value = 1.16;
          if (boldBtn) boldBtn.classList.remove('active');
          if (italicBtn) italicBtn.classList.remove('active');
          return;
        }
        textInput.value = obj.text || '';
        if (obj.fontFamily) fontFamily.value = obj.fontFamily;
        if (obj.fontSize) fontSize.value = obj.fontSize;
        if (typeof obj.fill === 'string' && /^#[0-9a-f]{6}$/i.test(obj.fill)) fillColor.value = obj.fill;
        if (obj.textAlign) textAlign.value = obj.textAlign;
        if (charSpacingEl) charSpacingEl.value = Number(obj.charSpacing ?? 0);
        if (lineHeightEl) lineHeightEl.value = Number(obj.lineHeight ?? 1.16);

        const isBold = obj.fontWeight === 'bold' || Number(obj.fontWeight) >= 600;
        const isItalic = obj.fontStyle === 'italic';
        if (boldBtn) boldBtn.classList.toggle('active', Boolean(isBold));
        if (italicBtn) italicBtn.classList.toggle('active', Boolean(isItalic));

        const cornerRow = document.getElementById('rectCornerRow');
        const cornerInput = document.getElementById('objCornerRadius');
        const isRect = obj.type === 'rect';
        if (cornerRow) cornerRow.style.display = isRect ? '' : 'none';
        if (isRect && cornerInput) {
          cornerInput.value = Number(obj.rx ?? 0);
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

      document.getElementById('btnAddText').addEventListener('click', () => {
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
      });

      document.getElementById('btnAddRect').addEventListener('click', () => {
        const r = new fabric.Rect({
          left: 100,
          top: 220,
          width: 420,
          height: 64,
          rx: 0,
          ry: 0,
          fill: '#ec4899',
        });
        canvas.add(r);
        canvas.setActiveObject(r);
        canvas.renderAll();
        syncInspectorFromActive();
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

      document.getElementById('objTextInput').addEventListener('input', (e) => {
        const obj = canvas.getActiveObject();
        if (obj && typeof obj.set === 'function' && 'text' in obj) {
          obj.set('text', e.target.value);
          canvas.renderAll();
        }
      });

      document.getElementById('objFontFamily').addEventListener('change', (e) => {
        const obj = canvas.getActiveObject();
        if (obj && 'fontFamily' in obj) { obj.set('fontFamily', e.target.value); canvas.renderAll(); }
      });

      document.getElementById('objFontSize').addEventListener('input', (e) => {
        const obj = canvas.getActiveObject();
        if (obj && 'fontSize' in obj) { obj.set('fontSize', Number(e.target.value) || 24); canvas.renderAll(); }
      });

      document.getElementById('objFillColor').addEventListener('input', (e) => {
        const obj = canvas.getActiveObject();
        if (obj) { obj.set('fill', e.target.value); canvas.renderAll(); }
      });

      document.getElementById('objTextAlign').addEventListener('change', (e) => {
        const obj = canvas.getActiveObject();
        if (obj && 'textAlign' in obj) { obj.set('textAlign', e.target.value); canvas.renderAll(); }
      });

      document.getElementById('btnToggleBold').addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        if (!obj || !('fontWeight' in obj)) return;
        const isBold = obj.fontWeight === 'bold' || Number(obj.fontWeight) >= 600;
        obj.set('fontWeight', isBold ? 'normal' : 'bold');
        canvas.requestRenderAll();
        syncInspectorFromActive();
      });

      document.getElementById('btnToggleItalic').addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        if (!obj || !('fontStyle' in obj)) return;
        obj.set('fontStyle', obj.fontStyle === 'italic' ? 'normal' : 'italic');
        canvas.requestRenderAll();
        syncInspectorFromActive();
      });

      document.getElementById('objCharSpacing').addEventListener('input', (e) => {
        const obj = canvas.getActiveObject();
        if (!obj || !('charSpacing' in obj)) return;
        const val = Number(e.target.value);
        obj.set('charSpacing', Number.isNaN(val) ? 0 : val);
        canvas.requestRenderAll();
      });

      document.getElementById('objLineHeight').addEventListener('input', (e) => {
        const obj = canvas.getActiveObject();
        if (!obj || !('lineHeight' in obj)) return;
        const val = Number(e.target.value);
        obj.set('lineHeight', Number.isNaN(val) || val <= 0 ? 1.16 : val);
        canvas.requestRenderAll();
      });

      document.getElementById('btnBringFront').addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        if (obj) { obj.bringToFront(); canvas.renderAll(); }
      });

      document.getElementById('btnSendBack').addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        if (obj) { obj.sendToBack(); canvas.renderAll(); }
      });

      const removeSelected = () => {
        const obj = canvas.getActiveObject();
        if (obj) { canvas.remove(obj); canvas.discardActiveObject(); canvas.renderAll(); syncInspectorFromActive(); }
      };

      document.getElementById('btnDelObj').addEventListener('click', removeSelected);
      document.addEventListener('keydown', (e) => {
        if ((e.key === 'Delete' || e.key === 'Backspace') && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) {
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
          canvas_json: canvas.toJSON(['selectable', 'evented', 'editable']),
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
        origLoadSlideIntoCanvas(idx);
        setTimeout(() => {
          const key = String(activeIdx);
          if (!undoStacks[key] || undoStacks[key].length === 0) {
            captureHistoryState();
          }
        }, 140);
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
            const dataUrl = canvas.toDataURL({ format: 'png', multiplier: 1 });
            payloadSlides.push({
              title: slides[i].title || `Lâmina ${i + 1}`,
              subtitle: slides[i].subtitle || '',
              body: slides[i].body || '',
              layout: 'canvas_16_9',
              background_image: slides[i].background_image || null,
              canvas_json: canvas.toJSON(['selectable', 'evented']),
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
          badge.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:9px;background:rgba(245,158,11,.16);border:1px solid rgba(245,158,11,.45);color:#fcd34d;font-size:12px;font-weight:700;';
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

                let dataUrl = canvas.toDataURL({ format: 'png', multiplier: 1 });
                let blob = dataUrlToBlob(dataUrl);
                let ext = 'png';
                if (blob.size > 7 * 1024 * 1024) {
                  dataUrl = canvas.toDataURL({ format: 'jpeg', quality: 0.92, multiplier: 1 });
                  blob = dataUrlToBlob(dataUrl);
                  ext = 'jpg';
                }

                const file = new File([blob], `proposal-slide-${Date.now()}-${i}.${ext}`, { type: blob.type });
                const uploadedPath = await uploadFileToStorage(file);

                slides[i].preview_image = uploadedPath;
                slides[i].photos = [uploadedPath];
                slides[i].layout = 'canvas_16_9';
                slides[i].canvas_json = canvas.toJSON(['selectable', 'evented']);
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

        // Marca slide ativo como editado em qualquer alteração no canvas ou controles
        ['object:modified', 'object:added', 'object:removed', 'text:changed'].forEach((ev) => {
          canvas.on(ev, markActiveProposalSlideDirty);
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
    })();
  </script>
</body>
</html>