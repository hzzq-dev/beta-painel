<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Estúdio Visual 16:9 — Rede Pampa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Arimo:wght@400;500;600;700&family=Carlito:wght@400;700&family=Inter:wght@400;500;600;700;800&family=Lato:wght@400;700&family=Montserrat:wght@400;500;600;700;800&family=Open+Sans:wght@400;500;600;700;800&family=Oswald:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Roboto:wght@400;500;700&family=Roboto+Condensed:wght@400;500;700&family=Tinos:wght@400;700&display=swap" rel="stylesheet" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
  <link rel="stylesheet" href="{{ asset('css/plan-studio.css') }}?v={{ filemtime(public_path('css/plan-studio.css')) }}" />
  @include('portal.partials.pwa-head')
</head>
<body>
  <header class="topbar">
    <div class="topbar-left">
      <a href="{{ route('portal.planning.index') }}" class="btn btn-ghost">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="m15 18-6-6 6-6"/></svg>
        <span>Propostas</span>
      </a>
      <span class="brand-pill">16:9 Studio</span>
      <select id="planSelector" title="Selecionar plano do catálogo">
        @foreach ($products as $p)
          <option value="{{ $p->id }}" {{ ($selectedProduct && $selectedProduct->id === $p->id) ? 'selected' : '' }}>
            {{ $p->name }} {{ $p->vehicle ? '(' . $p->vehicle->name . ')' : '' }}
          </option>
        @endforeach
      </select>
    </div>
    <div class="topbar-right">
      <span id="statusMsg" class="status-msg"></span>
      <button type="button" id="btnOpenImportPptx" class="btn btn-import-pptx" title="Importar slides de um arquivo PowerPoint (.pptx) como lâminas editáveis"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg><span>Importar PPTX</span></button>
      <button type="button" id="btnPresentMode" class="btn btn-present" title="Apresentar lâminas em tela cheia (F5)">
        <svg viewBox="0 0 24 24" fill="currentColor" width="13" height="13"><polygon points="6 4 20 12 6 20 6 4"/></svg>
        <span>Apresentar</span>
      </button>
      <button type="button" id="btnSavePlanStudio" class="btn btn-primary">Salvar Plano Pronto</button>
    </div>
  </header>

  <div class="workspace">
    <aside class="sidebar-slides">
      <div class="sidebar-head-bar">
        <span class="sidebar-header">Lâminas</span>
        <div class="sidebar-actions">
          <button type="button" id="btnAddSlide" class="slide-act-btn primary" title="Nova lâmina">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
            <span>Nova</span>
          </button>
          <button type="button" id="btnDupSlide" class="slide-act-btn" title="Duplicar lâmina atual">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
          </button>
          <button type="button" id="btnDelSlide" class="slide-act-btn danger" title="Excluir lâmina atual">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
          </button>
        </div>
      </div>
      <div id="slidesList" class="slides-list"></div>
    </aside>

    <main class="canvas-area">
      <div class="pptist-toolbar" id="pptistToolbar">
        <div class="pptist-group">
          <button type="button" class="pptist-btn icon-only" id="tbUndo" title="Desfazer (Ctrl+Z)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5v0a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" id="tbRedo" title="Refazer (Ctrl+Y)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 14 5-5-5-5"/><path d="M20 9H9.5A5.5 5.5 0 0 0 4 14.5v0A5.5 5.5 0 0 0 9.5 20H13"/></svg>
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
              <span>Formas</span>
              <svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="pptist-shape-popover" id="shapePopover">
              <div class="pptist-shape-title">Formas &amp; Elementos</div>
              <div class="pptist-shape-grid">
                <button type="button" class="pptist-shape-item" data-shape="rect" title="Retângulo">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="1"/></svg>
                  <span>Retângulo</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="round" title="Retângulo arredondado">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="4.5"/></svg>
                  <span>Arredond.</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="pill" title="Pílula / Tag">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="10" rx="5"/></svg>
                  <span>Pílula</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="circle" title="Círculo / Elipse">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/></svg>
                  <span>Círculo</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="triangle" title="Triângulo">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 4 21 19 3 19"/></svg>
                  <span>Triângulo</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="diamond" title="Losango">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 3 21 12 12 21 3 12"/></svg>
                  <span>Losango</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="hexagon" title="Hexágono">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="7 4 17 4 21 12 17 20 7 20 3 12"/></svg>
                  <span>Hexágono</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="star" title="Estrela">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polygon points="12 3 14.9 8.9 21.4 9.8 16.7 14.3 17.8 20.8 12 17.7 6.2 20.8 7.3 14.3 2.6 9.8 9.1 8.9"/></svg>
                  <span>Estrela</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="arrowRight" title="Seta direita">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="3 9 13 9 13 5 21 12 13 19 13 15 3 15"/></svg>
                  <span>Seta →</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="arrowLeft" title="Seta esquerda">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="21 9 11 9 11 5 3 12 11 19 11 15 21 15"/></svg>
                  <span>Seta ←</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="parallelogram" title="Paralelogramo inclinado">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="7 6 21 6 17 18 3 18"/></svg>
                  <span>Inclinado</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="line" title="Linha divisória">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="3" y1="12" x2="21" y2="12"/></svg>
                  <span>Linha</span>
                </button>
              </div>
            </div>
          </div>
          <div class="pptist-shape-wrap" id="tbTableWrap">
            <button type="button" class="pptist-btn" id="tbTableToggle" title="Inserir tabela">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
              <span>Tabela</span>
              <svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="pptist-table-popover" id="tablePopover">
              <div class="pptist-shape-title" id="tblPickerLabel">Inserir tabela (3 × 3)</div>
              <div class="tbl-grid-picker" id="tblGridPicker"></div>
            <div class="tbl-popover-sep"></div>
              <div class="pptist-shape-title" style="margin-bottom:5px;">Modelos prontos</div>
              <button type="button" class="tbl-preset-btn primary" id="btnInsertPricingTable" title="Insere tabela comercial editável com valores">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="2" x2="12" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                <span>Tabela de Valores (R$)</span>
              </button>
              <button type="button" class="tbl-preset-btn" id="btnInsertScheduleTable" title="Insere tabela de cronograma e entregas">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Cronograma / Entregas</span>
              </button>
            </div>
          </div>
          <button type="button" class="pptist-btn" id="tbAddImage" title="Inserir imagem">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
            <span>Imagem</span>
          </button>
          <input type="file" id="imgUploadInput" accept="image/*" hidden />
          <div class="pptist-shape-wrap" id="tbLogosWrap">
            <button type="button" class="pptist-btn" id="tbLogosToggle" title="Inserir logos e fundos das emissoras">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              <span>Logos</span>
              <svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="pptist-logos-popover" id="logosPopover">
              <div class="pptist-shape-title">Logos das Emissoras</div>
              <div class="logo-asset-grid" id="vehicleLogosGrid"></div>
              <div id="vehicleBgsSection" style="display:none;">
                <div class="tbl-popover-sep"></div>
                <div class="pptist-shape-title">Fundos &amp; Capas cadastrados</div>
                <div class="logo-bg-list" id="vehicleBgsList"></div>
              </div>
            </div>
          </div>
          <button type="button" class="pptist-btn" id="tbQrCode" title="Gerar QR Code clicável para o PowerPoint">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14h1"/></svg>
            <span>QR Code</span>
          </button>
        </div>

        <div class="pptist-group">
          <button type="button" class="pptist-btn icon-only" data-talign="left" title="Alinhar texto à esquerda">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" data-talign="center" title="Centralizar texto">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" data-talign="right" title="Alinhar texto à direita">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" data-talign="justify" title="Justificar texto">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
        </div>

        <div class="pptist-group">
          <button type="button" class="pptist-btn icon-only" id="tbDuplicate" title="Duplicar elemento (Ctrl+D)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" id="tbLock" title="Bloquear / Desbloquear elemento">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.4-2"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" id="tbLink" data-keep-sel="1" title="Inserir ou editar link (Ctrl+K)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" id="tbFormatPainter" title="Pincel de formatação (copiar estilo para outro elemento)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18.37 2.63 14 7l-1.59-1.59a2 2 0 0 0-2.82 0L8 7l9 9 1.59-1.59a2 2 0 0 0 0-2.82L17 10l4.37-4.37a2.12 2.12 0 1 0-3-3Z"/><path d="M9 8c-2 3-4 3.5-7 4l8 10c2-1 6-5 6-7"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" id="tbEyedropper" data-keep-sel="1" title="Conta-gotas (capturar cor da tela)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m2 22 1-1h3l9-9"/><path d="M3 21v-3l9-9"/><path d="m15 6 3.4-3.4a2.1 2.1 0 1 1 3 3L18 9l.4.4a2.1 2.1 0 1 1-3 3l-3.8-3.8a2.1 2.1 0 1 1 3-3l.4.4Z"/></svg>
          </button>
        </div>

        <div class="pptist-group">
          <button type="button" class="pptist-btn icon-only" id="tbZoomOut" title="Diminuir zoom">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/></svg>
          </button>
          <span class="pptist-zoom-label" id="tbZoomLabel" title="Clique para ajustar à tela">100%</span>
          <button type="button" class="pptist-btn icon-only" id="tbZoomIn" title="Aumentar zoom">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          </button>
          <button type="button" class="pptist-btn icon-only" id="tbZoomFit" title="Ajustar lâmina à tela">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
          </button>
        </div>
      </div>

      <div class="canvas-stage">
        <div class="canvas-frame-wrap">
          <canvas id="studioCanvas" width="1280" height="720"></canvas>
        </div>
      </div>

      <div class="canvas-hint">Ctrl+Scroll zoom · Espaço+arrastar move palco · Alt desativa snap · Botão direito para opções</div>
    </main>

    <aside class="inspector">
      <div class="insp-tabs" id="inspectorTabs">
        <button type="button" class="insp-tab-btn active" data-itab="element" title="Propriedades do elemento">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.9 5.8H20l-4.9 3.6 1.9 5.8-5-3.6-5 3.6 1.9-5.8L4 8.8h6.1z"/></svg>
          <span>Elemento</span>
        </button>
        <button type="button" class="insp-tab-btn" data-itab="design" title="Fundo e lâmina">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8"/></svg>
          <span>Fundo</span>
        </button>
        <button type="button" class="insp-tab-btn" data-itab="layers" title="Camadas da lâmina">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 12 12 17 22 12"/><polyline points="2 17 12 22 22 17"/></svg>
          <span>Camadas</span>
        </button>
      </div>

      <div class="insp-scroll">
        <div class="insp-pane active" id="pane-element">
          <div class="panel-box align-panel-box" id="objAlignBox">
            <div class="link-box-head">
              <div class="panel-title" style="margin:0;">Alinhar &amp; Agrupar</div>
              <span class="link-scope-hint" id="alignScopeHint">Selecione</span>
            </div>
            <div class="align-grid-6">
              <button type="button" class="align-icon-btn" data-align-obj="left" title="Alinhar à esquerda" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="3" x2="4" y2="21"/><rect x="8" y="6" width="12" height="4" rx="1"/><rect x="8" y="14" width="8" height="4" rx="1"/></svg>
              </button>
              <button type="button" class="align-icon-btn" data-align-obj="centerH" title="Centralizar horizontalmente" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="3" x2="12" y2="21"/><rect x="5" y="6" width="14" height="4" rx="1"/><rect x="8" y="14" width="8" height="4" rx="1"/></svg>
              </button>
              <button type="button" class="align-icon-btn" data-align-obj="right" title="Alinhar à direita" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="20" y1="3" x2="20" y2="21"/><rect x="4" y="6" width="12" height="4" rx="1"/><rect x="8" y="14" width="8" height="4" rx="1"/></svg>
              </button>
              <button type="button" class="align-icon-btn" data-align-obj="top" title="Alinhar ao topo" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="4" x2="21" y2="4"/><rect x="6" y="8" width="4" height="12" rx="1"/><rect x="14" y="8" width="4" height="8" rx="1"/></svg>
              </button>
              <button type="button" class="align-icon-btn" data-align-obj="centerV" title="Centralizar verticalmente" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="8" width="4" height="8" rx="1"/></svg>
              </button>
              <button type="button" class="align-icon-btn" data-align-obj="bottom" title="Alinhar à base" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="20" x2="21" y2="20"/><rect x="6" y="4" width="4" height="12" rx="1"/><rect x="14" y="8" width="4" height="8" rx="1"/></svg>
              </button>
            </div>
            <div class="row-2">
              <button type="button" class="btn-mini align-txt-btn" data-dist-obj="h" title="Distribuir horizontalmente com espaçamento igual (3+ objetos)" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="4" x2="4" y2="20"/><line x1="20" y1="4" x2="20" y2="20"/><rect x="9" y="7" width="6" height="10" rx="1"/></svg>
                <span>Distribuir H</span>
              </button>
              <button type="button" class="btn-mini align-txt-btn" data-dist-obj="v" title="Distribuir verticalmente com espaçamento igual (3+ objetos)" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="4" x2="20" y2="4"/><line x1="4" y1="20" x2="20" y2="20"/><rect x="7" y="9" width="10" height="6" rx="1"/></svg>
                <span>Distribuir V</span>
              </button>
            </div>
            <div class="row-2">
              <button type="button" class="btn-mini align-txt-btn" id="btnGroupObjs" title="Agrupar selecionados (Ctrl+G)" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><path d="M10 6.5h7.5V14"/><path d="M14 17.5H6.5V10"/></svg>
                <span>Agrupar</span>
              </button>
              <button type="button" class="btn-mini align-txt-btn" id="btnUngroupObjs" title="Desagrupar (Ctrl+Shift+G)" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><path d="M14 6h4v4"/><path d="M10 18H6v-4"/></svg>
                <span>Desagrupar</span>
              </button>
            </div>
          </div>
          <div class="panel-box" id="objPropsBox">
            <div class="panel-title">Conteúdo &amp; Estilo</div>
            <label class="field-label">
              Texto
              <textarea id="objTextInput" rows="2" placeholder="Selecione um texto no palco..."></textarea>
            </label>
            <div class="text-sel-scope" id="textSelScopeBadge" style="display:none;">
              <span id="textSelScopeLabel">Trecho selecionado</span>
              <button type="button" class="text-sel-clear" id="btnClearTextSel" title="Voltar a aplicar na caixa inteira">Aplicar em tudo</button>
            </div>
            <div class="vars-box" id="proposalVarsBox">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Variáveis da proposta</span>
                <span class="link-scope-hint" title="Substituídas automaticamente ao gerar o PowerPoint da proposta">Auto no PPTX</span>
              </div>
              <div class="vars-grid">
                <button type="button" class="var-chip" data-var="@{{cliente}}" data-keep-sel="1" title="Nome do cliente / anunciante">&#123;&#123;cliente&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{agencia}}" data-keep-sel="1" title="Nome da agência">&#123;&#123;agencia&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{executivo}}" data-keep-sel="1" title="Nome do executivo responsável">&#123;&#123;executivo&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{campanha}}" data-keep-sel="1" title="Nome da campanha / título">&#123;&#123;campanha&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{periodo}}" data-keep-sel="1" title="Período de veiculação">&#123;&#123;periodo&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{validade}}" data-keep-sel="1" title="Validade da proposta">&#123;&#123;validade&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{proposta}}" data-keep-sel="1" title="Número da proposta">&#123;&#123;proposta&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{veiculo}}" data-keep-sel="1" title="Nome do veículo">&#123;&#123;veiculo&#125;&#125;</button>
                <button type="button" class="var-chip" data-var="@{{valor_total}}" data-keep-sel="1" title="Valor líquido (respeita exportação sem valores)">&#123;&#123;valor_total&#125;&#125;</button>
              </div>
            </div>
            <div class="row-2-wide">
              <label class="field-label">
                Fonte
                <select id="objFontFamily">
                  <option value="Montserrat">Montserrat</option>
                  <option value="Roboto Condensed">Roboto Condensed</option>
                  <option value="Inter">Inter</option>
                  <option value="Poppins">Poppins</option>
                  <option value="Lato">Lato</option>
                  <option value="Oswald">Oswald</option>
                  <option value="Playfair Display">Playfair Display</option>
                  <option value="Open Sans">Open Sans</option>
                  <option value="Roboto">Roboto</option>
                  <option value="Arial, Arimo, sans-serif">Arial</option>
                  <option value="Calibri, Carlito, sans-serif">Calibri</option>
                  <option value="&quot;Times New Roman&quot;, Tinos, serif">Times New Roman</option>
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
                Alinhamento
                <select id="objTextAlign">
                  <option value="left">Esquerda</option>
                  <option value="center">Centro</option>
                  <option value="right">Direita</option>
                  <option value="justify">Justificado</option>
                </select>
              </label>
            </div>
            <div class="row-4">
              <button type="button" class="btn-mini" id="btnToggleBold" data-keep-sel="1" title="Negrito (Ctrl+B)"><strong>B</strong></button>
              <button type="button" class="btn-mini" id="btnToggleItalic" data-keep-sel="1" title="Itálico (Ctrl+I)"><em>I</em></button>
              <button type="button" class="btn-mini" id="btnToggleUnderline" data-keep-sel="1" title="Sublinhado (Ctrl+U)"><u>U</u></button>
              <button type="button" class="btn-mini" id="btnToggleStrike" data-keep-sel="1" title="Tachado"><s>S</s></button>
            </div>
            <div class="row-3">
              <button type="button" class="btn-mini" id="btnCaseUpper" data-case="upper" data-keep-sel="1" title="Converter para MAIÚSCULAS">AA</button>
              <button type="button" class="btn-mini" id="btnCaseLower" data-case="lower" data-keep-sel="1" title="Converter para minúsculas">aa</button>
              <button type="button" class="btn-mini" id="btnCaseTitle" data-case="title" data-keep-sel="1" title="Primeira letra de cada palavra maiúscula">Aa</button>
            </div>
            <div class="row-2">
              <label class="field-label">
                Espaço letras
                <input type="number" id="objCharSpacing" step="10" min="-200" max="800" value="0" />
              </label>
              <label class="field-label">
                Altura linha
                <input type="number" id="objLineHeight" step="0.05" min="0.7" max="3" value="1.16" />
              </label>
            </div>
            <div class="row-2 align-end" id="rectCornerRow" style="display:none;">
              <label class="field-label">
                Raio cantos (px)
                <input type="number" id="objCornerRadius" step="1" min="0" max="120" value="0" />
              </label>
              <button type="button" class="btn-mini" id="btnSquareCorners" title="Zerar raio dos cantos">0 px</button>
            </div>
            <div class="mask-box" id="imgMaskBox" style="display:none;">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Máscara em forma</span>
                <span class="link-scope-hint" id="imgMaskLabel">Original</span>
              </div>
              <div class="mask-grid" id="imgMaskGrid">
                <button type="button" class="mask-btn active" data-img-mask="none" title="Original (sem máscara)">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="5" width="16" height="14"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="rounded" title="Retângulo arredondado">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="5" width="16" height="14" rx="4"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="pill" title="Pílula">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="6"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="circle" title="Círculo perfeito">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="oval" title="Oval">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="12" rx="9" ry="6"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="triangle" title="Triângulo">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 4 21 19 3 19"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="diamond" title="Losango">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 3 21 12 12 21 3 12"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="hexagon" title="Hexágono">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="7 4 17 4 21 12 17 20 7 20 3 12"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="star" title="Estrela">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polygon points="12 3 14.9 8.9 21.4 9.8 16.7 14.3 17.8 20.8 12 17.7 6.2 20.8 7.3 14.3 2.6 9.8 9.1 8.9"/></svg>
                </button>
                <button type="button" class="mask-btn" data-img-mask="parallelogram" title="Inclinado (paralelogramo)">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="7 5 21 5 17 19 3 19"/></svg>
                </button>
              </div>
            </div>
            <div class="panel-divider"></div>
            <div class="transform-box" id="objTransformBox">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Posição &amp; Medidas</span>
                <button type="button" class="aspect-lock-btn active" id="btnLockAspect" title="Manter proporção ao digitar Largura/Altura">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                  <span>Proporção</span>
                </button>
              </div>
              <div class="transform-grid-4">
                <label class="mini-field"><span>X</span><input type="number" id="objPosX" step="1" /></label>
                <label class="mini-field"><span>Y</span><input type="number" id="objPosY" step="1" /></label>
                <label class="mini-field"><span>L</span><input type="number" id="objDimW" min="4" step="1" /></label>
                <label class="mini-field"><span>A</span><input type="number" id="objDimH" min="4" step="1" /></label>
              </div>
              <div class="transform-rot-row">
                <label class="mini-field"><span>Rot. °</span><input type="number" id="objAngle" min="-360" max="360" step="1" value="0" /></label>
                <button type="button" class="btn-mini" id="btnFlipH" title="Espelhar horizontalmente">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M12 3v18"/><path d="m8 7-5 5 5 5V7Z"/><path d="m16 7 5 5-5 5V7Z"/></svg>
                </button>
                <button type="button" class="btn-mini" id="btnFlipV" title="Espelhar verticalmente">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M3 12h18"/><path d="m7 8 5-5 5 5H7Z"/><path d="m7 16 5 5 5-5H7Z"/></svg>
                </button>
              </div>
            </div>

            <div class="panel-divider"></div>
            <div class="effect-box" id="objOpacityBox">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Opacidade</span>
                <span class="link-scope-hint" id="objOpacityVal">100%</span>
              </div>
              <input type="range" id="objOpacity" class="studio-range" min="0" max="100" step="1" value="100" />
            </div>

            <div class="effect-box" id="objBorderBox" style="display:none;">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Borda</span>
                <span class="link-scope-hint" id="objStrokeHint">Sem borda</span>
              </div>
              <div class="row-2">
                <label class="field-label">
                  Cor
                  <input type="color" id="objStrokeColor" value="#ffffff" />
                </label>
                <label class="field-label">
                  Espessura (px)
                  <input type="number" id="objStrokeWidth" min="0" max="24" step="1" value="0" />
                </label>
              </div>
            </div>

            <div class="effect-box" id="objShadowBox">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Sombra</span>
                <label class="switch-inline">
                  <input type="checkbox" id="objShadowEnabled" />
                  <span>Ativar</span>
                </label>
              </div>
              <div class="shadow-controls" id="objShadowControls" style="display:none;">
                <div class="row-2">
                  <label class="field-label">
                    Cor
                    <input type="color" id="objShadowColor" value="#000000" />
                  </label>
                  <label class="field-label">
                    Desfoque
                    <input type="number" id="objShadowBlur" min="0" max="60" step="1" value="12" />
                  </label>
                </div>
                <div class="row-2">
                  <label class="field-label">
                    Desloc. X
                    <input type="number" id="objShadowX" min="-50" max="50" step="1" value="0" />
                  </label>
                  <label class="field-label">
                    Desloc. Y
                    <input type="number" id="objShadowY" min="-50" max="50" step="1" value="6" />
                  </label>
                </div>
              </div>
            </div>

            <div class="panel-divider"></div>
            <div class="link-box" id="objLinkBox">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Link (PowerPoint)</span>
                <span class="link-scope-hint" id="objLinkScopeHint">Elemento inteiro</span>
              </div>
              <div class="link-input-row">
                <input type="text" id="objLinkUrl" placeholder="https://... ou mailto:..." autocomplete="off" />
                <button type="button" class="btn-mini link-act-btn" id="btnApplyLink" data-keep-sel="1" title="Aplicar link">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                </button>
                <button type="button" class="btn-mini link-act-btn" id="btnOpenLink" title="Abrir link em nova aba" disabled>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </button>
                <button type="button" class="btn-mini link-act-btn danger" id="btnRemoveLink" data-keep-sel="1" title="Remover link" disabled>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
              </div>
            </div>
            <div class="panel-divider"></div>
            <div class="icon-action-bar">
              <button type="button" id="btnBringFront" class="icon-action-btn" title="Trazer para frente">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                <span>Frente</span>
              </button>
              <button type="button" id="btnSendBack" class="icon-action-btn" title="Enviar para trás">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                <span>Trás</span>
              </button>
              <button type="button" id="btnDelObj" class="icon-action-btn danger" title="Excluir elemento">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
              </button>
            </div>
          </div>

          <div class="panel-box" id="tablePropsBox" style="display:none;">
            <div class="panel-title">Tabela</div>
            <button type="button" class="btn btn-primary" id="btnOpenTableEditor" style="width:100%;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
              <span>Editar Células</span>
            </button>
            <div class="row-2">
              <button type="button" class="btn-mini" id="btnTblAddRow">+ Linha</button>
              <button type="button" class="btn-mini" id="btnTblDelRow">− Linha</button>
            </div>
            <div class="row-2">
              <button type="button" class="btn-mini" id="btnTblAddCol">+ Coluna</button>
              <button type="button" class="btn-mini" id="btnTblDelCol">− Coluna</button>
            </div>
            <div class="panel-divider"></div>
            <div>
              <div class="sub-label">Estilo rápido</div>
              <div class="tbl-theme-row" id="tblThemePresets">
                <button type="button" class="tbl-theme-chip" data-tbl-theme="pampa" title="Roxo Emissora"><span style="background:#5b117a;"></span><span style="background:#f3f4f6;"></span></button>
                <button type="button" class="tbl-theme-chip" data-tbl-theme="magenta" title="Magenta 104"><span style="background:#ec1e79;"></span><span style="background:#fdf2f8;"></span></button>
                <button type="button" class="tbl-theme-chip" data-tbl-theme="orange" title="Laranja Studio"><span style="background:#ea580c;"></span><span style="background:#fff7ed;"></span></button>
                <button type="button" class="tbl-theme-chip" data-tbl-theme="slate" title="Executivo Grafite"><span style="background:#0f172a;"></span><span style="background:#f1f5f9;"></span></button>
                <button type="button" class="tbl-theme-chip" data-tbl-theme="clean" title="Clean Minimal"><span style="background:#e2e8f0;"></span><span style="background:#f8fafc;"></span></button>
              </div>
            </div>
            <div class="row-2">
              <label class="field-label">
                Cabeçalho
                <input type="color" id="tblHeaderBg" value="#5b117a" />
              </label>
              <label class="field-label">
                Texto cabeç.
                <input type="color" id="tblHeaderColor" value="#ffffff" />
              </label>
            </div>
            <div class="row-2">
              <label class="field-label">
                Fundo célula
                <input type="color" id="tblCellBg" value="#ffffff" />
              </label>
              <label class="field-label">
                Linha zebra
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
            <div class="row-2-wide">
              <label class="field-label">
                Fonte
                <select id="tblFontFamily">
                  <option value="Montserrat">Montserrat</option>
                  <option value="Roboto Condensed">Roboto Condensed</option>
                  <option value="Inter">Inter</option>
                  <option value="Poppins">Poppins</option>
                  <option value="Lato">Lato</option>
                  <option value="Oswald">Oswald</option>
                  <option value="Playfair Display">Playfair Display</option>
                  <option value="Open Sans">Open Sans</option>
                  <option value="Roboto">Roboto</option>
                  <option value="Arial, Arimo, sans-serif">Arial</option>
                  <option value="Calibri, Carlito, sans-serif">Calibri</option>
                  <option value="&quot;Times New Roman&quot;, Tinos, serif">Times New Roman</option>
                </select>
              </label>
              <label class="field-label">
                Tam.
                <input type="number" id="tblFontSize" min="10" max="48" value="16" />
              </label>
            </div>
            <div class="row-2 align-end">
              <label class="field-label">
                Alinhamento
                <select id="tblTextAlign">
                  <option value="left">Esquerda</option>
                  <option value="center">Centro</option>
                  <option value="right">Direita</option>
                </select>
              </label>
              <label class="check-pill">
                <input type="checkbox" id="tblHasHeader" checked />
                <span>Cabeçalho</span>
              </label>
            </div>
            <div class="panel-divider"></div>
            <div class="icon-action-bar">
              <button type="button" id="btnTblBringFront" class="icon-action-btn" title="Trazer para frente">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                <span>Frente</span>
              </button>
              <button type="button" id="btnTblSendBack" class="icon-action-btn" title="Enviar para trás">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                <span>Trás</span>
              </button>
              <button type="button" id="btnTblDelObj" class="icon-action-btn danger" title="Excluir tabela">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
              </button>
            </div>
          </div>
        </div>

        <div class="insp-pane" id="pane-design">
          <div class="panel-box">
            <div class="panel-title">Lâmina &amp; Fundo</div>
            <label class="field-label">
              Título da lâmina
              <input type="text" id="slideTitleInput" placeholder="Nome para identificação" />
            </label>
            <div class="row-2">
              <label class="field-label">
                Cor sólida
                <input type="color" id="slideBgColor" value="#1e1b4b" />
              </label>
              <label class="field-label">
                Imagem de fundo
                <span class="file-pill">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                  <span>Enviar arte</span>
                  <input type="file" id="bgUploadInput" accept="image/*" />
                </span>
              </label>
            </div>
            <div>
              <div class="sub-label">Paleta rápida</div>
              <div class="swatch-row" id="bgSwatches">
                <button type="button" class="swatch-dot" style="background:#1e1b4b;" data-bg="#1e1b4b" title="Roxo escuro"></button>
                <button type="button" class="swatch-dot" style="background:#5b117a;" data-bg="#5b117a" title="Roxo emissora"></button>
                <button type="button" class="swatch-dot" style="background:#ec1e79;" data-bg="#ec1e79" title="Magenta 104"></button>
                <button type="button" class="swatch-dot" style="background:#0f172a;" data-bg="#0f172a" title="Grafite escuro"></button>
                <button type="button" class="swatch-dot" style="background:#ffffff;" data-bg="#ffffff" title="Branco"></button>
              </div>
            </div>
          <div class="bg-batch-box">
              <div class="link-box-head">
                <span class="sub-label" style="margin:0;">Aplicar este fundo em lote</span>
                <button type="button" class="text-sel-clear" id="btnClearBgImg" title="Remover imagem de fundo desta lâmina">Remover arte</button>
              </div>
              <div class="row-2">
                <button type="button" class="btn-mini" id="btnApplyBgAll" title="Replicar cor e imagem de fundo para todas as lâminas">Em todas</button>
                <button type="button" class="btn-mini" id="btnApplyBgInner" title="Replicar apenas da lâmina 2 em diante, preservando a capa">Só internas</button>
              </div>
            </div>
            <div class="panel-divider"></div>
            <label class="field-label">
              Notas do apresentador (PowerPoint)
              <textarea id="slideNotesInput" rows="4" placeholder="Anotações de apoio para o executivo nesta lâmina. Exportadas nativamente para o PowerPoint e visíveis no Modo Apresentação..."></textarea>
            </label>
          </div>
        </div>

        <div class="insp-pane" id="pane-layers">
          <div class="panel-box layers-panel" id="layersBox">
            <div class="panel-title">Camadas da Lâmina</div>
            <div class="layers-list" id="layersList"></div>
          </div>
        </div>
      </div>
    </aside>
  </div>

  <div class="studio-float-bar" id="studioFloatTextBar" aria-label="Formatação rápida de texto">
    <label class="ftb-color-wrap" title="Cor do trecho selecionado">
      <input type="color" id="ftbColor" value="#ffffff" />
    </label>
    <span class="ftb-sep"></span>
    <button type="button" class="ftb-btn" id="ftbBold" data-keep-sel="1" title="Negrito (Ctrl+B)"><strong>B</strong></button>
    <button type="button" class="ftb-btn" id="ftbItalic" data-keep-sel="1" title="Itálico (Ctrl+I)"><em>I</em></button>
    <button type="button" class="ftb-btn" id="ftbUnderline" data-keep-sel="1" title="Sublinhado (Ctrl+U)"><u>U</u></button>
    <button type="button" class="ftb-btn" id="ftbStrike" data-keep-sel="1" title="Tachado"><s>S</s></button>
    <span class="ftb-sep"></span>
    <button type="button" class="ftb-btn" id="ftbUpper" data-keep-sel="1" title="MAIÚSCULAS">AA</button>
    <button type="button" class="ftb-btn" id="ftbLower" data-keep-sel="1" title="minúsculas">aa</button>
    <span class="ftb-sep"></span>
    <button type="button" class="ftb-btn" id="ftbLink" data-keep-sel="1" title="Inserir link (Ctrl+K)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
    </button>
  </div>
  <div class="studio-ctx-menu" id="studioCtxMenu">
    <button type="button" class="studio-ctx-item" data-ctx="copy"><span>Copiar</span><kbd>Ctrl+C</kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="paste"><span>Colar</span><kbd>Ctrl+V</kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="duplicate"><span>Duplicar</span><kbd>Ctrl+D</kbd></button>
    <div class="studio-ctx-sep"></div>
    <button type="button" class="studio-ctx-item" data-align="centerH"><span>Centrar horizontalmente</span><kbd></kbd></button>
    <button type="button" class="studio-ctx-item" data-align="centerV"><span>Centrar verticalmente</span><kbd></kbd></button>
    <div class="studio-ctx-sep"></div>
    <button type="button" class="studio-ctx-item" data-ctx="front"><span>Trazer para frente</span><kbd></kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="back"><span>Enviar para trás</span><kbd></kbd></button>
    <button type="button" class="studio-ctx-item" data-ctx="lock"><span id="ctxLockLabel">Bloquear</span><kbd></kbd></button>
    <div class="studio-ctx-sep"></div>
    <button type="button" class="studio-ctx-item danger" data-ctx="delete"><span>Excluir</span><kbd>Del</kbd></button>
  </div>

  <div class="present-overlay" id="studioPresentOverlay" aria-hidden="true">
    <div class="present-stage-wrap">
      <div class="present-slide-box">
        <img id="presentSlideImg" alt="Lâmina em apresentação" />
        <div class="present-loading" id="presentLoading">Carregando lâmina...</div>
      </div>
      <aside class="present-notes-drawer" id="presentNotesDrawer">
        <div class="present-notes-head">
          <span>Notas do apresentador</span>
          <button type="button" class="present-hud-btn" id="btnClosePresentNotes" title="Fechar notas">✕</button>
        </div>
        <div class="present-notes-body" id="presentNotesBody"></div>
      </aside>
    </div>
    <div class="present-hud">
      <div class="present-hud-left">
        <span class="present-counter" id="presentCounter">1 / 1</span>
        <span class="present-slide-title" id="presentSlideTitle"></span>
      </div>
      <div class="present-hud-controls">
        <button type="button" class="present-hud-btn" id="btnPresentPrev" title="Lâmina anterior (←)">← Anterior</button>
        <button type="button" class="present-hud-btn" id="btnPresentNext" title="Próxima lâmina (→ ou Espaço)">Próxima →</button>
        <button type="button" class="present-hud-btn" id="btnPresentNotes" title="Exibir/ocultar notas do apresentador (N)">Notas</button>
        <button type="button" class="present-hud-btn" id="btnPresentFullscreen" title="Alternar tela cheia (F)">Tela cheia</button>
        <button type="button" class="present-hud-btn danger" id="btnPresentExit" title="Sair da apresentação (Esc)">Sair</button>
      </div>
    </div>
  </div>
  <div class="tbl-modal-backdrop" id="qrGeneratorModal">
    <div class="tbl-modal qr-modal">
      <div class="tbl-modal-head">
        <div class="tbl-modal-title-wrap">
          <span>Gerar QR Code Clicável</span>
          <span class="tbl-modal-dim">HD + Link PPTX</span>
        </div>
        <button type="button" class="pptist-btn icon-only" id="btnCloseQrModal" title="Fechar (Esc)">✕</button>
      </div>
      <div class="qr-modal-body">
        <div class="qr-form-col">
          <div class="qr-mode-tabs" id="qrModeTabs">
            <button type="button" class="qr-mode-tab active" data-qr-mode="url">Site / Link</button>
            <button type="button" class="qr-mode-tab" data-qr-mode="whatsapp">WhatsApp</button>
            <button type="button" class="qr-mode-tab" data-qr-mode="email">E-mail</button>
          </div>

          <div class="qr-mode-pane" id="qrPaneUrl">
            <label class="field-label">
              Endereço (URL)
              <input type="text" id="qrUrlInput" placeholder="https://redepampa.com.br ou link do mídia kit" autocomplete="off" />
            </label>
          </div>

          <div class="qr-mode-pane" id="qrPaneWhatsapp" style="display:none;">
            <label class="field-label">
              WhatsApp com DDD
              <input type="text" id="qrWaPhone" placeholder="(51) 99999-9999" autocomplete="off" />
            </label>
            <label class="field-label">
              Mensagem inicial (opcional)
              <input type="text" id="qrWaMsg" placeholder="Olá! Quero saber mais sobre esta proposta." autocomplete="off" />
            </label>
          </div>

          <div class="qr-mode-pane" id="qrPaneEmail" style="display:none;">
            <label class="field-label">
              E-mail de destino
              <input type="text" id="qrMailTo" placeholder="comercial@emissora.com.br" autocomplete="off" />
            </label>
            <label class="field-label">
              Assunto (opcional)
              <input type="text" id="qrMailSubj" placeholder="Proposta Comercial" autocomplete="off" />
            </label>
          </div>

          <div>
            <div class="sub-label">Estilo rápido</div>
            <div class="qr-preset-row" id="qrStylePresets">
              <button type="button" class="qr-preset-chip active" data-qr-preset="classic">Clássico</button>
              <button type="button" class="qr-preset-chip" data-qr-preset="white">Branco transp.</button>
              <button type="button" class="qr-preset-chip" data-qr-preset="pampa">Roxo</button>
              <button type="button" class="qr-preset-chip" data-qr-preset="magenta">Magenta</button>
            </div>
          </div>

          <div class="row-2">
            <label class="field-label">
              Cor do QR
              <input type="color" id="qrFgColor" value="#0f172a" />
            </label>
            <label class="field-label">
              Cor do fundo
              <input type="color" id="qrBgColor" value="#ffffff" />
            </label>
          </div>

          <label class="switch-inline">
            <input type="checkbox" id="qrTransparentBg" />
            <span>Fundo transparente (para lâminas escuras)</span>
          </label>

          <div class="row-2-wide">
            <label class="field-label">
              Legenda abaixo (opcional, editável no PPTX)
              <input type="text" id="qrCaptionInput" placeholder="Ex.: Aponte a câmera ou clique aqui" autocomplete="off" />
            </label>
            <label class="field-label">
              Cor texto
              <input type="color" id="qrCaptionColor" value="#ffffff" />
            </label>
          </div>
        </div>

        <div class="qr-preview-col">
          <div class="qr-preview-checker">
            <canvas id="qrPreviewCanvas" width="220" height="220"></canvas>
          </div>
          <div class="qr-preview-url" id="qrResolvedUrlHint">Digite um link para visualizar</div>
        </div>
      </div>
      <div class="tbl-modal-foot">
        <span style="font-size:11.5px;color:var(--muted);">O QR Code sai em alta definição e já clicável no PowerPoint.</span>
        <div class="tbl-btn-row">
          <button type="button" class="btn" id="btnCancelQrModal">Cancelar</button>
          <button type="button" class="btn btn-primary" id="btnInsertQrCode">Inserir QR Code</button>
        </div>
      </div>
    </div>
  </div>
    <div class="tbl-modal-backdrop" id="importPptxModal">
    <div class="tbl-modal import-pptx-modal">
      <div class="tbl-modal-head">
        <div class="tbl-modal-title-wrap">
          <span>Importar PowerPoint (.pptx)</span>
          <span class="tbl-modal-dim">Editável 16:9</span>
        </div>
        <button type="button" class="pptist-btn icon-only" id="btnCloseImportPptx" title="Fechar (Esc)">✕</button>
      </div>
      <div class="import-pptx-body">
        <label class="import-dropzone" id="importPptxDropzone">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="28" height="28"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M12 18v-6"/><path d="m9 15 3-3 3 3"/></svg>
          <strong id="importPptxFileName">Clique ou arraste um arquivo .pptx aqui</strong>
          <span>Imagens em qualidade original · Textos, formas, tabelas e notas editáveis</span>
          <input type="file" id="importPptxFileInput" accept=".pptx,application/vnd.openxmlformats-officedocument.presentationml.presentation" hidden />
        </label>

        <div class="import-mode-group">
          <span class="sub-label">Como importar as lâminas</span>
          <label class="import-radio-card">
            <input type="radio" name="importPptxMode" value="append" checked />
            <div>
              <strong>Adicionar ao final</strong>
              <span>Mantém as lâminas atuais e inclui as do PowerPoint em seguida</span>
            </div>
          </label>
          <label class="import-radio-card">
            <input type="radio" name="importPptxMode" value="replace" />
            <div>
              <strong>Substituir lâminas atuais</strong>
              <span>Limpa o deck aberto e carrega apenas os slides deste arquivo</span>
            </div>
          </label>
        </div>

        <div class="import-pptx-status" id="importPptxStatus"></div>
      </div>
      <div class="tbl-modal-foot">
        <span style="font-size:11.5px;color:var(--muted);">Limite: até 50 MB por arquivo .pptx</span>
        <div class="tbl-btn-row">
          <button type="button" class="btn" id="btnCancelImportPptx">Cancelar</button>
          <button type="button" class="btn btn-primary" id="btnConfirmImportPptx" disabled>Importar Lâminas</button>
        </div>
      </div>
    </div>
  </div>
  <div class="tbl-modal-backdrop" id="tableEditorModal">
    <div class="tbl-modal">
      <div class="tbl-modal-head">
        <div class="tbl-modal-title-wrap">
          <span>Editar Conteúdo da Tabela</span>
          <span class="tbl-modal-dim" id="tblModalDimBadge">3 × 3</span>
        </div>
        <button type="button" class="pptist-btn icon-only" id="btnCloseTblModal" title="Fechar (Esc)">✕</button>
      </div>
      <div class="tbl-modal-hint">Dica: você pode colar células direto do Excel ou Google Sheets · <strong>Tab</strong> avança · <strong>Ctrl+Enter</strong> aplica</div>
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

  
  @php
    $studioConfig = [
      'products' => $products->map(function ($p) {
          return [
              'id' => $p->id,
              'name' => $p->name,
              'vehicle_name' => $p->vehicle?->name ?? '',
              'base_table_price' => (float) ($p->base_table_price ?? 0),
              'items' => $p->items->map(function ($it) {
                  return [
                      'title' => (string) ($it->title ?? ''),
                      'quantity' => (float) ($it->quantity ?? 1),
                      'unit_label' => (string) ($it->unit_label ?? 'un'),
                      'unit_value' => (float) ($it->unit_value ?? 0),
                      'is_optional' => (bool) ($it->is_optional ?? false),
                  ];
              })->values()->all(),
              'ready_slides' => $p->ready_slides ?? [],
          ];
      })->values()->all(),
      'vehicles' => ($vehicles ?? collect())->map(function ($v) {
          return [
              'id' => $v->id,
              'name' => (string) $v->name,
              'logo_path' => $v->logo_path ?: null,
              'pptx_bg_image_path' => $v->pptx_bg_image_path ?: null,
              'pptx_cover_image_path' => $v->pptx_cover_image_path ?: null,
          ];
      })->values()->all(),
      'initialId' => $selectedProduct ? $selectedProduct->id : null,
      'uploadUrl' => route('portal.planning.api.upload_asset'),
      'saveUrl' => route('portal.planning.api.studio.save'),
      'importPptxUrl' => route('portal.planning.api.import_pptx'),
    ];
  @endphp
  <script>
    window.STUDIO_CONFIG = {!! json_encode($studioConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
  </script>
  <script src="{{ asset('js/vendor/qrcode.min.js') }}?v={{ filemtime(public_path('js/vendor/qrcode.min.js')) }}"></script>
  <script src="{{ asset('js/plan-studio.js') }}?v={{ filemtime(public_path('js/plan-studio.js')) }}"></script>
</body>
</html>