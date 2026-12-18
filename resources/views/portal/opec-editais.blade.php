<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>OPEC — Editais &amp; Calhaus — {{ \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') }}</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Inter', sans-serif; }
    .preview-grid {
      background-color: #e2e8f0;
      background-image:
        linear-gradient(45deg, #cbd5e1 25%, transparent 25%),
        linear-gradient(-45deg, #cbd5e1 25%, transparent 25%),
        linear-gradient(45deg, transparent 75%, #cbd5e1 75%),
        linear-gradient(-45deg, transparent 75%, #cbd5e1 75%);
      background-size: 20px 20px;
      background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
    }
    .opec-panel { display: none; }
    .opec-panel.is-active { display: flex; }
    ::-webkit-scrollbar { width: 7px; height: 7px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  </style>
  @include('portal.partials.pwa-head')
</head>
<body class="bg-slate-100 text-slate-800 h-screen flex flex-col overflow-hidden">
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print shrink-0">
    @include('portal.partials.topbar-main', ['activeModule' => 'opec'])
  </header>
  @include('portal.partials.opec-subnav', ['activeSection' => $activeSection ?? 'gerador'])

  <!-- Toast Global -->
  <div id="toast" class="fixed bottom-4 right-4 z-50 hidden items-center gap-2 bg-slate-900 text-white text-sm font-semibold px-4 py-3 rounded-xl shadow-lg border border-slate-700 transition-all">
    <span id="toastMsg">OK</span>
  </div>

  <!-- ====================================================================== -->
  <!-- ABA 1: GERADOR DE EDITAIS                                              -->
  <!-- ====================================================================== -->
  <div data-opec-panel="gerador" class="opec-panel {{ ($initialTab ?? 'gerador') === 'gerador' ? 'is-active' : '' }} flex-1 min-h-0 flex-col overflow-hidden">
    <div class="bg-white border-b border-slate-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 shrink-0 z-20 shadow-sm">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-slate-900 text-amber-300 flex items-center justify-center font-bold text-lg shadow-sm">OS</div>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-base font-bold text-slate-900 leading-tight">Gerador de Editais</h1>
            <span id="editalEditBadge" class="text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 px-2 py-0.5 rounded-full">Novo Edital</span>
          </div>
          <p class="text-xs text-slate-500 font-medium">Padrão Gráfico — Jornal O Sul (1 a 4 col · altura livre até 36 cm)</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-xs">
          <span class="text-slate-500 font-medium">Medidas:</span>
          <span id="techCm" class="font-bold text-slate-900">12,52 × 9,50 cm</span>
          <span class="text-slate-300">|</span>
          <span id="techPx" class="font-semibold text-slate-700">1479 × 1122 px</span>
          <span class="text-slate-300">|</span>
          <span id="techDpi" class="font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded">300 DPI</span>
        </div>

        <button id="btnNewEdital" type="button" class="bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-semibold text-xs px-3 py-2 rounded-lg transition cursor-pointer">
          + Novo
        </button>
        <button id="btnSaveEdital" type="button" class="bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm transition cursor-pointer">
          Salvar Edital
        </button>
        <button id="btnSaveAndCompose" type="button" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm transition cursor-pointer">
          Salvar e Montar Faixa
        </button>
        <button id="btnDownload" type="button" class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm transition cursor-pointer">
          <span>Baixar PNG</span>
        </button>
      </div>
    </div>

    <main class="flex-1 min-h-0 flex flex-col lg:flex-row overflow-y-auto lg:overflow-hidden">
      <aside class="w-full lg:w-[440px] xl:w-[470px] bg-white border-r border-slate-200 lg:overflow-y-auto p-4 space-y-4 shrink-0">

        <!-- 0. Cadastro na Lista -->
        <section class="bg-indigo-50/60 border border-indigo-200 rounded-xl p-4 space-y-3">
          <h2 class="text-xs font-bold uppercase tracking-wider text-indigo-900">0. Identificação na Lista OPEC</h2>
          <div>
            <label for="metaTitle" class="block text-xs font-semibold text-slate-700 mb-1">Nome / Identificação do Edital *</label>
            <input id="metaTitle" type="text" placeholder="Ex: IFFar Concorrência 185/2026"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label for="metaClient" class="block text-xs font-semibold text-slate-700 mb-1">Cliente / Órgão</label>
              <input id="metaClient" type="text" placeholder="Ex: IFFar / Itaú"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label for="metaRunDates" class="block text-xs font-semibold text-slate-700 mb-1">Datas de Veiculação</label>
              <input id="metaRunDates" type="text" placeholder="Ex: 10a12-12-26"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
          </div>
          <div>
            <label for="metaStatus" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
            <select id="metaStatus" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <option value="rascunho">Rascunho</option>
              <option value="pronto">Pronto para o Jornal</option>
              <option value="publicado">Publicado</option>
            </select>
          </div>
        </section>

        <!-- 1. Formato & Medidas -->
        <section class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">1. Formato &amp; Medidas (Jornal O Sul)</h2>
            <span class="text-[11px] font-medium text-slate-400">pHYs DPI Real</span>
          </div>

          <div>
            <label for="selectCols" class="block text-xs font-semibold text-slate-700 mb-1.5">Largura (Colunas)</label>
            <select id="selectCols" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <option value="1">1 coluna — 5,71 cm</option>
              <option value="2" selected>2 colunas — 12,52 cm (Padrão)</option>
              <option value="3">3 colunas — 19,31 cm</option>
              <option value="4">4 colunas — 26,10 cm</option>
            </select>
            <div id="warn1Col" class="hidden mt-2 text-xs bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-3 py-2">
              <strong>Atenção:</strong> o menor anúncio padrão no Jornal O Sul é <strong>2 col × 4 cm</strong>.
            </div>
          </div>

          <div class="space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-700">Altura Livre (até 36 cm)</span>
              <div class="inline-flex rounded-lg bg-slate-200 p-0.5 text-xs font-semibold">
                <button type="button" id="btnHeightAuto" class="px-2.5 py-1 rounded-md bg-white text-slate-900 shadow-sm transition cursor-pointer">Automática</button>
                <button type="button" id="btnHeightManual" class="px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition cursor-pointer">Manual (cm)</button>
              </div>
            </div>

            <div id="autoHeightInfo" class="text-xs text-slate-500 bg-white border border-slate-200 rounded-lg px-3 py-2">
              Ajusta automaticamente ao conteúdo (altura livre até 36,00 cm).
            </div>

            <div id="manualHeightBox" class="hidden space-y-2">
              <div class="flex items-center gap-2">
                <input id="inputHeightCm" type="number" min="1" max="36" step="0.1" value="5.0"
                  class="w-28 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                <span class="text-xs font-medium text-slate-500">cm (livre até 36 cm)</span>
              </div>
              <div class="flex flex-wrap gap-1.5">
                <button type="button" data-preset-h="4" class="preset-h text-[11px] font-semibold bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 px-2 py-1 rounded-md cursor-pointer">4 cm</button>
                <button type="button" data-preset-h="5" class="preset-h text-[11px] font-semibold bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 px-2 py-1 rounded-md cursor-pointer">5 cm</button>
                <button type="button" data-preset-h="10" class="preset-h text-[11px] font-semibold bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 px-2 py-1 rounded-md cursor-pointer">10 cm</button>
                <button type="button" data-preset-h="22" class="preset-h text-[11px] font-semibold bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 px-2 py-1 rounded-md cursor-pointer">22 cm</button>
                <button type="button" data-preset-h="36" class="preset-h text-[11px] font-semibold bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 px-2 py-1 rounded-md cursor-pointer">36 cm</button>
              </div>
            </div>
          </div>

          <div>
            <span class="block text-xs font-semibold text-slate-700 mb-1.5">Resolução</span>
            <div class="grid grid-cols-2 gap-2">
              <label class="flex items-center gap-2 bg-white border border-slate-300 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/60">
                <input type="radio" name="dpi" value="300" checked class="accent-indigo-600" />
                <div>
                  <div class="text-xs font-bold text-slate-900">300 DPI</div>
                  <div class="text-[11px] text-slate-500">Impressão (Padrão)</div>
                </div>
              </label>
              <label class="flex items-center gap-2 bg-white border border-slate-300 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/60">
                <input type="radio" name="dpi" value="150" class="accent-indigo-600" />
                <div>
                  <div class="text-xs font-bold text-slate-900">150 DPI</div>
                  <div class="text-[11px] text-slate-500">Digital / Leve</div>
                </div>
              </label>
            </div>
          </div>
        </section>

        <!-- 2. Tipografia & Estilo -->
        <section class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-4">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">2. Tipografia &amp; Estilo</h2>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label for="inputFontSize" class="block text-xs font-semibold text-slate-700 mb-1">Fonte Corpo (pt) <span class="text-slate-400 font-normal">mín. 6</span></label>
              <input id="inputFontSize" type="number" min="6" max="24" step="0.5" value="8.5"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label for="selectFontFamily" class="block text-xs font-semibold text-slate-700 mb-1">Família da Fonte</label>
              <select id="selectFontFamily" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="Arial, sans-serif" selected>Arial</option>
                <option value="Helvetica, Arial, sans-serif">Helvetica</option>
                <option value="'Times New Roman', Times, serif">Times New Roman</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-3 gap-2.5">
            <div>
              <label for="inputLineHeight" class="block text-xs font-semibold text-slate-700 mb-1">Entrelinha</label>
              <input id="inputLineHeight" type="number" min="1.0" max="2.2" step="0.05" value="1.2"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label for="inputBorderPt" class="block text-xs font-semibold text-slate-700 mb-1">Borda (pt)</label>
              <input id="inputBorderPt" type="number" min="0" max="12" step="0.5" value="3"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label for="inputPaddingMm" class="block text-xs font-semibold text-slate-700 mb-1">Margem (mm)</label>
              <input id="inputPaddingMm" type="number" min="1" max="15" step="0.5" value="3"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
          </div>
          <div>
            <span class="block text-xs font-semibold text-slate-700 mb-1.5">Cor de Fundo</span>
            <div class="flex flex-wrap items-center gap-2">
              <button type="button" data-bg="#FFFF99" class="preset-bg inline-flex items-center gap-1.5 text-xs font-semibold bg-white border border-slate-300 hover:border-slate-400 px-2.5 py-1.5 rounded-lg cursor-pointer">
                <span class="w-3.5 h-3.5 rounded-sm border border-slate-400" style="background:#FFFF99"></span> Amarelo Edital
              </button>
              <button type="button" data-bg="#FFFFFF" class="preset-bg inline-flex items-center gap-1.5 text-xs font-semibold bg-white border border-slate-300 hover:border-slate-400 px-2.5 py-1.5 rounded-lg cursor-pointer">
                <span class="w-3.5 h-3.5 rounded-sm border border-slate-400" style="background:#FFFFFF"></span> Branco
              </button>
              <label class="inline-flex items-center gap-1.5 text-xs font-semibold bg-white border border-slate-300 px-2 py-1 rounded-lg cursor-pointer">
                <input id="inputBgColor" type="color" value="#FFFF99" class="w-5 h-5 border-0 bg-transparent cursor-pointer p-0" />
                <span class="text-slate-600">Outra</span>
              </label>
            </div>
          </div>
        </section>

        <!-- 3. Brasão / Logotipo -->
        <section class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">3. Brasão / Logotipo</h2>
          <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input id="chkDefaultCrest" type="checkbox" checked class="w-4 h-4 rounded accent-indigo-600" />
            <span>Usar Brasão de Exemplo (SVG)</span>
          </label>
          <div class="flex flex-wrap items-center gap-2">
            <label class="inline-flex items-center gap-1.5 bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg cursor-pointer transition">
              <span>Enviar PNG/JPG</span>
              <input id="inputLogoFile" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="hidden" />
            </label>
            <button id="btnRemoveLogo" type="button" class="text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-3 py-1.5 rounded-lg transition cursor-pointer">
              Remover Brasão
            </button>
          </div>
          <div class="flex items-center gap-3">
            <label for="inputLogoHeightMm" class="text-xs font-semibold text-slate-700 whitespace-nowrap">Altura (mm):</label>
            <input id="inputLogoHeightMm" type="range" min="6" max="35" step="1" value="15" class="flex-1 accent-indigo-600" />
            <span id="logoHeightVal" class="text-xs font-bold text-slate-800 w-12 text-right">15 mm</span>
          </div>
        </section>

        <!-- 4. Conteúdo do Edital -->
        <section class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3.5">
          <div class="flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">4. Conteúdo do Edital</h2>
            <span class="text-[11px] text-slate-500">Use <code class="bg-slate-200 px-1 rounded">**negrito**</code></span>
          </div>
          <div>
            <label for="inputHeader" class="block text-xs font-semibold text-slate-700 mb-1">Cabeçalho (centralizado e negrito)</label>
            <textarea id="inputHeader" rows="5" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs leading-relaxed text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">MINISTÉRIO DA EDUCAÇÃO
INSTITUTO FEDERAL FARROUPILHA REITORIA
Coordenação de Compras e Licitações/PROAD
Alameda Santiago do Chile - 195 - Bairro Nossa Sra. das Dores - CEP 97050-685 - Santa Maria/RS. Fone/Fax: (55) 3218 9815
E-mail: pregao4&#64;iffarroupilha.edu.br</textarea>
          </div>
          <div>
            <label for="inputTitle" class="block text-xs font-semibold text-slate-700 mb-1">Título do Aviso (centralizado e negrito)</label>
            <input id="inputTitle" type="text" value="AVISO DE LICITAÇÃO - Modalidade: Concorrência Nº 185/2026"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label for="inputBody" class="block text-xs font-semibold text-slate-700 mb-1">Corpo do Texto (justificado)</label>
            <textarea id="inputBody" rows="10" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs leading-relaxed text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">**PROCESSO:** 23241.002144/2026-19  **UASG 158127**
**DATA DE ABERTURA:** 18/01/2027 08:59. (horário de Brasília).
**LOCAL:** Endereço eletrônico do Edital: pncp.gov.br/app/editais?q=&amp;pagina=1 e www.iffarroupilha.edu.br/licitacoesadm/concorr%C3%AAncias.
**OBJETO:** Concessão de uso, a título oneroso, de uma área, medindo 60 m² (sessenta metros quadrados), situada nas dependências do prédio do IFFar Campus Santo Augusto, imóvel de propriedade da União, localizado na Rua Fábio João Andolhe, 1.100, bairro Floresta, CEP 98.590-000, cidade de Santo Augusto/RS, forma indireta e contínua, destinado à exploração de serviços de cantina /lancheira/restaurante, para fornecimento de alimentação e similares, conforme condições, quantidades e exigências estabelecidas no Edital e seus anexos. Data de início de recebimento de propostas: 25/11/2026 08:00. Forma de apresentação: Eletrônica. Critério de Julgamento: Maior Desconto. Valor total da contratação: R$ 32.770,29.</textarea>
          </div>
          <div>
            <label for="inputDate" class="block text-xs font-semibold text-slate-700 mb-1">Data (alinhada à direita)</label>
            <input id="inputDate" type="text" value="19 de novembro de 2026."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label for="inputSignName" class="block text-xs font-semibold text-slate-700 mb-1">Assinatura — Nome</label>
              <input id="inputSignName" type="text" value="DEIVID BUTTINGER DUTRA DE OLIVEIRA"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label for="inputSignRole" class="block text-xs font-semibold text-slate-700 mb-1">Assinatura — Cargo</label>
              <input id="inputSignRole" type="text" value="Pró-Reitor de Administração"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
          </div>
        </section>
      </aside>

      <!-- Preview do Gerador -->
      <section class="flex-1 min-w-0 min-h-[420px] flex flex-col overflow-hidden preview-grid relative">
        <div class="bg-white/90 backdrop-blur border-b border-slate-200 px-4 py-2 flex flex-wrap items-center justify-between gap-2 z-10 shrink-0">
          <div class="flex items-center gap-2 text-xs">
            <span class="font-semibold text-slate-600">Visualização em tempo real</span>
            <span id="overflowAlert" class="hidden items-center gap-1.5 bg-rose-100 border border-rose-300 text-rose-800 font-semibold px-2.5 py-1 rounded-md">
              <span id="overflowAlertText">O texto ultrapassa a altura definida!</span>
            </span>
          </div>
          <div class="flex items-center gap-1.5">
            <button type="button" id="btnZoomOut" class="px-2 py-1 text-xs font-bold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md cursor-pointer">−</button>
            <span id="zoomLabel" class="text-xs font-semibold text-slate-700 w-14 text-center">Ajustar</span>
            <button type="button" id="btnZoomIn" class="px-2 py-1 text-xs font-bold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md cursor-pointer">+</button>
            <button type="button" id="btnZoomFit" class="px-2.5 py-1 text-xs font-semibold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md cursor-pointer">Ajustar</button>
          </div>
        </div>

        <div id="previewScroll" class="flex-1 overflow-auto flex items-center justify-center p-6 sm:p-10">
          <div class="relative inline-flex flex-col items-center">
            <div class="w-full flex items-center justify-center mb-2">
              <div class="w-full flex items-center gap-2 text-[11px] font-bold text-slate-700">
                <div class="h-px flex-1 bg-slate-500 relative"><span class="absolute left-0 -top-1.5 h-3 w-px bg-slate-600"></span></div>
                <span id="rulerWidth" class="bg-white/95 border border-slate-300 px-2 py-0.5 rounded shadow-sm whitespace-nowrap">12,52 cm</span>
                <div class="h-px flex-1 bg-slate-500 relative"><span class="absolute right-0 -top-1.5 h-3 w-px bg-slate-600"></span></div>
              </div>
            </div>
            <div class="flex items-center">
              <div class="flex flex-col items-center justify-center mr-2 self-stretch">
                <div class="w-px flex-1 bg-slate-500 relative"><span class="absolute -left-1.5 top-0 w-3 h-px bg-slate-600"></span></div>
                <span id="rulerHeight" class="bg-white/95 border border-slate-300 px-1.5 py-1 rounded shadow-sm text-[11px] font-bold text-slate-700 whitespace-nowrap my-2" style="writing-mode: vertical-rl; transform: rotate(180deg);">9,50 cm</span>
                <div class="w-px flex-1 bg-slate-500 relative"><span class="absolute -left-1.5 bottom-0 w-3 h-px bg-slate-600"></span></div>
              </div>
              <div class="bg-white shadow-2xl ring-1 ring-slate-900/15">
                <canvas id="editalCanvas" class="block"></canvas>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- ====================================================================== -->
  <!-- ABA 2: EDITAIS SALVOS (LISTA + SUBIR ARTE PRONTA)                      -->
  <!-- ====================================================================== -->
  <div data-opec-panel="lista" class="opec-panel {{ ($initialTab ?? 'gerador') === 'lista' ? 'is-active' : '' }} flex-1 min-h-0 flex-col overflow-y-auto p-5">
    <div class="max-w-7xl w-full mx-auto space-y-4">
      <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex flex-wrap items-center gap-2.5 flex-1">
          <input id="listSearch" type="text" placeholder="Buscar por título, cliente ou data..."
            class="w-full sm:w-72 rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          <select id="listStatusFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
            <option value="">Todos os status</option>
            <option value="rascunho">Rascunho</option>
            <option value="pronto">Pronto p/ Jornal</option>
            <option value="publicado">Publicado</option>
          </select>
          <select id="listColsFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
            <option value="">Todas as colunas</option>
            <option value="1">1 col (5,71 cm)</option>
            <option value="2">2 col (12,52 cm)</option>
            <option value="3">3 col (19,31 cm)</option>
            <option value="4">4 col (26,10 cm)</option>
          </select>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button id="btnToggleUploadReady" type="button" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm cursor-pointer">
            + Subir Arte Pronta do Cliente
          </button>
          <button id="btnListNewGenerator" type="button" class="bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm cursor-pointer">
            + Novo no Gerador
          </button>
        </div>
      </div>

      <!-- Card para Upload de Arte Pronta (ex: edital já diagramado enviado por cliente/banco) -->
      <div id="uploadReadyCard" class="hidden bg-indigo-50/70 border border-indigo-200 rounded-xl p-4 space-y-3 shadow-sm">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-bold text-indigo-950">Cadastrar Arte Pronta de Edital (PNG / JPG / WebP)</h2>
          <button type="button" id="btnCloseUploadReady" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Fechar ✕</button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
          <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Título / Identificação *</label>
            <input id="upTitle" type="text" placeholder="Ex: Edital Itaú Leilão 2x5"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Cliente</label>
            <input id="upClient" type="text" placeholder="Ex: Itaú Unibanco"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Datas de Veiculação</label>
            <input id="upRunDates" type="text" placeholder="Ex: 10a12-12-26"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs" />
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Largura (Colunas)</label>
            <select id="upCols" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold">
              <option value="1">1 col — 5,71 cm</option>
              <option value="2" selected>2 col — 12,52 cm</option>
              <option value="3">3 col — 19,31 cm</option>
              <option value="4">4 col — 26,10 cm</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Altura (cm — livre até 36)</label>
            <input id="upHeightCm" type="number" min="1" max="36" step="0.1" value="5.0"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Arquivo da Arte *</label>
            <input id="upFile" type="file" accept="image/png,image/jpeg,image/webp"
              class="w-full text-xs bg-white border border-slate-300 rounded-lg px-2 py-1" />
          </div>
          <div class="flex flex-col gap-1.5">
            <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer">
              <input id="upAutoHeight" type="checkbox" checked class="accent-indigo-600" />
              Calcular altura pela proporção da arte
            </label>
            <button id="btnUploadReadySubmit" type="button" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm cursor-pointer">
              Salvar Arte na Lista
            </button>
          </div>
        </div>
      </div>

      <!-- Grade de Editais Salvos -->
      <div id="editaisListContainer" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
    </div>
  </div>

  <!-- ====================================================================== -->
  <!-- ABA 3: MONTADOR DE FAIXA PARA O JORNAL (COM ESCOLHA DE CALHAU)         -->
  <!-- ====================================================================== -->
  <div data-opec-panel="montador" class="opec-panel {{ ($initialTab ?? 'gerador') === 'montador' ? 'is-active' : '' }} flex-1 min-h-0 flex-col overflow-hidden">
    <div class="bg-white border-b border-slate-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 shrink-0 z-20 shadow-sm">
      <div>
        <h1 class="text-base font-bold text-slate-900 leading-tight">Montador de Faixa — Jornal O Sul</h1>
        <p class="text-xs text-slate-500 font-medium">Combina editais + melhor calhau automático respeitando a grade de colunas</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-xs">
          <span class="text-slate-500 font-medium">Faixa:</span>
          <span id="compTechCm" class="font-bold text-slate-900">26,10 × 5,00 cm</span>
          <span class="text-slate-300">|</span>
          <span id="compTechPx" class="font-semibold text-slate-700">3083 × 591 px</span>
          <span class="text-slate-300">|</span>
          <span id="compTechDpi" class="font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded">300 DPI</span>
        </div>
        <button id="btnCompAutoPick" type="button" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs px-3 py-2 rounded-lg shadow-sm cursor-pointer">
          Auto-escolher Melhor Calhau
        </button>
        <button id="btnCompDownloadJpg" type="button" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm cursor-pointer">
          Baixar JPG
        </button>
        <button id="btnCompDownloadPng" type="button" class="bg-slate-800 hover:bg-slate-900 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm cursor-pointer">
          Baixar PNG
        </button>
      </div>
    </div>

    <main class="flex-1 min-h-0 flex flex-col lg:flex-row overflow-y-auto lg:overflow-hidden">
      <aside class="w-full lg:w-[440px] xl:w-[470px] bg-white border-r border-slate-200 lg:overflow-y-auto p-4 space-y-4 shrink-0">

        <!-- 1. Dimensões da Faixa -->
        <section class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">1. Dimensão da Faixa Final</h2>
          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label for="compTargetCols" class="block text-xs font-semibold text-slate-700 mb-1">Largura Total</label>
              <select id="compTargetCols" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                <option value="4" selected>4 colunas — 26,10 cm</option>
                <option value="3">3 colunas — 19,31 cm</option>
                <option value="2">2 colunas — 12,52 cm</option>
              </select>
            </div>
            <div>
              <label for="compDpi" class="block text-xs font-semibold text-slate-700 mb-1">Resolução Exportação</label>
              <select id="compDpi" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                <option value="300" selected>300 DPI (Impressão)</option>
                <option value="150">150 DPI (Digital)</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-2.5 items-end">
            <div>
              <label for="compHeightMode" class="block text-xs font-semibold text-slate-700 mb-1">Altura da Faixa</label>
              <select id="compHeightMode" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                <option value="auto" selected>Automática (altura do edital)</option>
                <option value="manual">Manual (cm livre até 36)</option>
              </select>
            </div>
            <div id="compManualHeightWrap" class="hidden">
              <label for="compManualHeightCm" class="block text-xs font-semibold text-slate-700 mb-1">Altura (cm)</label>
              <input id="compManualHeightCm" type="number" min="1" max="36" step="0.1" value="5.0"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label for="compGutterCm" class="block text-xs font-semibold text-slate-700 mb-1">Espaço entre blocos (cm)</label>
              <input id="compGutterCm" type="number" min="0" max="3" step="0.1" value="0.5"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold" />
            </div>
            <div>
              <label for="compBgColor" class="block text-xs font-semibold text-slate-700 mb-1">Cor do Espaço / Fundo</label>
              <input id="compBgColor" type="color" value="#FFFFFF" class="w-full h-8 rounded-lg border border-slate-300 bg-white p-0.5 cursor-pointer" />
            </div>
          </div>

          <div>
            <label for="compFilename" class="block text-xs font-semibold text-slate-700 mb-1">Nome do Arquivo Final</label>
            <input id="compFilename" type="text" placeholder="edital_2x5_10a12-12-26"
              class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium" />
          </div>
        </section>

        <!-- 2. Editais na Faixa -->
        <section class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">2. Editais na Faixa</h2>
          <div class="flex gap-2">
            <select id="compAddEditalSel" class="flex-1 min-w-0 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium">
              <option value="">Selecione um edital salvo...</option>
            </select>
            <button id="btnCompAddEdital" type="button" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-3 py-1.5 rounded-lg cursor-pointer shrink-0">
              + Incluir
            </button>
          </div>
          <div id="compSelectedEditais" class="space-y-2"></div>
          <div id="compRemainingInfo" class="text-xs bg-white border border-slate-200 rounded-lg px-3 py-2 text-slate-700 font-medium">
            Selecione ao menos um edital para calcular o espaço do calhau.
          </div>
        </section>

        <!-- 3. Calhau (Seleção Automática & Ranking) -->
        <section class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">3. Calhau (Melhor Encaixe)</h2>
            <button type="button" id="btnGoCalhausFromComp" class="text-[11px] font-bold text-indigo-700 hover:underline cursor-pointer">+ Subir calhaus</button>
          </div>

          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label for="compCalhauSide" class="block text-xs font-semibold text-slate-700 mb-1">Posição do Calhau</label>
              <select id="compCalhauSide" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                <option value="left" selected>Calhau à Esquerda</option>
                <option value="right">Calhau à Direita</option>
                <option value="none">Sem Calhau</option>
              </select>
            </div>
            <div>
              <label for="compCalhauFit" class="block text-xs font-semibold text-slate-700 mb-1">Ajuste da Imagem</label>
              <select id="compCalhauFit" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                <option value="cover" selected>Preencher (sem distorcer)</option>
                <option value="contain">Inteiro (sem cortes)</option>
                <option value="stretch">Ajustar exato à área</option>
              </select>
            </div>
          </div>

          <div id="compCalhauRanking" class="space-y-2 max-h-80 overflow-y-auto pr-1"></div>
        </section>
      </aside>

      <!-- Preview da Faixa Composta -->
      <section class="flex-1 min-w-0 min-h-[420px] flex flex-col overflow-hidden preview-grid relative">
        <div class="bg-white/90 backdrop-blur border-b border-slate-200 px-4 py-2 flex flex-wrap items-center justify-between gap-2 z-10 shrink-0">
          <div class="flex items-center gap-2 text-xs">
            <span class="font-semibold text-slate-600">Pré-visualização da Faixa Pronta para o Jornal</span>
            <span id="compAlert" class="hidden items-center gap-1.5 bg-amber-100 border border-amber-300 text-amber-900 font-semibold px-2.5 py-1 rounded-md">
              <span id="compAlertText"></span>
            </span>
          </div>
          <div class="flex items-center gap-1.5">
            <button type="button" id="compZoomOut" class="px-2 py-1 text-xs font-bold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md cursor-pointer">−</button>
            <span id="compZoomLabel" class="text-xs font-semibold text-slate-700 w-14 text-center">Ajustar</span>
            <button type="button" id="compZoomIn" class="px-2 py-1 text-xs font-bold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md cursor-pointer">+</button>
            <button type="button" id="compZoomFit" class="px-2.5 py-1 text-xs font-semibold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-md cursor-pointer">Ajustar</button>
          </div>
        </div>

        <div id="compPreviewScroll" class="flex-1 overflow-auto flex items-center justify-center p-6 sm:p-10">
          <div class="relative inline-flex flex-col items-center">
            <div class="w-full flex items-center justify-center mb-2">
              <div class="w-full flex items-center gap-2 text-[11px] font-bold text-slate-700">
                <div class="h-px flex-1 bg-slate-500 relative"><span class="absolute left-0 -top-1.5 h-3 w-px bg-slate-600"></span></div>
                <span id="compRulerWidth" class="bg-white/95 border border-slate-300 px-2 py-0.5 rounded shadow-sm whitespace-nowrap">26,10 cm</span>
                <div class="h-px flex-1 bg-slate-500 relative"><span class="absolute right-0 -top-1.5 h-3 w-px bg-slate-600"></span></div>
              </div>
            </div>
            <div class="flex items-center">
              <div class="flex flex-col items-center justify-center mr-2 self-stretch">
                <div class="w-px flex-1 bg-slate-500 relative"><span class="absolute -left-1.5 top-0 w-3 h-px bg-slate-600"></span></div>
                <span id="compRulerHeight" class="bg-white/95 border border-slate-300 px-1.5 py-1 rounded shadow-sm text-[11px] font-bold text-slate-700 whitespace-nowrap my-2" style="writing-mode: vertical-rl; transform: rotate(180deg);">5,00 cm</span>
                <div class="w-px flex-1 bg-slate-500 relative"><span class="absolute -left-1.5 bottom-0 w-3 h-px bg-slate-600"></span></div>
              </div>
              <div class="bg-white shadow-2xl ring-1 ring-slate-900/15">
                <canvas id="compCanvas" class="block"></canvas>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- ====================================================================== -->
  <!-- ABA 4: BIBLIOTECA DE CALHAUS (UPLOAD EM LOTE)                          -->
  <!-- ====================================================================== -->
  <div data-opec-panel="calhaus" class="opec-panel {{ ($initialTab ?? 'gerador') === 'calhaus' ? 'is-active' : '' }} flex-1 min-h-0 flex-col overflow-y-auto p-5">
    <div class="max-w-7xl w-full mx-auto space-y-5">

      <!-- Upload em lote -->
      <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-base font-bold text-slate-900">Enviar Calhaus em Lote (todos os tamanhos)</h2>
            <p class="text-xs text-slate-500">Selecione várias imagens (PNG, JPG ou WebP) de uma vez. Se o nome tiver ex. <code>2x5</code> ou <code>3x10</code>, ou resolução em 150/300 DPI, as colunas e a altura são detectadas automaticamente.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
          <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Arquivos dos Calhaus (múltiplos) *</label>
            <input id="calhauFilesInput" type="file" multiple accept="image/png,image/jpeg,image/webp"
              class="w-full text-xs bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 cursor-pointer" />
          </div>
          <div>
            <label for="calhauUploadCols" class="block text-xs font-semibold text-slate-700 mb-1">Colunas do lote</label>
            <select id="calhauUploadCols" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
              <option value="auto" selected>Detectar automaticamente</option>
              <option value="1">1 col — 5,71 cm</option>
              <option value="2">2 col — 12,52 cm</option>
              <option value="3">3 col — 19,31 cm</option>
              <option value="4">4 col — 26,10 cm</option>
            </select>
          </div>
          <div>
            <label for="calhauUploadHeight" class="block text-xs font-semibold text-slate-700 mb-1">Altura (cm — opcional)</label>
            <input id="calhauUploadHeight" type="number" min="1" max="36" step="0.1" placeholder="Auto pela proporção"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs" />
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <button id="btnUploadCalhaus" type="button" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2.5 rounded-lg shadow-sm cursor-pointer">
            Enviar Calhaus Selecionados
          </button>
          <span id="calhauUploadStatus" class="text-xs font-semibold text-slate-600"></span>
        </div>
      </div>

      <!-- Filtros e Grade de Calhaus -->
      <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-sm font-bold text-slate-900">Calhaus Cadastrados</h2>
          <div class="flex flex-wrap items-center gap-2">
            <input id="calhauSearch" type="text" placeholder="Buscar calhau..."
              class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-52" />
            <select id="calhauFilterCols" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold">
              <option value="">Todas as colunas</option>
              <option value="1">1 col (5,71 cm)</option>
              <option value="2">2 col (12,52 cm)</option>
              <option value="3">3 col (19,31 cm)</option>
              <option value="4">4 col (26,10 cm)</option>
            </select>
          </div>
        </div>

        <div id="calhausGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
      </div>
    </div>
  </div>

  <script>
    window.OPEC_CFG = {
      initialTab: @json($initialTab ?? 'gerador'),
      initialEditalId: @json($initialEditalId ?? null),
      bootstrapUrl: @json(route('portal.opec.api.bootstrap')),
      saveEditalUrl: @json(route('portal.opec.api.editais.save')),
      editalBaseUrl: @json(url('/api/portal/opec/editais')),
      calhauUploadUrl: @json(route('portal.opec.api.calhaus.upload')),
      calhauBaseUrl: @json(url('/api/portal/opec/calhaus')),
    };
  </script>
  <script src="{{ asset('js/opec-editais.js') }}?v={{ file_exists(public_path('js/opec-editais.js')) ? filemtime(public_path('js/opec-editais.js')) : time() }}"></script>
  <script src="{{ asset('js/opec-composer.js') }}?v={{ file_exists(public_path('js/opec-composer.js')) ? filemtime(public_path('js/opec-composer.js')) : time() }}"></script>
</body>
</html>
