<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Precificação — Planejamento — {{ \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') }}</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Inter, 'Segoe UI', system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; }
    .prc-shell { max-width: 1560px; margin: 16px auto 40px; padding: 0 18px; }
    .prc-topbar { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; box-shadow: 0 1px 4px rgba(15,23,42,.04); }
    .prc-grid { display: grid; grid-template-columns: 380px 1fr; gap: 14px; align-items: start; }
    @media (max-width: 1120px) { .prc-grid { grid-template-columns: 1fr; } }
    .prc-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 14px; box-shadow: 0 1px 4px rgba(15,23,42,.04); }
    .prc-title { font-size: 14.5px; font-weight: 800; color: #0f172a; margin: 0 0 12px; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .prc-lbl { display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 4px; }
    .prc-inp, .prc-sel, .prc-txt { width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 7px 10px; font-size: 13px; font-family: inherit; background: #fff; color: #0f172a; }
    .prc-inp:focus, .prc-sel:focus, .prc-txt:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,.15); }
    .prc-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 13px; border-radius: 8px; font-size: 12.5px; font-weight: 700; border: 1px solid transparent; cursor: pointer; text-decoration: none; white-space: nowrap; font-family: inherit; }
    .prc-btn-sm { padding: 5px 9px; font-size: 11.5px; }
    .prc-btn-blue { background: #2563eb; color: #fff; }
    .prc-btn-blue:hover { background: #1d4ed8; }
    .prc-btn-green { background: #15803d; color: #fff; }
    .prc-btn-green:hover { background: #166534; }
    .prc-btn-amber { background: #d97706; color: #fff; }
    .prc-btn-amber:hover { background: #b45309; }
    .prc-btn-red { background: #dc2626; color: #fff; }
    .prc-btn-outline { background: #fff; border-color: #cbd5e1; color: #1e293b; }
    .prc-btn-outline:hover { background: #f8fafc; border-color: #94a3b8; }
    .prc-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 12px; }
    .prc-tab { padding: 7px 10px; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; font-size: 12px; font-weight: 700; cursor: pointer; }
    .prc-tab.is-active { background: #0f172a; border-color: #0f172a; color: #fff; }
    .prc-list { max-height: 620px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; padding-right: 2px; }
    .prc-entry { border: 1px solid #e2e8f0; border-radius: 9px; padding: 10px; background: #f8fafc; display: flex; flex-direction: column; gap: 6px; }
    .prc-entry:hover { border-color: #93c5fd; background: #eff6ff; }
    .prc-badge { display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 800; }
    .prc-b-blue { background: #dbeafe; color: #1d4ed8; }
    .prc-b-amber { background: #fef3c7; color: #b45309; }
    .prc-b-gray { background: #e2e8f0; color: #334155; }
    .prc-fgrid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .prc-fgrid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    @media (max-width: 820px) { .prc-fgrid, .prc-fgrid-4 { grid-template-columns: 1fr 1fr; } }
    .prc-item { border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px; margin-bottom: 10px; background: #fff; }
    .prc-item.is-custom { border-left: 4px solid #d97706; background: #fffbeb; }
    .prc-item.is-table { border-left: 4px solid #2563eb; }
    .prc-item-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; }
    .prc-collapse-btn { width: 24px; height: 24px; border-radius: 6px; border: 1px solid #e2e8f0; background: #f1f5f9; color: #334155; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 10px; line-height: 1; padding: 0; flex-shrink: 0; }
    .prc-collapse-btn:hover { background: #e2e8f0; color: #0f172a; }
    .prc-item.is-collapsed .prc-item-head { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
    .prc-item.is-collapsed .prc-item-body { display: none; }
    .prc-item:not(.is-collapsed) .prc-head-sum { display: none; }
    .prc-item.is-collapsed .prc-head-pt { display: none; }
    .prc-head-sum { font-size: 12.5px; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 580px; }
    .prc-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .prc-kpi { border: 1px solid #e2e8f0; border-radius: 10px; padding: 11px 12px; background: #f8fafc; }
    .prc-kpi small { display: block; font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; }
    .prc-kpi strong { display: block; font-size: 16px; font-weight: 800; margin-top: 3px; color: #0f172a; }
    .prc-kpi.is-blue { background: #eff6ff; border-color: #93c5fd; }
    .prc-kpi.is-blue strong { color: #1d4ed8; }
    .prc-kpi.is-green { background: #f0fdf4; border-color: #86efac; }
    .prc-kpi.is-green strong { color: #15803d; }
    .prc-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .prc-tbl th { text-align: left; padding: 7px 8px; background: #f1f5f9; border: 1px solid #cbd5e1; font-size: 11px; text-transform: uppercase; color: #334155; }
    .prc-tbl td { padding: 7px 8px; border: 1px solid #e2e8f0; }
    .prc-toast { position: fixed; bottom: 20px; right: 20px; z-index: 999; background: #0f172a; color: #fff; padding: 11px 16px; border-radius: 10px; font-size: 13px; font-weight: 700; box-shadow: 0 8px 24px rgba(15,23,42,.25); display: none; }
    .prc-toast.is-err { background: #b91c1c; }
    .prc-toast.is-ok { background: #15803d; }
  </style>
  @include('portal.partials.pwa-head')
</head>
<body>
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print">
    @include('portal.partials.topbar-main', ['activeModule' => 'planning'])
  </header>
  @include('portal.partials.planning-subnav', ['activeSection' => 'precificacao'])

  <main class="prc-shell">
    <div class="prc-topbar">
      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
        <strong style="font-size:14px;">Plano:</strong>
        <select id="selSavedPlan" class="prc-sel" style="width:auto;min-width:260px;">
          <option value="">+ Novo Plano de Precificação</option>
        </select>
        <button type="button" id="btnNewPlan" class="prc-btn prc-btn-outline">+ Novo</button>
        <button type="button" id="btnDupPlan" class="prc-btn prc-btn-outline" style="display:none;">Duplicar</button>
        <button type="button" id="btnDelPlan" class="prc-btn prc-btn-red" style="display:none;">Excluir</button>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:8px;">
        <button type="button" id="btnSavePlan" class="prc-btn prc-btn-amber">Salvar Plano</button>
        <button type="button" id="btnExportXlsx" class="prc-btn prc-btn-green">Baixar Excel (.xlsx) c/ Fórmulas</button>
        <button type="button" id="btnSendToAlloc" class="prc-btn" style="background:#4f46e5;color:#fff;border-color:#4338ca;">⇄ Enviar p/ Rateio</button>
      </div>
    </div>

    <div class="prc-grid">
      <aside class="prc-card" style="position:sticky;top:76px;">
        <div class="prc-tabs">
          <button type="button" class="prc-tab is-active" data-side-tab="catalog">Tabela de Preços</button>
          <button type="button" class="prc-tab" data-side-tab="saved">Planos Salvos (<span id="savedCount">0</span>)</button>
        </div>

        <div id="sideCatalog">
          <button type="button" id="btnAddCustomSide" class="prc-btn prc-btn-amber" style="width:100%;margin-bottom:10px;">
            + Item Fora da Tabela (Manual)
          </button>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
            <div>
              <label class="prc-lbl">Veículo</label>
              <select id="filterVehicle" class="prc-sel"><option value="">Todos</option></select>
            </div>
            <div>
              <label class="prc-lbl">Tabela</label>
              <select id="filterPriceTable" class="prc-sel"><option value="">Todas</option></select>
            </div>
          </div>
          <div style="margin-bottom:10px;">
            <input type="text" id="filterSearch" class="prc-inp" placeholder="Buscar programa, formato, horário..." />
          </div>
          <div id="catalogList" class="prc-list"><div style="font-size:12.5px;color:#64748b;">Carregando tabelas...</div></div>
        </div>

        <div id="sideSaved" style="display:none;">
          <div id="savedList" class="prc-list"></div>
        </div>
      </aside>

      <section>
        <div class="prc-card">
          <div class="prc-title"><span>1. Dados do Plano &amp; Parâmetros de Cálculo</span><span id="planDirtyBadge" class="prc-badge prc-b-gray">Rascunho</span></div>
          <div class="prc-fgrid" style="margin-bottom:10px;">
            <div style="grid-column:span 2;">
              <label class="prc-lbl">Título do Plano *</label>
              <input id="pTitle" class="prc-inp" placeholder="Ex: Plano Verão Litoral 2027 — Cliente X" />
            </div>
            <div>
              <label class="prc-lbl">Executivo Responsável</label>
              <select id="pExecutive" class="prc-sel"></select>
            </div>
          </div>
          <div class="prc-fgrid" style="margin-bottom:10px;">
            <div>
              <label class="prc-lbl">Cliente Cadastrado</label>
              <select id="pClientId" class="prc-sel"><option value="">— Prospect / digitar ao lado —</option></select>
            </div>
            <div>
              <label class="prc-lbl">Nome / Prospect</label>
              <input id="pClientName" class="prc-inp" placeholder="Anunciante (se não cadastrado)" />
            </div>
            <div>
              <label class="prc-lbl">Período / Campanha</label>
              <input id="pPeriod" class="prc-inp" placeholder="Ex: Janeiro/2027" />
            </div>
          </div>
          <div class="prc-fgrid-4" style="margin-bottom:10px;">
            <div>
              <label class="prc-lbl">Modalidade</label>
              <select id="pBillingMode" class="prc-sel">
                <option value="direct">Atendimento Direto (0%)</option>
                <option value="agency">Agência (Comissão %)</option>
              </select>
            </div>
            <div>
              <label class="prc-lbl">Agência</label>
              <select id="pAgencyId" class="prc-sel"><option value="">— Selecione —</option></select>
            </div>
            <div>
              <label class="prc-lbl">Comissão Agência (%)</label>
              <input id="pCommPct" type="number" step="0.01" min="0" max="100" class="prc-inp" value="0" />
            </div>
            <div>
              <label class="prc-lbl">Desconto Global (%)</label>
              <input id="pGlobalDisc" type="number" step="0.01" min="0" max="100" class="prc-inp" value="0" />
            </div>
          </div>
          <div class="prc-fgrid" style="align-items:end;">
            <div>
              <label class="prc-lbl">Validade</label>
              <input id="pValidUntil" type="date" class="prc-inp" />
            </div>
            <div>
              <label class="prc-lbl">Condição de Pagamento</label>
              <input id="pPaymentTerms" class="prc-inp" placeholder="Ex: 10 DFQ, 30 dias" />
            </div>
            <div style="padding-bottom:6px;">
              <label style="display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;cursor:pointer;">
                <input id="pRoundTotals" type="checkbox" /> Arredondar totais (R$ ,00)
              </label>
            </div>
          </div>
          <div style="margin-top:10px;">
            <label class="prc-lbl">Observações Gerais (sai na planilha Excel)</label>
            <textarea id="pNotes" rows="2" class="prc-txt" placeholder="Condições comerciais, permutas, bonificações ou notas internas..."></textarea>
          </div>
        </div>

        <div class="prc-card">
          <div class="prc-title">
            <span>2. Itens do Plano (<span id="itemsCount">0</span>)</span>
            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;"><button type="button" id="btnToggleAllItems" class="prc-btn prc-btn-sm prc-btn-outline" style="display:none;">Recolher todos</button><button type="button" id="btnAddCustomMain" class="prc-btn prc-btn-sm prc-btn-amber">+ Item Fora da Tabela</button></div>
          </div>
          <div id="itemsContainer">
            <div style="padding:26px;text-align:center;border:1px dashed #cbd5e1;border-radius:10px;color:#64748b;font-size:13px;">
              Selecione itens da <strong>Tabela de Preços</strong> ao lado ou clique em <strong>+ Item Fora da Tabela</strong>.
            </div>
          </div>
        </div>

        <div class="prc-card">
          <div class="prc-title"><span>3. Resumo Financeiro (Espelho das Fórmulas do Excel)</span></div>
          <div class="prc-kpis">
            <div class="prc-kpi"><small>Total Tabela</small><strong id="kpiTable">R$ 0,00</strong></div>
            <div class="prc-kpi"><small>Desc. por Item</small><strong id="kpiDiscItem">R$ 0,00</strong></div>
            <div class="prc-kpi"><small>Desc. Global</small><strong id="kpiDiscGlobal">R$ 0,00</strong></div>
            <div class="prc-kpi is-blue"><small>Bruto Final</small><strong id="kpiGross">R$ 0,00</strong></div>
            <div class="prc-kpi"><small>Comissão Ag.</small><strong id="kpiComm">R$ 0,00</strong></div>
            <div class="prc-kpi is-green"><small>Líquido Veículo</small><strong id="kpiNet">R$ 0,00</strong></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div>
              <div class="prc-lbl" style="margin-bottom:6px;">Por Origem (Tabela vs. Manual)</div>
              <table class="prc-tbl">
                <thead><tr><th>Origem</th><th>Qtd</th><th>Bruto Tab.</th><th>Após Desc. Item</th></tr></thead>
                <tbody id="tblOrigin"></tbody>
              </table>
            </div>
            <div>
              <div class="prc-lbl" style="margin-bottom:6px;">Por Veículo / Emissora</div>
              <table class="prc-tbl">
                <thead><tr><th>Veículo</th><th>Qtd</th><th>Após Desc. Item</th><th>% Part.</th></tr></thead>
                <tbody id="tblVehicle"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>

  <datalist id="dlVehicles"></datalist>
  <div id="prcToast" class="prc-toast"></div>

  <script>
    window.PRC_CFG = {
      initialPlanId: @json($initialPlanId),
      bootstrapUrl: @json(route('portal.pricing.api.bootstrap')),
      saveUrl: @json(route('portal.pricing.api.save')),
      deleteBaseUrl: @json(url('/api/portal/planning/precificacao')),
      excelBaseUrl: @json(url('/planejamento/precificacao')),
    };
  </script>
  <script src="{{ asset('js/plan-pricing.js') }}?v={{ file_exists(public_path('js/plan-pricing.js')) ? filemtime(public_path('js/plan-pricing.js')) : time() }}"></script>
</body>
</html>
