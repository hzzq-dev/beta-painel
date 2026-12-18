<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Planejamento Anual (YoY) — {{ \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') }}</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
    .tag-chip {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;
      border: 1px solid transparent; white-space: nowrap;
    }
    .tag-chip button { line-height: 1; opacity: .7; cursor: pointer; font-weight: 800; }
    .tag-chip button:hover { opacity: 1; }
    .manual-badge {
      display: inline-block; font-size: 9px; font-weight: 800; padding: 0 4px;
      border-radius: 4px; background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;
      margin-left: 3px; vertical-align: middle;
    }
    .annual-table th, .annual-table td { padding: 8px 10px; vertical-align: top; }
    .print-only { display: none; }
    @media print {
      @page { size: A4 landscape; margin: 10mm; }
      body { background: #fff !important; color: #0f172a !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .no-print { display: none !important; }
      .print-only { display: block !important; }
      .print-break { break-inside: avoid; page-break-inside: avoid; }
      .shadow-sm, .shadow { box-shadow: none !important; }
      textarea, input[type="text"], input[type="number"] {
        border: none !important; background: transparent !important; padding: 0 !important;
        resize: none !important; overflow: visible !important;
      }
      .annual-table th, .annual-table td { padding: 5px 6px !important; font-size: 10.5px !important; }
    }
  </style>
  @include('portal.partials.pwa-head')
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print shrink-0">
    @include('portal.partials.topbar-main', ['activeModule' => 'planning'])
  </header>
  @include('portal.partials.planning-subnav', ['activeSection' => 'anual'])

  <!-- Toast -->
  <div id="annualToast" class="no-print fixed bottom-4 right-4 z-50 hidden items-center gap-2 bg-slate-900 text-white text-xs font-bold px-4 py-3 rounded-xl shadow-lg border border-slate-700">
    <span id="annualToastMsg">Salvo!</span>
  </div>

  <!-- Barra de Filtros e Ações -->
  <section class="no-print bg-white border-b border-slate-200 px-5 py-3 shadow-sm sticky top-0 z-20">
    <div class="max-w-[1480px] mx-auto flex flex-wrap items-end justify-between gap-3">
      <div class="flex flex-wrap items-end gap-2.5">
        <div>
          <label for="fExec" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Executivo / Escopo</label>
          <select id="fExec" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 min-w-[190px]" @disabled(! $canViewAllExecutives)>
            @if($canViewAllExecutives)
              <option value="0" @selected($defaultExecutiveId === 0)>Consolidado da Equipe (Todos)</option>
            @endif
            @foreach($executives as $ex)
              <option value="{{ $ex['id'] }}" @selected((int) $defaultExecutiveId === (int) $ex['id'])>{{ $ex['name'] }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="fBaseYear" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Ano Base</label>
          <select id="fBaseYear" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-800">
            @foreach($years as $y)
              <option value="{{ $y }}" @selected((int) $defaultBaseYear === (int) $y)>{{ $y }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="fCompYear" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Ano Comparado</label>
          <select id="fCompYear" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-indigo-700">
            @foreach($years as $y)
              <option value="{{ $y }}" @selected((int) $defaultCompareYear === (int) $y)>{{ $y }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="fGroup" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Grupo / Unidade</label>
          <select id="fGroup" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
            <option value="ALL">Todos os Grupos</option>
            @foreach($groups as $g)
              <option value="{{ $g }}">{{ $g }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="fValueField" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Base de Valor</label>
          <select id="fValueField" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
            <option value="net_total" selected>Valor Líquido</option>
            <option value="gross_total">Valor Bruto</option>
          </select>
        </div>

        <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 cursor-pointer">
          <input id="fIncludeDrafts" type="checkbox" class="accent-indigo-600" />
          <span>Incluir rascunhos</span>
        </label>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button id="btnToggleManual" type="button" class="bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 font-bold text-xs px-3 py-2 rounded-lg transition cursor-pointer">
          ✎ Editar Histórico / Projeção
        </button>
        <button id="btnSaveAnnual" type="button" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm transition cursor-pointer">
          Salvar Planejamento
        </button>
        <button id="btnPrintAnnual" type="button" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-3.5 py-2 rounded-lg shadow-sm transition cursor-pointer">
          Imprimir / PDF
        </button>
      </div>
    </div>
  </section>

  <!-- Conteúdo Principal -->
  <main class="flex-1 max-w-[1480px] w-full mx-auto p-4 sm:p-5 space-y-5">

    <!-- Cabeçalho de Impressão + Status -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
      <div class="flex-1 min-w-[260px]">
        <input id="planTitle" type="text" value="Planejamento Anual"
          class="w-full text-lg font-extrabold text-slate-900 bg-transparent border-b border-transparent hover:border-slate-300 focus:border-indigo-500 focus:outline-none pb-0.5" />
        <p id="planSubtitle" class="text-xs text-slate-500 font-medium mt-0.5">Carregando comparativo...</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <span id="dirtyBadge" class="hidden no-print bg-amber-100 text-amber-800 border border-amber-300 font-bold px-2.5 py-1 rounded-full">Alterações não salvas</span>
        <span id="lastSavedInfo" class="text-slate-500 font-medium"></span>
      </div>
    </div>

    <!-- Banner de Modo Manual -->
    <div id="manualModeBanner" class="hidden no-print bg-amber-50 border border-amber-300 rounded-xl px-4 py-3 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
      <div>
        <strong>Modo de Edição Manual (Histórico / Projeção) ativado:</strong> digite valores nos meses sem histórico no sistema (ex.: 2025) ou projete metas/faturamento futuro. Deixe o campo vazio para usar automaticamente o valor real do banco de dados. Os PIs reais nunca são alterados.
      </div>
      <button id="btnCloseManual" type="button" class="bg-white border border-amber-400 text-amber-900 font-bold px-3 py-1 rounded-lg cursor-pointer">Concluir Edição</button>
    </div>

    <!-- 1. KPIs Comparativos -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 print-break">
      <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm space-y-1.5">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Meta Acumulada</div>
        <div class="flex items-baseline justify-between gap-2">
          <span id="kpiCompTarget" class="text-xl font-extrabold text-slate-900">R$ 0,00</span>
          <span id="kpiTargetYoY" class="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">—</span>
        </div>
        <div class="text-xs text-slate-500">Ano Base (<span class="lblBaseYear"></span>): <strong id="kpiBaseTarget" class="text-slate-700">R$ 0,00</strong></div>
      </div>

      <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm space-y-1.5">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Faturado Total</div>
        <div class="flex items-baseline justify-between gap-2">
          <span id="kpiCompBilled" class="text-xl font-extrabold text-indigo-700">R$ 0,00</span>
          <span id="kpiBilledYoY" class="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">—</span>
        </div>
        <div class="text-xs text-slate-500">Ano Base (<span class="lblBaseYear"></span>): <strong id="kpiBaseBilled" class="text-slate-700">R$ 0,00</strong> · Dif: <strong id="kpiBilledDiff">R$ 0,00</strong></div>
      </div>

      <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm space-y-1.5">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Atingimento da Meta</div>
        <div class="flex items-baseline justify-between gap-2">
          <span id="kpiCompAttain" class="text-xl font-extrabold text-emerald-700">0%</span>
          <span id="kpiAttainDiff" class="text-xs font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">—</span>
        </div>
        <div class="text-xs text-slate-500">Ano Base (<span class="lblBaseYear"></span>): <strong id="kpiBaseAttain" class="text-slate-700">0%</strong></div>
      </div>

      <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm space-y-1.5">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Média Mensal Faturada</div>
        <div class="flex items-baseline justify-between gap-2">
          <span id="kpiCompAvg" class="text-xl font-extrabold text-slate-900">R$ 0,00</span>
          <span id="kpiBestMonth" class="text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-full">Pico: —</span>
        </div>
        <div class="text-xs text-slate-500">Ano Base (<span class="lblBaseYear"></span>): <strong id="kpiBaseAvg" class="text-slate-700">R$ 0,00</strong></div>
      </div>
    </section>

    <!-- 2. Gráficos Comparativos -->
    <section class="grid grid-cols-1 xl:grid-cols-12 gap-4 print-break">
      <div class="xl:col-span-7 bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-col">
        <div class="flex items-center justify-between gap-2 mb-3">
          <div>
            <h2 class="text-sm font-bold text-slate-900">Evolução Mensal — Meta × Faturado (<span class="lblBaseYear"></span> vs <span class="lblCompYear"></span>)</h2>
            <p class="text-[11px] text-slate-500">Barras representam Faturado e linhas representam Meta em cada mês</p>
          </div>
        </div>
        <div class="relative h-[300px] w-full">
          <canvas id="chartMonthly"></canvas>
        </div>
      </div>

      <div class="xl:col-span-5 bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-col">
        <div class="flex items-center justify-between gap-2 mb-3">
          <div>
            <h2 class="text-sm font-bold text-slate-900">Curva Acumulada no Ano (YTD)</h2>
            <p class="text-[11px] text-slate-500">Ritmo acumulado mês a mês comparando os dois exercícios</p>
          </div>
        </div>
        <div class="relative h-[300px] w-full">
          <canvas id="chartCumulative"></canvas>
        </div>
      </div>
    </section>

    <!-- 3. Tags Gerais e Análise Estratégica de Fim de Ano -->
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm space-y-4 print-break">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Análise Estratégica, Tags &amp; Observações do Planejamento</h2>
          <p class="text-xs text-slate-500">Registre diagnósticos, sazonalidades, riscos e o plano de ação para a apresentação de fim de ano</p>
        </div>
        <div class="no-print flex flex-wrap items-center gap-1.5">
          <input id="planCustomTagInput" type="text" placeholder="Nova tag..." maxlength="40"
            class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs w-36 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          <button id="btnAddPlanTag" type="button" class="bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold px-2.5 py-1 rounded-lg cursor-pointer">+ Tag</button>
        </div>
      </div>

      <!-- Tags do Planejamento + Sugestões -->
      <div class="space-y-2">
        <div id="planTagsContainer" class="flex flex-wrap items-center gap-1.5 min-h-[26px]"></div>
        <div class="no-print flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
          <span class="font-semibold">Sugestões rápidas:</span>
          <div id="planSuggestedTags" class="flex flex-wrap gap-1.5"></div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label for="txtExecSummary" class="block text-xs font-bold text-slate-700 mb-1">Resumo Executivo da Evolução</label>
          <textarea id="txtExecSummary" rows="3" placeholder="Como evoluiu o faturamento em relação à meta e ao ano anterior..."
            class="w-full rounded-lg border border-slate-300 bg-slate-50/50 px-3 py-2 text-xs leading-relaxed text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>
        <div>
          <label for="txtHighlights" class="block text-xs font-bold text-emerald-800 mb-1">Principais Destaques &amp; Conquistas</label>
          <textarea id="txtHighlights" rows="3" placeholder="Contas novas, projetos especiais, meses recordes..."
            class="w-full rounded-lg border border-slate-300 bg-emerald-50/30 px-3 py-2 text-xs leading-relaxed text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
        </div>
        <div>
          <label for="txtRisks" class="block text-xs font-bold text-rose-800 mb-1">Riscos, Perdas &amp; Pontos de Atenção</label>
          <textarea id="txtRisks" rows="3" placeholder="Contas em queda, sazonalidades negativas, churn..."
            class="w-full rounded-lg border border-slate-300 bg-rose-50/30 px-3 py-2 text-xs leading-relaxed text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
        </div>
        <div>
          <label for="txtActionPlan" class="block text-xs font-bold text-indigo-800 mb-1">Plano de Ação para o Próximo Ano</label>
          <textarea id="txtActionPlan" rows="3" placeholder="Estratégias comerciais, metas por trimestre, retomada de carteira..."
            class="w-full rounded-lg border border-slate-300 bg-indigo-50/30 px-3 py-2 text-xs leading-relaxed text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>
      </div>
    </section>

    <!-- 4. Tabela Comparativa Mês a Mês (com Tags e Observações) -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Detalhamento Mensal — Meta × Faturado, Tags e Observações</h2>
          <p class="text-xs text-slate-500">Adicione tags e justificativas em qualquer mês para explicar oscilações ou registrar compromissos</p>
        </div>
        <span class="text-[11px] text-slate-500"><span class="manual-badge">M</span> = valor ajustado manualmente</span>
      </div>
      <div class="overflow-x-auto">
        <table class="annual-table w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-900 text-white text-[11px] uppercase tracking-wider">
              <th class="w-16">Mês</th>
              <th class="text-right">Meta <span class="lblBaseYear"></span></th>
              <th class="text-right">Fat. <span class="lblBaseYear"></span></th>
              <th class="text-right">% <span class="lblBaseYear"></span></th>
              <th class="text-right bg-indigo-950">Meta <span class="lblCompYear"></span></th>
              <th class="text-right bg-indigo-950">Fat. <span class="lblCompYear"></span></th>
              <th class="text-right bg-indigo-950">% <span class="lblCompYear"></span></th>
              <th class="text-right">YoY Fat.</th>
              <th class="min-w-[180px]">Tags</th>
              <th class="min-w-[230px]">Observações do Mês</th>
            </tr>
          </thead>
          <tbody id="monthlyTableBody" class="divide-y divide-slate-200"></tbody>
          <tfoot id="monthlyTableFoot" class="bg-slate-100 font-bold border-t-2 border-slate-300"></tfoot>
        </table>
      </div>
    </section>

    <!-- 5. Comparativo por Cliente (Carteira YoY + Meta Próximo Ano + Tags) -->
    <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Evolução por Cliente (Carteira Ano × Ano)</h2>
          <p class="text-xs text-slate-500">Compare faturamento por cliente, marque contas em expansão/risco com tags e projete a meta do próximo ano</p>
        </div>
        <div class="no-print flex flex-wrap items-center gap-2">
          <input id="clientSearch" type="text" placeholder="Filtrar cliente..."
            class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs w-44" />
          <select id="clientTagFilter" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold">
            <option value="">Todas as tags</option>
          </select>
          <select id="addClientSelect" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs max-w-[220px]">
            <option value="">+ Incluir cliente da base...</option>
            @foreach($clientsCatalog as $cl)
              <option value="{{ $cl['id'] }}">{{ $cl['name'] }}</option>
            @endforeach
          </select>
          <button id="btnAddClientRow" type="button" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-3 py-1.5 rounded-lg cursor-pointer">
            + Incluir
          </button>
          <button id="btnAddCustomClient" type="button" class="bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 font-bold text-xs px-2.5 py-1.5 rounded-lg cursor-pointer">
            + Prospect / Novo
          </button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="annual-table w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-800 text-white text-[11px] uppercase tracking-wider">
              <th class="min-w-[190px]">Cliente</th>
              <th class="text-right">Fat. <span class="lblBaseYear"></span></th>
              <th class="text-right">Fat. <span class="lblCompYear"></span></th>
              <th class="text-right">Evolução YoY</th>
              <th class="text-right min-w-[125px]">Meta Próx. Ano</th>
              <th class="min-w-[175px]">Tags</th>
              <th class="min-w-[230px]">Observações / Estratégia</th>
              <th class="no-print w-10"></th>
            </tr>
          </thead>
          <tbody id="clientsTableBody" class="divide-y divide-slate-200"></tbody>
        </table>
      </div>
    </section>

  </main>

  <script>
    window.ANNUAL_PLAN_CFG = {
      dataUrl: @json(route('portal.planning.annual.data')),
      saveUrl: @json(route('portal.planning.annual.save')),
      canViewAll: @json((bool) $canViewAllExecutives),
      clientsCatalog: @json($clientsCatalog),
    };
  </script>
  <script src="{{ asset('js/pi-annual-planning.js') }}?v={{ file_exists(public_path('js/pi-annual-planning.js')) ? filemtime(public_path('js/pi-annual-planning.js')) : time() }}"></script>
</body>
</html>
