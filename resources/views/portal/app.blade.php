<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Gerador de PI — Rede Pampa</title>
  <link rel="stylesheet" href="{{ asset('css/pi-portal.css?v=1797016191') }}?v=1796923460" />
  @include('portal.partials.pwa-head')
<!-- pi-cal-editor-fixed-css -->
<style id="pi-cal-editor-fixed-css">
  #edLinhasContainer .cal-batch-bar {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 8px 10px !important;
    margin: 10px 0 8px !important;
    padding: 6px 10px !important;
    background: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 8px !important;
    box-sizing: border-box !important;
  }
  #edLinhasContainer .cal-batch-qty-wrap {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    color: #475569 !important;
  }
  #edLinhasContainer .cal-batch-qty-wrap label {
    margin: 0 !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    color: #475569 !important;
    white-space: nowrap !important;
  }
  #edLinhasContainer .cal-batch-qty-input {
    width: 46px !important;
    min-width: 46px !important;
    max-width: 46px !important;
    height: 26px !important;
    padding: 2px 6px !important;
    margin: 0 !important;
    text-align: center !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    box-sizing: border-box !important;
  }
  #edLinhasContainer .cal-batch-actions {
    display: inline-flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 5px !important;
  }
  #edLinhasContainer .cal-batch-btn {
    appearance: none !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 4px 9px !important;
    margin: 0 !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    line-height: 1.2 !important;
    color: #334155 !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    cursor: pointer !important;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease !important;
  }
  #edLinhasContainer .cal-batch-btn:hover {
    background: #eff6ff !important;
    border-color: #93c5fd !important;
    color: #1d4ed8 !important;
  }
  #edLinhasContainer .cal-batch-btn.is-clear {
    background: #fef2f2 !important;
    border-color: #fecaca !important;
    color: #b91c1c !important;
  }
  #edLinhasContainer .cal-batch-btn.is-clear:hover {
    background: #fee2e2 !important;
    border-color: #fca5a5 !important;
  }
  #edLinhasContainer .cal-batch-meta {
    margin-left: auto !important;
    font-size: 11.5px !important;
    color: #475569 !important;
    white-space: nowrap !important;
  }

  /* Grade de dias compacta em 2 linhas (16 colunas = 16 + 15) */
  #edLinhasContainer .cal-editor-grid {
    display: grid !important;
    grid-template-columns: repeat(16, minmax(0, 1fr)) !important;
    gap: 4px !important;
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    overflow: hidden !important;
  }
  #edLinhasContainer .cal-editor-grid > * {
    min-width: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    background: #ffffff !important;
    border: 1px solid #dbe2ea !important;
    border-radius: 6px !important;
    overflow: hidden !important;
    box-sizing: border-box !important;
  }
  #edLinhasContainer .cal-editor-grid > * > button {
    appearance: none !important;
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 3px 2px !important;
    border: 0 !important;
    border-bottom: 1px solid #e2e8f0 !important;
    border-radius: 0 !important;
    background: #f8fafc !important;
    color: #334155 !important;
    font-size: 10px !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
    letter-spacing: -0.2px !important;
    white-space: nowrap !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 2px !important;
    cursor: pointer !important;
    box-sizing: border-box !important;
  }
  #edLinhasContainer .cal-editor-grid > * > button * {
    color: inherit !important;
    font-size: inherit !important;
    line-height: inherit !important;
  }
  #edLinhasContainer .cal-editor-grid > * > input {
    appearance: none !important;
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    height: 22px !important;
    margin: 0 !important;
    padding: 0 2px !important;
    border: 0 !important;
    border-radius: 0 !important;
    outline: none !important;
    box-shadow: none !important;
    background: #ffffff !important;
    color: #0f172a !important;
    text-align: center !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    box-sizing: border-box !important;
  }
  #edLinhasContainer .cal-editor-grid > * > input::placeholder {
    color: #94a3b8 !important;
    font-weight: 500 !important;
  }

  /* Fim de semana (inativo) */
  #edLinhasContainer .cal-editor-grid > :is(.is-weekend, .weekend, .is-wknd, .wknd, .cal-day-weekend, :has(> button:is(.is-weekend, .weekend, .is-wknd, .wknd))) {
    border-color: #fcd34d !important;
    background: #fffbeb !important;
  }
  #edLinhasContainer .cal-editor-grid > :is(.is-weekend, .weekend, .is-wknd, .wknd, .cal-day-weekend, :has(> button:is(.is-weekend, .weekend, .is-wknd, .wknd))) > button {
    background: #fef3c7 !important;
    border-bottom-color: #fde68a !important;
    color: #92400e !important;
  }
  #edLinhasContainer .cal-editor-grid > :is(.is-weekend, .weekend, .is-wknd, .wknd, .cal-day-weekend, :has(> button:is(.is-weekend, .weekend, .is-wknd, .wknd))) > input {
    background: #fffbeb !important;
  }

  /* Dia ativo (sobrescreve fim de semana) */
  #edLinhasContainer .cal-editor-grid > :is(.is-active, .active, .is-selected, .selected, .has-qty, .is-filled, .cal-day-active, :has(> button:is(.is-active, .active, .is-selected, .selected))) {
    border-color: #2563eb !important;
    background: #ffffff !important;
  }
  #edLinhasContainer .cal-editor-grid > :is(.is-active, .active, .is-selected, .selected, .has-qty, .is-filled, .cal-day-active, :has(> button:is(.is-active, .active, .is-selected, .selected))) > button {
    background: #2563eb !important;
    border-bottom-color: #1d4ed8 !important;
    color: #ffffff !important;
  }
  #edLinhasContainer .cal-editor-grid > :is(.is-active, .active, .is-selected, .selected, .has-qty, .is-filled, .cal-day-active, :has(> button:is(.is-active, .active, .is-selected, .selected))) > input {
    background: #ffffff !important;
    color: #1d4ed8 !important;
  }

  @media (max-width: 1024px) {
    #edLinhasContainer .cal-editor-grid {
      grid-template-columns: repeat(11, minmax(0, 1fr)) !important;
    }
  }
  @media (max-width: 680px) {
    #edLinhasContainer .cal-editor-grid {
      grid-template-columns: repeat(7, minmax(0, 1fr)) !important;
    }
  }
</style>
<!-- /pi-cal-editor-fixed-css -->
</head>
<body>
@php
    $isAdmin = $portalPayload['user']['isAdmin'];
@endphp

  @include('portal.partials.menu-v2-styles')
<header class="portal-header-v2 no-print">
  @include('portal.partials.topbar-main', ['activeModule' => 'pi'])

  <div class="portal-subbar" id="piSubbar">
    <div class="portal-subbar-inner">
      <nav class="portal-subtabs" id="piSubtabsNav" aria-label="Submenu de PI">
          <button type="button" class="btn btn-tab active portal-subtab-btn" data-tab="editor">Editor de PI</button>
          <button type="button" class="btn btn-tab portal-subtab-btn" data-tab="veiculos">Veículos</button>
          <button type="button" class="btn btn-tab portal-subtab-btn" data-tab="clientes">Clientes</button>
          <button type="button" class="btn btn-tab portal-subtab-btn" data-tab="agencias">Agências</button>
          <button type="button" class="btn btn-tab portal-subtab-btn" data-tab="aproveitamentos">Aproveitamento Comercial</button>
          <button type="button" class="btn btn-tab portal-subtab-btn" data-tab="historico">Histórico de PIs</button>
      </nav>

      <div class="portal-pi-actions">
        <button type="button" id="btnIrPrevia" class="btn btn-tab portal-act-btn">Prévia ↓</button>
        <button type="button" id="btnNovaPi" class="btn btn-tab portal-act-btn">+ Nova PI</button>
        <button type="button" id="btnSalvarPi" class="btn btn-success portal-act-btn">Salvar PI</button>
        <a id="btnPdfServidor" href="#" target="_blank" class="btn btn-tab portal-act-btn hidden">PDF Oficial</a>
        <button type="button" id="btnImprimir" class="btn btn-primary portal-act-btn">Imprimir / Salvar PDF</button>
      </div>
    </div>
  </div>
</header>

  <main class="main-wrap">

    <section id="tab-editor" class="tab-panel active">
      <div class="editor-split">

        <div class="editor-left no-print">

          
<style>
  .pi-admin-tabs-card {
    grid-column: 1 / -1;
    background: #fff;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 14px;
    padding: 16px 18px 18px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
  }
  .pi-admin-tabs-wrap {
    display: flex;
    justify-content: center;
    margin-bottom: 16px;
  }
  .pi-admin-tabs-bar {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 4px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  }
  .pi-admin-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border: 1px solid transparent;
    background: transparent;
    color: #64748b;
    font-size: 12.5px;
    font-weight: 600;
    padding: 7px 14px;
    border-radius: 9px;
    cursor: pointer;
    transition: all .15s ease;
    white-space: nowrap;
  }
  .pi-admin-tab-btn:hover {
    color: #0f172a;
    background: rgba(255, 255, 255, 0.6);
  }
  .pi-admin-tab-btn.active {
    background: #ffffff;
    color: #d97706;
    border-color: rgba(226, 232, 240, 0.9);
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
  }
  .pi-admin-tab-btn svg {
    width: 15px;
    height: 15px;
    flex-shrink: 0;
  }
  .pi-admin-pane.hidden {
    display: none !important;
  }
</style>

<div class="pi-admin-tabs-card">
  <div class="pi-admin-tabs-wrap">
    <div class="pi-admin-tabs-bar" role="tablist" aria-label="Etapas do Pedido de Inserção">
      <button type="button" class="pi-admin-tab-btn active" data-pi-tab="veiculo" role="tab" aria-selected="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5l16.5-4.125M12 6.75c-2.708 0-5.363.224-7.948.655C2.999 7.58 2.25 8.507 2.25 9.574v9.176A2.25 2.25 0 004.5 21h15a2.25 2.25 0 002.25-2.25V9.574c0-1.067-.75-1.994-1.802-2.169A48.329 48.329 0 0012 6.75z"/></svg>
        <span>Veículo &amp; Logo</span>
      </button>

      <button type="button" class="pi-admin-tab-btn" data-pi-tab="identificacao" role="tab" aria-selected="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
        <span>Identificação da PI &amp; Período</span>
      </button>

      <button type="button" class="pi-admin-tab-btn" data-pi-tab="modalidade" role="tab" aria-selected="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21"/></svg>
        <span>Modalidade Comercial</span>
      </button>

      <button type="button" class="pi-admin-tab-btn" data-pi-tab="cliente" role="tab" aria-selected="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
        <span>Cliente</span>
      </button>
      <button type="button" class="pi-admin-tab-btn" data-pi-tab="grade" role="tab" aria-selected="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
        <span>Grade de Inserções</span>
      </button>

      <button type="button" class="pi-admin-tab-btn" data-pi-tab="financeiro" role="tab" aria-selected="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.072 60.072 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
        <span>Financeiro &amp; Assinaturas</span>
      </button>
    </div>
  </div>

  <div class="pi-admin-pane" data-pi-pane="veiculo">
<div class="card-header">
              <div style="display:flex; align-items:center; gap:6px;">
                <span class="card-title">1. Veículo &amp; Logo</span>
                @if (! $isAdmin)
                  <span class="badge">Cadastro Admin</span>
                @endif
              </div>
              <select id="edSelectVeiculo" style="padding:5px 8px; border-radius:6px; border:1px solid var(--border); font-size:12px;"></select>
            </div>
            <div class="grid grid-2">
              <div class="field"><label for="edVeiNome">Nome do Veículo</label><input id="edVeiNome" type="text" @disabled(! $isAdmin) /></div>
              <div class="field"><label for="edVeiSigla">Logo Texto</label><input id="edVeiSigla" type="text" @disabled(! $isAdmin) /></div>
              <div class="field"><label for="edVeiGrupo">Grupo / Vertical</label><input id="edVeiGrupo" type="text" list="gruposVeiculosList" placeholder="Ex: Jornal, Digital, Rádio..." @disabled(! $isAdmin) /></div>
              <div class="field"><label for="edVeiEmpresa">Empresa / Grupo</label><input id="edVeiEmpresa" type="text" @disabled(! $isAdmin) /></div>
              <div class="field span-2"><label for="edVeiEndereco">Endereço</label><input id="edVeiEndereco" type="text" @disabled(! $isAdmin) /></div>
            </div>
            <div class="grid-loc" style="margin-top:10px;">
              <div class="field"><label for="edVeiCep">CEP</label><input id="edVeiCep" type="text" maxlength="9" placeholder="00000-000" @disabled(! $isAdmin) /></div>
              <div class="field"><label for="edVeiCidade">Cidade</label><input id="edVeiCidade" type="text" @disabled(! $isAdmin) /></div>
              <div class="field"><label for="edVeiUf">Estado (UF)</label><select id="edVeiUf" class="uf-select" @disabled(! $isAdmin)></select></div>
            </div>
            <div class="grid grid-2" style="margin-top:10px;">
              <div class="field span-2"><label for="edVeiFone">Telefone</label><input id="edVeiFone" type="text" @disabled(! $isAdmin) /></div>
            </div>
            <div class="logo-bar">
              <img id="edLogoThumb" class="logo-thumb hidden" alt="Logo" />
              <span id="edLogoEmpty" style="font-size:11.5px; color:var(--text-muted);">Usando logo em texto</span>
              <div style="display:flex; flex-wrap:wrap; gap:6px; margin-left:auto; align-items:center;">
                <input id="edLogoFile" type="file" accept="image/png,image/jpeg,image/svg+xml,image/webp" class="hidden" />
                @if ($isAdmin)
                  <button type="button" id="btnEdUploadLogo" class="btn btn-sm btn-outline">Subir Logo</button>
                @endif
                <select id="edLogoModo" style="padding:4px 7px; border-radius:6px; border:1px solid var(--border); font-size:11.5px;" @disabled(! $isAdmin)>
                  <option value="imagem">Só Imagem</option>
                  <option value="imagem_texto">Imagem + Texto</option>
                  <option value="texto">Só Texto</option>
                </select>
                @if ($isAdmin)
                  <button type="button" id="btnEdRemoverLogo" class="btn btn-sm btn-danger hidden">Remover</button>
                @endif
              </div>
            </div>
  </div>

  <div class="pi-admin-pane hidden" data-pi-pane="identificacao">
<div class="card-header">
              <span class="card-title">2. Identificação da PI &amp; Período</span>
            </div>
            <div class="grid grid-3">
              <div class="field">
                <label for="edSequencial">Sequencial</label>
                <input id="edSequencial" type="number" min="1" step="1" />
              </div>
              <div class="field span-2">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:3px;">
                  <label for="edNumero" style="margin:0;">Número da PI</label>
                  <label class="check-inline">
                    <input id="edManualNumero" type="checkbox" />
                    <span>Editar manualmente</span>
                  </label>
                </div>
                <input id="edNumero" type="text" readonly />
                <div id="edPiBreakdown" class="pi-breakdown"></div>
              </div>
              <div class="field">
                <label for="edMes">Mês</label>
                <select id="edMes">
                  <option value="1">Janeiro</option><option value="2">Fevereiro</option><option value="3">Março</option>
                  <option value="4">Abril</option><option value="5">Maio</option><option value="6">Junho</option>
                  <option value="7">Julho</option><option value="8">Agosto</option><option value="9">Setembro</option>
                  <option value="10">Outubro</option><option value="11">Novembro</option><option value="12">Dezembro</option>
                </select>
              </div>
              <div class="field">
                <label for="edAno">Ano</label>
                <input id="edAno" type="number" min="2020" max="2099" />
              </div>
              <div class="field">
                <label for="edEmissao">Data Emissão</label>
                <input id="edEmissao" type="date" />
              </div>
              <div class="field">
                <label for="edCampanha">Campanha</label>
                <input id="edCampanha" type="text" />
              </div>
                            <div class="field">
                <label for="edProduto">Produto</label>
                <input id="edProduto" type="text" />
              </div>
              <div class="field">
                <label for="edTipoFaturamento">Tipo de Faturamento</label>
                <select id="edTipoFaturamento">
                  @foreach (\App\Models\InvoicingType::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get() as $invType)
                    <option value="{{ $invType->id }}">{{ $invType->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field">
                <label for="edInicio">Início</label>
                <input id="edInicio" type="date" />
              </div>
              <div class="field">
                <label for="edTermino">Término</label>
                <input id="edTermino" type="date" />
              </div>
            </div>
  </div>

  <div class="pi-admin-pane hidden" data-pi-pane="modalidade">
<div class="card-header">
              <span class="card-title">3. Modalidade Comercial</span>
              <div class="segmented">
                <button type="button" id="btnModDireto" class="active">Direto</button>
                <button type="button" id="btnModAgencia">Com Agência</button>
              </div>
            </div>
            <div id="edBlocoAgencia" class="hidden">
              <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                <select id="edSelectAgencia" style="flex:1; padding:6px 8px; border-radius:6px; border:1px solid var(--border); font-size:12px;"></select>
                <button type="button" id="btnEdSalvarAgencia" class="btn btn-sm btn-outline">+ Salvar Agência</button>
              </div>
              <div class="grid grid-2">
                <div class="field span-2"><label for="edAgRazao">Razão Social da Agência</label><input id="edAgRazao" type="text" /></div>
                <div class="field"><label for="edAgCnpj">CNPJ</label><input id="edAgCnpj" type="text" maxlength="18" /></div>
                <div class="field"><label for="edAgFone">Fone</label><input id="edAgFone" type="text" maxlength="16" /></div>
                <div class="field span-2"><label for="edAgEndereco">Endereço</label><input id="edAgEndereco" type="text" /></div>
              </div>
              <div class="grid-loc" style="margin-top:10px;">
                <div class="field"><label for="edAgCep">CEP</label><input id="edAgCep" type="text" maxlength="9" placeholder="00000-000" /></div>
                <div class="field"><label for="edAgCidade">Cidade</label><input id="edAgCidade" type="text" /></div>
                <div class="field"><label for="edAgUf">Estado (UF)</label><select id="edAgUf" class="uf-select"></select></div>
              </div>
            </div>
            <div id="edMsgDireto" style="font-size:11.5px; color:var(--text-muted);">
              Venda direta sem intermediação de agência (desconto padrão zerado, editável na seção 6).
            </div>
  </div>

  <div class="pi-admin-pane hidden" data-pi-pane="cliente">
<div class="card-header">
              <div style="display:flex; align-items:center; gap:6px;">
                <span class="card-title">4. Cliente</span>
                <span id="edCliCodigoBadge" class="badge">#00</span>
              </div>
              <div style="display:flex; gap:6px; align-items:center;">
                <select id="edSelectCliente" style="max-width:210px; padding:5px 8px; border-radius:6px; border:1px solid var(--border); font-size:12px;"></select>
                <button type="button" id="btnEdSalvarCliente" class="btn btn-sm btn-outline">+ Salvar</button>
              </div>
            </div>

            <div style="margin-bottom:10px;">
              <div class="segmented">
                <button type="button" id="btnEdPJ" class="active">Pessoa Jurídica (CNPJ)</button>
                <button type="button" id="btnEdPF">Pessoa Física (CPF)</button>
              </div>
            </div>

            <div class="grid grid-2">
              <div class="field span-2">
                <label for="edCliNome" id="lblEdCliNome">Nome da Empresa</label>
                <input id="edCliNome" type="text" />
              </div>
              <div class="field span-2" id="wrapEdCliRazao">
                <label for="edCliRazao">Razão Social</label>
                <input id="edCliRazao" type="text" />
              </div>
              <div class="field span-2" id="wrapEdCliCnpj">
                <label for="edCliCnpj">CNPJ</label>
                <input id="edCliCnpj" type="text" maxlength="18" placeholder="00.000.000/0000-00" />
              </div>
              <div class="field hidden" id="wrapEdCliCpf">
                <label for="edCliCpf">CPF</label>
                <input id="edCliCpf" type="text" maxlength="14" placeholder="000.000.000-00" />
              </div>
              <div class="field hidden" id="wrapEdCliNasc">
                <label for="edCliNasc">Data de Nascimento</label>
                <input id="edCliNasc" type="date" />
              </div>
              <div class="field span-2">
                <label for="edCliEndereco">Endereço</label>
                <input id="edCliEndereco" type="text" />
              </div>
            </div>
            <div class="grid-loc" style="margin-top:10px;">
              <div class="field"><label for="edCliCep">CEP</label><input id="edCliCep" type="text" maxlength="9" placeholder="00000-000" /></div>
              <div class="field"><label for="edCliCidade">Cidade</label><input id="edCliCidade" type="text" /></div>
              <div class="field"><label for="edCliUf">Estado (UF)</label><select id="edCliUf" class="uf-select"></select></div>
            </div>
            <div class="grid grid-2" style="margin-top:10px;">
              <div class="field"><label for="edCliEmailNf">E-mail Entrega NF/F</label><input id="edCliEmailNf" type="text" /></div>
              <div class="field"><label for="edCliEmailCob">E-mail Cobrança</label><input id="edCliEmailCob" type="text" /></div>
            </div>
  </div>

  <div class="pi-admin-pane hidden" data-pi-pane="grade">
<div class="card card-full">
            <div class="card-header">
              <div>
                <span class="card-title">5. Grade de Inserções</span>
                <div id="edLinhasSubtitulo" class="card-subtitle">Clique nos dias abaixo ou direto na folha abaixo</div>
              </div>
              <div style="display:flex; align-items:center; gap:8px;">
                <span id="edTotalInsercoesBadge" class="badge">Total: 0 inserções</span>
                <button type="button" id="btnAddLinha" class="btn btn-sm btn-primary">+ Adicionar Linha de Peça</button>
              </div>
            </div>
            <div id="edLinhasContainer"></div>
          </div>
  </div>

  <div class="pi-admin-pane hidden" data-pi-pane="financeiro">
          <div class="card card-full">
            <div class="card-header">
              <span class="card-title">6. Financeiro &amp; Assinaturas</span>
            </div>
            <div class="grid grid-3">
              <div class="field"><label for="edPrazo">Prazo de Pagamento</label><input id="edPrazo" type="text" /></div>
              <div class="field"><label for="edVencimento">Vencimento</label><input id="edVencimento" type="date" /></div>
              <div class="field"><label for="edDescontoPadrao">Desconto Padrão (%)</label><input id="edDescontoPadrao" type="number" min="0" max="100" step="0.01" /></div>
              <div class="field"><label for="edMidia">Mídia / Vendedor</label><input id="edMidia" type="text" /></div>
              <div class="field"><label for="edContatoCliente">Contato Cliente</label><input id="edContatoCliente" type="text" /></div>
              <div class="field" style="display:flex; flex-direction:column; justify-content:flex-end;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; background:#f8fafc; font-weight:600; color:#0f172a; margin:0; min-height:38px;">
                  <input id="edExibirSomenteBruto" type="checkbox" style="width:16px; height:16px; margin:0; flex-shrink:0; cursor:pointer;" />
                  <span style="font-size:12px; line-height:1.25;">Exibir somente Valor Bruto na PI<br><small style="font-weight:400; color:#64748b;">Oculta desconto e líquido no documento</small></span>
                </label>
              </div>
            </div>
            <div class="field" style="margin-top:10px;">
              <label for="edObs">Observações da PI</label>
              <textarea id="edObs" rows="3" placeholder="Digite observações comerciais, condições de faturamento ou instruções de veiculação..." style="display:block; width:100%; min-height:78px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; background:#ffffff; color:#0f172a; font-family:inherit; font-size:13px; line-height:1.4; resize:vertical;"></textarea>
            </div>
          </div>
  </div>
</div>

<script>
(function () {
  const tabBtns = document.querySelectorAll('.pi-admin-tab-btn');
  const tabPanes = document.querySelectorAll('.pi-admin-pane');

  tabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = btn.getAttribute('data-pi-tab');
      tabBtns.forEach(function (b) {
        const isActive = b === btn;
        b.classList.toggle('active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });
      tabPanes.forEach(function (pane) {
        pane.classList.toggle('hidden', pane.getAttribute('data-pi-pane') !== target);
      });
    });
  });
})();
</script>


        </div>

        <div id="previewSection" class="editor-right">
          <div class="preview-toolbar no-print">
            <span class="card-title">Pré-visualização da Folha A4 Paisagem (clique nos dias para marcar X)</span>
            <div style="display:flex; align-items:center; gap:6px;">
              <button type="button" id="btnZoomOut" class="btn btn-sm btn-outline">-</button>
              <span id="zoomLabel" style="font-size:11.5px; font-weight:700; min-width:44px; text-align:center;">100%</span>
              <button type="button" id="btnZoomIn" class="btn btn-sm btn-outline">+</button>
              <button type="button" id="btnZoomFit" class="btn btn-sm btn-outline">Ajustar</button>
            </div>
          </div>

          <div id="previewViewport" class="preview-viewport">
            <div id="previewScaleWrap" class="preview-scale-wrap">
              <div id="piSheet" class="pi-sheet"></div>
            </div>
          </div>
        </div>

      </div>
    </section>

    @if ($isAdmin)
    <section id="tab-veiculos" class="tab-panel no-print">
      <div class="card">
        <div class="card-header">
          <span class="card-title" id="veiFormTitle">Cadastrar Veículo</span>
          <button type="button" id="btnVeiLimpar" class="btn btn-sm btn-outline">Limpar</button>
        </div>
        <form id="formVeiculo">
          <input type="hidden" id="fvId" />
          <input type="hidden" id="fvLogoData" />
          <div class="grid grid-4">
            <div class="field"><label for="fvNome">Nome do Veículo *</label><input id="fvNome" type="text" required /></div>
            <div class="field"><label for="fvSigla">Logo Texto *</label><input id="fvSigla" type="text" required /></div>
            <div class="field"><label for="fvGrupo">Grupo / Vertical</label><input id="fvGrupo" type="text" list="gruposVeiculosList" placeholder="Ex: Jornal, Digital, Rádio..." /></div>
            <div class="field"><label for="fvEmpresa">Empresa / Grupo</label><input id="fvEmpresa" type="text" /></div>
            <div class="field span-3"><label for="fvEndereco">Endereço</label><input id="fvEndereco" type="text" /></div>
            <div class="field"><label for="fvFone">Telefone</label><input id="fvFone" type="text" /></div>
            <div class="field"><label for="fvCep">CEP</label><input id="fvCep" type="text" maxlength="9" placeholder="00000-000" /></div>
            <div class="field span-2"><label for="fvCidade">Cidade</label><input id="fvCidade" type="text" /></div>
            <div class="field"><label for="fvUf">Estado (UF)</label><select id="fvUf" class="uf-select"></select></div>
          </div>
          <div class="logo-bar">
            <img id="fvLogoThumb" class="logo-thumb hidden" alt="Logo" />
            <span id="fvLogoEmpty" style="font-size:11.5px; color:var(--text-muted);">PNG, JPG, SVG ou WebP (redimensionado para até 420px)</span>
            <div style="display:flex; gap:6px; margin-left:auto; align-items:center;">
              <input id="fvLogoFile" type="file" accept="image/png,image/jpeg,image/svg+xml,image/webp" class="hidden" />
              <button type="button" id="btnFvUpload" class="btn btn-sm btn-outline">Subir Imagem</button>
              <select id="fvLogoModo" style="padding:4px 7px; border-radius:6px; border:1px solid var(--border); font-size:11.5px;">
                <option value="imagem">Só Imagem</option>
                <option value="imagem_texto">Imagem + Texto</option>
                <option value="texto">Só Texto</option>
              </select>
              <button type="button" id="btnFvRemoverLogo" class="btn btn-sm btn-danger hidden">Remover Logo</button>
            </div>
          </div>
          <div style="margin-top:12px; display:flex; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">Salvar Veículo</button>
          </div>
        </form>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">Veículos Cadastrados</span></div>
        <div style="overflow-x:auto;">
          <table class="list-table">
            <thead>
              <tr><th>Logo</th><th>Veículo</th><th>Grupo / Vertical</th><th>Empresa</th><th>Endereço / Fone</th><th class="tr">Ações</th></tr>
            </thead>
            <tbody id="tbodyVeiculos"></tbody>
          </table>
        </div>
      </div>
    </section>
    @endif

    <section id="tab-clientes" class="tab-panel no-print">
      <div class="card">
        <div class="card-header">
          <div style="display:flex; align-items:center; gap:8px;">
            <span class="card-title" id="cliFormTitle">Cadastrar Cliente</span>
            <span id="cliNextBadge" class="badge">Próximo ID: #01</span>
          </div>
          <button type="button" id="btnCliLimpar" class="btn btn-sm btn-outline">Limpar</button>
        </div>
        <form id="formCliente">
          <input type="hidden" id="fcId" />
          <div style="margin-bottom:10px;">
            <div class="segmented">
              <button type="button" id="btnFcPJ" class="active">Pessoa Jurídica (CNPJ)</button>
              <button type="button" id="btnFcPF">Pessoa Física (CPF)</button>
            </div>
          </div>
          <div class="grid grid-4">
            <div class="field span-2"><label for="fcNome" id="lblFcNome">Nome da Empresa *</label><input id="fcNome" type="text" required /></div>
            <div class="field span-2" id="wrapFcCnpj"><label for="fcCnpj">CNPJ</label><input id="fcCnpj" type="text" maxlength="18" /></div>
            <div class="field hidden" id="wrapFcCpf"><label for="fcCpf">CPF</label><input id="fcCpf" type="text" maxlength="14" /></div>
            <div class="field hidden" id="wrapFcNasc"><label for="fcNasc">Data de Nascimento</label><input id="fcNasc" type="date" /></div>
            <div class="field span-4" id="wrapFcRazao"><label for="fcRazao">Razão Social</label><input id="fcRazao" type="text" /></div>
            <div class="field span-4"><label for="fcEndereco">Endereço</label><input id="fcEndereco" type="text" /></div>
            <div class="field"><label for="fcCep">CEP</label><input id="fcCep" type="text" maxlength="9" placeholder="00000-000" /></div>
            <div class="field span-2"><label for="fcCidade">Cidade</label><input id="fcCidade" type="text" /></div>
            <div class="field"><label for="fcUf">Estado (UF)</label><select id="fcUf" class="uf-select"></select></div>
            <div class="field span-2"><label for="fcEmailNf">E-mail NF/F</label><input id="fcEmailNf" type="text" /></div>
            <div class="field span-2"><label for="fcEmailCob">E-mail Cobrança</label><input id="fcEmailCob" type="text" /></div>
          </div>
          <div style="margin-top:12px; display:flex; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">Salvar Cliente</button>
          </div>
        </form>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">Clientes Cadastrados</span></div>
        <div style="overflow-x:auto;">
          <table class="list-table">
            <thead>
              <tr><th>ID</th><th>Cliente</th><th>Tipo / Documento</th><th>CEP / Cidade / UF</th><th>E-mail</th><th class="tr">Ações</th></tr>
            </thead>
            <tbody id="tbodyClientes"></tbody>
          </table>
        </div>
      </div>
    </section>

    <section id="tab-agencias" class="tab-panel no-print">
      <div class="card">
        <div class="card-header">
          <span class="card-title" id="agFormTitle">Cadastrar Agência</span>
          <button type="button" id="btnAgLimpar" class="btn btn-sm btn-outline">Limpar</button>
        </div>
        <form id="formAgencia">
          <input type="hidden" id="faId" />
          <div class="grid grid-4">
            <div class="field span-2"><label for="faRazao">Razão Social *</label><input id="faRazao" type="text" required /></div>
          <div class="field">
            <label for="agFantasia">Nome Fantasia</label>
            <input id="agFantasia" type="text" placeholder="Ex: Matriz" />
          </div>
            <div class="field"><label for="faCnpj">CNPJ</label><input id="faCnpj" type="text" maxlength="18" /></div>
            <div class="field"><label for="faFone">Fone</label><input id="faFone" type="text" maxlength="16" /></div>
            <div class="field span-3"><label for="faEndereco">Endereço</label><input id="faEndereco" type="text" /></div>
            <div class="field"><label for="faDesconto">Desconto Padrão (%)</label><input id="faDesconto" type="number" min="0" max="100" step="0.01" value="20" /></div>
            <div class="field"><label for="faCep">CEP</label><input id="faCep" type="text" maxlength="9" placeholder="00000-000" /></div>
            <div class="field span-2"><label for="faCidade">Cidade</label><input id="faCidade" type="text" /></div>
            <div class="field"><label for="faUf">Estado (UF)</label><select id="faUf" class="uf-select"></select></div>
          </div>
          <div style="margin-top:12px; display:flex; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">Salvar Agência</button>
          </div>
        </form>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">Agências Cadastradas</span></div>
        <div style="overflow-x:auto;">
          <table class="list-table">
            <thead>
              <tr><th>Razão Social</th><th>CNPJ</th><th>Endereço / Cidade</th><th>Fone</th><th>Desconto</th><th class="tr">Ações</th></tr>
            </thead>
            <tbody id="tbodyAgencias"></tbody>
          </table>
        </div>
      </div>
    </section>

    @if ($isAdmin)
    <section id="tab-aproveitamentos" class="tab-panel no-print">
      <div class="card">
        <div class="card-header">
          <span class="card-title" id="apFormTitle">Cadastrar Aproveitamento Comercial</span>
          <button type="button" id="btnApLimpar" class="btn btn-sm btn-outline">Limpar</button>
        </div>
        <form id="formAproveitamento">
          <input type="hidden" id="fapId" />
          <div class="grid grid-4">
            <div class="field"><label for="fapNome">Nome / Medida *</label><input id="fapNome" type="text" required placeholder="Ex: Billboard 970x250" /></div>
            <div class="field">
              <label for="fapTipoCobranca">Modelo de Cobrança</label>
              <select id="fapTipoCobranca">
                <option value="insercao">Inserção (Grade de Dias)</option>
                <option value="cpm">CPM (a cada 1.000 impressões)</option>
                <option value="pacote">Valor Fechado (Período)</option>
              </select>
            </div>
            <div class="field"><label for="fapValor" id="lblFapValor">Valor Unitário / CPM (R$)</label><input id="fapValor" type="number" min="0" step="0.01" /></div>
            <div class="field"><label for="fapVinculo">Vínculo (Veículo ou Grupo)</label><select id="fapVinculo"></select></div>
          </div>
          <div id="fapVeiculosWrap" style="margin-top:10px; padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:#f8fafc;">
            <div style="font-size:11.5px; font-weight:700; color:#334155; margin-bottom:6px;">
              Veículos Específicos (marque um ou mais veículos — ex.: Rádio Grenal + Portal O Sul)
            </div>
            <div id="fapVeiculosLista" style="display:flex; flex-wrap:wrap; gap:10px 16px;"></div>
          </div>
          <div style="margin-top:12px; display:flex; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">Salvar Aproveitamento</button>
          </div>
        </form>
      </div>
      <div class="card">
        <div class="card-header">
          <span class="card-title">Aproveitamentos Comerciais Cadastrados</span>
          <select id="filtroAproveitamentos" style="min-width:220px; padding:6px 9px; border:1px solid var(--border); border-radius:7px; font-size:12px;"></select>
        </div>
        <div style="overflow-x:auto;">
          <table class="list-table">
            <thead>
              <tr><th>Aproveitamento Comercial</th><th>Cobrança</th><th>Vínculo (Veículo / Grupo)</th><th>Valor Padrão</th><th class="tr">Ações</th></tr>
            </thead>
            <tbody id="tbodyAproveitamentos"></tbody>
          </table>
        </div>
      </div>
    </section>
    @endif

    @php
      $canFilterExecutives = auth()->user()?->isAdminOrManager() ?? false;
      $histExecutives = $canFilterExecutives
        ? \App\Models\User::query()
            ->where(function ($q) {
                $q->where('is_active', true)
                  ->orWhereIn('id', \App\Models\InsertionOrder::query()->whereNotNull('executive_id')->select('executive_id')->distinct());
            })
            ->orderBy('name')
            ->get(['id', 'name'])
        : collect();
    @endphp
    <section id="tab-historico" class="tab-panel no-print">
      <div class="card">
        <div class="card-header" style="gap:10px; flex-wrap:wrap;">
          <span class="card-title">Histórico de PIs Salvos</span>
          <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
            <input id="buscaHistorico" type="text" placeholder="Buscar por nº PI, cliente, campanha{{ $canFilterExecutives ? ' ou executivo' : '' }}..." style="min-width:240px; padding:6px 9px; border:1px solid var(--border); border-radius:7px; font-size:12px;" />
            @if ($canFilterExecutives)
              <select id="filtroHistExecutivo" class="cr-select" style="width:auto;min-width:190px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;">
                <option value="">Todos os Executivos</option>
                @foreach ($histExecutives as $execUser)
                  <option value="{{ $execUser->id }}">{{ $execUser->name }}</option>
                @endforeach
              </select>
            @endif
            <select id="filtroHistTipoFaturamento" class="cr-select" style="width:auto;min-width:190px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;">
              <option value="">Todos os Tipos de Faturamento</option>
              @foreach (\App\Models\InvoicingType::orderBy('sort_order')->orderBy('name')->get() as $invType)
                <option value="{{ $invType->id }}">{{ $invType->name }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div style="overflow-x:auto;">
          <table class="list-table">
            <thead>
              <tr>
                <th>Nº PI</th>
                <th>Cliente</th>
                <th>Campanha</th>
                @if ($canFilterExecutives)
                  <th>Executivo</th>
                @endif
                <th>Período</th>
                <th>Inserções</th>
                <th>Valor Líquido</th>
                <th class="tr">Ações</th>
              </tr>
            </thead>
            <tbody id="tbodyHistorico"></tbody>
          </table>
        </div>
      </div>
    </section>

      <section id="tab-relatorio" class="tab-panel">
      <div class="cr-wrap">
        <div class="cr-card">
          <div class="cr-filters">
            <div>
              <label class="cr-label" for="relMes">Mês</label>
              <select id="relMes" class="cr-select">
                <option value="1">Janeiro</option><option value="2">Fevereiro</option><option value="3">Março</option>
                <option value="4">Abril</option><option value="5">Maio</option><option value="6">Junho</option>
                <option value="7">Julho</option><option value="8">Agosto</option><option value="9">Setembro</option>
                <option value="10">Outubro</option><option value="11">Novembro</option><option value="12">Dezembro</option>
              </select>
            </div>
            <div>
              <label class="cr-label" for="relAno">Ano</label>
              <input id="relAno" type="number" min="2020" max="2099" class="cr-input" />
            </div>
            <div>
              <label class="cr-label" for="relGrupo">Grupo / Vertical</label>
              <select id="relGrupo" class="cr-select"><option value="">Todos os grupos</option></select>
            </div>
            <div>
              <label class="cr-label" for="relVeiculo">Veículo</label>
              <select id="relVeiculo" class="cr-select"><option value="">Todos os veículos</option></select>
            </div>
                        <div>
              <label class="cr-label" for="relExecutivo">Executivo / Equipe</label>
              @php
                $__authUser = auth()->user();
                $__teamUsers = collect();
                if ($__authUser) {
                    if ($__authUser->role === 'admin') {
                        $__teamUsers = \App\Models\User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
                    } elseif (\Illuminate\Support\Facades\Schema::hasColumn('users', 'manager_id')) {
                        $__subs = \App\Models\User::where('manager_id', $__authUser->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
                        if ($__subs->isNotEmpty()) {
                            $__teamUsers = collect([$__authUser])->merge($__subs);
                        }
                    }
                }
              @endphp
              @if ($__teamUsers->count() > 1)
                <select id="relExecutivo" class="cr-select">
                  <option value="">{{ $__authUser->role === 'admin' ? 'Todos os Executivos (Empresa)' : 'Toda a Minha Equipe (Consolidado)' }}</option>
                  @foreach ($__teamUsers as $__tu)
                    <option value="{{ $__tu->id }}">{{ $__tu->id === $__authUser->id ? $__tu->name . ' (Minha Carteira)' : $__tu->name }}</option>
                  @endforeach
                </select>
              @else
                <input id="relExecutivo" type="text" class="cr-input" value="{{ $__authUser?->name }}" disabled />
              @endif
            </div>
            <div>
              <label class="cr-label" for="relModalidade">Modalidade</label>
              <select id="relModalidade" class="cr-select">
                <option value="all">Direto + Agência</option>
                <option value="direct">Somente Direto</option>
                <option value="agency">Somente Agência</option>
              </select>
            </div>
            <div>
              <label class="cr-label" for="relTipoFaturamento">Tipo de Faturamento</label>
              <select id="relTipoFaturamento" class="cr-select">
                <option value="all">Todos os Tipos</option>
                <option value="goal_only">Somente Faturáveis (Meta)</option>
                @foreach (\App\Models\InvoicingType::orderBy('sort_order')->orderBy('name')->get() as $invType)
                  <option value="{{ $invType->id }}">{{ $invType->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="cr-toolbar">
            <span><strong>Realizado</strong> = Aprovada + Faturada. <strong>Projetado</strong> = Realizado + Aguardando Aprovação. Rascunho e Cancelada ficam fora.</span>
            <div style="display:flex; flex-wrap:wrap; gap:6px;">
              <a id="btnRelExcel" href="#" class="cr-btn" style="background:#059669;">Excel / Sheets (.xlsx)</a>
              <a id="btnRelCsv" href="#" class="cr-btn" style="background:#334155;">CSV (LibreOffice)</a>
              <a id="btnRelPdf" href="#" class="cr-btn" style="background:#b91c1c;">Exportar PDF</a>
            </div>
          </div>
        </div>

        <div class="cr-kpis">
          <div class="cr-card">
            <div class="cr-kpi-title">Realizado (Aprov. + Fat.)</div>
            <div class="cr-kpi-val emerald" id="relKpiRealizado">R$ 0,00</div>
            <div class="cr-kpi-sub" id="relKpiRealizadoSub">Bruto: R$ 0,00 • 0 PI(s)</div>
          </div>
          <div class="cr-card">
            <div class="cr-kpi-title">Aguardando Aprovação</div>
            <div class="cr-kpi-val amber" id="relKpiPendente">R$ 0,00</div>
            <div class="cr-kpi-sub" id="relKpiPendenteSub">Bruto: R$ 0,00 • 0 PI(s)</div>
          </div>
          <div class="cr-card">
            <div class="cr-kpi-title">Projetado (Realiz. + Aguard.)</div>
            <div class="cr-kpi-val blue" id="relKpiProjetado">R$ 0,00</div>
            <div class="cr-kpi-sub" id="relKpiProjetadoSub">Bruto Projetado: R$ 0,00</div>
          </div>
          <div class="cr-card">
            <div class="cr-kpi-title">Meta x Realizado / Projetado</div>
            <div class="cr-kpi-val" id="relKpiMetaPct">Sem meta</div>
            <div class="cr-kpi-sub" id="relKpiMetaSub">Meta: R$ 0,00</div>
          </div>
        </div>

        <div id="relManagerTeamsBox" style="display:none;"></div>

        <div class="cr-card">
          <div class="cr-sec-title">Desempenho por Executivo (Base por Veículo)</div>
          <div class="cr-table-wrap">
            <table class="cr-table">
              <thead>
                <tr>
                  <th>Executivo</th>
                  <th class="num">Meta</th>
                  <th class="num">Realizado (Base Meta)</th>
                  <th class="num">% Atingido</th>
                  <th class="num">Aguardando</th>
                  <th class="num">Projetado (Base Meta)</th>
                  <th class="num">% Projetado</th>
                </tr>
              </thead>
              <tbody id="relTbodyExec"><tr><td colspan="7" class="cr-empty">Carregando...</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="cr-grid-2">
          <div class="cr-card">
            <div class="cr-sec-title">Por Grupo / Vertical</div>
            <div class="cr-table-wrap">
              <table class="cr-table">
                <thead>
                  <tr>
                    <th>Grupo</th>
                    <th class="num">Realizado Líq.</th>
                    <th class="num">Aguardando Líq.</th>
                    <th class="num">Projetado Líq.</th>
                  </tr>
                </thead>
                <tbody id="relTbodyGrupos"><tr><td colspan="4" class="cr-empty">Sem movimentação no período.</td></tr></tbody>
              </table>
            </div>
          </div>
          <div class="cr-card">
            <div class="cr-sec-title">Por Veículo (Base da Meta)</div>
            <div class="cr-table-wrap">
              <table class="cr-table">
                <thead>
                  <tr>
                    <th>Veículo</th>
                    <th>Base</th>
                    <th class="num">Realizado Líq.</th>
                    <th class="num">Projetado Líq.</th>
                  </tr>
                </thead>
                <tbody id="relTbodyVeiculos"><tr><td colspan="4" class="cr-empty">Sem movimentação no período.</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="cr-card">
          <div class="cr-sec-title">Minhas PIs Consideradas no Período</div>
          <div class="cr-table-wrap">
            <table class="cr-table">
              <thead>
                <tr>
                  <th>Nº PI</th>
                  <th>Origem</th>
                  <th>Status</th>
                  <th>Executivo</th>
                  <th>Veículo</th>
                  <th>Cliente</th>
                  <th class="num">Bruto</th>
                  <th class="num">Líquido</th>
                </tr>
              </thead>
              <tbody id="relTbodyOrders"><tr><td colspan="8" class="cr-empty">Nenhuma PI encontrada com os filtros atuais.</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </main>

  <div id="modalConfirm" class="modal-backdrop no-print">
    <div class="modal-box">
      <h3 id="confirmTitle" style="font-size:15px; margin-bottom:8px;">Confirmar</h3>
      <p id="confirmMsg" style="font-size:13px; color:#475569; margin-bottom:16px;"></p>
      <div style="display:flex; justify-content:flex-end; gap:8px;">
        <button type="button" id="btnConfirmCancel" class="btn btn-outline btn-sm">Cancelar</button>
        <button type="button" id="btnConfirmOk" class="btn btn-danger btn-sm">Confirmar</button>
      </div>
    </div>
  </div>

  <div id="toastContainer" class="toast-container no-print"></div>
  <datalist id="gruposVeiculosList"></datalist>

  <script>
    window.PI_PORTAL_CONFIG = @json($portalPayload);
  </script>
  <script>window.PORTAL_DEFAULT_INVOICING_TYPE_ID = {{ \App\Models\InvoicingType::defaultId() ?: 'null' }};</script>
<script src="{{ asset('js/pi-portal.js') }}?v={{ filemtime(public_path('js/pi-portal.js')) }}"></script>
<!-- PORTAL-MENU-V2-SCRIPT-START -->
<script>
(function () {
  function initPortalMenuV2() {
    const primaryPi = document.getElementById('btnPrimaryPi');
    const finBtn = document.querySelector('.portal-fin-btn');
    const subbar = document.getElementById('piSubbar');
    const subtabs = Array.from(document.querySelectorAll('#piSubtabsNav button'));
    if (!primaryPi || !subbar) return;

    let lastPiBtn = subtabs.find((b) => b.classList.contains('active')) || subtabs[0] || null;

    function syncMenuState() {
      const finActive = !!(finBtn && finBtn.classList.contains('active'));
      subbar.classList.toggle('is-hidden', finActive);
      primaryPi.classList.toggle('is-active', !finActive);
      if (!finActive) {
        const activeSub = subtabs.find((b) => b.classList.contains('active'));
        if (activeSub) lastPiBtn = activeSub;
      }
    }

    primaryPi.addEventListener('click', () => {
      if (finBtn && finBtn.classList.contains('active') && lastPiBtn) {
        lastPiBtn.click();
      }
      setTimeout(syncMenuState, 20);
    });

    if (finBtn) {
      finBtn.addEventListener('click', () => setTimeout(syncMenuState, 20));
    }

    subtabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        lastPiBtn = btn;
        setTimeout(syncMenuState, 20);
      });
    });

    const params = new URLSearchParams(window.location.search);
    if (params.get('tab') === 'financeiro' && finBtn) {
      setTimeout(() => {
        finBtn.click();
        syncMenuState();
      }, 60);
    } else {
      syncMenuState();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPortalMenuV2);
  } else {
    initPortalMenuV2();
  }
})();
</script>
<!-- PORTAL-MENU-V2-SCRIPT-END -->
</body>
</html>
