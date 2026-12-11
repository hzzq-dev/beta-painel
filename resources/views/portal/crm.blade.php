<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>CRM Comercial — Rede Pampa</title>
  <link rel="stylesheet" href="{{ asset('css/pi-crm.css') }}?v={{ filemtime(public_path('css/pi-crm.css')) }}" />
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
    @endphp
    <div class="portal-bar-main">
      <a href="{{ route('portal.orders.index') }}" class="portal-brand-slot" title="Portal Comercial — Rede Pampa">
        @if($portalLogoUrl)
          <img src="{{ $portalLogoUrl }}" alt="Rede Pampa" class="portal-brand-logo-img" />
        @else
          <span class="portal-brand-fallback-badge">RP</span>
          <span class="portal-brand-fallback-text">
            <strong>Rede Pampa</strong>
            <small>Portal Comercial</small>
          </span>
        @endif
      </a>

      <nav class="portal-primary-nav" aria-label="Navegação Principal">
        <a href="{{ route('portal.orders.index') }}" class="portal-primary-btn">PI (Inclusão/Criação)</a>
        @if ($user->canAccessPlanning())
          <a href="{{ route('portal.planning.index') }}" class="portal-primary-btn">Planejamento</a>
        @endif
        <a href="{{ route('portal.crm.index') }}" class="portal-primary-btn is-active">CRM</a>
        <a href="{{ route('portal.orders.index') }}?tab=financeiro" class="portal-primary-btn">Meu Financeiro</a>
      </nav>

      <div class="portal-user-zone">
        <div class="portal-user-info">
          <span class="portal-user-name">{{ $user->name }}</span>
          <span class="portal-user-role">{{ $isAdmin ? 'Administração' : 'Executivo' }}</span>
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

  <main class="crm-container">
    <div class="crm-subnav no-print">
      <div class="crm-tabs">
        <button type="button" class="crm-tab-btn active" data-crm-tab="diario">Operação Diária</button>
        <button type="button" class="crm-tab-btn" data-crm-tab="retornos">
          Retornos &amp; Agenda <span class="crm-pill-count" id="tabOverdueCount" style="display:none;">0</span>
        </button>
        <button type="button" class="crm-tab-btn" data-crm-tab="relatorios">Relatórios</button>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
        @if(count($executives) > 1)
          <label style="font-size:12px;font-weight:700;color:#475569;">Executivo:</label>
          <select id="crmExecSelect" class="crm-select" style="width:auto;min-width:190px;">
            @foreach($executives as $ex)
              <option value="{{ $ex['id'] ?? $ex->id }}" @selected(($ex['id'] ?? $ex->id) == $user->id)>
                {{ $ex['name'] ?? $ex->name }}
              </option>
            @endforeach
          </select>
        @endif
        <label style="font-size:12px;font-weight:700;color:#475569;">Data de Trabalho:</label>
        <input type="date" id="crmWorkDate" class="crm-input" style="width:auto;" value="{{ now()->toDateString() }}" />
      </div>
    </div>

    <div class="crm-layout">
      <div>
        {{-- ABA 1: OPERACAO DIARIA --}}
        <section id="panel-diario" class="crm-panel active">
          {{-- CONTROLE DE EXPEDIENTE --}}
          <div class="crm-card no-print">
            <div class="crm-card-header">
              <div class="crm-card-title">Controle de Expediente — <span id="wlDateLabel">{{ now()->format('d/m/Y') }}</span></div>
              <button type="button" class="crm-btn crm-btn-primary crm-btn-sm" id="btnSaveWorklog">Salvar Expediente</button>
            </div>

            <div class="crm-grid-4">
              <div class="crm-field">
                <label class="crm-label">Início do Expediente</label>
                <div class="crm-time-row">
                  <input type="time" id="wlStartedAt" class="crm-input" />
                  <button type="button" class="crm-btn crm-btn-outline crm-btn-xs" data-now-target="wlStartedAt">Agora</button>
                </div>
              </div>
              <div class="crm-field">
                <label class="crm-label">Início do Almoço</label>
                <div class="crm-time-row">
                  <input type="time" id="wlLunchStart" class="crm-input" />
                  <button type="button" class="crm-btn crm-btn-outline crm-btn-xs" data-now-target="wlLunchStart">Agora</button>
                </div>
              </div>
              <div class="crm-field">
                <label class="crm-label">Fim do Almoço</label>
                <div class="crm-time-row">
                  <input type="time" id="wlLunchEnd" class="crm-input" />
                  <button type="button" class="crm-btn crm-btn-outline crm-btn-xs" data-now-target="wlLunchEnd">Agora</button>
                </div>
              </div>
              <div class="crm-field">
                <label class="crm-label">Fim do Expediente</label>
                <div class="crm-time-row">
                  <input type="time" id="wlEndedAt" class="crm-input" />
                  <button type="button" class="crm-btn crm-btn-outline crm-btn-xs" data-now-target="wlEndedAt">Agora</button>
                </div>
              </div>
            </div>

            <div class="crm-grid-2">
              <div class="crm-field" style="margin-bottom:0;">
                <label class="crm-label">Justificativa</label>
                <select id="wlJustification" class="crm-select">
                  <option value="">— Sem justificativa —</option>
                </select>
              </div>
              <div class="crm-field" style="margin-bottom:0;">
                <label class="crm-label">Observação do Expediente (opcional)</label>
                <input type="text" id="wlNotes" class="crm-input" placeholder="Ex.: Visita externa em Canoas pela manhã" />
              </div>
            </div>
          </div>

          {{-- FORMULARIO DE VISITA / CONTATO --}}
          <div class="crm-card no-print">
            <div class="crm-card-header">
              <div class="crm-card-title" id="actFormTitle">Registrar Contato / Visita</div>
              <div style="display:flex;gap:8px;align-items:center;">
                <span id="actWeekdayLabel" style="font-size:12px;font-weight:700;color:#2563eb;"></span>
                <button type="button" class="crm-btn crm-btn-outline crm-btn-sm" id="btnResetActForm">Limpar</button>
              </div>
            </div>

            <form id="crmActivityForm">
              <input type="hidden" id="actId" />
              <input type="hidden" id="actCompleteFollowupId" />

              <div class="crm-grid-3">
                <div class="crm-field">
                  <label class="crm-label">Data <span class="req">*</span></label>
                  <input type="date" id="actDate" class="crm-input" required />
                </div>
                <div class="crm-field">
                  <label class="crm-label">Hora <span class="req">*</span></label>
                  <div class="crm-time-row">
                    <input type="time" id="actTime" class="crm-input" required />
                    <button type="button" class="crm-btn crm-btn-outline crm-btn-xs" data-now-target="actTime">Agora</button>
                  </div>
                </div>
                <div class="crm-field">
                  <label class="crm-label">Tipo de Contato <span class="req">*</span></label>
                  <select id="actContactType" class="crm-select" required></select>
                </div>
              </div>

              <div class="crm-grid-2">
                <div class="crm-field">
                  <label class="crm-label">Puxar Cliente Cadastrado (opcional)</label>
                  <select id="actClientSelect" class="crm-select">
                    <option value="">— Prospect novo / digitar manualmente —</option>
                  </select>
                </div>
                <div class="crm-field">
                  <label class="crm-label">Anunciante <span class="req">*</span></label>
                  <input type="text" id="actAdvertiser" class="crm-input" placeholder="Nome da empresa / anunciante" required />
                </div>
              </div>

              <div class="crm-grid-4">
                <div class="crm-field" style="grid-column: span 2;">
                  <label class="crm-label">Endereço</label>
                  <input type="text" id="actAddress" class="crm-input" placeholder="Rua / Avenida" />
                </div>
                <div class="crm-field">
                  <label class="crm-label">Número</label>
                  <input type="text" id="actNumber" class="crm-input" />
                </div>
                <div class="crm-field">
                  <label class="crm-label">Complemento</label>
                  <input type="text" id="actComplement" class="crm-input" />
                </div>
              </div>

              <div class="crm-grid-3">
                <div class="crm-field">
                  <label class="crm-label">Telefone <span class="req">*</span></label>
                  <input type="text" id="actPhone" class="crm-input" placeholder="(51) 3333-0000" required />
                </div>
                <div class="crm-field">
                  <label class="crm-label">Celular / WhatsApp</label>
                  <input type="text" id="actMobile" class="crm-input" placeholder="(51) 99999-0000" />
                </div>
                <div class="crm-field">
                  <label class="crm-label">Pessoa de Contato <span class="req">*</span></label>
                  <input type="text" id="actContactName" class="crm-input" placeholder="Nome do contato" required />
                </div>
              </div>

              <div class="crm-grid-3">
                <div class="crm-field">
                  <label class="crm-label">E-mail</label>
                  <input type="email" id="actEmail" class="crm-input" placeholder="contato@empresa.com.br" />
                </div>
                <div class="crm-field">
                  <label class="crm-label">Segmento <span class="req">*</span></label>
                  <select id="actSegment" class="crm-select" required></select>
                </div>
                <div class="crm-field">
                  <label class="crm-label">Cliente está no ar? <span class="req">*</span></label>
                  <div class="crm-radio-row">
                    <label class="crm-radio-item"><input type="radio" name="actOnAir" value="1" /> Sim</label>
                    <label class="crm-radio-item"><input type="radio" name="actOnAir" value="0" checked /> Não</label>
                  </div>
                </div>
              </div>

              <div class="crm-field">
                <label class="crm-label">Desenvolvimento (detalhes do contato) <span class="req">*</span></label>
                <textarea id="actDevelopment" class="crm-textarea" rows="3" placeholder="Resumo da conversa, proposta apresentada, próximos passos..." required></textarea>
              </div>

              <div class="crm-field">
                <label class="crm-label">Situação <span class="req">*</span></label>
                <div id="actSituationsContainer" class="crm-situations-grid"></div>
              </div>

              {{-- BLOCO DINAMICO: RETORNO / REUNIAO --}}
              <div id="boxFollowup" class="crm-dynamic-box" style="display:none;">
                <div style="font-size:12px;font-weight:800;color:#1e3a8a;margin-bottom:8px;">AGENDAMENTO DE RETORNO / REUNIÃO</div>
                <div class="crm-grid-2">
                  <div class="crm-field" style="margin-bottom:0;">
                    <label class="crm-label">Dias para Retorno</label>
                    <input type="number" min="0" max="3650" id="actFollowupDays" class="crm-input" placeholder="Ex.: 7" />
                  </div>
                  <div class="crm-field" style="margin-bottom:0;">
                    <label class="crm-label">Data do Retorno</label>
                    <input type="date" id="actFollowupDate" class="crm-input" />
                  </div>
                </div>
              </div>

              {{-- BLOCO DINAMICO: NEGOCIO FECHADO --}}
              <div id="boxClosedDeal" class="crm-dynamic-box deal" style="display:none;">
                <div style="font-size:12px;font-weight:800;color:#065f46;margin-bottom:6px;">DADOS DO NEGÓCIO FECHADO</div>
                <label class="crm-label">Veículos Contratados</label>
                <div id="actVehiclesContainer" class="crm-vehicles-grid"></div>

                <div class="crm-grid-3">
                  <div class="crm-field" style="margin-bottom:0;">
                    <label class="crm-label">Valor (R$)</label>
                    <input type="number" step="0.01" min="0" id="actDealValue" class="crm-input" placeholder="0,00" />
                  </div>
                  <div class="crm-field" style="margin-bottom:0;">
                    <label class="crm-label">Data Início</label>
                    <input type="date" id="actDealStart" class="crm-input" />
                  </div>
                  <div class="crm-field" style="margin-bottom:0;">
                    <label class="crm-label">Término</label>
                    <div class="crm-radio-row">
                      <label class="crm-radio-item"><input type="radio" name="actDealEndType" value="por_dia" /> Por Dia</label>
                      <label class="crm-radio-item"><input type="radio" name="actDealEndType" value="indeterminada" /> Indeterminada</label>
                    </div>
                  </div>
                </div>
                <div id="boxDealEndDate" class="crm-field" style="display:none;margin-top:8px;margin-bottom:0;max-width:240px;">
                  <label class="crm-label">Data de Término</label>
                  <input type="date" id="actDealEndDate" class="crm-input" />
                </div>
              </div>

              <div style="margin-top:14px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                <button type="submit" class="crm-btn crm-btn-success" id="btnSaveActivity">Salvar Informação</button>
                <span id="actFollowupOriginHint" style="font-size:12px;color:#b45309;font-weight:700;display:none;"></span>
              </div>
            </form>

            <div id="dealSuccessBanner" class="crm-deal-banner" style="display:none;">
              <div>
                <strong style="color:#065f46;">Negócio fechado registrado!</strong>
                <div style="font-size:12px;color:#047857;">Deseja já lançar a PI deste fechamento no Editor?</div>
              </div>
              <a href="{{ route('portal.orders.index') }}" class="crm-btn crm-btn-success crm-btn-sm">Abrir Editor de PI</a>
            </div>
          </div>

          {{-- VISITAS DO DIA --}}
          <div class="crm-card">
            <div class="crm-card-header">
              <div class="crm-card-title">Visitas / Contatos cadastrados para o dia <span id="dayListDateLabel">{{ now()->format('d/m/Y') }}</span></div>
              <span id="dayListCount" class="crm-badge crm-badge-primary">0</span>
            </div>
            <div class="crm-table-wrap">
              <table class="crm-table">
                <thead>
                  <tr>
                    <th>Hora</th>
                    <th>Tipo</th>
                    <th>Anunciante / Contato</th>
                    <th>Situação</th>
                    <th>Desenvolvimento</th>
                    <th class="no-print">Ações</th>
                  </tr>
                </thead>
                <tbody id="dayActivitiesTbody">
                  <tr><td colspan="6" style="text-align:center;color:#64748b;padding:18px;">Carregando...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        {{-- ABA 2: RETORNOS & AGENDA --}}
        <section id="panel-retornos" class="crm-panel">
          <div class="crm-card">
            <div class="crm-card-header">
              <div class="crm-card-title">Retornos Vencidos</div>
              <span id="overdueBadgeFull" class="crm-badge crm-badge-danger">0</span>
            </div>
            <div id="overdueListFull"></div>
          </div>

          <div class="crm-card">
            <div class="crm-card-header">
              <div class="crm-card-title">Retornos Agendados para Hoje</div>
              <span id="todayBadgeFull" class="crm-badge crm-badge-warning">0</span>
            </div>
            <div id="todayListFull"></div>
          </div>
        </section>

        {{-- ABA 3: RELATORIOS --}}
        <section id="panel-relatorios" class="crm-panel">
          <div class="crm-card no-print">
            <div class="crm-card-header">
              <div class="crm-card-title">Filtros do Relatório</div>
              <div style="display:flex;gap:8px;">
                <button type="button" class="crm-btn crm-btn-outline crm-btn-sm" id="btnExportCsv">Exportar CSV (Excel)</button>
                <button type="button" class="crm-btn crm-btn-dark crm-btn-sm" onclick="window.print()">Imprimir / PDF</button>
              </div>
            </div>
            <div class="crm-grid-4">
              <div class="crm-field" style="margin-bottom:0;">
                <label class="crm-label">Tipo de Relatório</label>
                <select id="repType" class="crm-select">
                  <option value="agenda">Agenda de Contatos</option>
                  <option value="atividades" selected>Atividades por Período</option>
                  <option value="negocio_fechado">Negócio Fechado</option>
                  <option value="expediente">Controle de Expediente</option>
                  <option value="contatos_cliente">Contatos por Cliente</option>
                  <option value="vendas_mensal">Vendas Mensal</option>
                  <option value="vendas_agrupado">Vendas Mensal Agrupado</option>
                  <option value="ultimos_12_meses">Vendas Últimos 12 Meses</option>
                  <option value="proximos_6_meses">Vendas Próximos 6 Meses</option>
                </select>
              </div>
              <div class="crm-field" style="margin-bottom:0;">
                <label class="crm-label">Data Inicial</label>
                <input type="date" id="repStart" class="crm-input" value="{{ now()->startOfMonth()->toDateString() }}" />
              </div>
              <div class="crm-field" style="margin-bottom:0;">
                <label class="crm-label">Data Final</label>
                <input type="date" id="repEnd" class="crm-input" value="{{ now()->endOfMonth()->toDateString() }}" />
              </div>
              <div class="crm-field" style="margin-bottom:0;">
                <label class="crm-label">Buscar Cliente / Mês-Ano</label>
                <div style="display:flex;gap:6px;">
                  <input type="text" id="repSearch" class="crm-input" placeholder="Nome do cliente..." />
                  <button type="button" class="crm-btn crm-btn-primary crm-btn-sm" id="btnRunReport">Gerar</button>
                </div>
              </div>
            </div>
          </div>

          <div class="crm-card">
            <div class="crm-card-header">
              <div>
                <div class="crm-card-title" id="repTitle">Relatório</div>
                <div id="repSubtitle" style="font-size:12px;color:#64748b;margin-top:2px;"></div>
              </div>
              <span id="repSummary" class="crm-badge crm-badge-info"></span>
            </div>
            <div class="crm-table-wrap">
              <table class="crm-table">
                <thead id="repThead"></thead>
                <tbody id="repTbody">
                  <tr><td style="text-align:center;color:#64748b;padding:20px;">Selecione um relatório na barra lateral ou clique em Gerar.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>

      {{-- BARRA LATERAL DIREITA --}}
      <aside class="no-print">
        {{-- ALERTA DE RETORNOS --}}
        <div class="crm-card crm-alert-card" id="sidebarAlertCard">
          <div class="crm-card-header" style="margin-bottom:8px;">
            <div class="crm-card-title">Retornos Agendados</div>
            <span class="crm-badge crm-badge-danger" id="sidebarOverdueBadge">0 vencidos</span>
          </div>
          <div id="sidebarAlertBody" style="font-size:12.5px;color:#475569;">Verificando agenda...</div>
          <button type="button" class="crm-btn crm-btn-outline crm-btn-sm" style="width:100%;margin-top:10px;" id="btnGoRetornos">
            Abrir Agenda de Retornos
          </button>
        </div>

        {{-- TERMOMETRO DE VENDAS (SVG PROPRIO) --}}
        <div class="crm-card">
          <div class="crm-card-header" style="margin-bottom:8px;">
            <div class="crm-card-title">Termômetro de Vendas</div>
            <span class="crm-badge crm-badge-primary" id="gaugeMonthLabel">--/----</span>
          </div>
          <div class="crm-gauge-wrap">
            <svg viewBox="0 0 220 130" class="crm-gauge-svg" aria-label="Termômetro de Vendas">
              <path d="M 26 110 A 84 84 0 0 1 50.6 50.6" fill="none" stroke="#ef4444" stroke-width="18" stroke-linecap="butt" />
              <path d="M 50.6 50.6 A 84 84 0 0 1 110 26" fill="none" stroke="#f59e0b" stroke-width="18" stroke-linecap="butt" />
              <path d="M 110 26 A 84 84 0 0 1 194 110" fill="none" stroke="#16a34a" stroke-width="18" stroke-linecap="butt" />
              <text x="14" y="124" font-size="10" fill="#64748b" font-weight="700">0%</text>
              <text x="34" y="42" font-size="10" fill="#64748b" font-weight="700">50%</text>
              <text x="97" y="14" font-size="10" fill="#64748b" font-weight="700">100%</text>
              <text x="165" y="42" font-size="10" fill="#64748b" font-weight="700">150%</text>
              <text x="188" y="124" font-size="10" fill="#64748b" font-weight="700">200%</text>
              <g id="crmGaugeNeedle" transform="rotate(-90 110 110)" style="transition: transform 0.6s ease;">
                <line x1="110" y1="110" x2="110" y2="38" stroke="#0f172a" stroke-width="4" stroke-linecap="round" />
              </g>
              <circle cx="110" cy="110" r="7" fill="#0f172a" />
            </svg>
            <div class="crm-gauge-pct" id="gaugePctText">0%</div>
            <div class="crm-gauge-meta" id="gaugeMetaText">Carregando metas...</div>
          </div>
        </div>

        {{-- MENU RAPIDO DE RELATORIOS --}}
        <div class="crm-card">
          <div class="crm-card-header" style="margin-bottom:10px;">
            <div class="crm-card-title">Relatórios &amp; Consultas</div>
          </div>
          <div class="crm-report-menu">
            <button type="button" class="crm-report-menu-btn" data-open-report="agenda">Agenda de Contatos</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="atividades">Relatório Atividades por Período</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="negocio_fechado">Relatório Negócio Fechado</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="expediente">Relatório Controle de Expediente</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="contatos_cliente">Relatório Contatos Cliente</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="vendas_mensal">Relatório de Vendas Mensal</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="vendas_agrupado">Relatório de Vendas Agrupado</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="ultimos_12_meses">Vendas Últimos 12 Meses</button>
            <button type="button" class="crm-report-menu-btn" data-open-report="proximos_6_meses">Vendas Próximos 6 Meses</button>
            <a href="{{ route('portal.orders.index') }}" class="crm-report-menu-btn" style="text-decoration:none;text-align:center;background:#0f172a;color:#fff;border-color:#0f172a;">
              PORTAL COMERCIAL (PIs)
            </a>
          </div>
        </div>
      </aside>
    </div>
  </main>

  <div id="crmToast" class="crm-toast"></div>

  <script>
    window.CRM_ROUTES = {
      bootstrap: "{{ route('portal.crm.api.bootstrap') }}",
      worklog: "{{ route('portal.crm.api.worklog') }}",
      activities: "{{ route('portal.crm.api.activities.save') }}",
      activityBase: "{{ url('/api/portal/crm/activities') }}",
      reports: "{{ route('portal.crm.api.reports') }}"
    };
  </script>
  <script src="{{ asset('js/pi-crm.js') }}?v={{ filemtime(public_path('js/pi-crm.js')) }}"></script>
</body>
</html>