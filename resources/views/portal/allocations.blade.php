<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Gestão de Rateio • Portal Comercial Rede Pampa</title>
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --ink: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
      --primary: #1d4ed8;
      --primary-dark: #1e40af;
      --accent: #d97706;
      --success: #059669;
      --danger: #dc2626;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--ink); font-size: 13px; }

    .rat-wrap { max-width: 1540px; margin: 16px auto; padding: 0 16px 40px; display: grid; grid-template-columns: 325px 1fr; gap: 16px; align-items: start; }
    @media (max-width: 1120px) { .rat-wrap { grid-template-columns: 1fr; } }

    .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; box-shadow: 0 1px 3px rgba(15, 23, 42, .05); margin-bottom: 14px; }
    .card-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; }
    .card-title { font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0; }
    .p-label { display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; color: #475569; margin-bottom: 4px; }
    .p-input, .p-select, .p-textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 7px; padding: 6px 9px; font-size: 12.5px; color: var(--ink); background: #fff; font-family: inherit; }
    .p-input:focus, .p-select:focus, .p-textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 2px rgba(29, 78, 216, .12); }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    @media (max-width: 820px) { .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; } }

    .btn-r { display: inline-flex; align-items: center; justify-content: center; gap: 5px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; border-radius: 7px; padding: 6px 11px; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none; transition: all .15s; }
    .btn-r:hover { background: #f8fafc; border-color: #94a3b8; }
    .btn-r-primary { background: var(--primary); color: #fff; border-color: var(--primary); }
    .btn-r-primary:hover { background: var(--primary-dark); }
    .btn-r-success { background: var(--success); color: #fff; border-color: var(--success); }
    .btn-r-success:hover { background: #047857; }
    .btn-r-teal { background: #0f766e; color: #fff; border-color: #0f766e; }
    .btn-r-indigo { background: #4338ca; color: #fff; border-color: #4338ca; }
    .btn-r-amber { background: #f59e0b; color: #0f172a; border-color: #f59e0b; }
    .btn-r-danger { background: #fef2f2; color: var(--danger); border-color: #fecaca; }
    .btn-sm { padding: 4px 8px; font-size: 11px; }

    .side-tabs { display: flex; gap: 4px; background: #f1f5f9; padding: 4px; border-radius: 8px; margin-bottom: 10px; }
    .side-tab { flex: 1; border: none; background: transparent; padding: 6px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; color: #475569; cursor: pointer; }
    .side-tab.active { background: #fff; color: #0f172a; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
    .catalog-list { max-height: 490px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px; }
    .cat-item { border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 10px; background: #fff; display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .cat-item:hover { border-color: #93c5fd; background: #f8fafc; }
    .badge-v { display: inline-block; font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 999px; background: #fef3c7; color: #92400e; }
    .badge-st { display: inline-block; font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 999px; background: #e2e8f0; color: #334155; }
    .badge-st.approved { background: #dcfce7; color: #166534; }
    .badge-st.converted { background: #dbeafe; color: #1e40af; }

    .kpi-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 12px; }
    @media (max-width: 980px) { .kpi-strip { grid-template-columns: repeat(2, 1fr); } }
    .kpi-box { border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; background: #f8fafc; }
    .kpi-box.highlight { background: #eff6ff; border-color: #bfdbfe; }
    .kpi-box.net { background: #ecfdf5; border-color: #a7f3d0; }
    .kpi-title { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #64748b; }
    .kpi-val { font-size: 16.5px; font-weight: 800; color: #0f172a; margin-top: 3px; }
    .kpi-sub { font-size: 11px; color: #64748b; margin-top: 2px; }

    .period-bar { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #e2e8f0; }
    .period-tab { border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; border-radius: 8px; padding: 6px 12px; font-size: 12px; font-weight: 700; cursor: pointer; }
    .period-tab.active { background: #0f172a; color: #fff; border-color: #0f172a; }

    table.rat-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    table.rat-table th { background: #f8fafc; color: #475569; font-size: 10.5px; text-transform: uppercase; text-align: left; padding: 7px 8px; border-bottom: 1px solid #cbd5e1; white-space: nowrap; }
    table.rat-table td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    table.rat-table td.num, table.rat-table th.num { text-align: right; }
    table.rat-table tr:hover td { background: #f8fafc; }

    .balance-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 800; }
    .balance-ok { background: #dcfce7; color: #166534; }
    .balance-warn { background: #fef3c7; color: #92400e; }

    .toast-box { position: fixed; bottom: 18px; right: 18px; background: #0f172a; color: #fff; padding: 10px 15px; border-radius: 9px; font-size: 12.5px; font-weight: 600; box-shadow: 0 10px 25px rgba(0,0,0,.22); z-index: 99; display: none; }
  </style>
  @include('portal.partials.pwa-head')
</head>
<body>
@php
  $canCom = $user->canAccessCommercial();
  $canPlan = $user->canAccessPlanning();
  $canFin = $user->canAccessFinance();
  $portalLogoUrl = null;
  foreach (['img/logo-rede-pampa.png', 'images/logo-rede-pampa.png', 'storage/portal/logo.png'] as $cand) {
      if (file_exists(public_path($cand))) { $portalLogoUrl = asset($cand); break; }
  }
@endphp

@include('portal.partials.topbar', ['activeModule' => 'allocations'])

<div class="rat-wrap" id="rateioApp" data-initial-id="{{ $initialAllocationId ?? '' }}">
  <!-- COLUNA ESQUERDA: TABELA DE PREÇOS, PROPOSTAS E RATEIOS SALVOS -->
  <aside>
    <div class="card">
      <div class="side-tabs">
        <button type="button" class="side-tab active" data-sidetab="tabela">Tabela Preços</button>
        <button type="button" class="side-tab" data-sidetab="propostas">Propostas</button>
        <button type="button" class="side-tab" data-sidetab="salvos">Rateios (<span id="savedCountBadge">0</span>)</button>
      </div>

      <div id="sidePanel-tabela">
        <div style="display:flex;flex-direction:column;gap:7px;margin-bottom:9px;">
          <select id="filterVehicle" class="p-select">
            <option value="">Todos os veículos</option>
          </select>
          <select id="filterPriceTable" class="p-select">
            <option value="">Todas as tabelas vigentes</option>
          </select>
          <input type="text" id="filterEntrySearch" class="p-input" placeholder="Buscar programa, formato ou faixa..." />
        </div>
                <div style="margin-bottom:9px;padding:7px 8px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
          <div style="font-size:10px;font-weight:800;text-transform:uppercase;color:#475569;margin-bottom:5px;">
            Atalhos de Rede (insere veículos separados)
          </div>
          <div id="networkQuickBar" style="display:flex;flex-wrap:wrap;gap:4px;">
            <button type="button" class="btn-r btn-sm btn-r-teal" data-net-combo="rede_praia">+ Rede Praia (5)</button>
            <button type="button" class="btn-r btn-sm" data-net-combo="rede_poa">+ Rede POA (7)</button>
            <button type="button" class="btn-r btn-sm" data-net-combo="rede_pop">+ Rede POP (4)</button>
            <button type="button" class="btn-r btn-sm" data-net-combo="rede_premium">+ Premium (3)</button>
            <button type="button" class="btn-r btn-sm" data-net-combo="rede_104">+ Rede 104 (2)</button>
            <button type="button" class="btn-r btn-sm" data-net-combo="rede_grenal">+ Rede Grenal (3)</button>
            <button type="button" class="btn-r btn-sm" data-net-combo="rede_pampa">+ Rede Pampa (2)</button>
            <button type="button" class="btn-r btn-sm" data-net-combo="tv_interior">+ TV Interior (3)</button>
          </div>
        </div>
        <div class="catalog-list" id="priceEntriesList">
          <div style="color:var(--muted);text-align:center;padding:18px;">Carregando tabela de preços...</div>
        </div>
        <div style="margin-top:9px;display:flex;gap:6px;">
          <button type="button" id="btnAddManualItem" class="btn-r" style="flex:1;">+ Item / Emissora Avulsa</button>
        </div>
      </div>

      <div id="sidePanel-propostas" style="display:none;">
        <div style="font-size:11.5px;color:var(--muted);margin-bottom:8px;">
          Importe os itens de uma proposta do Planejamento para apurar o líquido e gerar os documentos de rateio:
        </div>
        <div class="catalog-list" id="proposalsImportList"></div>
      </div>

      <div id="sidePanel-salvos" style="display:none;">
        <div style="margin-bottom:8px;">
          <input type="text" id="filterSavedSearch" class="p-input" placeholder="Buscar por PI, cliente ou plano..." />
        </div>
        <div class="catalog-list" id="savedAllocationsList"></div>
      </div>
    </div>
  </aside>

  <!-- COLUNA DIREITA: MONTAGEM DO PLANO, PERÍODOS, RATEIO E EXPORTAÇÕES -->
  <main>
    <!-- BARRA DE AÇÕES -->
    <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
      <div>
        <div style="display:flex;align-items:center;gap:8px;">
          <span style="font-size:15px;font-weight:800;" id="allocHeaderTitle">Novo Plano de Rateio</span>
          <span class="badge-st" id="allocCodeBadge">RASCUNHO</span>
        </div>
        <div style="font-size:11.5px;color:var(--muted);margin-top:2px;">
          Gera a Planilha <strong>Rateio de Verbas (.xlsx)</strong> e o <strong>Memorando de Divisão de Verba (.docx / PDF)</strong>.
        </div>
      </div>
      <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <button type="button" id="btnNewAlloc" class="btn-r">+ Novo</button>
        <button type="button" id="btnSaveAlloc" class="btn-r btn-r-primary">Salvar Rateio</button>
        <button type="button" id="btnDupAlloc" class="btn-r" style="background:#0284c7;color:#fff;border-color:#0369a1;">⎘ Duplicar p/ Outro Cliente</button>
        <button type="button" id="btnCopyItemsAlloc" class="btn-r" style="background:#f8fafc;color:#1e293b;border-color:#cbd5e1;">＋ Importar Itens...</button>
        <a href="#" id="btnExcelAlloc" class="btn-r btn-r-teal" style="display:none;">Excel Rateio (.xlsx)</a>
        <a href="#" id="btnMemoDocx" class="btn-r btn-r-indigo" style="display:none;">Memorando (.docx)</a>
        <a href="#" id="btnPrintAlloc" target="_blank" class="btn-r" style="display:none;">Imprimir / PDF</a>
        <button type="button" id="btnConvertPis" class="btn-r btn-r-amber" style="display:none;">Gerar PIs</button>
        <button type="button" id="btnSendToPricing" class="btn-r" style="display:none;background:#0f766e;color:#fff;border-color:#0f766e;">⇄ Enviar p/ Precificação</button>
      </div>
    </div>

    <!-- 1. IDENTIFICAÇÃO & CABEÇALHO DO MEMORANDO -->
    <div class="card">
      <div class="card-head">
        <h2 class="card-title">1. Identificação do Plano, PI & Memorando</h2>
        <span style="font-size:11px;color:var(--muted);">Dados que alimentam a Planilha e o Memorando</span>
      </div>
      <div class="grid-4" style="margin-bottom:10px;">
        <div>
          <label class="p-label">Cliente Cadastrado</label>
          <select id="fClientId" class="p-select">
            <option value="">— Selecionar cliente —</option>
          </select>
        </div>
        <div>
          <label class="p-label">Cliente (Exibição no Doc) *</label>
          <input type="text" id="fClientName" class="p-input" placeholder="Ex: Secom" />
        </div>
        <div>
          <label class="p-label">Campanha / Plano *</label>
          <input type="text" id="fCampaign" class="p-input" placeholder="Ex: Turismo Verão Regional 2026/2027" />
        </div>
        <div>
          <label class="p-label">Número do(s) PI(s)</label>
          <input type="text" id="fPiNumbers" class="p-input" placeholder="Ex: 080174" />
        </div>
      </div>

      <div class="grid-4" style="margin-bottom:10px;">
        <div>
          <label class="p-label">Período Geral (Memorando)</label>
          <input type="text" id="fPeriodLabel" class="p-input" placeholder="Ex: 13/12/26 a 31/01/27" />
        </div>
        <div>
          <label class="p-label">Modalidade</label>
          <select id="fBillingType" class="p-select">
            <option value="direct">Atendimento Direto</option>
            <option value="agency">Via Agência</option>
          </select>
        </div>
        <div id="agencyFieldWrap" style="display:none;">
          <label class="p-label">Agência</label>
          <select id="fAgencyId" class="p-select">
            <option value="">— Selecione a agência —</option>
          </select>
        </div>
        <div>
          <label class="p-label">Condição de Pagamento</label>
          <input type="text" id="fPaymentTerms" class="p-input" value="10 DFQ" />
        </div>
      </div>

      <div class="grid-3">
        <div>
          <label class="p-label">De (Assinatura Memorando)</label>
          <input type="text" id="fMemoFrom" class="p-input" value="Alexandre Gadret" />
        </div>
        <div>
          <label class="p-label">Cargo (Assinatura)</label>
          <input type="text" id="fMemoFromRole" class="p-input" value="Presidente" />
        </div>
        <div>
          <label class="p-label">Para (Emissoras/Redes no Memorando — 1 por linha)</label>
          <textarea id="fMemoTo" class="p-textarea" rows="3" placeholder="Deixe em branco para preencher automaticamente com as emissoras do rateio..."></textarea>
        </div>
      </div>
    </div>

    <!-- KPIs TOTAIS -->
    <div class="kpi-strip">
      <div class="kpi-box">
        <div class="kpi-title">Participação Tabela (Total)</div>
        <div class="kpi-val" id="kpiTableGross">R$ 0,00</div>
        <div class="kpi-sub">Soma Valor Tabela × QTD</div>
      </div>
      <div class="kpi-box highlight">
        <div class="kpi-title">Valor BRUTO Total</div>
        <div class="kpi-val" id="kpiGross">R$ 0,00</div>
        <div class="kpi-sub" id="kpiItemsCount">0 lançamento(s)</div>
      </div>
      <div class="kpi-box">
        <div class="kpi-title">Desconto / Abatimento</div>
        <div class="kpi-val" id="kpiDiscount">R$ 0,00</div>
        <div class="kpi-sub" id="kpiDiscountPct">0,00% sobre bruto</div>
      </div>
      <div class="kpi-box net">
        <div class="kpi-title">Valor LÍQUIDO Total</div>
        <div class="kpi-val" id="kpiNet">R$ 0,00</div>
        <div class="kpi-sub" id="kpiPeriodsCount">1 período(s)</div>
      </div>
    </div>

    <!-- 2. PERÍODOS / COMPETÊNCIAS & ITENS DO RATEIO -->
    <div class="card">
      <div class="card-head" style="flex-wrap:wrap;">
        <h2 class="card-title">2. Períodos / Competências & Rateio Proporcional</h2>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" id="btnAddPeriod" class="btn-r btn-sm btn-r-primary">+ Novo Período / Mês</button>
          <button type="button" id="btnClonePeriod" class="btn-r btn-sm">Duplicar Período Atual (Mesmas Emissoras)</button>
          <button type="button" id="btnClearPeriodItems" class="btn-r btn-sm">Limpar Itens do Período</button>
          <button type="button" id="btnRemovePeriod" class="btn-r btn-sm btn-r-danger" style="display:none;">Excluir Período</button>
        </div>
      </div>

      <!-- Abas dos Períodos -->
      <div class="period-bar" id="periodTabsBar"></div>

      <!-- Configuração do Período Ativo -->
      <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;margin-bottom:12px;">
        <div class="grid-4" style="margin-bottom:8px;">
          <div>
            <label class="p-label">Competência / Aba Excel *</label>
            <input type="text" id="pLabel" class="p-input" placeholder="Ex: DEZEMBRO / 2026" />
          </div>
          <div>
            <label class="p-label">Descrição do Período (Linha 8 Excel)</label>
            <input type="text" id="pDateRange" class="p-input" placeholder="Ex: 13/12/2026 a 31/12/2026 – 19 dias." />
          </div>
          <div>
            <label class="p-label">Data Início</label>
            <input type="date" id="pStartDate" class="p-input" />
          </div>
          <div>
            <label class="p-label">Data Término</label>
            <input type="date" id="pEndDate" class="p-input" />
          </div>
        </div>

        <div class="grid-4" style="align-items:end;">
          <div>
            <label class="p-label">Valor BRUTO do Período (R$)</label>
            <input type="number" step="0.01" min="0" id="pGrossTotal" class="p-input" value="0" />
          </div>
          <div>
            <label class="p-label">Desconto / Agência (%)</label>
            <input type="number" step="0.01" min="0" max="100" id="pDiscountPct" class="p-input" value="20" />
          </div>
          <div>
            <label class="p-label">Valor LÍQUIDO do Período (R$) *</label>
            <input type="number" step="0.01" min="0" id="pNetTotal" class="p-input" value="0" style="font-weight:800;background:#ecfdf5;border-color:#6ee7b7;" />
          </div>
          <div style="display:flex;gap:6px;align-items:center;justify-content:flex-end;">
            <span id="balancePill" class="balance-pill balance-ok">Fechado</span>
          </div>
        </div>
      </div>

      <!-- Tabela do Período Ativo (mesmas colunas da planilha RATEIO DE VERBAS) -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:6px;">
        <div style="font-size:11.5px;color:var(--muted);">
          Fórmula aplicada: <strong>Participação Tabela</strong> = (Valor Tabela × Fator Tempo) × QTD &nbsp;|&nbsp; <strong>Participação Líquida</strong> = (Participação Tabela ÷ Total Tabela) × Líquido do Período.
        </div>
        <div style="display:flex;gap:6px;">
          <select id="fAllocationMode" class="p-select" style="width:auto;padding:4px 8px;font-size:11.5px;">
            <option value="proportional">Rateio Proporcional (Automático)</option>
            <option value="manual">Ajuste Manual (R$)</option>
          </select>
          <button type="button" id="btnRecalcProportional" class="btn-r btn-sm">Recalcular Proporcional</button>
        <button type="button" id="btnRoundWholeReais" class="btn-r" title="Arredonda Bruto, Líquido e Emissoras para Reais inteiros (,00) mantendo o total geral">Arredondar Reais (,00)</button>
        <label style="display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;color:#334155;cursor:pointer;user-select:none;margin-left:4px;">
          <input type="checkbox" id="chkRoundWholeReais" /> Emissoras sem centavos (,00)
        </label>
        </div>
      </div>

      <div style="overflow-x:auto;">
        <table class="rat-table">
          <thead>
            <tr>
              <th style="width:18%;">Veículos / Emissora</th>
              <th style="width:21%;">Tipo de Veiculação</th>
              <th style="width:12%;">Tempo / Conv.</th>
              <th style="width:12%;" class="num">Valor Tabela (R$)</th>
              <th style="width:8%;" class="num">QTD</th>
              <th style="width:13%;" class="num">Participação Tabela</th>
              <th style="width:14%;" class="num">Part. Negociada LÍQUIDO</th>
              <th style="width:36px;"></th>
            </tr>
          </thead>
          <tbody id="allocationItemsBody"></tbody>
          <tfoot id="allocationItemsFoot"></tfoot>
        </table>
      </div>
    </div>

    <!-- 3. PRÉVIA DA TABELA DO MEMORANDO -->
    <div class="card">
      <div class="card-head">
        <h2 class="card-title">3. Prévia da Tabela de Divisão de Verba (Memorando)</h2>
        <span style="font-size:11px;color:var(--muted);">Consolidado por Emissora × Competência (Líquidos)</span>
      </div>
      <div style="overflow-x:auto;">
        <table class="rat-table" id="memoPreviewTable"></table>
      </div>
    </div>
  </main>
</div>

<div class="toast-box" id="toastBox"></div>

<script src="{{ asset('js/pi-allocations.js') }}?v={{ filemtime(public_path('js/pi-allocations.js')) }} time() }}"></script>
</body>
</html>
