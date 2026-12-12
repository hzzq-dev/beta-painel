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

    /* === PPTist Entrega 1: Toolbar, Context Menu & Drag Slides === */
    .pptist-toolbar {
      display: flex;
      align-items: center;
      justify-content: center;
      flex-wrap: wrap;
      gap: 6px;
      padding: 6px 12px;
      margin-bottom: 10px;
      background: rgba(15, 23, 42, 0.92);
      border: 1px solid rgba(148, 163, 184, 0.2);
      border-radius: 10px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
      z-index: 20;
    }
    .pptist-group {
      display: inline-flex;
      align-items: center;
      gap: 3px;
      padding-right: 8px;
      margin-right: 2px;
      border-right: 1px solid rgba(148, 163, 184, 0.18);
    }
    .pptist-group:last-child { border-right: none; padding-right: 0; margin-right: 0; }
    .pptist-btn {
      background: transparent;
      color: #e2e8f0;
      border: 1px solid transparent;
      border-radius: 6px;
      padding: 4px 8px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 4px;
      transition: all .12s ease;
    }
    .pptist-btn:hover { background: rgba(148, 163, 184, 0.14); border-color: rgba(148, 163, 184, 0.25); color: #fff; }
    .pptist-btn.active { background: rgba(249, 115, 22, 0.2); border-color: #f97316; color: #fdba74; }
    .pptist-zoom-label {
      min-width: 44px;
      text-align: center;
      font-size: 12px;
      font-weight: 700;
      color: #cbd5e1;
      cursor: pointer;
      padding: 4px 6px;
      border-radius: 6px;
    }
    .pptist-zoom-label:hover { background: rgba(148, 163, 184, 0.14); }

    .studio-ctx-menu {
      position: fixed;
      display: none;
      min-width: 195px;
      background: #0f172a;
      border: 1px solid rgba(148, 163, 184, 0.25);
      border-radius: 10px;
      padding: 6px;
      box-shadow: 0 14px 36px rgba(0, 0, 0, 0.55);
      z-index: 9999;
    }
    .studio-ctx-item {
      width: 100%;
      background: transparent;
      border: none;
      color: #e2e8f0;
      font-size: 12.5px;
      font-weight: 500;
      padding: 7px 10px;
      border-radius: 6px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      cursor: pointer;
      text-align: left;
    }
    .studio-ctx-item:hover { background: rgba(249, 115, 22, 0.18); color: #fff; }
    .studio-ctx-item.danger:hover { background: rgba(239, 68, 68, 0.22); color: #fca5a5; }
    .studio-ctx-item kbd { font-size: 10.5px; color: #94a3b8; font-family: inherit; }
    .studio-ctx-sep { height: 1px; background: rgba(148, 163, 184, 0.16); margin: 4px 6px; }

    .slide-thumb[draggable="true"] { cursor: grab; }
    .slide-thumb.dragging { opacity: 0.45; }
    .slide-thumb.drag-over { outline: 2px dashed #f97316; outline-offset: 2px; }

    /* === PPTist v2: Barra rica, Formas, Alinhamento Justificado & Camadas === */
    .pptist-toolbar {
      display: flex;
      align-items: center;
      justify-content: center;
      flex-wrap: wrap;
      gap: 6px;
      padding: 6px 12px;
      margin-bottom: 10px;
      background: rgba(15, 23, 42, 0.95);
      border: 1px solid rgba(148, 163, 184, 0.22);
      border-radius: 10px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
      z-index: 30;
    }
    .pptist-group {
      display: inline-flex;
      align-items: center;
      gap: 3px;
      padding-right: 8px;
      margin-right: 2px;
      border-right: 1px solid rgba(148, 163, 184, 0.18);
    }
    .pptist-group:last-child { border-right: none; padding-right: 0; margin-right: 0; }
    .pptist-btn {
      background: transparent;
      color: #e2e8f0;
      border: 1px solid transparent;
      border-radius: 6px;
      padding: 5px 8px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      transition: all .12s ease;
      line-height: 1;
    }
    .pptist-btn svg { width: 15px; height: 15px; flex-shrink: 0; }
    .pptist-btn:hover { background: rgba(148, 163, 184, 0.15); border-color: rgba(148, 163, 184, 0.28); color: #fff; }
    .pptist-btn.active { background: rgba(249, 115, 22, 0.22); border-color: #f97316; color: #fdba74; }

    .pptist-shape-wrap { position: relative; }
    .pptist-shape-popover {
      position: absolute;
      top: calc(100% + 6px);
      left: 0;
      display: none;
      width: 210px;
      padding: 8px;
      background: #0f172a;
      border: 1px solid rgba(148, 163, 184, 0.28);
      border-radius: 10px;
      box-shadow: 0 14px 32px rgba(0, 0, 0, 0.6);
      z-index: 999;
    }
    .pptist-shape-popover.open { display: block; }
    .pptist-shape-title { font-size: 10.5px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 6px; }
    .pptist-shape-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; }
    .pptist-shape-item {
      background: rgba(30, 41, 59, 0.8);
      border: 1px solid rgba(148, 163, 184, 0.18);
      border-radius: 7px;
      padding: 7px 8px;
      color: #e2e8f0;
      font-size: 11.5px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 6px;
      transition: all .12s ease;
    }
    .pptist-shape-item:hover { border-color: #f97316; background: rgba(249, 115, 22, 0.16); color: #fff; }

    .swatch-row { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
    .swatch-dot {
      width: 20px;
      height: 20px;
      border-radius: 5px;
      border: 1px solid rgba(255, 255, 255, 0.25);
      cursor: pointer;
      padding: 0;
    }
    .swatch-dot:hover { transform: scale(1.1); border-color: #fff; }

    .layers-list { display: flex; flex-direction: column; gap: 5px; max-height: 220px; overflow-y: auto; margin-top: 6px; }
    .layer-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
      padding: 6px 8px;
      border-radius: 7px;
      background: rgba(15, 23, 42, 0.65);
      border: 1px solid rgba(148, 163, 184, 0.15);
      font-size: 11.5px;
      color: #e2e8f0;
      cursor: pointer;
    }
    .layer-row.selected { border-color: #f97316; background: rgba(249, 115, 22, 0.16); }
    .layer-name { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 600; }
    .layer-actions { display: inline-flex; gap: 3px; }
    .layer-btn {
      background: rgba(30, 41, 59, 0.9);
      border: 1px solid rgba(148, 163, 184, 0.2);
      color: #cbd5e1;
      border-radius: 4px;
      padding: 2px 5px;
      font-size: 10.5px;
      cursor: pointer;
    }
    .layer-btn:hover { color: #fff; border-color: #f97316; }
    .layer-btn.on { color: #fdba74; border-color: #f97316; }

    /* === PPTist Inspector Tabs & Compact Iconography === */
    .insp-tabs {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 4px;
      background: rgba(15, 23, 42, 0.85);
      padding: 4px;
      border-radius: 9px;
      border: 1px solid rgba(148, 163, 184, 0.18);
      margin-bottom: 10px;
    }
    .insp-tab-btn {
      background: transparent;
      border: none;
      color: #94a3b8;
      font-size: 11.5px;
      font-weight: 700;
      padding: 6px 4px;
      border-radius: 6px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      transition: all .12s ease;
    }
    .insp-tab-btn:hover { color: #e2e8f0; background: rgba(148, 163, 184, 0.1); }
    .insp-tab-btn.active { background: rgba(249, 115, 22, 0.22); color: #fdba74; border: 1px solid rgba(249, 115, 22, 0.45); }
    .insp-pane { display: none; }
    .insp-pane.active { display: block; }
    .icon-action-bar {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 6px;
      margin-top: 8px;
    }
    .icon-action-btn {
      background: rgba(15, 23, 42, 0.75);
      border: 1px solid rgba(148, 163, 184, 0.2);
      color: #e2e8f0;
      border-radius: 7px;
      padding: 7px 6px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
    }
    .icon-action-btn:hover { border-color: #f97316; color: #fff; }
    .icon-action-btn.danger:hover { border-color: #ef4444; background: rgba(239, 68, 68, 0.18); color: #fca5a5; }

    /* === PPTist Tables: Grid Picker, Inspector & Cell Editor Modal === */
    .pptist-table-popover {
      position: absolute;
      top: calc(100% + 6px);
      left: 0;
      display: none;
      width: 196px;
      padding: 10px;
      background: #0f172a;
      border: 1px solid rgba(148, 163, 184, 0.28);
      border-radius: 10px;
      box-shadow: 0 14px 32px rgba(0, 0, 0, 0.6);
      z-index: 999;
    }
    .pptist-table-popover.open { display: block; }
    .tbl-grid-picker {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 4px;
      margin-top: 6px;
    }
    .tbl-grid-cell {
      width: 24px;
      height: 20px;
      border-radius: 4px;
      background: rgba(30, 41, 59, 0.85);
      border: 1px solid rgba(148, 163, 184, 0.28);
      cursor: pointer;
    }
    .tbl-grid-cell.hi {
      background: rgba(249, 115, 22, 0.35);
      border-color: #f97316;
    }

    .tbl-modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(2, 6, 23, 0.78);
      backdrop-filter: blur(3px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 10000;
      padding: 20px;
    }
    .tbl-modal-backdrop.open { display: flex; }
    .tbl-modal {
      width: min(860px, 95vw);
      max-height: 86vh;
      background: #0f172a;
      border: 1px solid rgba(148, 163, 184, 0.28);
      border-radius: 14px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }
    .tbl-modal-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
      border-bottom: 1px solid rgba(148, 163, 184, 0.16);
      font-weight: 700;
      font-size: 14px;
      color: #f8fafc;
    }
    .tbl-modal-body {
      padding: 14px 16px;
      overflow: auto;
      flex: 1;
    }
    .tbl-editor-table {
      width: 100%;
      border-collapse: collapse;
    }
    .tbl-editor-table td {
      padding: 4px;
      border: 1px solid rgba(148, 163, 184, 0.18);
    }
    .tbl-editor-table tr:first-child td {
      background: rgba(91, 17, 122, 0.28);
    }
    .tbl-editor-table textarea {
      width: 100%;
      min-height: 40px;
      resize: vertical;
      background: rgba(15, 23, 42, 0.85);
      border: 1px solid rgba(148, 163, 184, 0.22);
      border-radius: 6px;
      color: #f8fafc;
      padding: 6px 8px;
      font-size: 12.5px;
      font-family: inherit;
      box-sizing: border-box;
    }
    .tbl-editor-table textarea:focus {
      outline: none;
      border-color: #f97316;
    }
    .tbl-modal-foot {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding: 12px 16px;
      border-top: 1px solid rgba(148, 163, 184, 0.16);
    }
    .tbl-btn-row { display: flex; gap: 6px; flex-wrap: wrap; }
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
      <div class="pptist-toolbar" id="pptistToolbar">
        <div class="pptist-group">
          <button type="button" class="pptist-btn" id="tbUndo" title="Desfazer (Ctrl+Z)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5v0a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
            <span>Desfazer</span>
          </button>
          <button type="button" class="pptist-btn" id="tbRedo" title="Refazer (Ctrl+Y)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 14 5-5-5-5"/><path d="M20 9H9.5A5.5 5.5 0 0 0 4 14.5v0A5.5 5.5 0 0 0 9.5 20H13"/></svg>
            <span>Refazer</span>
          </button>
        </div>

        <div class="pptist-group">
          <button type="button" class="pptist-btn" id="tbAddText" title="Inserir caixa de texto">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/></svg>
            <span>Texto</span>
          </button>
          <div class="pptist-shape-wrap">
            <button type="button" class="pptist-btn" id="tbShapeToggle" title="Inserir forma">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="8" height="8" rx="1"/><circle cx="17" cy="7" r="4"/><path d="m14 14 7 7"/><path d="M3 17h8"/></svg>
              <span>Formas ▾</span>
            </button>
            <div class="pptist-shape-popover" id="shapePopover">
              <div class="pptist-shape-title">Formas básicas</div>
              <div class="pptist-shape-grid">
                <button type="button" class="pptist-shape-item" data-shape="rect"><span>▭</span> Retângulo</button>
                <button type="button" class="pptist-shape-item" data-shape="round"><span>▢</span> Arredondado</button>
                <button type="button" class="pptist-shape-item" data-shape="circle"><span>◯</span> Círculo</button>
                <button type="button" class="pptist-shape-item" data-shape="line"><span>─</span> Linha</button>
              </div>
            </div>
          </div>
          <div class="pptist-shape-wrap" id="tbTableWrap">
            <button type="button" class="pptist-btn" id="tbTableToggle" title="Inserir tabela">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
              <span>Tabela ▾</span>
            </button>
            <div class="pptist-table-popover" id="tablePopover">
              <div class="pptist-shape-title" id="tblPickerLabel">Inserir tabela (3 × 3)</div>
              <div class="tbl-grid-picker" id="tblGridPicker"></div>
            </div>
          </div>
          <button type="button" class="pptist-btn" id="tbAddImage" title="Inserir imagem">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
            <span>Imagem</span>
          </button>
        </div>

        <div class="pptist-group">
          <button type="button" class="pptist-btn" data-talign="left" title="Alinhar texto à esquerda">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
          </button>
          <button type="button" class="pptist-btn" data-talign="center" title="Centralizar texto">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
          </button>
          <button type="button" class="pptist-btn" data-talign="right" title="Alinhar texto à direita">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/></svg>
          </button>
          <button type="button" class="pptist-btn" data-talign="justify" title="Justificar texto">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
        </div>


        <div class="pptist-group">
          <button type="button" class="pptist-btn" id="tbDuplicate" title="Duplicar (Ctrl+D)">Duplicar</button>
          <button type="button" class="pptist-btn" id="tbLock" title="Bloquear / Desbloquear">Trava</button>
        </div>

        <div class="pptist-group">
          <button type="button" class="pptist-btn" id="tbZoomOut" title="Diminuir zoom">−</button>
          <span class="pptist-zoom-label" id="tbZoomLabel" title="Ajustar à tela">100%</span>
          <button type="button" class="pptist-btn" id="tbZoomIn" title="Aumentar zoom">+</button>
          <button type="button" class="pptist-btn" id="tbZoomFit" title="Ajustar à tela">Ajustar</button>
        </div>
      </div>
      <div class="canvas-frame-wrap">
        <canvas id="studioCanvas" width="1280" height="720"></canvas>
      </div>
      <div class="canvas-hint">Arraste · Botão direito para opções · Ctrl+C/V/D · Setas para ajuste fino · Arraste miniaturas à esquerda para reordenar</div>
    </main>

<aside class="inspector">
      <div style="display:none;" aria-hidden="true">
        <button type="button" id="btnAddText"></button>
        <button type="button" id="btnAddRect"></button>
        <input type="file" id="imgUploadInput" accept="image/*" />
      </div>
      <div class="insp-tabs" id="inspectorTabs">
        <button type="button" class="insp-tab-btn active" data-itab="element" title="Propriedades do elemento">✦ Elemento</button>
        <button type="button" class="insp-tab-btn" data-itab="design" title="Fundo e lâmina">◫ Fundo</button>
        <button type="button" class="insp-tab-btn" data-itab="layers" title="Camadas da lâmina">☰ Camadas</button>
      </div>

      <div class="insp-pane active" id="pane-element">
        <div class="panel-box" id="objPropsBox">
          <div class="panel-title">Elemento</div>
          <label class="field-label">
            Texto
            <textarea id="objTextInput" rows="2" placeholder="Conteúdo..."></textarea>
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
              Tam.
              <input type="number" id="objFontSize" min="10" max="140" value="32" />
            </label>
          </div>
          <div class="row-2">
            <label class="field-label">
              Cor
              <input type="color" id="objFillColor" value="#ffffff" />
            </label>
            <label class="field-label">
              Alinhar
              <select id="objTextAlign">
                <option value="left">Esquerda</option>
                <option value="center">Centro</option>
                <option value="right">Direita</option>
                <option value="justify">Justificado</option>
              </select>
            </label>
          </div>
          <div class="row-2">
            <button type="button" class="btn-mini" id="btnToggleBold" title="Negrito (Ctrl+B)"><strong>B</strong></button>
            <button type="button" class="btn-mini" id="btnToggleItalic" title="Itálico (Ctrl+I)"><em>I</em></button>
          </div>
          <div class="row-2">
            <label class="field-label">
              Letras
              <input type="number" id="objCharSpacing" step="10" min="-200" max="800" value="0" />
            </label>
            <label class="field-label">
              Linhas
              <input type="number" id="objLineHeight" step="0.05" min="0.7" max="3" value="1.16" />
            </label>
          </div>
          <div class="row-2" id="rectCornerRow" style="display:none;">
            <label class="field-label">
              Raio (px)
              <input type="number" id="objCornerRadius" step="1" min="0" max="120" value="0" />
            </label>
            <button type="button" class="btn-mini" id="btnSquareCorners" title="Zerar raio dos cantos">0px</button>
          </div>
          <div class="icon-action-bar">
            <button type="button" id="btnBringFront" class="icon-action-btn" title="Trazer para frente">↑ Frente</button>
            <button type="button" id="btnSendBack" class="icon-action-btn" title="Enviar para trás">↓ Trás</button>
            <button type="button" id="btnDelObj" class="icon-action-btn danger" title="Excluir elemento">✕</button>
          </div>
        </div>
        <div class="panel-box" id="tablePropsBox" style="display:none;margin-top:8px;">
          <div class="panel-title">Tabela</div>
          <button type="button" class="btn btn-primary" id="btnOpenTableEditor" style="width:100%;margin-bottom:8px;">✎ Editar Células</button>
          <div class="row-2" style="margin-bottom:6px;">
            <button type="button" class="btn-mini" id="btnTblAddRow">+ Linha</button>
            <button type="button" class="btn-mini" id="btnTblDelRow">− Linha</button>
          </div>
          <div class="row-2" style="margin-bottom:8px;">
            <button type="button" class="btn-mini" id="btnTblAddCol">+ Coluna</button>
            <button type="button" class="btn-mini" id="btnTblDelCol">− Coluna</button>
          </div>
          <div class="row-2">
            <label class="field-label">
              Cabeçalho
              <input type="color" id="tblHeaderBg" value="#5b117a" />
            </label>
            <label class="field-label">
              Txt Cabeç.
              <input type="color" id="tblHeaderColor" value="#ffffff" />
            </label>
          </div>
          <div class="row-2">
            <label class="field-label">
              Fundo
              <input type="color" id="tblCellBg" value="#ffffff" />
            </label>
            <label class="field-label">
              Zebra
              <input type="color" id="tblZebraBg" value="#f3f4f6" />
            </label>
          </div>
          <div class="row-2">
            <label class="field-label">
              Texto
              <input type="color" id="tblTextColor" value="#1f2937" />
            </label>
            <label class="field-label">
              Borda
              <input type="color" id="tblBorderColor" value="#cbd5e1" />
            </label>
          </div>
          <div class="row-2">
            <label class="field-label">
              Fonte
              <select id="tblFontFamily">
                <option value="Montserrat">Montserrat</option>
                <option value="Roboto Condensed">Roboto Condensed</option>
                <option value="Inter">Inter</option>
                <option value="Arial">Arial</option>
              </select>
            </label>
            <label class="field-label">
              Tam.
              <input type="number" id="tblFontSize" min="10" max="48" value="16" />
            </label>
          </div>
          <div class="row-2">
            <label class="field-label">
              Alinhar
              <select id="tblTextAlign">
                <option value="left">Esquerda</option>
                <option value="center">Centro</option>
                <option value="right">Direita</option>
              </select>
            </label>
            <label class="field-label" style="display:flex;align-items:center;gap:6px;margin-top:16px;cursor:pointer;">
              <input type="checkbox" id="tblHasHeader" checked style="width:auto;" />
              Cabeçalho
            </label>
          </div>
          <div class="icon-action-bar">
            <button type="button" id="btnTblBringFront" class="icon-action-btn" title="Trazer para frente">↑ Frente</button>
            <button type="button" id="btnTblSendBack" class="icon-action-btn" title="Enviar para trás">↓ Trás</button>
            <button type="button" id="btnTblDelObj" class="icon-action-btn danger" title="Excluir tabela">✕</button>
          </div>
        </div>
      </div>

      <div class="insp-pane" id="pane-design">
        <div class="panel-box">
          <div class="panel-title">Lâmina &amp; Fundo</div>
          <label class="field-label">
            Título
            <input type="text" id="slideTitleInput" />
          </label>
          <div class="row-2">
            <label class="field-label">
              Cor
              <input type="color" id="slideBgColor" value="#1e1b4b" />
            </label>
            <label class="field-label">
              Arte
              <span class="file-pill">
                + Arte
                <input type="file" id="bgUploadInput" accept="image/*" />
              </span>
            </label>
          </div>
          <div class="swatch-row" id="bgSwatches">
            <button type="button" class="swatch-dot" style="background:#1e1b4b;" data-bg="#1e1b4b" title="Roxo escuro"></button>
            <button type="button" class="swatch-dot" style="background:#5b117a;" data-bg="#5b117a" title="Roxo emissora"></button>
            <button type="button" class="swatch-dot" style="background:#ec1e79;" data-bg="#ec1e79" title="Magenta 104"></button>
            <button type="button" class="swatch-dot" style="background:#0f172a;" data-bg="#0f172a" title="Grafite escuro"></button>
            <button type="button" class="swatch-dot" style="background:#ffffff;" data-bg="#ffffff" title="Branco"></button>
          </div>
        </div>
      </div>

      <div class="insp-pane" id="pane-layers">
        <div class="panel-box" id="layersBox">
          <div class="panel-title">Camadas</div>
          <div class="layers-list" id="layersList"></div>
        </div>
      </div>
    </aside>
  </div>

  <div class="studio-ctx-menu" id="studioCtxMenu">
    <button type="button" class="studio-ctx-item" data-ctx="copy"><span>Copiar</span><kbd>Ctrl+C</kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="paste"><span>Colar</span><kbd>Ctrl+V</kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="duplicate"><span>Duplicar</span><kbd>Ctrl+D</kbd></button>
    <div class="studio-ctx-sep"></div>
    <button type="button" class="studio-ctx-item" data-align="centerH"><span>Centrar na lâmina (H)</span><kbd></kbd></button>
    <button type="button" class="studio-ctx-item" data-align="centerV"><span>Centrar na lâmina (V)</span><kbd></kbd></button>
    <div class="studio-ctx-sep"></div>
    <button type="button" class="studio-ctx-item" data-ctx="front"><span>Trazer para frente</span><kbd></kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="back"><span>Enviar para trás</span><kbd></kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="lock"><span id="ctxLockLabel">Bloquear</span><kbd></kbd></button>
    <div class="studio-ctx-sep"></div>
    <button type="button" class="studio-ctx-item danger" data-ctx="delete"><span>Excluir</span><kbd>Del</kbd></button>
  </div>
  <div class="tbl-modal-backdrop" id="tableEditorModal">
    <div class="tbl-modal">
      <div class="tbl-modal-head">
        <span>Editar Conteúdo da Tabela</span>
        <button type="button" class="pptist-btn" id="btnCloseTblModal">✕</button>
      </div>
      <div class="tbl-modal-body">
        <table class="tbl-editor-table" id="tblEditorGrid"></table>
      </div>
      <div class="tbl-modal-foot">
        <div class="tbl-btn-row">
          <button type="button" class="btn" id="btnModalAddRow">+ Linha</button>
          <button type="button" class="btn" id="btnModalDelRow">− Linha</button>
          <button type="button" class="btn" id="btnModalAddCol">+ Coluna</button>
          <button type="button" class="btn" id="btnModalDelCol">− Coluna</button>
        </div>
        <div class="tbl-btn-row">
          <button type="button" class="btn" id="btnCancelTblModal">Cancelar</button>
          <button type="button" class="btn btn-primary" id="btnApplyTblModal">Aplicar na Tabela</button>
        </div>
      </div>
    </div>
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
        s.canvas_json = canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']);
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
          canvas_json: canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']),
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
              canvas_json: canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']),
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
                slides[i].canvas_json = canvas.toJSON(['selectable', 'evented', 'editable', 'studioTable', 'lockMovementX', 'lockMovementY', 'lockScalingX', 'lockScalingY', 'lockRotation', 'hasControls']);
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
            lockBtn.textContent = locked ? '🔒 Travado' : '🔓 Trava';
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
          if (shapePopover && !shapePopover.contains(e.target) && e.target.id !== 'tbShapeToggle') {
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

        document.getElementById('tbAddText')?.addEventListener('click', () => {
          document.getElementById('btnAddText')?.click();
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
            box.innerHTML = '<div style="font-size:11px;color:#94a3b8;">Nenhum elemento nesta lâmina.</div>';
            return;
          }

          box.innerHTML = reversed.map(({ obj, idx }) => {
            const isSel = obj === active;
            const locked = Boolean(obj.lockMovementX && obj.lockMovementY);
            const hidden = obj.visible === false;
            const label = obj.text
              ? obj.text.replace(/\s+/g, ' ').trim().slice(0, 22)
              : (obj.studioTable ? ('Tabela ' + obj.studioTable.rows + '×' + obj.studioTable.cols) : (obj.type === 'image' ? 'Imagem' : (obj.type === 'ellipse' ? 'Círculo' : (obj.type === 'rect' ? 'Forma' : (obj.type || 'Elemento')))));
            return `
              <div class="layer-row ${isSel ? 'selected' : ''}" data-lidx="${idx}">
                <span class="layer-name">${label || 'Elemento'}</span>
                <span class="layer-actions">
                  <button type="button" class="layer-btn ${hidden ? 'on' : ''}" data-lact="vis" data-lidx="${idx}" title="Ocultar/Mostrar">${hidden ? '🙈' : '👁'}</button>
                  <button type="button" class="layer-btn ${locked ? 'on' : ''}" data-lact="lock" data-lidx="${idx}" title="Bloquear/Desbloquear">${locked ? '🔒' : '🔓'}</button>
                  <button type="button" class="layer-btn" data-lact="up" data-lidx="${idx}" title="Subir camada">↑</button>
                  <button type="button" class="layer-btn" data-lact="down" data-lidx="${idx}" title="Descer camada">↓</button>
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
  </script>
</body>
</html>