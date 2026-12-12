<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Planejamento & Propostas — Rede Pampa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Roboto+Condensed:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    @php
      $planFonts = \Illuminate\Support\Facades\Schema::hasTable('plan_fonts')
          ? \App\Models\PlanFont::where('is_active', true)->whereNotNull('file_path')->get()
          : collect();
      $fontHeading = \App\Models\PlanFont::familyForRole('heading', 'Montserrat');
      $fontCondensed = \App\Models\PlanFont::familyForRole('condensed', 'Roboto Condensed');
      $fontBody = \App\Models\PlanFont::familyForRole('body', 'Avant Garde Md BT');
    @endphp
    @foreach ($planFonts as $pf)
    @font-face {
      font-family: '{{ $pf->family_name }}';
      src: url('{{ asset('storage/' . ltrim($pf->file_path, '/')) }}') format('{{ $pf->cssFormat() }}');
      font-weight: {{ $pf->font_weight ?: 'normal' }};
      font-style: {{ $pf->font_style ?: 'normal' }};
      font-display: swap;
    }
    @endforeach
    :root {
      --plan-font-heading: '{{ $fontHeading }}', 'Montserrat', sans-serif;
      --plan-font-condensed: '{{ $fontCondensed }}', 'Roboto Condensed', sans-serif;
      --plan-font-body: '{{ $fontBody }}', 'Avant Garde Md BT', 'Montserrat', sans-serif;
    }
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --border: #e2e8f0;
      --text: #0f172a;
      --muted: #64748b;
      --accent: #d97706;
      --accent-dark: #b45309;
      --blue: #1d4ed8;
      --purple: #7c3aed;
      --green: #059669;
      --red: #dc2626;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Inter, system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); }
    .plan-shell { max-width: 1560px; margin: 18px auto 48px; padding: 0 18px; }
    .plan-topbar {
      display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
      background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 12px 16px; margin-bottom: 14px;
    }
    .plan-grid { display: grid; grid-template-columns: 390px 1fr; gap: 16px; align-items: start; }
    @media (max-width: 1140px) { .plan-grid { grid-template-columns: 1fr; } }
    .p-card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 16px; margin-bottom: 14px; }
    .p-title { font-size: 14px; font-weight: 800; color: var(--text); margin: 0 0 10px; display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    .p-label { display: block; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; margin-bottom: 4px; }
    .p-input, .p-select, .p-textarea {
      width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; background: #fff; color: var(--text);
    }
    .p-textarea { resize: vertical; font-family: inherit; }
    .f-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 10px; }
    .f-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 10px; }
    @media (max-width: 720px) { .f-row, .f-row-3 { grid-template-columns: 1fr; } }
    .btn-p {
      border: 0; border-radius: 8px; padding: 8px 13px; font-size: 12.5px; font-weight: 700; cursor: pointer;
      display: inline-flex; align-items: center; gap: 6px; text-decoration: none; transition: .15s;
    }
    .btn-sm { padding: 5px 9px; font-size: 11.5px; border-radius: 6px; }
    .btn-p:disabled { opacity: .55; cursor: not-allowed; }
    .btn-amber { background: var(--accent); color: #fff; }
    .btn-amber:hover { background: var(--accent-dark); }
    .btn-dark { background: #0f172a; color: #fff; }
    .btn-blue { background: var(--blue); color: #fff; }
    .btn-purple { background: var(--purple); color: #fff; }
    .btn-green { background: var(--green); color: #fff; }
    .btn-outline { background: #fff; color: var(--text); border: 1px solid #cbd5e1; }
    .btn-danger { background: #fee2e2; color: #b91c1c; }
    .cat-item {
      border: 1px solid var(--border); border-radius: 10px; padding: 11px 12px; margin-bottom: 9px; background: #f8fafc;
    }
    .cat-item-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .badge-v { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 800; background: #fef3c7; color: #92400e; }
    .badge-info { background: #dbeafe; color: #1e40af; }
    .badge-ok { background: #d1fae5; color: #065f46; }
    .badge-err { background: #fee2e2; color: #991b1b; }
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

    /* Logo do cliente */
    .logo-upload-box {
      display: flex; align-items: center; gap: 12px; padding: 10px 12px; border: 1px dashed #cbd5e1;
      border-radius: 10px; background: #f8fafc; margin-bottom: 10px;
    }
    .logo-preview-wrap {
      width: 110px; height: 52px; border-radius: 8px; background: #fff; border: 1px solid #e2e8f0;
      display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0;
    }
    .logo-preview-wrap img { max-width: 100%; max-height: 100%; object-fit: contain; padding: 4px; }

    /* Storyboard de Lâminas (16:9) */
    .sb-grid {
      display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px;
    }
    .sb-card {
      border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; background: #fff;
      display: flex; flex-direction: column; transition: .15s;
    }
    .sb-card.is-hidden { opacity: 0.48; border-style: dashed; }
    .sb-preview {
      aspect-ratio: 16 / 9; position: relative; padding: 12px; display: flex; flex-direction: column; justify-content: space-between;
      overflow: hidden; background-size: cover; background-position: center;
    }
    .sb-preview-bar { position: absolute; top: 0; left: 0; right: 0; height: 5px; }
    .sb-num-pill {
      display: inline-flex; align-items: center; gap: 5px; font-family: var(--plan-font-condensed);
      font-size: 10.5px; font-weight: 700; padding: 2px 7px; border-radius: 999px; background: rgba(15,23,42,.75); color: #fff;
    }
    .sb-title-prev {
      font-family: var(--plan-font-heading); font-weight: 800; font-size: 12.5px; line-height: 1.2;
      margin: 6px 0 3px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .sb-sub-prev {
      font-family: var(--plan-font-condensed); font-size: 10.5px; opacity: .88;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .sb-body-prev {
      font-family: var(--plan-font-body); font-size: 10px; opacity: .85; margin-top: 4px;
      display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; white-space: pre-line;
    }
    .sb-thumbs { display: flex; gap: 4px; margin-top: 6px; }
    .sb-thumbs img { width: 34px; height: 22px; object-fit: cover; border-radius: 4px; border: 1px solid rgba(255,255,255,.7); }
    /* Prévia fiel ao slide 16:9 */
    .sb-grid { grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 14px; }
    .sb-preview { padding: 10px 12px; gap: 6px; }
    .sb-top-strip {
      display: flex; align-items: center; justify-content: space-between; gap: 6px;
      margin-top: 2px; min-height: 22px;
    }
    .sb-veh-logo { max-height: 20px; max-width: 74px; object-fit: contain; background: rgba(255,255,255,.92); padding: 2px 5px; border-radius: 4px; }
    .sb-client-badge {
      max-height: 22px; max-width: 78px; object-fit: contain;
      background: #fff; padding: 2px 5px; border-radius: 4px; border: 1px solid rgba(0,0,0,.15);
    }
    .sb-hero-band {
      padding: 6px 8px; border-radius: 5px; font-family: var(--plan-font-heading);
      font-weight: 800; font-size: 11.5px; line-height: 1.15; text-transform: uppercase;
    }
    .sb-cols-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; flex: 1; min-height: 0; }
    .sb-mini-card {
      border-radius: 5px; padding: 5px 6px; font-family: var(--plan-font-body);
      font-size: 8.5px; line-height: 1.25; overflow: hidden; border: 1px solid rgba(148,163,184,.45);
    }
    .sb-mini-table { width: 100%; border-collapse: collapse; font-size: 8px; margin-top: 2px; }
    .sb-mini-table th, .sb-mini-table td { padding: 2px 4px; border: 1px solid rgba(148,163,184,.45); text-align: left; }
    .sb-mini-table th { font-family: var(--plan-font-condensed); font-weight: 700; color: #fff; }
    /* Modo PPT Pronto: palco de lâminas em destaque */
    .sb-grid { grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 18px; }
    @media (max-width: 640px) { .sb-grid { grid-template-columns: 1fr; } }
    .sb-preview { padding: 14px 16px; gap: 8px; cursor: pointer; }
    .sb-top-strip { min-height: 24px; }
    .sb-veh-logo { max-height: 24px; max-width: 88px; }
    .sb-client-badge { max-height: 26px; max-width: 92px; }
    .sb-hero-band { padding: 8px 10px; border-radius: 6px; font-size: 13.5px; line-height: 1.2; }
    .sb-cols-2 { gap: 8px; }
    .sb-mini-card { padding: 7px 8px; font-size: 9.5px; line-height: 1.32; white-space: pre-line; }
    .sb-mini-table { font-size: 9px; }
    .sb-mini-table th, .sb-mini-table td { padding: 3px 5px; }
    .sb-controls { padding: 9px 12px; }
    .sb-controls {
      padding: 8px 10px; background: #f8fafc; border-top: 1px solid #e2e8f0;
      display: flex; align-items: center; justify-content: space-between; gap: 6px; flex-wrap: wrap;
    }

    /* Modais */
    .p-modal-backdrop {
      position: fixed; inset: 0; background: rgba(15,23,42,.55); display: none;
      align-items: center; justify-content: center; padding: 16px; z-index: 9990;
    }
    .p-modal-backdrop.open { display: flex; }
    .p-modal-card {
      background: #fff; border-radius: 14px; max-width: 720px; width: 100%; max-height: 90vh;
      overflow-y: auto; padding: 20px; box-shadow: 0 25px 50px rgba(0,0,0,.28);
    }
    .photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; margin-top: 8px; }
    .photo-tile {
      border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; position: relative; background: #f8fafc;
    }
    .photo-tile img { width: 100%; height: 84px; object-fit: cover; display: block; }
    .photo-tile button {
      position: absolute; top: 4px; right: 4px; background: rgba(185,28,28,.9); color: #fff; border: 0;
      border-radius: 999px; width: 22px; height: 22px; font-weight: 800; cursor: pointer; font-size: 12px;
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
          <span class="portal-user-role">{{ $isAdmin ? 'Administração' : 'Comercial / Planejamento' }}</span>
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
          <button type="button" id="btnToggleProposalsList" class="btn-p btn-blue">Lista de Propostas <span id="proposalsListCountBadge" style="background:rgba(255,255,255,.22);padding:1px 6px;border-radius:99px;font-size:11px;margin-left:4px;">0</span></button>
        <button type="button" id="btnDeleteProposal" class="btn-p btn-danger" style="display:none;">Excluir</button>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:8px;">
        <button type="button" id="btnSaveProposal" class="btn-p btn-amber">Salvar Proposta</button>
        <button type="button" id="btnSendToPlanning" class="btn-p btn-purple">Enviar para o Planejamento</button>
        <a id="btnExportPptxPrices" href="#" class="btn-p btn-dark" style="display:none;">Baixar PPTX</a>
        <a id="btnExportPptxSystem" href="#" class="btn-p btn-outline" style="display:none;">PPTX do Sistema</a>
        <a id="btnExportPptxNoPrices" href="#" class="btn-p btn-outline" style="display:none;">PPTX Sem Valores</a>
        <a id="btnExportPdfPrices" href="#" target="_blank" class="btn-p btn-blue" style="display:none;">Baixar PDF (Com Valores)</a>
        <a id="btnExportPdfNoPrices" href="#" target="_blank" class="btn-p btn-outline" style="display:none;">PDF Sem Valores</a>
        @if ($canCom)
          <button type="button" id="btnConvertToPis" class="btn-p btn-green" style="display:none;">Aprovar &amp; Gerar PI(s)</button>
        @endif
      </div>
    </div>

          <style>
        .plan-shell.is-list-mode .plan-grid,
        .plan-shell.is-list-mode #planningReviewBanner,
        .plan-shell.is-list-mode #convertedPisBanner { display: none !important; }
        .plan-shell.is-list-mode #proposalsListView { display: block !important; }
        .pl-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .pl-table th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); padding: 10px 10px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; white-space: nowrap; }
        .pl-table td { padding: 11px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .pl-table tbody tr:hover { background: #f8fafc; }
        .pl-table tbody tr.is-current { background: #eff6ff; }
        .pl-pill { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
        .pl-pill-gray { background: #f1f5f9; color: #475569; }
        .pl-pill-blue { background: #dbeafe; color: #1d4ed8; }
        .pl-pill-amber { background: #fef3c7; color: #b45309; }
        .pl-pill-green { background: #dcfce7; color: #15803d; }
        .pl-pill-red { background: #fee2e2; color: #b91c1c; }
        .pl-pill-purple { background: #f3e8ff; color: #7e22ce; }
      </style>

      <div id="proposalsListView" class="p-card" style="display:none;">
        <div class="p-title" style="margin-bottom:14px;">
          <div>
            <span style="font-size:16px;">Lista de Propostas Comerciais</span>
            <small id="proposalsListSummary" style="font-weight:600;color:var(--muted);margin-left:8px;"></small>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" id="btnListNewProposal" class="btn-p btn-amber">+ Nova Proposta</button>
            <button type="button" id="btnListBackToEditor" class="btn-p btn-outline">← Voltar ao Editor</button>
          </div>
        </div>

        <div class="f-row-3" style="margin-bottom:14px;">
          <div>
            <label class="p-label" for="propListSearch">Buscar proposta</label>
            <input id="propListSearch" type="text" class="p-input" placeholder="Número, título, cliente, campanha ou executivo..." />
          </div>
          <div>
            <label class="p-label" for="propListStatusFilter">Status</label>
            <select id="propListStatusFilter" class="p-select">
              <option value="">Todos os status</option>
              <option value="draft">Rascunho</option>
              <option value="sent">Enviada</option>
              <option value="approved">Aprovada</option>
              <option value="converted">Convertida em PI</option>
              <option value="rejected">Declinada</option>
            </select>
          </div>
          <div>
            <label class="p-label" for="propListReviewFilter">Revisão de Planejamento</label>
            <select id="propListReviewFilter" class="p-select">
              <option value="">Todos os fluxos</option>
              <option value="none">Direto (Sem Planejamento)</option>
              <option value="pending_review">Aguardando Planejamento</option>
              <option value="approved_by_planning">Aprovada pelo Planejamento</option>
              <option value="returned_to_executive">Ajuste Solicitado</option>
            </select>
          </div>
        </div>

        <div style="overflow-x:auto;border:1px solid #e2e8f0;border-radius:10px;">
          <table class="pl-table">
            <thead>
              <tr>
                <th>Proposta / Data</th>
                <th>Título &amp; Produtos</th>
                <th>Cliente / Executivo</th>
                <th style="text-align:right;">Líquido</th>
                <th>Status / PI</th>
                <th style="text-align:right;">Ações</th>
              </tr>
            </thead>
            <tbody id="proposalsListTbody">
              <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">Carregando propostas...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div id="planningReviewBanner" class="p-card" style="display:none;"></div>
    <div id="convertedPisBanner" class="p-card" style="display:none;background:#ecfdf5;border-color:#6ee7b7;"></div>

    <div class="plan-grid">
      {{-- COLUNA ESQUERDA: CATÁLOGO DE PRODUTOS, PATROCÍNIOS, BLITZ E MÍDIA AVULSA --}}
      <div>
        <div class="p-card">
          <div class="p-title">
            <span>Catálogo de Produtos &amp; Planos</span>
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
            <input id="catSearch" type="text" class="p-input" placeholder="Buscar programa, blitz, avulsa, cota..." />
          </div>

          <div id="catalogList" style="max-height:74vh;overflow-y:auto;padding-right:2px;">
            <div style="color:var(--muted);font-size:13px;">Carregando catálogo...</div>
          </div>
        </div>
      </div>

      {{-- COLUNA DIREITA: DADOS, PRODUTOS E MONTADOR DE LÂMINAS --}}
      <div>
        <div class="p-card">
          <div class="p-title">
            <span>1. Dados Comerciais da Proposta</span>
            <div style="display:flex;gap:6px;align-items:center;">
              <span id="proposalReviewBadge" class="badge-v badge-info">Direto (Sem Planejamento)</span>
              <span id="proposalBadgeStatus" class="badge-v">Rascunho</span>
            </div>
          </div>

          <div class="f-row">
            <div>
              <label class="p-label" for="propTitle">Título da Proposta *</label>
              <input id="propTitle" type="text" class="p-input" placeholder="Ex: Proposta Rádio 104 — Manhã + 12 Blitz + Mídia Avulsa" />
            </div>
            <div>
              <label class="p-label" for="propCampaign">Campanha / Produto do Cliente</label>
              <input id="propCampaign" type="text" class="p-input" placeholder="Ex: Campanha Promocional 2026" />
            </div>
          </div>

          <div class="f-row" style="display:none;">
            <div>
              <label class="p-label" for="propCoverTitle">Título na Capa do PPTX</label>
              <input id="propCoverTitle" type="text" class="p-input" placeholder="Se vazio, usa o Título da Proposta" />
            </div>
            <div>
              <label class="p-label" for="propCoverSubtitle">Subtítulo na Capa do PPTX</label>
              <input id="propCoverSubtitle" type="text" class="p-input" placeholder="Ex: Plano Integrado de Rádio & Ações Promocionais" />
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

          {{-- Upload do Logo do Cliente para a Capa --}}
          <div class="logo-upload-box" style="display:none;">
            <div class="logo-preview-wrap" id="clientLogoPreview">
              <span style="font-size:10px;color:#94a3b8;text-align:center;">Sem logo</span>
            </div>
            <div style="flex:1;min-width:180px;">
              <div style="font-size:12px;font-weight:700;">Logo do Cliente na Capa do PPTX</div>
              <div style="font-size:11px;color:var(--muted);">PNG com fundo transparente ou JPG. Entra automaticamente na capa da proposta.</div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <input type="file" id="inpClientLogo" accept="image/*" style="display:none;" />
              <button type="button" id="btnUploadClientLogo" class="btn-p btn-sm btn-outline">Subir Logo</button>
              <button type="button" id="btnRemoveClientLogo" class="btn-p btn-sm btn-danger" style="display:none;">Remover</button>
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
              <input id="propPeriodLabel" type="text" class="p-input" placeholder="Ex: Março/2026 (1 mês)" />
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

          <div class="f-row-3">
            <div>
              <label class="p-label" for="propPaymentTerms">Condição de Pagamento</label>
              <input id="propPaymentTerms" type="text" class="p-input" value="10 DFQ" />
            </div>
            <div>
              <label class="p-label" for="propDiscount">Desconto / Comissão Global (%)</label>
              <input id="propDiscount" type="number" step="0.01" min="0" max="100" class="p-input" value="0" />
            </div>
            <div style="display:flex;align-items:flex-end;padding-bottom:6px;">
              <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:600;cursor:pointer;">
                <input type="checkbox" id="propShowPricesOnProductSlides" />
                Mostrar valores também em cada produto (senão só no quadro final)
              </label>
            </div>
          </div>

          <div style="display:none;">
            <label class="p-label" for="propBriefing">Objetivo &amp; Estratégia (Opcional — gera lâmina de Briefing)</label>
            <textarea id="propBriefing" rows="2" class="p-textarea" placeholder="Opcional: contexto da campanha, objetivos de alcance e sinergia entre os formatos..."></textarea>
          </div>
        </div>

        <div class="p-card">
          <div class="p-title">
            <span>2. Produtos &amp; Planos Combinados</span>
            <span id="selectedCountLabel" style="font-size:12px;color:var(--muted);">0 produto(s)</span>
          </div>

          <div id="selectedProductsContainer">
            <div style="padding:22px;text-align:center;color:var(--muted);border:1px dashed #cbd5e1;border-radius:10px;font-size:13px;">
              Selecione um ou mais planos no catálogo à esquerda (ex.: Patrocínio Manhã 104 + 12 Blitz + Mídia Avulsa). O sistema junta tudo sem duplicar capa, audiência ou contracapa.
            </div>
          </div>
        </div>

        {{-- CARD 3: MONTADOR DE LÂMINAS (STORYBOARD) --}}
        <div class="p-card">
          <div class="p-title">
            <span>3. Lâminas da Proposta (Estúdio) <small id="storyboardCount" style="font-weight:600;color:var(--muted);margin-left:6px;"></small></span>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" id="btnSyncStoryboard" class="btn-p btn-sm btn-outline" style="display:none;">Sincronizar Textos</button>
              <button type="button" id="btnAddCustomSlide" class="btn-p btn-sm btn-blue" style="display:none;">+ Nova Lâmina Extra</button>
              <label class="btn-p btn-sm btn-outline" style="display:none;" title="Enviar um .pptx para extrair lâminas editáveis">Importar .PPTX <input type="file" id="inputImportPptx" accept=".pptx" style="display:none;" /></label>
              <button type="button" id="btnOpenProposalStudio" class="btn-p btn-sm btn-blue">Abrir no Estúdio</button>
            </div>
          </div>
          <div style="font-size:12px;color:var(--muted);margin-bottom:12px;">
            As lâminas vêm prontas dos planos selecionados no catálogo. Clique em qualquer lâmina ou em <strong>Abrir no Estúdio</strong> para personalizar textos, imagens e ordem somente para esta proposta (sem alterar o plano original).
          </div>

          <div id="storyboardList" class="sb-grid"></div>
        </div>

        <div class="p-card">
          <label class="p-label" for="propGeneralObs">4. Condições Gerais (Proposta &amp; Observações da PI)</label>
          <textarea id="propGeneralObs" rows="2" class="p-textarea" placeholder="Observações comerciais que acompanham a proposta e entram nas observações da PI (não gera lâmina automática no PPTX)..."></textarea>
        </div>

        <div class="tot-bar">
          <div>
            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;">Tabela + Modificadores</div>
            <div style="font-size:16px;font-weight:700;" id="totGrossLabel">R$ 0,00</div>
          </div>
          <div>
            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;">Investimento Líquido Consolidado</div>
            <div style="font-size:22px;font-weight:800;color:#fbbf24;" id="totNetLabel">R$ 0,00</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- MODAL: EDITAR LÂMINA --}}
  <div id="slideEditModal" class="p-modal-backdrop">
    <div class="p-modal-card">
      <div class="p-title" style="margin-bottom:14px;">
        <span id="slideEditModalTitle">Editar Lâmina</span>
        <button type="button" id="btnCloseSlideModal" class="btn-p btn-sm btn-outline">Fechar</button>
      </div>
      <input type="hidden" id="seUid" />

      <div class="f-row">
        <div>
          <label class="p-label" for="seTitle">Título da Lâmina</label>
          <input type="text" id="seTitle" class="p-input" />
        </div>
        <div>
          <label class="p-label" for="seSubtitle">Subtítulo / Faixa</label>
          <input type="text" id="seSubtitle" class="p-input" />
        </div>
      </div>

      <div class="f-row" id="seCustomOptionsRow" style="display:none;">
        <div>
          <label class="p-label" for="seLayout">Layout do Slide</label>
          <select id="seLayout" class="p-select">
            <option value="text_photo">Texto à esquerda + Foto(s) à direita</option>
            <option value="text">Texto em destaque (largura total)</option>
            <option value="gallery">Galeria de Fotos (até 4 fotos)</option>
            <option value="highlight">Card Central de Destaque</option>
          </select>
        </div>
        <div>
          <label class="p-label" for="seVehicleId">Identidade Visual (Emissora)</label>
          <select id="seVehicleId" class="p-select"></select>
        </div>
      </div>

      <div style="margin-bottom:12px;">
        <label class="p-label" for="seBody">Conteúdo / Textos da Lâmina</label>
        <textarea id="seBody" rows="7" class="p-textarea"></textarea>
      </div>

      <div style="margin-bottom:14px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
          <label class="p-label" style="margin:0;">Fotos desta Lâmina</label>
          <div>
            <input type="file" id="inpSlidePhoto" accept="image/*" multiple style="display:none;" />
            <button type="button" id="btnAddSlidePhoto" class="btn-p btn-sm btn-blue">+ Adicionar / Trocar Foto</button>
          </div>
        </div>
        <div id="sePhotosGrid" class="photo-grid"></div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:10px;border-top:1px solid #e2e8f0;">
        <button type="button" id="btnCancelSlideModal" class="btn-p btn-outline">Cancelar</button>
        <button type="button" id="btnSaveSlideModal" class="btn-p btn-amber">Aplicar na Lâmina</button>
      </div>
    </div>
  </div>

  {{-- MODAL: ENVIAR PARA O PLANEJAMENTO --}}
  <div id="sendPlanningModal" class="p-modal-backdrop">
    <div class="p-modal-card" style="max-width:540px;">
      <div class="p-title" style="margin-bottom:10px;">
        <span>Enviar Proposta para o Planejamento</span>
        <button type="button" id="btnCloseSendModal" class="btn-p btn-sm btn-outline">Fechar</button>
      </div>
      <p style="font-size:13px;color:var(--muted);margin:0 0 12px;">
        A proposta será salva e colocada na aba <strong>Esperando Aprovação</strong> do Planejamento. Você pode deixar um recado com ajustes desejados, prazo ou observações para a equipe.
      </p>
      <div style="margin-bottom:14px;">
        <label class="p-label" for="execRequestNotes">Recado / Briefing para o Planejamento (opcional)</label>
        <textarea id="execRequestNotes" rows="4" class="p-textarea" placeholder="Ex: Cliente quer reforço na capa com foco no Dia das Mães e validar se podemos incluir bônus de chamadas..."></textarea>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" id="btnCancelSendModal" class="btn-p btn-outline">Cancelar</button>
        <button type="button" id="btnConfirmSendPlanning" class="btn-p btn-purple">Salvar e Enviar para Aprovação</button>
      </div>
    </div>
  </div>

  <div id="planToast" class="toast-box"></div>

  <script>
    window.PLAN_CFG = {
      userId: {{ (int) $user->id }},
      initialProposalId: {{ $initialProposalId ? (int) $initialProposalId : 'null' }},
      routes: {
        bootstrap: "{{ route('portal.planning.api.bootstrap') }}",
        save: "{{ route('portal.planning.api.save') }}",
        deleteBase: "{{ url('/api/portal/planejamento/propostas') }}",
        pptxBase: "{{ url('/planejamento/propostas') }}",
        convertBase: "{{ url('/api/portal/planejamento/propostas') }}",
        sendReviewBase: "{{ url('/api/portal/planejamento/propostas') }}",
        uploadAsset: "{{ route('portal.planning.api.upload_asset') }}",
      }
    };
  </script>
  <script>window.PLAN_STUDIO_URL = "{{ route('portal.planning.studio') }}";</script>
<script src="{{ asset('js/pi-planning.js') }}?v=clean_studio_1797092551"></script>
</body>
</html>