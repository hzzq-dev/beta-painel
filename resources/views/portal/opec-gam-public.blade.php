<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Checking Digital — {{ $report->campaign_name ?: $report->title ?: 'Relatório de Entregas' }}</title>
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --border: #e2e8f0;
      --ink: #0f172a;
      --muted: #64748b;
      --blue: #2563eb;
      --green: #059669;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
      background: var(--bg);
      color: var(--ink);
      line-height: 1.45;
      -webkit-font-smoothing: antialiased;
    }
    .wrap { max-width: 1140px; margin: 0 auto; padding: 24px 16px 48px; }
    .hero {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      color: #ffffff;
      border-radius: 16px;
      padding: 24px 26px;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      justify-content: space-between;
      gap: 18px;
    }
    .hero-tag {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 999px;
      background: rgba(59, 130, 246, 0.22);
      border: 1px solid rgba(147, 197, 253, 0.35);
      color: #bfdbfe;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.4px;
      text-transform: uppercase;
    }
    .hero h1 { margin: 10px 0 6px; font-size: 22px; font-weight: 800; line-height: 1.25; }
    .hero-meta { display: flex; flex-wrap: wrap; gap: 8px 18px; font-size: 13px; color: #cbd5e1; margin-top: 8px; }
    .hero-meta strong { color: #ffffff; font-weight: 600; }
    .hero-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .btn-pdf {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 16px;
      border-radius: 10px;
      background: #10b981;
      color: #ffffff;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
      box-shadow: 0 4px 14px rgba(16, 185, 129, 0.32);
      transition: background 0.15s ease;
      white-space: nowrap;
    }
    .btn-pdf:hover { background: #059669; }
    .btn-sync {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 10px 13px;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.22);
      color: #ffffff;
      font-size: 12.5px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
      transition: background 0.15s ease;
    }
    .btn-sync:hover:not(:disabled) { background: rgba(255, 255, 255, 0.2); }
    .btn-sync:disabled { opacity: 0.55; cursor: not-allowed; }

    /* Barra de filtro de período */
    .period-bar {
      margin-top: 14px;
      background: #ffffff;
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 14px 16px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .period-row {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px 14px;
    }
    .period-lbl {
      font-size: 11.5px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      color: var(--muted);
    }
    .period-pills {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }
    .period-pill {
      padding: 6px 11px;
      border-radius: 999px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #334155;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.14s ease;
      white-space: nowrap;
    }
    .period-pill:hover {
      border-color: #93c5fd;
      background: #eff6ff;
      color: #1d4ed8;
    }
    .period-pill.active {
      background: #2563eb;
      border-color: #2563eb;
      color: #ffffff;
      box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
    }
    .period-custom {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 7px;
      font-size: 12px;
      color: var(--muted);
    }
    .period-custom input[type="date"] {
      height: 32px;
      padding: 0 8px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-family: inherit;
      font-size: 12.5px;
      font-weight: 600;
      color: var(--ink);
      background: #ffffff;
    }
    .btn-apply-range {
      height: 32px;
      padding: 0 12px;
      border: 0;
      border-radius: 8px;
      background: #0f172a;
      color: #ffffff;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }
    .btn-apply-range:hover { background: #1e293b; }

    /* Barra de progresso ao vivo */
    .live-bar {
      margin-top: 14px;
      background: #ffffff;
      border: 1px solid #bfdbfe;
      border-radius: 12px;
      padding: 12px 16px;
      box-shadow: 0 4px 14px rgba(37, 99, 235, 0.08);
      transition: border-color 0.25s ease, background-color 0.25s ease;
    }
    .live-bar.is-done {
      border-color: #a7f3d0;
      background: #ecfdf5;
      box-shadow: none;
    }
    .live-bar.is-warn {
      border-color: #fde68a;
      background: #fffbeb;
      box-shadow: none;
    }
    .live-bar-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      font-size: 12.5px;
      font-weight: 700;
      color: #1e3a8a;
    }
    .live-bar.is-done .live-bar-top { color: #065f46; }
    .live-bar.is-warn .live-bar-top { color: #92400e; }
    .live-bar-left { display: flex; align-items: center; gap: 9px; }
    .live-spin {
      width: 14px;
      height: 14px;
      border-radius: 50%;
      border: 2.5px solid #bfdbfe;
      border-top-color: #2563eb;
      animation: liveSpin 0.75s linear infinite;
      flex-shrink: 0;
    }
    .live-bar.is-done .live-spin,
    .live-bar.is-warn .live-spin { display: none; }
    .live-pct {
      font-variant-numeric: tabular-nums;
      font-size: 12.5px;
      font-weight: 800;
      color: #2563eb;
      white-space: nowrap;
    }
    .live-bar.is-done .live-pct { color: #059669; }
    .live-track {
      margin-top: 8px;
      height: 6px;
      border-radius: 999px;
      background: #e2e8f0;
      overflow: hidden;
    }
    .live-fill {
      height: 100%;
      width: 0%;
      border-radius: 999px;
      background: linear-gradient(90deg, #2563eb 0%, #3b82f6 55%, #10b981 100%);
      background-size: 200% 100%;
      animation: liveShimmer 1.4s linear infinite;
      transition: width 0.35s ease;
    }
    .live-bar.is-done .live-fill {
      background: #10b981;
      animation: none;
    }
    .live-bar.is-warn .live-track { display: none; }

    @keyframes liveSpin { to { transform: rotate(360deg); } }
    @keyframes liveShimmer {
      0% { background-position: 100% 0; }
      100% { background-position: -100% 0; }
    }

    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 14px;
      margin-top: 16px;
      transition: opacity 0.25s ease;
    }
    .kpi-grid.is-syncing { opacity: 0.65; }
    .kpi-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 16px 18px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .kpi-lbl { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.35px; color: var(--muted); }
    .kpi-val { font-size: 26px; font-weight: 800; color: var(--ink); margin-top: 4px; letter-spacing: -0.4px; }
    .kpi-sub { font-size: 12px; color: var(--muted); margin-top: 4px; }
    .prog-track { height: 7px; border-radius: 999px; background: #e2e8f0; overflow: hidden; margin-top: 8px; }
    .prog-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #2563eb, #10b981); transition: width 0.4s ease; }

    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 20px 22px;
      margin-top: 18px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .card-head {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 14px;
    }
    .card-title { margin: 0; font-size: 16px; font-weight: 800; color: var(--ink); }
    .card-sub { margin: 2px 0 0; font-size: 12.5px; color: var(--muted); }

    .chart-box { position: relative; width: 100%; min-height: 220px; }
    .chart-tooltip {
      position: fixed;
      pointer-events: none;
      z-index: 9999;
      background: #0f172a;
      color: #ffffff;
      padding: 8px 11px;
      border-radius: 8px;
      font-size: 12px;
      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.28);
      display: none;
    }

    .tabs { display: flex; flex-wrap: wrap; gap: 6px; }
    .tab-btn {
      padding: 7px 13px;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: #f8fafc;
      color: #475569;
      font-size: 12.5px;
      font-weight: 700;
      cursor: pointer;
    }
    .tab-btn.active { background: #0f172a; color: #ffffff; border-color: #0f172a; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }

    .tbl-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th {
      text-align: left;
      padding: 10px 10px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.35px;
      color: var(--muted);
      background: #f8fafc;
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }
    td { padding: 10px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    tr:last-child td { border-bottom: 0; }
    .tr { text-align: right; white-space: nowrap; }
    .badge-size {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 999px;
      background: #dbeafe;
      color: #1d4ed8;
      font-size: 11.5px;
      font-weight: 700;
      white-space: nowrap;
    }
    .share-bar-wrap { display: flex; align-items: center; gap: 8px; min-width: 120px; }
    .share-bar { flex: 1; height: 7px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
    .share-bar > span { display: block; height: 100%; background: #2563eb; border-radius: 999px; }

    .shots-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
      gap: 14px;
    }
    .shot-card {
      border: 1px solid var(--border);
      border-radius: 10px;
      overflow: hidden;
      background: #f8fafc;
      cursor: pointer;
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .shot-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08); }
    .shot-card img { width: 100%; height: 155px; object-fit: cover; display: block; background: #e2e8f0; }
    .shot-cap { padding: 9px 11px; font-size: 12px; color: #334155; background: #ffffff; }

    .notes-box {
      white-space: pre-line;
      font-size: 13.5px;
      color: #334155;
      background: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px 16px;
    }
    .foot {
      text-align: center;
      font-size: 12px;
      color: var(--muted);
      margin-top: 26px;
    }

    @media (max-width: 900px) {
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 560px) {
      .hero { padding: 18px; }
      .hero h1 { font-size: 18px; }
      .kpi-grid { grid-template-columns: 1fr; }
      .card { padding: 16px; }
    }
  </style>
</head>
<body>
  @php
    $delivered = (int) ($report->delivered_impressions ?? 0);
    $contracted = (int) ($report->contracted_impressions ?? 0);
    $clicks = (int) ($report->total_clicks ?? 0);
    $ctr = (float) ($report->ctr ?? ($delivered > 0 ? ($clicks / $delivered) * 100 : 0));
    $viewability = (float) ($report->viewability_rate ?? 0);
    $pctGoal = $contracted > 0 ? round(($delivered / $contracted) * 100, 1) : null;
    $periodText = ($report->start_date ? $report->start_date->format('d/m/Y') : '—')
      . ' a '
      . ($report->end_date ? $report->end_date->format('d/m/Y') : '—');
    $vehicleLabel = $report->vehicle?->name ?: 'Rede Pampa Digital';
    $totImpSafe = max(1, $delivered);
    $updatedLabel = $report->updated_at ? $report->updated_at->format('d/m/Y \à\s H:i') : now()->format('d/m/Y \à\s H:i');
    $monthsList = $months ?? [];
  @endphp

  <div class="wrap">
    <header class="hero">
      <div>
        <span class="hero-tag">Checking Digital &bull; {{ $vehicleLabel }}</span>
        <h1>{{ $report->campaign_name ?: $report->title ?: 'Relatório de Veiculação' }}</h1>
        <div class="hero-meta">
          @if ($report->client_name)
            <span>Cliente: <strong>{{ $report->client_name }}</strong></span>
          @endif
          @if ($report->agency_name)
            <span>Agência: <strong>{{ $report->agency_name }}</strong></span>
          @endif
          @if ($report->pi_number)
            <span>PI: <strong>{{ $report->pi_number }}</strong></span>
          @endif
          <span>Período exibido: <strong id="heroPeriodText">{{ $periodText }}</strong></span>
        </div>
      </div>
      <div class="hero-actions">
        @if (! empty($canLiveRefresh))
          <button type="button" id="btnManualRefresh" class="btn-sync" title="Buscar entregas atualizadas do Google Ad Manager">
            &#8635; Atualizar agora
          </button>
        @endif
        <a id="btnPublicPdf" href="{{ $pdfUrl }}" target="_blank" class="btn-pdf">
          &#128196; Baixar PDF Checking
        </a>
      </div>
    </header>

    @if (! empty($campaignStart) && ! empty($campaignEnd))
      <section class="period-bar" aria-label="Filtro de período da campanha">
        <div class="period-row">
          <span class="period-lbl">Visualizar período</span>
          <div class="period-custom">
            <label for="filterStartDate">De</label>
            <input type="date" id="filterStartDate" min="{{ $campaignStart }}" max="{{ $campaignEnd }}" value="{{ $campaignStart }}" />
            <label for="filterEndDate">até</label>
            <input type="date" id="filterEndDate" min="{{ $campaignStart }}" max="{{ $campaignEnd }}" value="{{ $campaignEnd }}" />
            <button type="button" id="btnApplyRange" class="btn-apply-range">Aplicar</button>
          </div>
        </div>

        @if (count($monthsList) > 1)
          <div id="periodPills" class="period-pills">
            <button
              type="button"
              class="period-pill active"
              data-range-start="{{ $campaignStart }}"
              data-range-end="{{ $campaignEnd }}"
              data-range-label="Período completo"
            >Período completo</button>
            @foreach ($monthsList as $m)
              <button
                type="button"
                class="period-pill"
                data-range-start="{{ $m['start'] }}"
                data-range-end="{{ $m['end'] }}"
                data-range-label="{{ $m['label'] }}"
              >{{ $m['label'] }}</button>
            @endforeach
          </div>
        @endif
      </section>
    @endif

    <div id="liveRefreshBar" class="live-bar" role="status" aria-live="polite" style="{{ ! empty($canLiveRefresh) ? '' : 'display:none;' }}">
      <div class="live-bar-top">
        <div class="live-bar-left">
          <span class="live-spin" aria-hidden="true"></span>
          <span id="liveRefreshText">Conectando ao Google Ad Manager para atualizar os dados...</span>
        </div>
        <span id="liveRefreshPct" class="live-pct">0%</span>
      </div>
      <div class="live-track">
        <div id="liveRefreshFill" class="live-fill"></div>
      </div>
    </div>

    <section id="pubKpiGrid" class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-lbl">Impressões Entregues</div>
        <div id="kpiDelivered" class="kpi-val">{{ number_format($delivered, 0, ',', '.') }}</div>
        <div id="kpiMetaText" class="kpi-sub">
          @if ($contracted > 0)
            Meta contratada: <strong>{{ number_format($contracted, 0, ',', '.') }}</strong> ({{ number_format($pctGoal, 1, ',', '.') }}%)
          @else
            Total auditado pelo Ad Server
          @endif
        </div>
        <div id="kpiProgWrap" class="prog-track" style="{{ $contracted > 0 ? '' : 'display:none;' }}">
          <div id="kpiProgFill" class="prog-fill" style="width: {{ $contracted > 0 ? min(100, max(0, $pctGoal)) : 0 }}%;"></div>
        </div>
      </div>

      <div class="kpi-card">
        <div class="kpi-lbl">Cliques</div>
        <div id="kpiClicks" class="kpi-val">{{ number_format($clicks, 0, ',', '.') }}</div>
        <div class="kpi-sub">Interações válidas registradas</div>
      </div>

      <div class="kpi-card">
        <div class="kpi-lbl">CTR Médio</div>
        <div id="kpiCtr" class="kpi-val">{{ number_format($ctr, 2, ',', '.') }}%</div>
        <div class="kpi-sub">Taxa de cliques sobre impressões</div>
      </div>

      <div class="kpi-card">
        <div class="kpi-lbl">Viewability (Active View)</div>
        <div id="kpiViewability" class="kpi-val">{{ $viewability > 0 ? number_format($viewability, 1, ',', '.') . '%' : '—' }}</div>
        <div class="kpi-sub">Impressões efetivamente visíveis</div>
      </div>
    </section>

    <section id="dailyChartCard" class="card" style="{{ empty($daily) ? 'display:none;' : '' }}">
      <div class="card-head">
        <div>
          <h2 class="card-title">Evolução Diária de Impressões</h2>
          <p class="card-sub">Passe o mouse ou toque nas barras para ver os detalhes de cada dia.</p>
        </div>
      </div>
      <div id="dailyChartBox" class="chart-box"></div>
    </section>

    <section class="card">
      <div class="card-head">
        <div>
          <h2 class="card-title">Detalhamento de Entregas</h2>
          <p class="card-sub">Alterne entre as abas para acompanhar o desempenho por dia, formato, site e dispositivo.</p>
        </div>
        <div class="tabs" id="publicTabs">
          <button type="button" class="tab-btn active" data-tab="daily">Por Dia</button>
          <button type="button" class="tab-btn" data-tab="creative">Por Criativo / Formato</button>
          <button type="button" class="tab-btn" data-tab="adunit">Por Bloco / Site</button>
          <button type="button" class="tab-btn" data-tab="device">Por Dispositivo</button>
        </div>
      </div>

      <div class="tab-panel active" data-panel="daily">
        <div class="tbl-wrap">
          <table>
            <thead>
              <tr>
                <th>Data</th>
                <th class="tr">Impressões</th>
                <th class="tr">Cliques</th>
                <th class="tr">CTR</th>
                <th class="tr">Viewability</th>
              </tr>
            </thead>
            <tbody id="tbodyPubDaily">
              @forelse ($daily as $d)
                @php
                  $dRaw = (string) ($d['date'] ?? '');
                  $dFmt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dRaw) ? \Carbon\Carbon::parse($dRaw)->format('d/m/Y') : ($dRaw ?: '—');
                @endphp
                <tr>
                  <td><strong>{{ $dFmt }}</strong></td>
                  <td class="tr"><strong>{{ number_format((int) ($d['impressions'] ?? 0), 0, ',', '.') }}</strong></td>
                  <td class="tr">{{ number_format((int) ($d['clicks'] ?? 0), 0, ',', '.') }}</td>
                  <td class="tr">{{ number_format((float) ($d['ctr'] ?? 0), 2, ',', '.') }}%</td>
                  <td class="tr">{{ (float) ($d['viewability'] ?? 0) > 0 ? number_format((float) $d['viewability'], 1, ',', '.') . '%' : '—' }}</td>
                </tr>
              @empty
                <tr><td colspan="5" style="text-align:center; color:#64748b; padding:20px;">Sem dados diários registrados.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-panel" data-panel="creative">
        <div class="tbl-wrap">
          <table>
            <thead>
              <tr>
                <th>Formato</th>
                <th>Criativo</th>
                <th class="tr">Impressões</th>
                <th class="tr">Share</th>
                <th class="tr">Cliques</th>
                <th class="tr">CTR</th>
                <th class="tr">Viewability</th>
              </tr>
            </thead>
            <tbody id="tbodyPubCreative">
              @forelse ($creatives as $idx => $c)
                @php
                  $share = ($c['impressions'] / $totImpSafe) * 100;
                  $hasPrev = ! empty($c['image_url']) || ! empty($c['preview_url']);
                @endphp
                <tr>
                  <td><span class="badge-size">{{ $c['size'] }}</span></td>
                  <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                      @if (! empty($c['image_url']))
                        <img src="{{ $c['image_url'] }}" alt="" loading="lazy" data-open-creative="{{ $idx }}" style="width:68px; height:32px; object-fit:contain; border-radius:4px; border:1px solid #cbd5e1; background:#f8fafc; cursor:pointer; flex-shrink:0;" title="Clique para ampliar" />
                      @endif
                      @if ($hasPrev)
                        <button type="button" data-open-creative="{{ $idx }}" style="background:none; border:0; padding:0; text-align:left; font:inherit; color:#0f172a; cursor:pointer; text-decoration:underline; text-decoration-color:#cbd5e1; text-underline-offset:3px;">{{ $c['name'] }}</button>
                        <button type="button" data-open-creative="{{ $idx }}" style="margin-left:auto; flex-shrink:0; padding:3px 9px; font-size:11.5px; font-weight:700; color:#1d4ed8; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; cursor:pointer;">Ver peça</button>
                      @else
                        <span>{{ $c['name'] }}</span>
                      @endif
                    </div>
                  </td>
                  <td class="tr"><strong>{{ number_format($c['impressions'], 0, ',', '.') }}</strong></td>
                  <td class="tr">{{ number_format($share, 1, ',', '.') }}%</td>
                  <td class="tr">{{ number_format($c['clicks'], 0, ',', '.') }}</td>
                  <td class="tr">{{ number_format($c['ctr'], 2, ',', '.') }}%</td>
                  <td class="tr">{{ $c['viewability'] > 0 ? number_format($c['viewability'], 1, ',', '.') . '%' : '—' }}</td>
                </tr>
              @empty
                <tr><td colspan="7" style="text-align:center; color:#64748b; padding:20px;">Sem detalhamento de criativos.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-panel" data-panel="adunit">
        <div class="tbl-wrap">
          <table>
            <thead>
              <tr>
                <th>Bloco de Anúncio / Inventário</th>
                <th class="tr">Impressões</th>
                <th class="tr">Share</th>
                <th class="tr">Cliques</th>
                <th class="tr">CTR</th>
                <th class="tr">Viewability</th>
              </tr>
            </thead>
            <tbody id="tbodyPubAdunit">
              @forelse ($adUnits as $u)
                @php $share = (((int) ($u['impressions'] ?? 0)) / $totImpSafe) * 100; @endphp
                <tr>
                  <td>{{ $u['name'] ?? '—' }}</td>
                  <td class="tr"><strong>{{ number_format((int) ($u['impressions'] ?? 0), 0, ',', '.') }}</strong></td>
                  <td class="tr">{{ number_format($share, 1, ',', '.') }}%</td>
                  <td class="tr">{{ number_format((int) ($u['clicks'] ?? 0), 0, ',', '.') }}</td>
                  <td class="tr">{{ number_format((float) ($u['ctr'] ?? 0), 2, ',', '.') }}%</td>
                  <td class="tr">{{ (float) ($u['viewability'] ?? 0) > 0 ? number_format((float) $u['viewability'], 1, ',', '.') . '%' : '—' }}</td>
                </tr>
              @empty
                <tr><td colspan="6" style="text-align:center; color:#64748b; padding:20px;">Sem detalhamento de blocos.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="tab-panel" data-panel="device">
        <div class="tbl-wrap">
          <table>
            <thead>
              <tr>
                <th>Dispositivo</th>
                <th>Participação</th>
                <th class="tr">Impressões</th>
                <th class="tr">Cliques</th>
                <th class="tr">CTR</th>
                <th class="tr">Viewability</th>
              </tr>
            </thead>
            <tbody id="tbodyPubDevice">
              @forelse ($devices as $dev)
                @php $share = (((int) ($dev['impressions'] ?? 0)) / $totImpSafe) * 100; @endphp
                <tr>
                  <td><strong>{{ $dev['name'] ?? '—' }}</strong></td>
                  <td>
                    <div class="share-bar-wrap">
                      <div class="share-bar"><span style="width: {{ min(100, round($share, 1)) }}%;"></span></div>
                      <span style="font-size:12px; color:#475569; width:44px; text-align:right;">{{ number_format($share, 1, ',', '.') }}%</span>
                    </div>
                  </td>
                  <td class="tr"><strong>{{ number_format((int) ($dev['impressions'] ?? 0), 0, ',', '.') }}</strong></td>
                  <td class="tr">{{ number_format((int) ($dev['clicks'] ?? 0), 0, ',', '.') }}</td>
                  <td class="tr">{{ number_format((float) ($dev['ctr'] ?? 0), 2, ',', '.') }}%</td>
                  <td class="tr">{{ (float) ($dev['viewability'] ?? 0) > 0 ? number_format((float) $dev['viewability'], 1, ',', '.') . '%' : '—' }}</td>
                </tr>
              @empty
                <tr><td colspan="6" style="text-align:center; color:#64748b; padding:20px;">Sem detalhamento de dispositivos.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </section>

    @if (! empty($screenshots))
      <section class="card">
        <div class="card-head">
          <div>
            <h2 class="card-title">Comprovantes de Veiculação</h2>
            <p class="card-sub">Clique em qualquer imagem para ampliar.</p>
          </div>
        </div>
        <div class="shots-grid">
          @foreach ($screenshots as $sIdx => $shot)
            <div class="shot-card" data-open-shot="{{ $sIdx }}">
              <img src="{{ $shot['url'] }}" alt="{{ $shot['caption'] ?: 'Comprovante' }}" loading="lazy" />
              @if ($shot['caption'] !== '')
                <div class="shot-cap">{{ $shot['caption'] }}</div>
              @endif
            </div>
          @endforeach
        </div>
      </section>
    @endif

    @if (trim((string) $report->notes) !== '')
      <section class="card">
        <div class="card-head">
          <div>
            <h2 class="card-title">Observações &amp; Parecer OPEC</h2>
          </div>
        </div>
        <div class="notes-box">{{ $report->notes }}</div>
      </section>
    @endif

    <footer class="foot">
      Checking Digital &bull; {{ $vehicleLabel }} &bull; Atualizado em <span id="footerUpdatedAt">{{ $updatedLabel }}</span>
    </footer>
  </div>

  <div id="chartTooltip" class="chart-tooltip"></div>

  <script>
    (function () {
      let DAILY = @json($daily);
      let CREATIVES = @json($creatives);
      const SHOTS = @json($screenshots);
      const CAN_LIVE_REFRESH = @json((bool) ($canLiveRefresh ?? false));
      const REFRESH_URL = @json($refreshUrl ?? '');
      const PDF_BASE_URL = @json($pdfUrl ?? '');
      const CAMPAIGN_START = @json($campaignStart ?? '');
      const CAMPAIGN_END = @json($campaignEnd ?? '');
      const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      let activeStart = CAMPAIGN_START;
      let activeEnd = CAMPAIGN_END;
      let activeLabel = 'Período completo';
      let activeSeq = 0;

      const escH = (v) => String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
      const safeUrl = (u) => /^https?:\/\//i.test(String(u || '').trim()) ? String(u).trim() : '';
      const fmtInt = (n) => Number(n || 0).toLocaleString('pt-BR');
      const fmtDec = (n, d) => Number(n || 0).toLocaleString('pt-BR', { minimumFractionDigits: d, maximumFractionDigits: d });
      const fmtDate = (iso) => {
        const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return m ? `${m[3]}/${m[2]}/${m[1]}` : String(iso || '—');
      };
      const fmtShortDate = (iso) => {
        const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return m ? `${m[3]}/${m[2]}` : String(iso || '');
      };

      // Abas
      document.querySelectorAll('#publicTabs .tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          const t = btn.getAttribute('data-tab');
          document.querySelectorAll('#publicTabs .tab-btn').forEach((b) => b.classList.toggle('active', b === btn));
          document.querySelectorAll('.tab-panel').forEach((p) => p.classList.toggle('active', p.getAttribute('data-panel') === t));
        });
      });

      // Sincroniza estado visual das pills, inputs e link do PDF
      function syncPeriodControls(start, end, label) {
        activeStart = start || CAMPAIGN_START;
        activeEnd = end || CAMPAIGN_END;
        const isFull = (activeStart === CAMPAIGN_START && activeEnd === CAMPAIGN_END);
        activeLabel = isFull ? 'Período completo' : (label || `${fmtDate(activeStart)} a ${fmtDate(activeEnd)}`);

        const inpStart = document.getElementById('filterStartDate');
        const inpEnd = document.getElementById('filterEndDate');
        if (inpStart && activeStart) inpStart.value = activeStart;
        if (inpEnd && activeEnd) inpEnd.value = activeEnd;

        document.querySelectorAll('#periodPills .period-pill').forEach((pill) => {
          const ps = pill.getAttribute('data-range-start');
          const pe = pill.getAttribute('data-range-end');
          pill.classList.toggle('active', ps === activeStart && pe === activeEnd);
        });

        const pdfBtn = document.getElementById('btnPublicPdf');
        if (pdfBtn && PDF_BASE_URL) {
          if (isFull || !activeStart || !activeEnd) {
            pdfBtn.href = PDF_BASE_URL;
            pdfBtn.innerHTML = '&#128196; Baixar PDF Checking';
          } else {
            pdfBtn.href = `${PDF_BASE_URL}?start=${encodeURIComponent(activeStart)}&end=${encodeURIComponent(activeEnd)}`;
            pdfBtn.innerHTML = `&#128196; Baixar PDF (${escH(activeLabel)})`;
          }
        }
      }

      // Gráfico diário SVG interativo
      const chartCard = document.getElementById('dailyChartCard');
      const chartBox = document.getElementById('dailyChartBox');
      const tip = document.getElementById('chartTooltip');

      function renderDailyChart(rows) {
        if (!chartBox || !chartCard) return;
        if (!Array.isArray(rows) || rows.length === 0) {
          chartCard.style.display = 'none';
          return;
        }
        chartCard.style.display = '';
        const W = Math.max(640, chartBox.clientWidth || 880);
        const H = 225;
        const padL = 56, padR = 16, padT = 16, padB = 34;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;
        const maxImp = Math.max(1, ...rows.map((d) => Number(d.impressions) || 0));
        const stepX = plotW / rows.length;
        const barW = Math.max(6, Math.min(34, stepX * 0.64));
        const labelEvery = Math.max(1, Math.ceil(rows.length / 12));

        let gridSvg = '';
        for (let i = 0; i <= 4; i++) {
          const v = Math.round((maxImp / 4) * i);
          const y = padT + plotH - (plotH / 4) * i;
          gridSvg += `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="3,3" />`;
          gridSvg += `<text x="${padL - 8}" y="${y + 4}" text-anchor="end" fill="#64748b" font-size="10.5">${fmtInt(v)}</text>`;
        }

        let barsSvg = '';
        rows.forEach((d, i) => {
          const imp = Number(d.impressions) || 0;
          const bh = Math.max(2, (imp / maxImp) * plotH);
          const x = padL + i * stepX + (stepX - barW) / 2;
          const y = padT + plotH - bh;
          barsSvg += `<rect data-bar-idx="${i}" x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${barW.toFixed(1)}" height="${bh.toFixed(1)}" rx="4" fill="#2563eb" style="cursor:pointer; transition:fill .12s;" />`;
          if (i % labelEvery === 0 || i === rows.length - 1) {
            const tx = padL + i * stepX + stepX / 2;
            barsSvg += `<text x="${tx.toFixed(1)}" y="${H - 10}" text-anchor="middle" fill="#64748b" font-size="10.5">${escH(fmtShortDate(d.date))}</text>`;
          }
        });

        chartBox.innerHTML = `<svg viewBox="0 0 ${W} ${H}" style="width:100%; height:auto; display:block;">${gridSvg}${barsSvg}</svg>`;

        chartBox.querySelectorAll('[data-bar-idx]').forEach((rect) => {
          const idx = Number(rect.getAttribute('data-bar-idx'));
          const d = rows[idx];
          const showTip = (ev) => {
            rect.setAttribute('fill', '#1d4ed8');
            tip.innerHTML = `<strong>${escH(fmtDate(d.date))}</strong><br/>Impressões: <strong>${fmtInt(d.impressions)}</strong><br/>Cliques: <strong>${fmtInt(d.clicks)}</strong> &bull; CTR: <strong>${fmtDec(d.ctr, 2)}%</strong>`;
            tip.style.display = 'block';
            const x = Math.min(window.innerWidth - 210, (ev.clientX || 100) + 14);
            const y = Math.max(12, (ev.clientY || 100) - 64);
            tip.style.left = x + 'px';
            tip.style.top = y + 'px';
          };
          rect.addEventListener('mouseenter', showTip);
          rect.addEventListener('mousemove', showTip);
          rect.addEventListener('click', showTip);
          rect.addEventListener('mouseleave', () => {
            rect.setAttribute('fill', '#2563eb');
            tip.style.display = 'none';
          });
        });
      }

      renderDailyChart(DAILY);

      function applyFreshPayload(d) {
        if (!d) return;
        const totImpSafe = Math.max(1, Number(d.delivered) || 0);

        const elPeriod = document.getElementById('heroPeriodText');
        const elDel = document.getElementById('kpiDelivered');
        const elMeta = document.getElementById('kpiMetaText');
        const elProgWrap = document.getElementById('kpiProgWrap');
        const elProgFill = document.getElementById('kpiProgFill');
        const elClk = document.getElementById('kpiClicks');
        const elCtr = document.getElementById('kpiCtr');
        const elView = document.getElementById('kpiViewability');
        const elFoot = document.getElementById('footerUpdatedAt');

        if (elPeriod && d.period_label) {
          elPeriod.textContent = d.is_full_range ? d.period_label : `${d.period_label} (recorte)`;
        }
        if (elDel) elDel.textContent = fmtInt(d.delivered);
        if (elClk) elClk.textContent = fmtInt(d.clicks);
        if (elCtr) elCtr.textContent = `${fmtDec(d.ctr, 2)}%`;
        if (elView) elView.textContent = Number(d.viewability) > 0 ? `${fmtDec(d.viewability, 1)}%` : '—';
        if (elFoot && d.updated_at_label) elFoot.textContent = d.updated_at_label;

        if (Number(d.contracted) > 0 && d.pct_goal !== null) {
          const metaPrefix = d.is_full_range ? 'Meta contratada' : 'Meta total da campanha';
          if (elMeta) elMeta.innerHTML = `${metaPrefix}: <strong>${fmtInt(d.contracted)}</strong> (${fmtDec(d.pct_goal, 1)}%)`;
          if (elProgWrap) elProgWrap.style.display = '';
          if (elProgFill) elProgFill.style.width = `${Math.min(100, Math.max(0, Number(d.pct_goal) || 0))}%`;
        } else {
          if (elMeta) elMeta.textContent = 'Total auditado pelo Ad Server';
          if (elProgWrap) elProgWrap.style.display = 'none';
        }

        DAILY = Array.isArray(d.daily) ? d.daily : [];
        CREATIVES = Array.isArray(d.creatives) ? d.creatives : [];
        const adUnits = Array.isArray(d.adUnits) ? d.adUnits : [];
        const devices = Array.isArray(d.devices) ? d.devices : [];

        renderDailyChart(DAILY);

        const tbDaily = document.getElementById('tbodyPubDaily');
        if (tbDaily) {
          tbDaily.innerHTML = DAILY.map((row) => `
            <tr>
              <td><strong>${escH(fmtDate(row.date))}</strong></td>
              <td class="tr"><strong>${fmtInt(row.impressions)}</strong></td>
              <td class="tr">${fmtInt(row.clicks)}</td>
              <td class="tr">${fmtDec(row.ctr, 2)}%</td>
              <td class="tr">${Number(row.viewability) > 0 ? `${fmtDec(row.viewability, 1)}%` : '—'}</td>
            </tr>
          `).join('') || '<tr><td colspan="5" style="text-align:center; color:#64748b; padding:20px;">Nenhuma entrega registrada neste período.</td></tr>';
        }

        const tbCreative = document.getElementById('tbodyPubCreative');
        if (tbCreative) {
          tbCreative.innerHTML = CREATIVES.map((c, idx) => {
            const share = ((Number(c.impressions) || 0) / totImpSafe) * 100;
            const img = safeUrl(c.image_url);
            const hasPrev = Boolean(img || safeUrl(c.preview_url));
            const thumbHtml = img
              ? `<img src="${escH(img)}" alt="" loading="lazy" data-open-creative="${idx}" style="width:68px; height:32px; object-fit:contain; border-radius:4px; border:1px solid #cbd5e1; background:#f8fafc; cursor:pointer; flex-shrink:0;" title="Clique para ampliar" />`
              : '';
            const nameHtml = hasPrev
              ? `<button type="button" data-open-creative="${idx}" style="background:none; border:0; padding:0; text-align:left; font:inherit; color:#0f172a; cursor:pointer; text-decoration:underline; text-decoration-color:#cbd5e1; text-underline-offset:3px;">${escH(c.name || '—')}</button>
                 <button type="button" data-open-creative="${idx}" style="margin-left:auto; flex-shrink:0; padding:3px 9px; font-size:11.5px; font-weight:700; color:#1d4ed8; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; cursor:pointer;">Ver peça</button>`
              : `<span>${escH(c.name || '—')}</span>`;
            return `
              <tr>
                <td><span class="badge-size">${escH(c.size || '—')}</span></td>
                <td><div style="display:flex; align-items:center; gap:10px;">${thumbHtml}${nameHtml}</div></td>
                <td class="tr"><strong>${fmtInt(c.impressions)}</strong></td>
                <td class="tr">${fmtDec(share, 1)}%</td>
                <td class="tr">${fmtInt(c.clicks)}</td>
                <td class="tr">${fmtDec(c.ctr, 2)}%</td>
                <td class="tr">${Number(c.viewability) > 0 ? `${fmtDec(c.viewability, 1)}%` : '—'}</td>
              </tr>
            `;
          }).join('') || '<tr><td colspan="7" style="text-align:center; color:#64748b; padding:20px;">Sem detalhamento de criativos neste período.</td></tr>';
        }

        const tbAdunit = document.getElementById('tbodyPubAdunit');
        if (tbAdunit) {
          tbAdunit.innerHTML = adUnits.map((u) => {
            const share = ((Number(u.impressions) || 0) / totImpSafe) * 100;
            return `
              <tr>
                <td>${escH(u.name || '—')}</td>
                <td class="tr"><strong>${fmtInt(u.impressions)}</strong></td>
                <td class="tr">${fmtDec(share, 1)}%</td>
                <td class="tr">${fmtInt(u.clicks)}</td>
                <td class="tr">${fmtDec(u.ctr, 2)}%</td>
                <td class="tr">${Number(u.viewability) > 0 ? `${fmtDec(u.viewability, 1)}%` : '—'}</td>
              </tr>
            `;
          }).join('') || '<tr><td colspan="6" style="text-align:center; color:#64748b; padding:20px;">Sem detalhamento de blocos neste período.</td></tr>';
        }

        const tbDevice = document.getElementById('tbodyPubDevice');
        if (tbDevice) {
          tbDevice.innerHTML = devices.map((dev) => {
            const share = ((Number(dev.impressions) || 0) / totImpSafe) * 100;
            return `
              <tr>
                <td><strong>${escH(dev.name || '—')}</strong></td>
                <td>
                  <div class="share-bar-wrap">
                    <div class="share-bar"><span style="width:${Math.min(100, Number(share.toFixed(1)))}%;"></span></div>
                    <span style="font-size:12px; color:#475569; width:44px; text-align:right;">${fmtDec(share, 1)}%</span>
                  </div>
                </td>
                <td class="tr"><strong>${fmtInt(dev.impressions)}</strong></td>
                <td class="tr">${fmtInt(dev.clicks)}</td>
                <td class="tr">${fmtDec(dev.ctr, 2)}%</td>
                <td class="tr">${Number(dev.viewability) > 0 ? `${fmtDec(dev.viewability, 1)}%` : '—'}</td>
              </tr>
            `;
          }).join('') || '<tr><td colspan="6" style="text-align:center; color:#64748b; padding:20px;">Sem detalhamento de dispositivos neste período.</td></tr>';
        }
      }

      // Atualização ao vivo com barra de progresso e suporte a qualquer recorte
      async function runLiveRefresh(force = false, startOverride = null, endOverride = null, labelOverride = null) {
        if (!REFRESH_URL) return;
        const reqStart = startOverride || activeStart || CAMPAIGN_START;
        const reqEnd = endOverride || activeEnd || CAMPAIGN_END;
        syncPeriodControls(reqStart, reqEnd, labelOverride);

        const mySeq = ++activeSeq;
        const bar = document.getElementById('liveRefreshBar');
        const txt = document.getElementById('liveRefreshText');
        const pctEl = document.getElementById('liveRefreshPct');
        const fill = document.getElementById('liveRefreshFill');
        const kpiGrid = document.getElementById('pubKpiGrid');
        const btnManual = document.getElementById('btnManualRefresh');

        if (btnManual) btnManual.disabled = true;
        if (kpiGrid) kpiGrid.classList.add('is-syncing');
        if (bar) {
          bar.style.display = '';
          bar.classList.remove('is-done', 'is-warn');
        }

        const rangeDesc = (reqStart === CAMPAIGN_START && reqEnd === CAMPAIGN_END)
          ? 'período completo'
          : `${fmtDate(reqStart)} a ${fmtDate(reqEnd)}`;

        let pct = 6;
        const setProgress = (val, label) => {
          if (mySeq !== activeSeq) return;
          pct = Math.max(pct, Math.min(100, val));
          if (fill) fill.style.width = `${pct}%`;
          if (pctEl) pctEl.textContent = `${Math.round(pct)}%`;
          if (label && txt) txt.textContent = label;
        };

        setProgress(8, `Consultando Google Ad Manager (${rangeDesc})...`);

        const startedAt = Date.now();
        const timer = setInterval(() => {
          if (mySeq !== activeSeq) { clearInterval(timer); return; }
          const elapsed = (Date.now() - startedAt) / 1000;
          if (pct < 28) {
            setProgress(pct + 4.2, `Consultando Google Ad Manager (${rangeDesc})...`);
          } else if (pct < 58) {
            setProgress(pct + 3.2, `Atualizando entregas diárias e criativos (${rangeDesc})...`);
          } else if (pct < 82) {
            setProgress(pct + 1.8, 'Processando blocos, dispositivos e viewability...');
          } else if (pct < 94 && elapsed > 4) {
            setProgress(pct + 0.7, 'Finalizando consolidação dos dados...');
          }
        }, 320);

        try {
          const resp = await fetch(REFRESH_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({
              force: Boolean(force),
              start_date: reqStart,
              end_date: reqEnd,
            }),
          });

          const json = await resp.json().catch(() => null);
          clearInterval(timer);
          if (mySeq !== activeSeq) return;

          if (json && json.data) {
            applyFreshPayload(json.data);
          }

          if (json && json.ok) {
            let doneMsg = `✓ Dados atualizados ao vivo (${rangeDesc}) às ${json.data?.updated_time || ''}`;
            if (json.cached) {
              doneMsg = `✓ Dados carregados (${rangeDesc}) • atualizado às ${json.data?.updated_time || ''}`;
            } else if (json.local_filter) {
              doneMsg = `✓ Exibindo recorte de ${rangeDesc}`;
            }
            setProgress(100, doneMsg);
            if (bar) bar.classList.add('is-done');
          } else {
            if (bar) bar.classList.add('is-warn');
            if (txt) txt.textContent = (json && json.message) || 'Exibindo último retrato salvo (não foi possível atualizar agora).';
            if (pctEl) pctEl.textContent = '';
          }
        } catch (err) {
          clearInterval(timer);
          if (mySeq !== activeSeq) return;
          if (bar) bar.classList.add('is-warn');
          if (txt) txt.textContent = 'Exibindo último retrato salvo (falha de conexão temporária).';
          if (pctEl) pctEl.textContent = '';
        } finally {
          if (mySeq === activeSeq) {
            if (kpiGrid) kpiGrid.classList.remove('is-syncing');
            if (btnManual) btnManual.disabled = false;
          }
        }
      }

      // Eventos das pills de mês / período completo
      document.querySelectorAll('#periodPills .period-pill').forEach((pill) => {
        pill.addEventListener('click', () => {
          const s = pill.getAttribute('data-range-start');
          const e = pill.getAttribute('data-range-end');
          const lbl = pill.getAttribute('data-range-label');
          runLiveRefresh(false, s, e, lbl);
        });
      });

      // Evento do filtro de datas personalizado
      const btnApply = document.getElementById('btnApplyRange');
      if (btnApply) {
        btnApply.addEventListener('click', () => {
          let s = document.getElementById('filterStartDate')?.value || CAMPAIGN_START;
          let e = document.getElementById('filterEndDate')?.value || CAMPAIGN_END;
          if (s > e) { const tmp = s; s = e; e = tmp; }
          if (CAMPAIGN_START && s < CAMPAIGN_START) s = CAMPAIGN_START;
          if (CAMPAIGN_END && e > CAMPAIGN_END) e = CAMPAIGN_END;
          runLiveRefresh(false, s, e, null);
        });
      }

      const btnManual = document.getElementById('btnManualRefresh');
      if (btnManual) {
        btnManual.addEventListener('click', () => runLiveRefresh(true, activeStart, activeEnd, activeLabel));
      }

      if (CAN_LIVE_REFRESH) {
        runLiveRefresh(false, CAMPAIGN_START, CAMPAIGN_END, 'Período completo');
      }

      // Modais (criativo e comprovantes)
      function closeOverlay() {
        const el = document.getElementById('pubCheckingModal');
        if (el) el.remove();
      }

      function openCreativeModal(idx) {
        const c = CREATIVES[idx];
        if (!c) return;
        closeOverlay();

        const imgUrl = safeUrl(c.image_url);
        const prevUrl = safeUrl(c.preview_url);
        const destUrl = safeUrl(c.destination_url);
        const defaultMode = imgUrl ? 'image' : 'iframe';

        const overlay = document.createElement('div');
        overlay.id = 'pubCheckingModal';
        overlay.style.cssText = 'position:fixed; inset:0; z-index:99999; background:rgba(15,23,42,0.72); display:flex; align-items:center; justify-content:center; padding:16px;';
        overlay.innerHTML = `
          <div style="width:100%; max-width:1020px; max-height:92vh; overflow:auto; background:#fff; border-radius:14px; box-shadow:0 24px 60px rgba(0,0,0,0.35);">
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid #e2e8f0;">
              <div>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                  <span class="badge-size">${escH(c.size)}</span>
                  <strong style="font-size:15px;">${escH(c.name)}</strong>
                </div>
                <div style="margin-top:4px; font-size:12px; color:#64748b;">
                  Impressões: <strong>${fmtInt(c.impressions)}</strong> &bull; Cliques: <strong>${fmtInt(c.clicks)}</strong> &bull; CTR: <strong>${fmtDec(c.ctr, 2)}%</strong>
                </div>
              </div>
              <button type="button" data-close-modal="1" style="border:1px solid #cbd5e1; background:#fff; border-radius:8px; padding:6px 11px; font-size:12.5px; font-weight:700; cursor:pointer;">Fechar</button>
            </div>
            <div style="padding:18px 20px; background:#f8fafc; text-align:center;">
              ${imgUrl && prevUrl ? `
                <div style="display:inline-flex; gap:6px; margin-bottom:12px;">
                  <button type="button" data-pm="image" style="padding:5px 10px; font-size:12px; font-weight:700; border-radius:6px; border:1px solid #1d4ed8; background:#1d4ed8; color:#fff; cursor:pointer;">Imagem</button>
                  <button type="button" data-pm="iframe" style="padding:5px 10px; font-size:12px; font-weight:700; border-radius:6px; border:1px solid #cbd5e1; background:#fff; color:#334155; cursor:pointer;">Prévia Interativa</button>
                </div>
              ` : ''}
              <div id="pubModalStage"></div>
            </div>
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:12px 20px; border-top:1px solid #e2e8f0;">
              <div>
                ${destUrl ? `<a href="${escH(destUrl)}" target="_blank" rel="noopener noreferrer" style="padding:6px 12px; font-size:12px; font-weight:700; color:#1d4ed8; background:#eff6ff; border:1px solid #bfdbfe; border-radius:7px; text-decoration:none;">Acessar link de destino &#8599;</a>` : ''}
              </div>
              <button type="button" data-close-modal="1" style="border:0; background:#0f172a; color:#fff; border-radius:7px; padding:7px 14px; font-size:12.5px; font-weight:700; cursor:pointer;">Fechar</button>
            </div>
          </div>
        `;

        const renderStage = (mode) => {
          const st = overlay.querySelector('#pubModalStage');
          if (mode === 'image' && imgUrl) {
            st.innerHTML = `<img src="${escH(imgUrl)}" alt="" style="display:block; max-width:100%; max-height:62vh; margin:0 auto; border-radius:8px; border:1px solid #e2e8f0; background:#fff; object-fit:contain;" />`;
          } else if (prevUrl) {
            const mS = String(c.size || '').match(/^(\d+)\s*x\s*(\d+)/i);
            const w = Number(c.width) || (mS ? Number(mS[1]) : 728);
            const h = Number(c.height) || (mS ? Number(mS[2]) : 250);
            st.innerHTML = `<div style="overflow:auto;"><iframe src="${escH(prevUrl)}" width="${w}" height="${h}" style="max-width:100%; border:1px solid #e2e8f0; border-radius:8px; background:#fff;" sandbox="allow-scripts allow-same-origin allow-popups"></iframe></div>`;
          }
        };

        overlay.addEventListener('click', (ev) => {
          if (ev.target === overlay || ev.target.closest('[data-close-modal]')) return closeOverlay();
          const b = ev.target.closest('[data-pm]');
          if (b) {
            const m = b.getAttribute('data-pm');
            overlay.querySelectorAll('[data-pm]').forEach((x) => {
              const on = x.getAttribute('data-pm') === m;
              x.style.background = on ? '#1d4ed8' : '#fff';
              x.style.color = on ? '#fff' : '#334155';
              x.style.borderColor = on ? '#1d4ed8' : '#cbd5e1';
            });
            renderStage(m);
          }
        });

        document.body.appendChild(overlay);
        renderStage(defaultMode);
      }

      function openShotModal(idx) {
        const s = SHOTS[idx];
        if (!s) return;
        closeOverlay();
        const overlay = document.createElement('div');
        overlay.id = 'pubCheckingModal';
        overlay.style.cssText = 'position:fixed; inset:0; z-index:99999; background:rgba(15,23,42,0.82); display:flex; align-items:center; justify-content:center; padding:16px;';
        overlay.innerHTML = `
          <div style="max-width:1060px; max-height:92vh; overflow:auto; background:#fff; border-radius:12px; padding:14px; text-align:center;">
            <img src="${escH(s.url)}" alt="" style="max-width:100%; max-height:76vh; border-radius:8px; display:block; margin:0 auto;" />
            ${s.caption ? `<div style="margin-top:10px; font-size:13px; color:#334155;">${escH(s.caption)}</div>` : ''}
            <button type="button" data-close-modal="1" style="margin-top:12px; border:0; background:#0f172a; color:#fff; border-radius:7px; padding:7px 16px; font-size:12.5px; font-weight:700; cursor:pointer;">Fechar</button>
          </div>
        `;
        overlay.addEventListener('click', (ev) => {
          if (ev.target === overlay || ev.target.closest('[data-close-modal]')) closeOverlay();
        });
        document.body.appendChild(overlay);
      }

      document.addEventListener('click', (ev) => {
        const cEl = ev.target.closest('[data-open-creative]');
        if (cEl) { ev.preventDefault(); openCreativeModal(Number(cEl.getAttribute('data-open-creative'))); return; }
        const sEl = ev.target.closest('[data-open-shot]');
        if (sEl) { ev.preventDefault(); openShotModal(Number(sEl.getAttribute('data-open-shot'))); }
      });
      document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') closeOverlay(); });
    })();
  </script>
</body>
</html>
