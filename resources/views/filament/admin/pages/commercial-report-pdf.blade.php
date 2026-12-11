<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório Financeiro e Metas</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9px; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .kpi-table { margin-bottom: 12px; }
        .kpi-table td { width: 25%; border: 1px solid #cbd5e1; padding: 7px 9px; background: #f8fafc; vertical-align: top; }
        .kpi-lbl { font-size: 7.5px; font-weight: bold; text-transform: uppercase; color: #475569; }
        .kpi-val { font-size: 13px; font-weight: bold; margin-top: 3px; color: #0f172a; }
        .kpi-sub { font-size: 7.5px; color: #64748b; margin-top: 2px; }
        h2 { font-size: 9.5px; text-transform: uppercase; background: #0f172a; color: #ffffff; padding: 5px 8px; margin: 10px 0 0; }
        .data-table th { background: #e2e8f0; color: #1e293b; font-size: 7.5px; text-transform: uppercase; text-align: left; padding: 4px 6px; border: 1px solid #cbd5e1; }
        .data-table td { padding: 4px 6px; border: 1px solid #cbd5e1; color: #0f172a; }
        .num { text-align: right; }
        .green { color: #059669; font-weight: bold; }
        .amber { color: #d97706; font-weight: bold; }
        .blue { color: #1d4ed8; font-weight: bold; }
    </style>
</head>
<body>
@php
    $summary = $report['summary'];
    $statusMap = ['approved' => 'Aprovada', 'invoiced' => 'Faturada', 'pending' => 'Aguardando Aprovação'];
    $comp = str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '/' . $year;
@endphp

<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <div style="font-size:14px; font-weight:bold;">REDE PAMPA - RELATÓRIO FINANCEIRO E METAS</div>
                <div style="font-size:8.5px; color:#475569;">Competência: <strong>{{ $comp }}</strong> | Emitido em {{ now()->format('d/m/Y H:i') }}</div>
            </td>
            <td style="text-align:right; font-size:7.5px; color:#475569;">
                Realizado = Aprovada + Faturada<br>
                Projetado = Realizado + Aguardando Aprovação
            </td>
        </tr>
    </table>
</div>

<table class="kpi-table">
    <tr>
        <td>
            <div class="kpi-lbl">Realizado (Aprov. + Fat.)</div>
            <div class="kpi-val green">R$ {{ number_format($summary['realized']['net'], 2, ',', '.') }}</div>
            <div class="kpi-sub">Bruto: R$ {{ number_format($summary['realized']['gross'], 2, ',', '.') }} ({{ $summary['realized']['orders_count'] }} PIs)</div>
        </td>
        <td>
            <div class="kpi-lbl">Aguardando Aprovação</div>
            <div class="kpi-val amber">R$ {{ number_format($summary['pending']['net'], 2, ',', '.') }}</div>
            <div class="kpi-sub">Bruto: R$ {{ number_format($summary['pending']['gross'], 2, ',', '.') }} ({{ $summary['pending']['orders_count'] }} PIs)</div>
        </td>
        <td>
            <div class="kpi-lbl">Projetado Total</div>
            <div class="kpi-val blue">R$ {{ number_format($summary['projected']['net'], 2, ',', '.') }}</div>
            <div class="kpi-sub">Bruto Projetado: R$ {{ number_format($summary['projected']['gross'], 2, ',', '.') }}</div>
        </td>
        <td>
            <div class="kpi-lbl">Meta x Realizado / Projetado</div>
            <div class="kpi-val">{{ $summary['attainment_pct'] !== null ? $summary['attainment_pct'] . '%' : 'Sem meta' }}</div>
            <div class="kpi-sub">Meta: R$ {{ number_format($summary['target_total'], 2, ',', '.') }} @if ($summary['projected_pct'] !== null) | Proj.: {{ $summary['projected_pct'] }}% @endif</div>
        </td>
    </tr>
</table>

<h2>Desempenho por Executivo (Base por Veículo)</h2>
<table class="data-table">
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
    <tbody>
        @forelse ($report['executives'] as $row)
            <tr>
                <td><strong>{{ $row['name'] }}</strong></td>
                <td class="num">R$ {{ number_format($row['target'], 2, ',', '.') }}</td>
                <td class="num green">R$ {{ number_format($row['realized_goal_basis'], 2, ',', '.') }}</td>
                <td class="num"><strong>{{ $row['attainment_pct'] !== null ? $row['attainment_pct'] . '%' : '-' }}</strong></td>
                <td class="num amber">R$ {{ number_format($row['pending_goal_basis'], 2, ',', '.') }}</td>
                <td class="num blue">R$ {{ number_format($row['projected_goal_basis'], 2, ',', '.') }}</td>
                <td class="num blue">{{ $row['projected_pct'] !== null ? $row['projected_pct'] . '%' : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align:center;">Sem dados no período.</td></tr>
        @endforelse
    </tbody>
</table>

<h2>Por Grupo / Vertical</h2>
<table class="data-table">
    <thead>
        <tr>
            <th>Grupo / Vertical</th>
            <th class="num">Realizado Líq.</th>
            <th class="num">Aguardando Líq.</th>
            <th class="num">Projetado Líq.</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['groups'] as $gRow)
            <tr>
                <td><strong>{{ $gRow['name'] }}</strong></td>
                <td class="num green">R$ {{ number_format($gRow['realized_net'], 2, ',', '.') }}</td>
                <td class="num amber">R$ {{ number_format($gRow['pending_net'], 2, ',', '.') }}</td>
                <td class="num blue">R$ {{ number_format($gRow['projected_net'], 2, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="4" style="text-align:center;">Sem movimentação por grupo.</td></tr>
        @endforelse
    </tbody>
</table>

<h2>PIs Consideradas no Período</h2>
<table class="data-table">
    <thead>
        <tr>
            <th>Nº PI</th>
            <th>Origem</th>
            <th>Status</th>
            <th>Executivo</th>
            <th>Grupo</th>
            <th>Veículo</th>
            <th>Cliente</th>
            <th>Modalidade</th>
                <th>Tipo Fat.</th>
            <th class="num">Bruto</th>
            <th class="num">Líquido</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['orders'] as $oRow)
            <tr>
                <td><strong>{{ $oRow['pi_number'] }}</strong></td>
                <td>{{ $oRow['origin'] ?? 'Sistema' }}</td>
                <td>{{ $statusMap[$oRow['status']] ?? $oRow['status'] }}</td>
                <td>{{ $oRow['executive_name'] }}</td>
                <td>{{ $oRow['group_name'] }}</td>
                <td>{{ $oRow['vehicle_name'] }}</td>
                <td>{{ $oRow['client_name'] }}</td>
                <td>{{ $oRow['billing_type'] }}</td>
                <td>{{ $oRow['invoicing_type'] ?? 'Normal' }}</td>
                <td class="num">R$ {{ number_format($oRow['gross_total'], 2, ',', '.') }}</td>
                <td class="num"><strong>R$ {{ number_format($oRow['net_total'], 2, ',', '.') }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="11" style="text-align:center;">Nenhuma PI encontrada com os filtros atuais.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
