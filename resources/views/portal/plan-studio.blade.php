<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Estúdio Visual 16:9 — Rede Pampa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@500;600;700;800&family=Roboto+Condensed:wght@500;700&display=swap" rel="stylesheet" />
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
              'reference_images' => $p->reference_images ?? [],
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
        if (/^https?:\/\//i.test(path)) return path;
        return '/storage/' + String(path).replace(/^\/+/, '');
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
        } else if (Array.isArray(prod.reference_images) && prod.reference_images.length) {
          slides = prod.reference_images.map((img, i) => makeDefaultSlide(i, img, `${prod.name} — Lâmina ${i + 1}`));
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

      function applyBackgroundImageToCanvas(imgPath) {
        if (!imgPath) {
          canvas.setBackgroundImage(null, canvas.renderAll.bind(canvas));
          return;
        }
        fabric.Image.fromURL(storageUrl(imgPath), (img) => {
          if (!img) return;
          const scale = Math.max(W / (img.width || W), H / (img.height || H));
          img.set({
            scaleX: scale,
            scaleY: scale,
            originX: 'left',
            originY: 'top',
            left: 0,
            top: 0,
          });
          canvas.setBackgroundImage(img, canvas.renderAll.bind(canvas));
        }, { crossOrigin: 'anonymous' });
      }

      function loadSlideIntoCanvas(idx) {
        activeIdx = Math.max(0, Math.min(slides.length - 1, idx));
        const s = slides[activeIdx];
        if (!s) return;

        document.getElementById('slideTitleInput').value = s.title || '';
        const prevZoom = canvas.getZoom();
        canvas.setZoom(1);
        canvas.setDimensions({ width: W, height: H });

        canvas.clear();
        canvas.backgroundColor = '#1e1b4b';

        const finishBg = () => {
          if (s.background_image) {
            applyBackgroundImageToCanvas(s.background_image);
          } else {
            canvas.renderAll();
          }
          canvas.setZoom(prevZoom);
          canvas.setDimensions({ width: Math.round(W * prevZoom), height: Math.round(H * prevZoom) });
          syncInspectorFromActive();
          renderThumbnails();
        };

        if (s.canvas_json && typeof s.canvas_json === 'object' && Array.isArray(s.canvas_json.objects)) {
          canvas.loadFromJSON(s.canvas_json, () => {
            if (s.canvas_json.background) {
              canvas.backgroundColor = s.canvas_json.background;
            }
            finishBg();
          });
        } else {
          const titleObj = new fabric.IText(s.title || 'TÍTULO DO PLANO', {
            left: 80,
            top: 90,
            fontFamily: 'Montserrat',
            fontSize: 44,
            fontWeight: '800',
            fill: '#ffffff',
          });
          canvas.add(titleObj);
          finishBg();
        }
      }

      function renderThumbnails() {
        const list = document.getElementById('slidesList');
        list.innerHTML = slides.map((s, i) => `
          <div class="slide-thumb ${i === activeIdx ? 'active' : ''}" data-sidx="${i}">
            <div class="slide-thumb-ratio">
              ${s.background_image ? `<img src="${storageUrl(s.background_image)}" alt="" />` : `<span>Lâmina ${i + 1}</span>`}
            </div>
            <div class="slide-thumb-title">${i + 1}. ${s.title || 'Sem título'}</div>
          </div>
        `).join('');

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

        if (!obj) {
          textInput.value = '';
          return;
        }
        textInput.value = obj.text || '';
        if (obj.fontFamily) fontFamily.value = obj.fontFamily;
        if (obj.fontSize) fontSize.value = obj.fontSize;
        if (typeof obj.fill === 'string' && /^#[0-9a-f]{6}$/i.test(obj.fill)) fillColor.value = obj.fill;
        if (obj.textAlign) textAlign.value = obj.textAlign;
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
        const t = new fabric.IText('Novo texto', {
          left: 120,
          top: 180,
          fontFamily: 'Montserrat',
          fontSize: 28,
          fontWeight: '700',
          fill: '#ffffff',
        });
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
          rx: 10,
          ry: 10,
          fill: '#ec4899',
        });
        canvas.add(r);
        canvas.setActiveObject(r);
        canvas.renderAll();
        syncInspectorFromActive();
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

      document.getElementById('btnSavePlanStudio').addEventListener('click', async () => {
        if (!currentProduct) return;
        try {
          setStatus('Salvando lâminas prontas...');
          snapshotCurrentSlide();

          const prevZoom = canvas.getZoom();
          const savedIdx = activeIdx;
          const payloadSlides = [];

          for (let i = 0; i < slides.length; i++) {
            loadSlideIntoCanvas(i);
            await new Promise((r) => setTimeout(r, 120));
            canvas.setZoom(1);
            canvas.setDimensions({ width: W, height: H });
            canvas.renderAll();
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

          loadSlideIntoCanvas(savedIdx);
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
          currentProduct.reference_images = data.reference_images;
          slides = JSON.parse(JSON.stringify(data.ready_slides));
          renderThumbnails();
          setStatus(`Salvo! ${slides.length} lâmina(s) pronta(s) no plano.`);
        } catch (err) {
          setStatus('Erro: ' + err.message);
        }
      });

      window.addEventListener('resize', scaleCanvasToFit);
      scaleCanvasToFit();
      loadProductSlides(currentProduct);
    })();
  </script>
</body>
</html>