<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Planejamento & Propostas — Rede Pampa</title>
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --border: #e2e8f0;
      --text: #0f172a;
      --muted: #64748b;
      --accent: #d97706;
      --accent-dark: #b45309;
      --blue: #1d4ed8;
      --green: #059669;
      --red: #dc2626;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Inter, system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); }
    .plan-shell { max-width: 1520px; margin: 18px auto 40px; padding: 0 18px; }
    .plan-topbar {
      display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
      background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 12px 16px; margin-bottom: 16px;
    }
    .plan-grid { display: grid; grid-template-columns: 420px 1fr; gap: 16px; align-items: start; }
    @media (max-width: 1120px) { .plan-grid { grid-template-columns: 1fr; } }
    .p-card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 16px; margin-bottom: 14px; }
    .p-title { font-size: 14px; font-weight: 800; color: var(--text); margin: 0 0 10px; display: flex; justify-content: space-between; align-items: center; }
    .p-label { display: block; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; margin-bottom: 4px; }
    .p-input, .p-select, .p-textarea {
      width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; background: #fff; color: var(--text);
    }
    .p-textarea { resize: vertical; font-family: inherit; }
    .f-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 10px; }
    .f-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 10px; }
    .btn-p {
      border: 0; border-radius: 8px; padding: 8px 13px; font-size: 12.5px; font-weight: 700; cursor: pointer;
      display: inline-flex; align-items: center; gap: 6px; text-decoration: none; transition: .15s;
    }
    .btn-p:disabled { opacity: .55; cursor: not-allowed; }
    .btn-amber { background: var(--accent); color: #fff; }
    .btn-amber:hover { background: var(--accent-dark); }
    .btn-dark { background: #0f172a; color: #fff; }
    .btn-blue { background: var(--blue); color: #fff; }
    .btn-green { background: var(--green); color: #fff; }
    .btn-outline { background: #fff; color: var(--text); border: 1px solid #cbd5e1; }
    .btn-danger { background: #fee2e2; color: #b91c1c; }
    .cat-item {
      border: 1px solid var(--border); border-radius: 10px; padding: 11px 12px; margin-bottom: 9px; background: #f8fafc;
    }
    .cat-item-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .badge-v { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 800; background: #fef3c7; color: #92400e; }
    .sel-prod-card {
      border: 1px solid #cbd5e1; border-left: 4px solid var(--accent); border-radius: 10px; padding: 14px; margin-bottom: 12px; background: #fff;
    }
    .deliv-row {
      display: grid; grid-template-columns: 24px 68px 1fr 140px; gap: 8px; align-items: center;
      padding: 5px 8px; border-radius: 6px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 5px; font-size: 12.5px;
    }
    .mod-pill {
      display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 8px;
      border: 1px solid #cbd5e1; background: #f8fafc; font-size: 12px; cursor: pointer; margin: 0 6px 6px 0;
    }
    .mod-pill.active { background: #fef3c7; border-color: #f59e0b; color: #92400e; font-weight: 700; }
    .tot-bar {
      display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px;
      background: #0f172a; color: #fff; border-radius: 12px; padding: 14px 18px;
    }
    .toast-box {
      position: fixed; bottom: 20px; right: 20px; background: #0f172a; color: #fff; padding: 11px 16px;
      border-radius: 10px; font-size: 13px; font-weight: 600; z-index: 9999; display: none; box-shadow: 0 10px 25px rgba(0,0,0,.2);
    }
  </style>
</head>
<body>
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print">
    @php
      $portalLogoUrl = null;
      foreach (['images/portal-logo.svg', 'images/portal-logo.png', 'images/portal-logo.webp', 'images/portal-logo.jpg'] as $logoCand) {
          if (is_file(public_path($logoCand))) {
              $portalLogoUrl = asset($logoCand) . '?v=' . filemtime(public_path($logoCand));
              break;
          } elseif (is_file(base_path($logoCand))) {
              $portalLogoUrl = url($logoCand) . '?v=' . filemtime(base_path($logoCand));
              break;
          }
      }
      $canCom = $user->canAccessCommercial();
      $canCrm = $user->canAccessCrm();
      $canFin = $user->canAccessFinance();
    @endphp
    <div class="portal-bar-main">
      <a href="{{ $canCom ? route('portal.orders.index') : route('portal.planning.index') }}" class="portal-brand-slot" title="Portal Rede Pampa">
        @if($portalLogoUrl)
          <img src="{{ $portalLogoUrl }}" alt="Rede Pampa" class="portal-brand-logo-img" />
        @else
          <span class="portal-brand-fallback-badge">RP</span>
          <span class="portal-brand-fallback-text">
            <strong>Rede Pampa</strong>
            <small>Planejamento</small>
          </span>
        @endif
      </a>

      <nav class="portal-primary-nav" aria-label="Navegação Principal">
        @if ($canCom)
          <a href="{{ route('portal.orders.index') }}" class="portal-primary-btn">PI (Inclusão/Criação)</a>
        @endif
        <a href="{{ route('portal.planning.index') }}" class="portal-primary-btn is-active">Planejamento</a>
        @if ($canCrm)
          <a href="{{ route('portal.crm.index') }}" class="portal-primary-btn">CRM</a>
        @endif
        @if ($canFin)
          <a href="{{ route('portal.orders.index') }}?tab=financeiro" class="portal-primary-btn">Meu Financeiro</a>
        @endif
      </nav>

      <div class="portal-user-zone">
        <div class="portal-user-info">
          <span class="portal-user-name">{{ $user->name }}</span>
          <span class="portal-user-role">{{ $isAdmin ? 'Administração' : 'Planejamento' }}</span>
        </div>
        @if($isAdmin)
          <a href="/admin" class="portal-util-btn portal-util-admin">Admin</a>
        @endif
        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
          @csrf
          <button type="submit" class="portal-util-btn portal-util-logout">Sair</button>
        </form>
      </div>
    </div>
  </header>

  <div class="plan-shell">
    <div class="plan-topbar">
      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
        <strong style="font-size:15px;">Proposta:</strong>
        <select id="selSavedProposal" class="p-select" style="width:auto;min-width:290px;">
          <option value="">+ Nova Proposta Comercial</option>
        </select>
        <button type="button" id="btnNewProposal" class="btn-p btn-outline">+ Nova</button>
        <button type="button" id="btnDeleteProposal" class="btn-p btn-danger" style="display:none;">Excluir Proposta</button>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:8px;">
        <button type="button" id="btnSaveProposal" class="btn-p btn-amber">Salvar Proposta</button>
        <a id="btnExportPptxPrices" href="#" class="btn-p btn-dark" style="display:none;">Baixar PPTX (Com Valores)</a>
        <a id="btnExportPptxNoPrices" href="#" class="btn-p btn-outline" style="display:none;">Baixar PPTX (Sem Valores)</a>
        @if ($canCom)
          <button type="button" id="btnConvertToPis" class="btn-p btn-green" style="display:none;">Aprovar &amp; Gerar PI(s)</button>
        @endif
      </div>
    </div>

    <div id="convertedPisBanner" class="p-card" style="display:none;background:#ecfdf5;border-color:#6ee7b7;"></div>

    <div class="plan-grid">
      {{-- COLUNA ESQUERDA: CATALOGO DE PRODUTOS & APROVEITAMENTOS --}}
      <div>
        <div class="p-card">
          <div class="p-title">
            <span>Catálogo de Produtos &amp; Projetos</span>
            @if ($isAdmin)
              <a href="/admin/plan-products" target="_blank" style="font-size:11.5px;color:var(--accent);text-decoration:none;">+ Cadastrar no Admin ↗</a>
            @endif
          </div>

          <div class="f-row">
            <div>
              <label class="p-label" for="catFilterVehicle">Veículo</label>
              <select id="catFilterVehicle" class="p-select"><option value="">Todos os veículos</option></select>
            </div>
            <div>
              <label class="p-label" for="catFilterCategory">Categoria</label>
              <select id="catFilterCategory" class="p-select"><option value="">Todas</option></select>
            </div>
          </div>
          <div style="margin-bottom:12px;">
            <input id="catSearch" type="text" class="p-input" placeholder="Buscar programa, blitz, cota, entrega..." />
          </div>

          <div id="catalogList" style="max-height:72vh;overflow-y:auto;padding-right:2px;">
            <div style="color:var(--muted);font-size:13px;">Carregando catálogo...</div>
          </div>
        </div>
      </div>

      {{-- COLUNA DIREITA: MONTADOR DA PROPOSTA --}}
      <div>
        <div class="p-card">
          <div class="p-title">
            <span>1. Dados da Proposta &amp; Cliente</span>
            <span id="proposalBadgeStatus" class="badge-v">Rascunho</span>
          </div>

          <div class="f-row">
            <div>
              <label class="p-label" for="propTitle">Título da Proposta *</label>
              <input id="propTitle" type="text" class="p-input" placeholder="Ex: Projeto Especial Futebol & Verão 2026" />
            </div>
            <div>
              <label class="p-label" for="propCampaign">Campanha / Produto do Cliente</label>
              <input id="propCampaign" type="text" class="p-input" placeholder="Ex: Campanha Institucional 2026" />
            </div>
          </div>

          <div class="f-row-3">
            <div>
              <label class="p-label" for="propClientId">Cliente Cadastrado</label>
              <select id="propClientId" class="p-select"><option value="">Selecionar ou digitar ao lado...</option></select>
            </div>
            <div>
              <label class="p-label" for="propClientName">Nome / Prospect</label>
              <input id="propClientName" type="text" class="p-input" placeholder="Nome do anunciante" />
            </div>
            <div>
              <label class="p-label" for="propExecutiveId">Executivo Responsável</label>
              <select id="propExecutiveId" class="p-select"></select>
            </div>
          </div>

          <div class="f-row-3">
            <div>
              <label class="p-label" for="propBillingType">Modalidade</label>
              <select id="propBillingType" class="p-select">
                <option value="direct">Cliente Direto</option>
                <option value="agency">Com Agência</option>
              </select>
            </div>
            <div id="wrapPropAgency" style="display:none;">
              <label class="p-label" for="propAgencyId">Agência</label>
              <select id="propAgencyId" class="p-select"><option value="">Selecione a agência</option></select>
            </div>
            <div>
              <label class="p-label" for="propPeriodLabel">Período de Veiculação</label>
              <input id="propPeriodLabel" type="text" class="p-input" placeholder="Ex: Janeiro a Março/2026" />
            </div>
          </div>

          <div class="f-row-3">
            <div>
              <label class="p-label" for="propStartDate">Início Previsto</label>
              <input id="propStartDate" type="date" class="p-input" />
            </div>
            <div>
              <label class="p-label" for="propEndDate">Término Previsto</label>
              <input id="propEndDate" type="date" class="p-input" />
            </div>
            <div>
              <label class="p-label" for="propValidUntil">Validade da Proposta</label>
              <input id="propValidUntil" type="date" class="p-input" />
            </div>
          </div>

          <div class="f-row">
            <div>
              <label class="p-label" for="propPaymentTerms">Condição de Pagamento</label>
              <input id="propPaymentTerms" type="text" class="p-input" value="10 DFQ" />
            </div>
            <div>
              <label class="p-label" for="propDiscount">Desconto / Comissão Global (%)</label>
              <input id="propDiscount" type="number" step="0.01" min="0" max="100" class="p-input" value="0" />
            </div>
          </div>

          <div>
            <label class="p-label" for="propBriefing">Objetivo &amp; Estratégia (Gera Slide de Briefing no PPTX)</label>
            <textarea id="propBriefing" rows="2" class="p-textarea" placeholder="Opcional: contexto da campanha, objetivos de alcance e sinergia entre os veículos..."></textarea>
          </div>
        </div>

        <div class="p-card">
          <div class="p-title">
            <span>2. Produtos &amp; Entregas Selecionadas (Multi-Veículo)</span>
            <span id="selectedCountLabel" style="font-size:12px;color:var(--muted);">0 produto(s)</span>
          </div>

          <div id="selectedProductsContainer">
            <div style="padding:24px;text-align:center;color:var(--muted);border:1px dashed #cbd5e1;border-radius:10px;font-size:13px;">
              Selecione produtos no catálogo ao lado para montar a proposta (você pode incluir o pacote completo ou marcar apenas entregas específicas).
            </div>
          </div>
        </div>

        <div class="p-card">
          <label class="p-label" for="propGeneralObs">3. Condições Gerais da Proposta</label>
          <textarea id="propGeneralObs" rows="2" class="p-textarea" placeholder="Observações gerais consolidadas no slide de regras comerciais..."></textarea>
        </div>

        <div class="tot-bar">
          <div>
            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;">Tabela + Modificadores</div>
            <div style="font-size:16px;font-weight:700;" id="totGrossLabel">R$ 0,00</div>
          </div>
          <div>
            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;">Investimento Líquido Final</div>
            <div style="font-size:22px;font-weight:800;color:#fbbf24;" id="totNetLabel">R$ 0,00</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div id="planToast" class="toast-box"></div>

  <script>
    window.PLAN_CFG = {
      userId: {{ (int) $user->id }},
      routes: {
        bootstrap: "{{ route('portal.planning.api.bootstrap') }}",
        save: "{{ route('portal.planning.api.save') }}",
        deleteBase: "{{ url('/api/portal/planejamento/propostas') }}",
        pptxBase: "{{ url('/planejamento/propostas') }}",
        convertBase: "{{ url('/api/portal/planejamento/propostas') }}",
      }
    };
  </script>
  <script src="{{ asset('js/pi-planning.js') }}?v={{ time() }}"></script>
</body>
</html>