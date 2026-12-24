<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Relatórios Ad Manager — OPEC | {{ \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') }}</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Inter, 'Segoe UI', system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; }
    .gam-wrap { max-width: 1380px; margin: 0 auto; padding: 18px 20px 44px; overflow-x: hidden; }
    .gam-topbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
    .gam-title-box h1 { margin: 0; font-size: 20px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em; }
    .gam-title-box p { margin: 3px 0 0; font-size: 12.5px; color: #64748b; }
    .gam-status-pill { display: inline-flex; align-items: center; gap: 7px; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1; background: #fff; color: #334155; max-width: 100%; }
    .gam-status-pill.ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .gam-status-pill.err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .gam-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
    .gam-view-tabs { display: inline-flex; gap: 4px; background: #e2e8f0; padding: 4px; border-radius: 10px; }
    .gam-vtab { border: none; background: transparent; padding: 7px 14px; border-radius: 7px; font-size: 12.5px; font-weight: 700; color: #475569; cursor: pointer; transition: all .15s; }
    .gam-vtab.active { background: #ffffff; color: #0f172a; box-shadow: 0 1px 3px rgba(15,23,42,.1); }
    .gam-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

    .gam-wrap .btn, #modalEmail .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 13px; border-radius: 8px; font-size: 12.5px; font-weight: 700; border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all .15s; line-height: 1.2; white-space: nowrap; }
    .gam-wrap .btn:disabled, #modalEmail .btn:disabled { opacity: .55; cursor: not-allowed; }
    .gam-wrap .btn-primary, #modalEmail .btn-primary { background: #2563eb; color: #fff; }
    .gam-wrap .btn-primary:hover:not(:disabled), #modalEmail .btn-primary:hover:not(:disabled) { background: #1d4ed8; }
    .gam-wrap .btn-dark, #modalEmail .btn-dark { background: #0f172a; color: #fff; }
    .gam-wrap .btn-dark:hover:not(:disabled), #modalEmail .btn-dark:hover:not(:disabled) { background: #1e293b; }
    .gam-wrap .btn-success, #modalEmail .btn-success { background: #059669; color: #fff; }
    .gam-wrap .btn-success:hover:not(:disabled), #modalEmail .btn-success:hover:not(:disabled) { background: #047857; }
    .gam-wrap .btn-outline, #modalEmail .btn-outline { background: #fff; color: #334155; border-color: #cbd5e1; }
    .gam-wrap .btn-outline:hover:not(:disabled), #modalEmail .btn-outline:hover:not(:disabled) { background: #f8fafc; border-color: #94a3b8; }
    .gam-wrap .btn-danger, #modalEmail .btn-danger { background: #dc2626; color: #fff; }
    .gam-wrap .btn-danger:hover:not(:disabled), #modalEmail .btn-danger:hover:not(:disabled) { background: #b91c1c; }
    .gam-wrap .btn-sm, #modalEmail .btn-sm { padding: 6px 10px; font-size: 11.5px; border-radius: 7px; }

    .gam-wrap .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(15,23,42,.04); overflow: hidden; }
    .gam-wrap .card-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
    .gam-wrap .card-title { font-size: 14px; font-weight: 800; color: #0f172a; margin: 0; }
    .gam-wrap .card-sub { font-size: 12px; color: #64748b; margin: 2px 0 0; }

    .gam-wrap .grid { display: grid; gap: 12px; }
    .gam-wrap .grid > * { min-width: 0; }
    .gam-wrap .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .gam-wrap .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .gam-wrap .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .gam-wrap .grid-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    .gam-span-2 { grid-column: span 2; }
    .gam-select-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 6px; align-items: stretch; width: 100%; min-width: 0; }

    @media (max-width: 1024px) {
      .gam-wrap .grid-5, .gam-wrap .grid-4, .gam-wrap .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
      .gam-wrap .grid-5, .gam-wrap .grid-4, .gam-wrap .grid-3, .gam-wrap .grid-2 { grid-template-columns: minmax(0, 1fr); }
      .gam-span-2 { grid-column: span 1; }
    }

    .gam-wrap .field, #modalEmail .field { min-width: 0; width: 100%; }
    .gam-wrap .field label, #modalEmail .field label { display: block; font-size: 11.5px; font-weight: 700; color: #334155; margin-bottom: 4px; }
    .gam-wrap .field input, .gam-wrap .field select, .gam-wrap .field textarea,
    #modalEmail .field input, #modalEmail .field select, #modalEmail .field textarea {
      display: block;
      width: 100%;
      max-width: 100%;
      min-width: 0;
      padding: 8px 10px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 13px;
      color: #0f172a;
      background: #fff;
      font-family: inherit;
      text-overflow: ellipsis;
    }
    .gam-wrap .field select { height: 38px; overflow: hidden; white-space: nowrap; }
    .gam-wrap .field input { height: 38px; }
    .gam-wrap .field input:focus, .gam-wrap .field select:focus, .gam-wrap .field textarea:focus,
    #modalEmail .field input:focus, #modalEmail .field textarea:focus {
      outline: none;
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37,99,235,.12);
    }

    .gam-wrap .kpi-box { border: 1px solid #e2e8f0; border-radius: 11px; padding: 13px 15px; background: #ffffff; }
    .gam-wrap .kpi-box.hero { background: #0f172a; color: #fff; border-color: #0f172a; }
    .gam-wrap .kpi-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; }
    .gam-wrap .kpi-box.hero .kpi-lbl { color: #94a3b8; }
    .gam-wrap .kpi-val { font-size: 22px; font-weight: 800; margin-top: 4px; letter-spacing: -0.02em; }
    .gam-wrap .kpi-sub { font-size: 11.5px; color: #64748b; margin-top: 3px; }
    .gam-wrap .kpi-box.hero .kpi-sub { color: #cbd5e1; }
    .gam-wrap .prog-track { width: 100%; height: 7px; border-radius: 999px; background: #e2e8f0; overflow: hidden; margin-top: 7px; }
    .gam-wrap .prog-fill { height: 100%; background: #10b981; border-radius: 999px; transition: width .3s ease; }

    .gam-wrap .subtabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .gam-wrap .subtab-btn { padding: 7px 13px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 12.5px; font-weight: 700; color: #475569; cursor: pointer; }
    .gam-wrap .subtab-btn.active { background: #0f172a; color: #fff; border-color: #0f172a; }

    .gam-wrap .tbl-wrap { overflow-x: auto; }
    .gam-wrap table.gam-tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .gam-wrap table.gam-tbl th { background: #f8fafc; color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; text-align: left; padding: 9px 10px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
    .gam-wrap table.gam-tbl td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; color: #0f172a; }
    .gam-wrap table.gam-tbl tr:hover td { background: #f8fafc; }
    .gam-wrap .tr { text-align: right !important; }
    .gam-wrap .tc { text-align: center !important; }

    .gam-wrap .badge { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    .gam-wrap .badge-slate { background: #e2e8f0; color: #334155; }
    .gam-wrap .badge-blue { background: #dbeafe; color: #1d4ed8; }
    .gam-wrap .badge-green { background: #d1fae5; color: #065f46; }
    .gam-wrap .badge-amber { background: #fef3c7; color: #92400e; }

    .gam-wrap .chart-stage { width: 100%; overflow-x: auto; padding: 8px 0 12px; }
    .gam-wrap .shots-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; margin-top: 12px; }
    .gam-wrap .shot-card { border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; background: #f8fafc; display: flex; flex-direction: column; }
    .gam-wrap .shot-card img { width: 100%; height: 155px; object-fit: cover; background: #e2e8f0; cursor: pointer; }
    .gam-wrap .shot-body { padding: 8px; display: flex; flex-direction: column; gap: 6px; }
    .gam-wrap .shot-body input { width: 100%; padding: 5px 7px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; background: #fff; }
    .gam-wrap .dropzone { border: 2px dashed #cbd5e1; border-radius: 10px; padding: 18px; text-align: center; background: #f8fafc; cursor: pointer; transition: border-color .15s, background .15s; }
    .gam-wrap .dropzone:hover { border-color: #2563eb; background: #eff6ff; }
    .gam-wrap .share-bar { display: inline-block; width: 92px; height: 7px; background: #e2e8f0; border-radius: 999px; overflow: hidden; vertical-align: middle; margin-right: 6px; }
    .gam-wrap .share-fill { height: 100%; background: #2563eb; border-radius: 999px; }

    .gam-wrap .hidden, #modalEmail.hidden { display: none !important; }
    .toast-box { position: fixed; right: 18px; bottom: 18px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
    .toast { padding: 10px 14px; border-radius: 9px; font-size: 12.5px; font-weight: 700; color: #fff; box-shadow: 0 8px 24px rgba(15,23,42,.22); max-width: 380px; }
    .toast.ok { background: #059669; }
    .toast.err { background: #dc2626; }
    .toast.info { background: #0f172a; }
    .modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,.55); display: flex; align-items: center; justify-content: center; z-index: 9000; padding: 16px; }
    .modal-box { background: #fff; border-radius: 14px; width: 100%; max-width: 540px; padding: 20px 22px; box-shadow: 0 20px 50px rgba(15,23,42,.28); }
    .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
    .modal-head h3 { margin: 0; font-size: 16px; font-weight: 800; }
  </style>
  @include('portal.partials.pwa-head')
</head>
<body>
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print">
    @include('portal.partials.topbar-main', ['activeModule' => 'opec'])
  </header>
  @include('portal.partials.opec-subnav', ['activeSection' => 'gam'])

  <main class="gam-wrap">
    <div class="gam-topbar">
      <div class="gam-title-box">
        <h1>Relatórios Google Ad Manager</h1>
        <p>Puxa entregas direto da API oficial do GAM, compara com a PI contratada e gera o PDF de Pós-Venda / Checking.</p>
      </div>
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
        <span id="gamConnBadge" class="gam-status-pill"><span class="gam-dot"></span> Verificando API GAM...</span>
        <div class="gam-view-tabs">
          <button type="button" class="gam-vtab active" data-view="editor">Montar Relatório</button>
          <button type="button" class="gam-vtab" data-view="historico">Relatórios Salvos (<span id="gamCountBadge">0</span>)</button>
        </div>
      </div>
    </div>

    <!-- ABA 1: EDITOR / GERADOR -->
    <section id="viewEditor">
      <div class="card">
        <div class="card-head">
          <div>
            <h2 class="card-title">1. Pedido no Google Ad Manager &amp; Vínculo com PI</h2>
            <p class="card-sub">Escolha o pedido (Order) do Ad Manager, defina o período e puxe os números em tempo real.</p>
          </div>
          <div class="gam-actions">
            <button type="button" id="btnNovoRelatorio" class="btn btn-outline btn-sm">+ Novo Relatório</button>
            <button type="button" id="btnSalvarRelatorio" class="btn btn-dark btn-sm">Salvar Relatório</button>
            <a id="btnBaixarPdf" href="#" target="_blank" class="btn btn-success btn-sm hidden">Gerar PDF Checking</a>
            <button type="button" id="btnAbrirEmail" class="btn btn-primary btn-sm hidden">Enviar por E-mail</button>
            <button type="button" id="btnLinkCliente" class="btn btn-outline btn-sm hidden" data-share-tpl="{{ url('/api/portal/opec/gam/reports/__ID__/share') }}" title="Gerar link interativo para o cliente acompanhar sem login">Link do Cliente</button>
          </div>
        </div>

        <div class="grid grid-4" style="margin-bottom:12px;">
          <div class="field gam-span-2">
            <label for="gamOrderSelect">Pedido do Google Ad Manager (Order)</label>
            <div class="gam-select-row">
              <select id="gamOrderSelect">
                <option value="">Carregando pedidos do Ad Manager...</option>
              </select>
              <button type="button" id="btnReloadOrders" class="btn btn-outline btn-sm" title="Atualizar lista do GAM">Atualizar</button>
            </div>
          </div>
          <div class="field">
            <label for="gamOrderIdManual">Order ID (manual/auto)</label>
            <input id="gamOrderIdManual" type="text" placeholder="Ex.: 3456789012" />
          </div>
          <div class="field">
            <label for="gamPiSelect">Vincular PI Salva (opcional)</label>
            <select id="gamPiSelect">
              <option value="">— Sem vínculo com PI —</option>
            </select>
          </div>
        </div>

        <div class="grid grid-4" style="align-items:end; margin-bottom:14px; padding-bottom:14px; border-bottom:1px solid #f1f5f9;">
          <div class="field">
            <label for="gamStartDate">Data Início</label>
            <input id="gamStartDate" type="date" />
          </div>
          <div class="field">
            <label for="gamEndDate">Data Fim</label>
            <input id="gamEndDate" type="date" />
          </div>
          <div class="field">
            <label for="gamContracted">Meta de Impressões Contratadas</label>
            <input id="gamContracted" type="number" min="0" step="1000" placeholder="Ex.: 100000" />
          </div>
          <div>
            <button type="button" id="btnPuxarGam" class="btn btn-primary" style="width:100%; height:38px;">
              Puxar Entregas da API GAM
            </button>
          </div>
        </div>

        <div class="grid grid-3">
          <div class="field">
            <label for="gamTitle">Título do Relatório</label>
            <input id="gamTitle" type="text" placeholder="Ex.: Checking Digital — Campanha Verão 2026" />
          </div>
          <div class="field">
            <label for="gamClient">Cliente</label>
            <input id="gamClient" type="text" placeholder="Nome do anunciante" />
          </div>
          <div class="field">
            <label for="gamAgency">Agência (opcional)</label>
            <input id="gamAgency" type="text" placeholder="Nome da agência ou Direto" />
          </div>
          <div class="field">
            <label for="gamCampaign">Campanha</label>
            <input id="gamCampaign" type="text" placeholder="Nome da campanha" />
          </div>
          <div class="field">
            <label for="gamVehicle">Veículo / Portal</label>
            <select id="gamVehicle">
              <option value="">— Rede Pampa (Padrão) —</option>
            </select>
          </div>
          <div class="field">
            <label for="gamPiNumber">Nº da PI (exibição no PDF)</label>
            <input id="gamPiNumber" type="text" placeholder="Ex.: 10500221226" />
          </div>
        </div>
      </div>

      <!-- KPIs -->
      <div class="grid grid-5" style="margin-bottom:16px;">
        <div class="kpi-box hero">
          <div class="kpi-lbl">Impressões Entregues</div>
          <div id="kpiImp" class="kpi-val">0</div>
          <div id="kpiImpSub" class="kpi-sub">Aguardando sincronização</div>
        </div>
        <div class="kpi-box">
          <div class="kpi-lbl">Entrega vs. Contratado</div>
          <div id="kpiDelivery" class="kpi-val">—</div>
          <div id="kpiDeliverySub" class="kpi-sub">Meta: 0 impressões</div>
          <div class="prog-track"><div id="kpiDeliveryBar" class="prog-fill" style="width:0%;"></div></div>
        </div>
        <div class="kpi-box">
          <div class="kpi-lbl">Cliques</div>
          <div id="kpiClicks" class="kpi-val">0</div>
          <div class="kpi-sub">Total no período</div>
        </div>
        <div class="kpi-box">
          <div class="kpi-lbl">CTR Médio</div>
          <div id="kpiCtr" class="kpi-val">0,00%</div>
          <div class="kpi-sub">Cliques / Impressões</div>
        </div>
        <div class="kpi-box">
          <div class="kpi-lbl">Viewability (Active View)</div>
          <div id="kpiView" class="kpi-val">—</div>
          <div id="kpiViewSub" class="kpi-sub">Impressões visíveis</div>
        </div>
      </div>

      <!-- QUEBRAS -->
      <div class="card">
        <div class="card-head">
          <div>
            <h2 class="card-title">2. Detalhamento de Entregas</h2>
            <p class="card-sub">Todas as quebras abaixo entram automaticamente no PDF de Checking Digital.</p>
          </div>
          <div class="subtabs" style="margin:0;">
            <button type="button" class="subtab-btn active" data-brk="daily">Por Dia</button>
            <button type="button" class="subtab-btn" data-brk="creative">Por Criativo / Formato</button>
            <button type="button" class="subtab-btn" data-brk="adunit">Por Bloco / Site</button>
            <button type="button" class="subtab-btn" data-brk="device">Por Dispositivo</button>
          </div>
        </div>

        <div id="brkDaily">
          <div id="dailyChartBox" class="chart-stage"></div>
          <div class="tbl-wrap">
            <table class="gam-tbl">
              <thead><tr><th>Data</th><th class="tr">Impressões</th><th class="tr">Cliques</th><th class="tr">CTR</th><th class="tr">Viewability</th></tr></thead>
              <tbody id="tbodyDaily"><tr><td colspan="5" class="tc" style="color:#64748b; padding:18px;">Selecione um pedido do GAM e clique em "Puxar Entregas da API GAM".</td></tr></tbody>
            </table>
          </div>
        </div>

        <div id="brkCreative" class="hidden">
          <div class="tbl-wrap">
            <table class="gam-tbl">
              <thead><tr><th>Formato</th><th>Criativo</th><th class="tr">Impressões</th><th class="tr">Share</th><th class="tr">Cliques</th><th class="tr">CTR</th><th class="tr">Viewability</th></tr></thead>
              <tbody id="tbodyCreative"></tbody>
            </table>
          </div>
        </div>

        <div id="brkAdunit" class="hidden">
          <div class="tbl-wrap">
            <table class="gam-tbl">
              <thead><tr><th>Bloco de Anúncio / Inventário</th><th class="tr">Impressões</th><th class="tr">Share</th><th class="tr">Cliques</th><th class="tr">CTR</th><th class="tr">Viewability</th></tr></thead>
              <tbody id="tbodyAdunit"></tbody>
            </table>
          </div>
        </div>

        <div id="brkDevice" class="hidden">
          <div class="tbl-wrap">
            <table class="gam-tbl">
              <thead><tr><th>Dispositivo</th><th>Participação</th><th class="tr">Impressões</th><th class="tr">Cliques</th><th class="tr">CTR</th><th class="tr">Viewability</th></tr></thead>
              <tbody id="tbodyDevice"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- PRINTS E OBSERVACOES -->
      <div class="grid grid-2">
        <div class="card">
          <div class="card-head">
            <div>
              <h2 class="card-title">3. Prints de Checking (Evidências no Ar)</h2>
              <p class="card-sub">Anexe capturas de tela da campanha veiculada para sair na galeria do PDF.</p>
            </div>
          </div>
          <label for="gamShotsInput" class="dropzone" style="display:block;">
            <strong style="color:#0f172a; font-size:13px;">Clique para selecionar prints (PNG, JPG ou WebP)</strong>
            <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Pode enviar várias imagens de uma vez (até 8 MB cada).</div>
            <input id="gamShotsInput" type="file" accept="image/*" multiple class="hidden" />
          </label>
          <div id="gamShotsGrid" class="shots-grid"></div>
        </div>

        <div class="card">
          <div class="card-head">
            <div>
              <h2 class="card-title">4. Observações &amp; Análise OPEC</h2>
              <p class="card-sub">Comentários sobre performance, entrega acima da meta ou destaques da campanha.</p>
            </div>
          </div>
          <div class="field">
            <textarea id="gamNotes" rows="8" placeholder="Ex.: A campanha superou a meta contratada com excelente desempenho no formato 970x250 na capa do Portal O Sul..."></textarea>
          </div>
        </div>
      </div>
    </section>

    <!-- ABA 2: HISTORICO -->
    <section id="viewHistorico" class="hidden">
      <div class="card">
        <div class="card-head">
          <div>
            <h2 class="card-title">Relatórios de Entrega Salvos</h2>
            <p class="card-sub">Reabra, atualize os dados pela API, baixe o PDF ou reenvie por e-mail.</p>
          </div>
          <input id="histSearch" type="text" placeholder="Buscar por cliente, campanha, PI ou Order GAM..." style="min-width:280px; padding:7px 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px;" />
        </div>
        <div class="tbl-wrap">
          <table class="gam-tbl">
            <thead>
              <tr>
                <th>Relatório / Campanha</th>
                <th>Cliente / PI</th>
                <th>Período</th>
                <th class="tr">Entregues</th>
                <th class="tr">Entrega %</th>
                <th class="tr">CTR</th>
                <th>Status</th>
                <th class="tr">Ações</th>
              </tr>
            </thead>
            <tbody id="tbodyHist"></tbody>
          </table>
        </div>
      </div>
    </section>
  </main>

  <!-- MODAL DE ENVIO DE E-MAIL -->
  <div id="modalEmail" class="modal-backdrop hidden">
    <div class="modal-box">
      <div class="modal-head">
        <h3>Enviar Relatório de Checking por E-mail</h3>
        <button type="button" id="btnFecharEmail" class="btn btn-outline btn-sm">Fechar</button>
      </div>
      <div style="display:flex; flex-direction:column; gap:12px;">
        <div class="field">
          <label for="emailTo">Destinatários (separe múltiplos por vírgula)</label>
          <input id="emailTo" type="text" placeholder="cliente@empresa.com.br, atendimento@agencia.com.br" />
        </div>
        <div class="field">
          <label for="emailSubject">Assunto</label>
          <input id="emailSubject" type="text" />
        </div>
        <div class="field">
          <label for="emailMsg">Mensagem (opcional)</label>
          <textarea id="emailMsg" rows="4" placeholder="Olá! Segue o relatório de entrega digital da campanha com o PDF de checking anexo."></textarea>
        </div>
        <div style="font-size:11.5px; color:#64748b; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 10px;">
          O PDF completo de Checking Digital (gráficos, tabelas e prints) será gerado e anexado automaticamente.
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:4px;">
          <button type="button" id="btnCancelarEmail" class="btn btn-outline">Cancelar</button>
          <button type="button" id="btnConfirmarEmail" class="btn btn-primary">Enviar E-mail com PDF</button>
        </div>
      </div>
    </div>
  </div>

  <div id="toastBox" class="toast-box"></div>

  <script>
    window.OPEC_GAM_ROUTES = {
      bootstrap: @json(route('portal.opec.gam.api.bootstrap')),
      orders: @json(route('portal.opec.gam.api.orders')),
      fetch: @json(route('portal.opec.gam.api.fetch')),
      save: @json(route('portal.opec.gam.api.save')),
      baseReport: @json(url('/api/portal/opec/gam/reports')),
      pdfBase: @json(url('/opec/ad-manager')),
    };
  </script>
  <script src="{{ asset('js/opec-gam.js') }}?v={{ file_exists(public_path('js/opec-gam.js')) ? filemtime(public_path('js/opec-gam.js')) : time() }}"></script>
</body>
</html>
