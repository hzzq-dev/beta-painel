<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title>Checking Digital — {{ $report->campaign_name ?: $report->title }}</title>
  <style>
    @page { margin: 14mm 14mm 16mm 14mm; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5px; color: #0f172a; margin: 0; line-height: 1.4; }
    .header-tbl { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
    .header-tbl td { vertical-align: middle; padding-bottom: 8px; }
    .logo-img { max-height: 44px; max-width: 170px; }
    .doc-tag { font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: #2563eb; }
    .doc-title { font-size: 15px; font-weight: bold; color: #0f172a; margin: 2px 0; }
    .doc-sub { font-size: 9px; color: #475569; }
    .meta-tbl { width: 100%; border-collapse: collapse; margin-bottom: 12px; background: #f8fafc; border: 1px solid #e2e8f0; }
    .meta-tbl td { padding: 5px 8px; border: 1px solid #e2e8f0; font-size: 8.8px; }
    .meta-lbl { color: #64748b; font-weight: bold; width: 15%; background: #f1f5f9; text-transform: uppercase; font-size: 7.5px; }
    .kpi-tbl { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 12px -6px; }
    .kpi-card { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 9px; background: #ffffff; vertical-align: top; }
    .kpi-card.dark { background: #0f172a; color: #ffffff; border-color: #0f172a; }
    .kpi-lbl { font-size: 7.4px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; font-weight: bold; }
    .kpi-card.dark .kpi-lbl { color: #94a3b8; }
    .kpi-val { font-size: 14px; font-weight: bold; margin-top: 3px; color: #0f172a; }
    .kpi-card.dark .kpi-val { color: #ffffff; }
    .kpi-sub { font-size: 7.8px; color: #475569; margin-top: 2px; }
    .kpi-card.dark .kpi-sub { color: #cbd5e1; }
    .bar-bg { width: 100%; height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden; margin-top: 4px; }
    .bar-fill { height: 6px; background: #10b981; }
    .sec-title { font-size: 10.5px; font-weight: bold; color: #0f172a; border-left: 3.5px solid #2563eb; padding-left: 7px; margin: 14px 0 7px; text-transform: uppercase; letter-spacing: 0.4px; }
    .data-tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 8.5px; }
    .data-tbl th { background: #0f172a; color: #ffffff; text-align: left; padding: 5px 6px; font-weight: bold; font-size: 7.8px; text-transform: uppercase; }
    .data-tbl td { padding: 4.5px 6px; border-bottom: 1px solid #e2e8f0; }
    .data-tbl tr:nth-child(even) td { background: #f8fafc; }
    .tr { text-align: right; }
    .tc { text-align: center; }
    .chart-box { border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px; margin-bottom: 10px; background: #ffffff; }
    .notes-box { border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 6px; padding: 9px 11px; white-space: pre-line; font-size: 9px; color: #1e293b; }
    .shots-tbl { width: 100%; border-collapse: separate; border-spacing: 8px; margin: 0 -8px; }
    .shot-cell { width: 50%; vertical-align: top; border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px; background: #ffffff; page-break-inside: avoid; }
    .shot-img { width: 100%; max-height: 210px; object-fit: contain; display: block; margin: 0 auto 5px; }
    .shot-cap { font-size: 8px; color: #334155; text-align: center; font-weight: bold; }
    .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    .pb-avoid { page-break-inside: avoid; }
  </style>
</head>
<body>
  <table class="header-tbl">
    <tr>
      <td style="width:32%;">
        @if ($logoDataUri)
          <img src="{{ $logoDataUri }}" alt="Logo" class="logo-img" />
        @else
          <div style="font-size:15px; font-weight:bold; color:#0f172a;">{{ $report->vehicle?->name ?: $brandName }}</div>
        @endif
      </td>
      <td style="text-align:right;">
        <div class="doc-tag">Relatório de Entrega &amp; Checking Digital &bull; Google Ad Manager</div>
        <div class="doc-title">{{ $report->campaign_name ?: $report->title }}</div>
        <div class="doc-sub">
          Período: <strong>{{ optional($report->start_date)->format('d/m/Y') ?: '—' }}</strong> a <strong>{{ optional($report->end_date)->format('d/m/Y') ?: '—' }}</strong>
          @if ($report->gam_order_id)
            &nbsp;&bull;&nbsp; Order GAM #{{ $report->gam_order_id }}
          @endif
        </div>
      </td>
    </tr>
  </table>

  <table class="meta-tbl">
    <tr>
      <td class="meta-lbl">Cliente</td>
      <td style="width:35%;"><strong>{{ $report->client_name ?: '—' }}</strong></td>
      <td class="meta-lbl">Agência</td>
      <td style="width:35%;">{{ $report->agency_name ?: 'Direto / Não informada' }}</td>
    </tr>
    <tr>
      <td class="meta-lbl">Veículo</td>
      <td>{{ $report->vehicle?->name ?: $brandName }}</td>
      <td class="meta-lbl">PI Vinculada</td>
      <td>{{ $report->pi_number ?: '—' }}</td>
    </tr>
  </table>

  @php
    $pct = (float) $report->delivery_percent;
    $barPct = min(100, max(0, $pct));
    $totImp = max(1, (int) $report->delivered_impressions);
  @endphp

  <table class="kpi-tbl">
    <tr>
      <td class="kpi-card dark" style="width:24%;">
        <div class="kpi-lbl">Impressões Entregues</div>
        <div class="kpi-val">{{ number_format((int) $report->delivered_impressions, 0, ',', '.') }}</div>
        <div class="kpi-sub">Total contabilizado GAM</div>
      </td>
      <td class="kpi-card" style="width:26%;">
        <div class="kpi-lbl">Meta Contratada</div>
        <div class="kpi-val">
          @if ((int) $report->contracted_impressions > 0)
            {{ number_format((int) $report->contracted_impressions, 0, ',', '.') }}
          @else
            —
          @endif
        </div>
        @if ((int) $report->contracted_impressions > 0)
          <div class="kpi-sub">Entrega: <strong>{{ number_format($pct, 1, ',', '.') }}%</strong></div>
          <div class="bar-bg"><div class="bar-fill" style="width:{{ $barPct }}%;"></div></div>
        @else
          <div class="kpi-sub">Sem meta informada</div>
        @endif
      </td>
      <td class="kpi-card" style="width:16%;">
        <div class="kpi-lbl">Cliques</div>
        <div class="kpi-val">{{ number_format((int) $report->total_clicks, 0, ',', '.') }}</div>
        <div class="kpi-sub">Interações diretas</div>
      </td>
      <td class="kpi-card" style="width:16%;">
        <div class="kpi-lbl">CTR Médio</div>
        <div class="kpi-val">{{ number_format((float) $report->ctr, 2, ',', '.') }}%</div>
        <div class="kpi-sub">Taxa de cliques</div>
      </td>
      <td class="kpi-card" style="width:18%;">
        <div class="kpi-lbl">Viewability</div>
        <div class="kpi-val">{{ (float) $report->viewability_rate > 0 ? number_format((float) $report->viewability_rate, 1, ',', '.') . '%' : '—' }}</div>
        <div class="kpi-sub">Active View</div>
      </td>
    </tr>
  </table>

  @if ($dailyChartDataUri)
    <div class="pb-avoid">
      <div class="sec-title">Evolução Diária de Impressões</div>
      <div class="chart-box">
        <img src="{{ $dailyChartDataUri }}" alt="Gráfico Diário" style="width:100%; height:auto; display:block;" />
      </div>
    </div>
  @endif

  @if (! empty($report->creative_breakdown))
    <div class="pb-avoid">
      <div class="sec-title">Desempenho por Criativo / Formato</div>
      <table class="data-tbl">
        <thead>
          <tr>
            <th style="width:14%;">Formato</th>
            <th>Criativo</th>
            <th class="tr" style="width:14%;">Impressões</th>
            <th class="tr" style="width:11%;">Share</th>
            <th class="tr" style="width:11%;">Cliques</th>
            <th class="tr" style="width:10%;">CTR</th>
            <th class="tr" style="width:11%;">Viewab.</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($report->creative_breakdown as $row)
            @php $share = (((int) ($row['impressions'] ?? 0)) / $totImp) * 100; @endphp
            <tr>
              <td><strong>{{ $row['size'] ?? '—' }}</strong></td>
              <td>{{ $row['name'] ?? '—' }}</td>
              <td class="tr">{{ number_format((int) ($row['impressions'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format($share, 1, ',', '.') }}%</td>
              <td class="tr">{{ number_format((int) ($row['clicks'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format((float) ($row['ctr'] ?? 0), 2, ',', '.') }}%</td>
              <td class="tr">{{ (float) ($row['viewability'] ?? 0) > 0 ? number_format((float) $row['viewability'], 1, ',', '.') . '%' : '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @if (! empty($report->ad_unit_breakdown))
    <div class="pb-avoid">
      <div class="sec-title">Desempenho por Bloco de Anúncio / Site</div>
      <table class="data-tbl">
        <thead>
          <tr>
            <th>Bloco / Inventário</th>
            <th class="tr" style="width:15%;">Impressões</th>
            <th class="tr" style="width:11%;">Share</th>
            <th class="tr" style="width:11%;">Cliques</th>
            <th class="tr" style="width:10%;">CTR</th>
            <th class="tr" style="width:11%;">Viewab.</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($report->ad_unit_breakdown as $row)
            @php $share = (((int) ($row['impressions'] ?? 0)) / $totImp) * 100; @endphp
            <tr>
              <td>{{ $row['name'] ?? '—' }}</td>
              <td class="tr">{{ number_format((int) ($row['impressions'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format($share, 1, ',', '.') }}%</td>
              <td class="tr">{{ number_format((int) ($row['clicks'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format((float) ($row['ctr'] ?? 0), 2, ',', '.') }}%</td>
              <td class="tr">{{ (float) ($row['viewability'] ?? 0) > 0 ? number_format((float) $row['viewability'], 1, ',', '.') . '%' : '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @if (! empty($report->device_breakdown))
    <div class="pb-avoid">
      <div class="sec-title">Distribuição por Dispositivo</div>
      <table class="data-tbl">
        <thead>
          <tr>
            <th style="width:24%;">Dispositivo</th>
            <th style="width:26%;">Participação</th>
            <th class="tr" style="width:14%;">Impressões</th>
            <th class="tr" style="width:12%;">Cliques</th>
            <th class="tr" style="width:12%;">CTR</th>
            <th class="tr" style="width:12%;">Viewab.</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($report->device_breakdown as $row)
            @php $share = min(100, (((int) ($row['impressions'] ?? 0)) / $totImp) * 100); @endphp
            <tr>
              <td><strong>{{ $row['name'] ?? '—' }}</strong></td>
              <td>
                <div style="display:inline-block; width:72%; height:7px; background:#e2e8f0; border-radius:3px; overflow:hidden; vertical-align:middle;">
                  <div style="width:{{ round($share, 1) }}%; height:7px; background:#2563eb;"></div>
                </div>
                <span style="font-size:8px; color:#475569; margin-left:4px;">{{ number_format($share, 1, ',', '.') }}%</span>
              </td>
              <td class="tr">{{ number_format((int) ($row['impressions'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format((int) ($row['clicks'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format((float) ($row['ctr'] ?? 0), 2, ',', '.') }}%</td>
              <td class="tr">{{ (float) ($row['viewability'] ?? 0) > 0 ? number_format((float) $row['viewability'], 1, ',', '.') . '%' : '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @if (! empty($report->daily_breakdown))
    <div>
      <div class="sec-title">Detalhamento Diário</div>
      <table class="data-tbl">
        <thead>
          <tr>
            <th>Data</th>
            <th class="tr">Impressões</th>
            <th class="tr">Cliques</th>
            <th class="tr">CTR</th>
            <th class="tr">Viewability</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($report->daily_breakdown as $row)
            @php
              $d = (string) ($row['date'] ?? '');
              $dFmt = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) ? "{$m[3]}/{$m[2]}/{$m[1]}" : $d;
            @endphp
            <tr>
              <td>{{ $dFmt }}</td>
              <td class="tr">{{ number_format((int) ($row['impressions'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format((int) ($row['clicks'] ?? 0), 0, ',', '.') }}</td>
              <td class="tr">{{ number_format((float) ($row['ctr'] ?? 0), 2, ',', '.') }}%</td>
              <td class="tr">{{ (float) ($row['viewability'] ?? 0) > 0 ? number_format((float) $row['viewability'], 1, ',', '.') . '%' : '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @if (trim((string) $report->notes) !== '')
    <div class="pb-avoid">
      <div class="sec-title">Observações &amp; Análise OPEC</div>
      <div class="notes-box">{{ $report->notes }}</div>
    </div>
  @endif

  @if (! empty($screenshots))
    <div style="page-break-before: auto;">
      <div class="sec-title">Evidências Visuais de Veiculação (Checking)</div>
      <table class="shots-tbl">
        @foreach (array_chunk($screenshots, 2) as $pair)
          <tr>
            @foreach ($pair as $shot)
              <td class="shot-cell">
                <img src="{{ $shot['data_uri'] }}" alt="Checking" class="shot-img" />
                @if ($shot['caption'] !== '')
                  <div class="shot-cap">{{ $shot['caption'] }}</div>
                @endif
              </td>
            @endforeach
            @if (count($pair) === 1)
              <td style="width:50%;"></td>
            @endif
          </tr>
        @endforeach
      </table>
    </div>
  @endif

  <div class="foot">
    <table style="width:100%; border-collapse:collapse;">
      <tr>
        <td>{{ $brandName }} &bull; OPEC Digital &bull; Dados oficiais via Google Ad Manager API</td>
        <td style="text-align:right;">Emitido em {{ now()->format('d/m/Y H:i') }}</td>
      </tr>
    </table>
  </div>
</body>
</html>
