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
  <link rel="stylesheet" href="{{ asset('css/plan-studio.css') }}?v={{ filemtime(public_path('css/plan-studio.css')) }}" />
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
              <div class="pptist-shape-title">Formas básicas</div>
              <div class="pptist-shape-grid">
                <button type="button" class="pptist-shape-item" data-shape="rect">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="1"/></svg>
                  <span>Retângulo</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="round">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="5"/></svg>
                  <span>Arredondado</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="circle">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/></svg>
                  <span>Círculo</span>
                </button>
                <button type="button" class="pptist-shape-item" data-shape="line">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="12" x2="21" y2="12"/></svg>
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
            </div>
          </div>
          <button type="button" class="pptist-btn" id="tbAddImage" title="Inserir imagem">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
            <span>Imagem</span>
          </button>
          <input type="file" id="imgUploadInput" accept="image/*" hidden />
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

      <div class="canvas-hint">Botão direito para opções · Ctrl+C/V/D · Setas para ajuste fino · Arraste miniaturas para reordenar</div>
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
            <div class="row-2-wide">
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
                  <option value="Arial">Arial</option>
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

  <div class="tbl-modal-backdrop" id="tableEditorModal">
    <div class="tbl-modal">
      <div class="tbl-modal-head">
        <span>Editar Conteúdo da Tabela</span>
        <button type="button" class="pptist-btn icon-only" id="btnCloseTblModal" title="Fechar">✕</button>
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

  
  @php
    $studioConfig = [
      'products' => $products->map(function ($p) {
          return [
              'id' => $p->id,
              'name' => $p->name,
              'ready_slides' => $p->ready_slides ?? [],
          ];
      })->values()->all(),
      'initialId' => $selectedProduct ? $selectedProduct->id : null,
      'uploadUrl' => route('portal.planning.api.upload_asset'),
      'saveUrl' => route('portal.planning.api.studio.save'),
    ];
  @endphp
  <script>
    window.STUDIO_CONFIG = {!! json_encode($studioConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
  </script>
  <script src="{{ asset('js/plan-studio.js') }}?v={{ filemtime(public_path('js/plan-studio.js')) }}"></script>
</body>
</html>