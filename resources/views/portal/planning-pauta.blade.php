<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Gestão de Pauta — Planejamento — {{ \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') }}</title>
  @include('portal.partials.pwa-head')
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --border: #e2e8f0;
      --ink: #0f172a;
      --muted: #64748b;
      --blue: #2563eb;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
      background: var(--bg);
      color: var(--ink);
      min-height: 100vh;
    }
    .pauta-wrap { max-width: 1480px; margin: 0 auto; padding: 18px 18px 48px; }
    .pauta-head {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
      gap: 12px; margin-bottom: 14px;
    }
    .pauta-head h1 { margin: 0; font-size: 20px; font-weight: 800; color: var(--ink); }
    .pauta-head p { margin: 2px 0 0; font-size: 12.5px; color: var(--muted); }
    .pauta-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

    .pbtn {
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      padding: 8px 13px; border-radius: 9px; font-size: 12.5px; font-weight: 700;
      border: 1px solid transparent; cursor: pointer; text-decoration: none; white-space: nowrap;
      transition: all .14s ease;
    }
    .pbtn-primary { background: #2563eb; color: #fff; }
    .pbtn-primary:hover { background: #1d4ed8; }
    .pbtn-dark { background: #0f172a; color: #fff; }
    .pbtn-dark:hover { background: #1e293b; }
    .pbtn-outline { background: #fff; color: #334155; border-color: #cbd5e1; }
    .pbtn-outline:hover { background: #f8fafc; border-color: #94a3b8; }
    .pbtn-green { background: #ecfdf5; color: #047857; border-color: #10b981; }
    .pbtn-danger { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .pbtn-sm { padding: 5px 9px; font-size: 11.5px; border-radius: 7px; }

    .view-switch {
      display: inline-flex; background: #e2e8f0; padding: 3px; border-radius: 9px; gap: 3px;
    }
    .view-switch button {
      border: 0; background: transparent; color: #475569; padding: 6px 12px;
      font-size: 12px; font-weight: 700; border-radius: 7px; cursor: pointer;
    }
    .view-switch button.active {
      background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(15,23,42,.12);
    }

    .kpi-strip {
      display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;
    }
    .kpi-pill {
      background: #fff; border: 1px solid var(--border); border-radius: 11px;
      padding: 10px 14px; min-width: 145px; flex: 1 1 145px; max-width: 220px;
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      cursor: pointer; transition: border-color .15s, box-shadow .15s;
    }
    .kpi-pill:hover { border-color: #94a3b8; }
    .kpi-pill.is-filtered { border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,.15); }
    .kpi-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
    .kpi-name { font-size: 11.5px; font-weight: 700; color: #475569; }
    .kpi-num { font-size: 20px; font-weight: 800; color: var(--ink); }

    .filter-card {
      background: #fff; border: 1px solid var(--border); border-radius: 12px;
      padding: 12px 14px; margin-bottom: 14px;
      display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 10px;
      align-items: end;
    }
    .fld label {
      display: block; font-size: 11px; font-weight: 700; text-transform: uppercase;
      letter-spacing: .3px; color: var(--muted); margin-bottom: 4px;
    }
    .fld input, .fld select, .fld textarea {
      width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 7px 10px;
      font-size: 12.5px; font-family: inherit; color: var(--ink); background: #fff;
    }
    .fld textarea { resize: vertical; min-height: 82px; }

    .card {
      background: #fff; border: 1px solid var(--border); border-radius: 14px;
      box-shadow: 0 1px 3px rgba(15,23,42,.04); overflow: hidden;
    }
    .tbl-wrap { overflow-x: auto; }
    table.pauta-tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    table.pauta-tbl th {
      text-align: left; padding: 10px 10px; font-size: 10.5px; font-weight: 800;
      text-transform: uppercase; letter-spacing: .35px; color: var(--muted);
      background: #f8fafc; border-bottom: 1px solid var(--border); white-space: nowrap;
    }
    table.pauta-tbl td {
      padding: 9px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: top;
    }
    table.pauta-tbl tr:hover td { background: #f8fafc; }

    .cat-badge {
      display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px;
      border-radius: 999px; font-size: 11px; font-weight: 700; color: #fff; white-space: nowrap;
    }
    .status-sel {
      border-radius: 999px; border: 1px solid transparent; padding: 4px 8px;
      font-size: 11.5px; font-weight: 700; cursor: pointer; max-width: 150px;
    }
    .details-snippet {
      max-width: 260px; white-space: pre-line; color: #475569; font-size: 12px;
      display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    }
    .sub-tag {
      display: inline-block; font-size: 10px; font-weight: 700; padding: 1px 5px;
      border-radius: 4px; background: #f1f5f9; color: #64748b; margin-top: 2px;
    }

    /* Calendário mensal (Dom-Sáb) */
    .cal-bar {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
      gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--border); background: #f8fafc;
    }
    .cal-title { font-size: 16px; font-weight: 800; text-transform: capitalize; color: var(--ink); }
    .cal-grid {
      display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));
      border-top: 0;
    }
    .cal-dow {
      padding: 8px 6px; text-align: center; font-size: 11px; font-weight: 800;
      text-transform: uppercase; color: var(--muted); background: #f8fafc;
      border-bottom: 1px solid var(--border); border-right: 1px solid #f1f5f9;
    }
    .cal-cell {
      min-height: 118px; padding: 6px; border-bottom: 1px solid #e2e8f0;
      border-right: 1px solid #f1f5f9; background: #fff; display: flex; flex-direction: column; gap: 4px;
    }
    .cal-cell.is-other { background: #f8fafc; opacity: .55; }
    .cal-cell.is-today { background: #eff6ff; }
    .cal-day-head {
      display: flex; align-items: center; justify-content: space-between; gap: 4px; margin-bottom: 2px;
    }
    .cal-day-num { font-size: 12px; font-weight: 800; color: #334155; }
    .cal-cell.is-today .cal-day-num {
      background: #2563eb; color: #fff; border-radius: 999px; padding: 1px 7px;
    }
    .cal-add-btn {
      border: 0; background: transparent; color: #94a3b8; font-size: 14px; font-weight: 800;
      cursor: pointer; line-height: 1; padding: 0 4px; border-radius: 4px;
    }
    .cal-add-btn:hover { background: #e2e8f0; color: #0f172a; }
    .cal-item {
      border-radius: 6px; padding: 4px 6px; font-size: 11px; line-height: 1.25;
      background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #64748b;
      cursor: pointer; transition: transform .1s, box-shadow .1s;
    }
    .cal-item:hover { transform: translateY(-1px); box-shadow: 0 3px 8px rgba(15,23,42,.1); }
    .cal-item-title { font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cal-item-meta {
      display: flex; align-items: center; gap: 4px; flex-wrap: wrap;
      margin-top: 2px; font-size: 10px; color: #475569;
    }
    .cal-cat-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
    .cal-undated {
      padding: 12px 16px; border-top: 1px solid var(--border); background: #fffbeb;
    }

    /* Modais */
    .pmodal-overlay {
      position: fixed; inset: 0; z-index: 99990; background: rgba(15,23,42,.62);
      display: none; align-items: center; justify-content: center; padding: 16px;
    }
    .pmodal-overlay.is-open { display: flex; }
    .pmodal-box {
      width: 100%; max-width: 760px; max-height: 92vh; overflow: auto;
      background: #fff; border-radius: 14px; box-shadow: 0 24px 60px rgba(15,23,42,.3);
    }
    .pmodal-head {
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      padding: 15px 20px; border-bottom: 1px solid var(--border);
    }
    .pmodal-head h3 { margin: 0; font-size: 16px; font-weight: 800; }
    .pmodal-body { padding: 18px 20px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .pmodal-foot {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
      gap: 10px; padding: 13px 20px; border-top: 1px solid var(--border); background: #f8fafc;
    }
    .col-span-2 { grid-column: span 2; }
    .vchip-grid {
      display: flex; flex-wrap: wrap; gap: 6px; padding: 8px;
      border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc; max-height: 120px; overflow: auto;
    }
    .vchip {
      display: inline-flex; align-items: center; gap: 5px; padding: 4px 9px;
      border-radius: 999px; border: 1px solid #cbd5e1; background: #fff;
      font-size: 11.5px; font-weight: 600; color: #334155; cursor: pointer; user-select: none;
    }
    .vchip.is-on { background: #dbeafe; border-color: #2563eb; color: #1d4ed8; font-weight: 700; }
    .match-hint { font-size: 11px; margin-top: 3px; min-height: 15px; color: #64748b; }
    .match-hint.is-ok { color: #059669; font-weight: 600; }

    .pauta-toast {
      position: fixed; right: 18px; bottom: 18px; z-index: 99999;
      background: #0f172a; color: #fff; padding: 10px 15px; border-radius: 10px;
      font-size: 12.5px; font-weight: 700; box-shadow: 0 10px 30px rgba(15,23,42,.28);
      display: none;
    }
        .ptag-box {
      border: 1px solid #cbd5e1; border-radius: 9px; padding: 8px; background: #f8fafc;
      display: flex; flex-direction: column; gap: 7px;
    }
    .ptag-list { display: flex; flex-wrap: wrap; gap: 5px; min-height: 24px; align-items: center; }
    .ptag-empty { font-size: 11.5px; color: #94a3b8; }
    .ptag {
      display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px;
      border-radius: 999px; font-size: 11.5px; font-weight: 700;
      background: #e2e8f0; color: #1e293b; border: 1px solid #cbd5e1;
    }
    .ptag.is-user { background: #dbeafe; color: #1d4ed8; border-color: #93c5fd; }
    .ptag-rm {
      border: 0; background: transparent; color: inherit; cursor: pointer;
      font-size: 13px; line-height: 1; padding: 0 2px; opacity: .75;
    }
    .ptag-rm:hover { opacity: 1; }
    .ptag-row { display: flex; gap: 6px; }
    .ptag-row input { flex: 1; min-width: 0; }
    .cell-tags { display: flex; flex-wrap: wrap; gap: 4px; }
    .cell-tag {
      display: inline-block; padding: 2px 7px; border-radius: 999px;
      font-size: 11px; font-weight: 700; background: #f1f5f9; color: #334155;
      border: 1px solid #e2e8f0; white-space: nowrap;
    }
    .cell-tag.is-user { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .hidden { display: none !important; }

    @media (max-width: 720px) {
      .pmodal-body { grid-template-columns: 1fr; }
      .col-span-2 { grid-column: span 1; }
      .cal-cell { min-height: 82px; }
    }
  </style>
</head>
<body>
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print">
    @include('portal.partials.topbar-main', ['activeModule' => 'planning'])
  </header>
  @include('portal.partials.planning-subnav', ['activeSection' => 'pauta'])

  <main class="pauta-wrap">
    <div class="pauta-head">
      <div>
        <h1>Gestão de Pauta — Planejamento</h1>
        <p>Controle de demandas, prazos de solicitação e entrega, responsáveis e acompanhamento compartilhável.</p>
      </div>
      <div class="pauta-actions">
        <div class="view-switch" role="tablist">
          <button type="button" id="btnViewList" class="active" data-view="list">&#9776; Lista</button>
          <button type="button" id="btnViewCal" data-view="calendar">&#128197; Calendário</button>
        </div>
        <button type="button" id="btnPautaShare" class="pbtn pbtn-outline">&#128279; Link Público</button>
        @if($isAdmin)
          <a href="{{ url('/admin/plan-pauta-categories') }}" class="pbtn pbtn-outline" title="Gerenciar Categorias e Cores no Admin">&#9881; Categorias</a>
          <a href="{{ url('/admin/plan-pauta-statuses') }}" class="pbtn pbtn-outline" title="Gerenciar Status e Cores no Admin">&#127912; Status</a>
        @endif
        <button type="button" id="btnNewPauta" class="pbtn pbtn-primary">+ Nova Demanda</button>
      </div>
    </div>

    <div id="pautaKpiStrip" class="kpi-strip"></div>

    <section class="filter-card">
      <div class="fld">
        <label for="fSearch">Buscar</label>
        <input type="text" id="fSearch" placeholder="Cliente, detalhamento, solicitante..." />
      </div>
      <div class="fld">
        <label for="fStatus">Status</label>
        <select id="fStatus"><option value="">Todos os status</option></select>
      </div>
      <div class="fld">
        <label for="fCategory">Categoria / Atividade</label>
        <select id="fCategory"><option value="">Todas as categorias</option></select>
      </div>
      <div class="fld">
        <label for="fVehicle">Veículo</label>
        <select id="fVehicle"><option value="">Todos os veículos</option></select>
      </div>
      <div class="fld">
        <label for="fAssignee">Responsável</label>
        <select id="fAssignee"><option value="">Todos os responsáveis</option></select>
      </div>
      <div class="fld">
        <label for="fMonth">Mês de Entrega</label>
        <input type="month" id="fMonth" />
      </div>
      <div class="fld">
        <button type="button" id="btnClearFilters" class="pbtn pbtn-outline" style="width:100%;">Limpar filtros</button>
      </div>
    </section>

    <!-- Visão Lista -->
    <section id="panelList" class="card">
      <div class="tbl-wrap">
        <table class="pauta-tbl">
          <thead>
            <tr>
              <th>Status</th>
              <th>Cliente</th>
              <th>Categoria / Atividade</th>
              <th>Solicitação</th>
              <th>Entrega</th>
              <th>Veículo</th>
              <th>Solicitante(s)</th>
              <th>Detalhamento</th>
              <th>Responsável(is)</th>
              <th style="text-align:right;">Ações</th>
            </tr>
          </thead>
          <tbody id="pautaTbody">
            <tr><td colspan="10" style="text-align:center; padding:26px; color:#64748b;">Carregando pauta...</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Visão Calendário -->
    <section id="panelCalendar" class="card hidden">
      <div class="cal-bar">
        <div style="display:flex; align-items:center; gap:8px;">
          <button type="button" id="btnCalPrev" class="pbtn pbtn-outline pbtn-sm">&lsaquo; Anterior</button>
          <button type="button" id="btnCalToday" class="pbtn pbtn-outline pbtn-sm">Hoje</button>
          <button type="button" id="btnCalNext" class="pbtn pbtn-outline pbtn-sm">Próximo &rsaquo;</button>
        </div>
        <div id="calMonthTitle" class="cal-title"></div>
        <div style="font-size:12px; color:#64748b;">Exibindo pela <strong>Data de Entrega</strong> (clique no dia para adicionar)</div>
      </div>
      <div class="cal-grid" id="calHeader">
        <div class="cal-dow">Dom</div>
        <div class="cal-dow">Seg</div>
        <div class="cal-dow">Ter</div>
        <div class="cal-dow">Qua</div>
        <div class="cal-dow">Qui</div>
        <div class="cal-dow">Sex</div>
        <div class="cal-dow">Sáb</div>
      </div>
      <div class="cal-grid" id="calBody"></div>
      <div id="calUndatedBox" class="cal-undated hidden"></div>
    </section>
  </main>

  <!-- Modal Nova / Editar Demanda -->
  <div id="modalPautaForm" class="pmodal-overlay" role="dialog" aria-modal="true">
    <div class="pmodal-box">
      <div class="pmodal-head">
        <h3 id="modalFormTitle">Nova Demanda na Pauta</h3>
        <button type="button" class="pbtn pbtn-outline pbtn-sm" data-close-form="1">Fechar</button>
      </div>
      <form id="pautaForm">
        <input type="hidden" id="inpId" />
        <div class="pmodal-body">
          <div class="fld col-span-2">
            <label for="inpClientName">Cliente * (escolha da base ou digite livremente)</label>
            <input type="text" id="inpClientName" list="dlPautaClients" autocomplete="off" required placeholder="Comece a digitar para buscar cliente cadastrado ou escreva um nome avulso..." />
            <datalist id="dlPautaClients"></datalist>
            <div id="hintClient" class="match-hint"></div>
          </div>

          <div class="fld">
            <label for="inpCategory">Categoria / Atividade</label>
            <select id="inpCategory"><option value="">Selecione...</option></select>
          </div>

          <div class="fld">
            <label for="inpStatus">Status</label>
            <select id="inpStatus"><option value="">Selecione...</option></select>
          </div>

          <div class="fld">
            <label for="inpRequestedDate">Data da Solicitação</label>
            <input type="date" id="inpRequestedDate" />
          </div>

          <div class="fld" style="display:grid; grid-template-columns: 1fr 115px; gap:8px;">
            <div>
              <label for="inpDueDate">Data de Entrega</label>
              <input type="date" id="inpDueDate" />
            </div>
            <div>
              <label for="inpDueTime">Hora</label>
              <input type="time" id="inpDueTime" />
            </div>
          </div>

          <div class="fld col-span-2">
            <label>Veículos (selecione da base e/ou complemente abaixo)</label>
            <div id="vehicleChipGrid" class="vchip-grid"></div>
            <input type="text" id="inpVehicleText" placeholder="Complemento opcional (ex.: Vários, Todas Rádios, Estúdio...)" style="margin-top:6px;" />
          </div>

          <div class="fld col-span-2">
            <label for="inpRequesterName">Solicitante(s) — escolha usuários da base e/ou adicione nomes manuais</label>
            <div class="ptag-box">
              <div id="reqTagsList" class="ptag-list"></div>
              <div class="ptag-row">
                <input type="text" id="inpRequesterName" list="dlPautaUsers" autocomplete="off" placeholder="Digite ou selecione um solicitante e pressione Enter..." />
                <button type="button" id="btnAddRequester" class="pbtn pbtn-outline pbtn-sm">+ Adicionar</button>
              </div>
            </div>
            <div id="hintRequester" class="match-hint"></div>
          </div>

          <div class="fld col-span-2">
            <label for="inpAssigneeName">Responsável(is) — escolha usuários da base e/ou adicione nomes manuais</label>
            <div class="ptag-box">
              <div id="assTagsList" class="ptag-list"></div>
              <div class="ptag-row">
                <input type="text" id="inpAssigneeName" list="dlPautaUsers" autocomplete="off" placeholder="Digite ou selecione um responsável e pressione Enter..." />
                <button type="button" id="btnAddAssignee" class="pbtn pbtn-outline pbtn-sm">+ Adicionar</button>
              </div>
            </div>
            <div id="hintAssignee" class="match-hint"></div>
          </div>
          <datalist id="dlPautaUsers"></datalist>

          <div class="fld col-span-2">
            <label for="inpDetails">Detalhamento da Atividade</label>
            <textarea id="inpDetails" rows="4" placeholder="Descreva briefing, formato, entregáveis ou observações importantes..."></textarea>
          </div>
        </div>
        <div class="pmodal-foot">
          <button type="button" id="btnDeleteItem" class="pbtn pbtn-danger hidden">Excluir</button>
          <div style="display:flex; gap:8px; margin-left:auto;">
            <button type="button" class="pbtn pbtn-outline" data-close-form="1">Cancelar</button>
            <button type="submit" id="btnSaveItem" class="pbtn pbtn-primary">Salvar Demanda</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Link Público Único -->
  <div id="modalPautaShare" class="pmodal-overlay" role="dialog" aria-modal="true">
    <div class="pmodal-box" style="max-width:580px;">
      <div class="pmodal-head">
        <div>
          <h3>Link Público de Acompanhamento da Pauta</h3>
          <div style="font-size:12px; color:#64748b; margin-top:2px;">Exibe somente a Pauta (Lista e Calendário em leitura), sem login e sem acesso ao resto do sistema.</div>
        </div>
        <button type="button" class="pbtn pbtn-outline pbtn-sm" data-close-share="1">Fechar</button>
      </div>
      <div id="shareModalBody" style="padding:18px 20px; display:flex; flex-direction:column; gap:14px;"></div>
    </div>
  </div>

  <div id="pautaToast" class="pauta-toast"></div>

  <script>
    window.PAUTA_ROUTES = {
      bootstrap: @json(route('portal.planning.pauta.bootstrap')),
      store: @json(route('portal.planning.pauta.store')),
      itemBase: @json(url('/api/portal/planejamento/pauta/itens')),
      share: @json(route('portal.planning.pauta.share')),
    };
  </script>
  <script src="{{ asset('js/planning-pauta.js') }}?v={{ time() }}"></script>
</body>
</html>

