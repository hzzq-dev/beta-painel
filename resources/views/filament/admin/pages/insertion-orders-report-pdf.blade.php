<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Pedidos de Inserção (PI)</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8.5px; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 7px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .kpi-table { margin-bottom: 10px; }
        .kpi-table td { width: 25%; border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; }
        .kpi-lbl { font-size: 7px; font-weight: bold; text-transform: uppercase; color: #475569; }
        .kpi-val { font-size: 12px; font-weight: bold; margin-top: 2px; color: #0f172a; }
        h2 { font-size: 9px; text-transform: uppercase; background: #0f172a; color: #ffffff; padding: 4px 7px; margin: 10px 0 0; }
        .data-table th { background: #e2e8f0; color: #1e293b; font-size: 7.2px; text-transform: uppercase; text-align: left; padding: 4px 5px; border: 1px solid #cbd5e1; }
        .data-table td { padding: 4px 5px; border: 1px solid #cbd5e1; color: #0f172a; }
        .num { text-align: right; white-space: nowrap; }
        .tot-row td { background: #f1f5f9; font-weight: bold; }
        .green { color: #059669; font-weight: bold; }
        .split-table td.half { width: 50%; vertical-align: top; padding: 0; border: none; }
    </style>
</head>
<body>
@php
    $totals = $dataset['totals'];
@endphp

<div class="header">
    <table>
        <tr>
            <td>
                <div style="font-size:13px; font-weight:bold;">REDE PAMPA - RELATÓRIO DE PEDIDOS DE INSERÇÃO (PI)</div>
                <div style="font-size:8px; color:#475569; margin-top:2px;">Filtros: <strong>{{ $dataset['filters_summary'] }}</strong></div>
            </td>
            <td style="text-align:right; font-size:8px; color:#475569;">
                Emitido em {{ now()->format('d/m/Y H:i') }}
            </td>
        </tr>
    </table>
</div>

<table class="kpi-table">
    <tr>
        <td>
            <div class="kpi-lbl">Quantidade de PIs</div>
            <div class="kpi-val">{{ $totals['count'] }}</div>
        </td>
        <td>
            <div class="kpi-lbl">Total Bruto</div>
            <div class="kpi-val">R$ {{ number_format($totals['gross'], 2, ',', '.') }}</div>
        </td>
        <td>
            <div class="kpi-lbl">Descontos / Comissões</div>
            <div class="kpi-val">R$ {{ number_format($totals['discount'], 2, ',', '.') }}</div>
        </td>
        <td>
            <div class="kpi-lbl">Total Líquido</div>
            <div class="kpi-val green">R$ {{ number_format($totals['net'], 2, ',', '.') }}</div>
        </td>
    </tr>
</table>

<h2>Listagem Completa de PIs</h2>
<table class="data-table">
    <thead>
        <tr>
            <th>Nº PI</th>
            <th>Comp.</th>
            <th>Emissão</th>
            <th>Veículo</th>
            <th>Anunciante</th>
            <th>Mod.</th>
            <th>Agência</th>
            <th>Executivo</th>
            <th>Status</th>
            <th class="num">Bruto</th>
            <th class="num">Líquido</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($dataset['rows'] as $r)
            <tr>
                <td><strong>{{ $r['pi_number'] }}</strong></td>
                <td>{{ $r['competencia'] }}</td>
                <td>{{ $r['issue_date'] }}</td>
                <td>{{ $r['vehicle'] }}</td>
                <td>{{ $r['client'] }}</td>
                <td>{{ $r['billing_type'] }}</td>
                <td>{{ $r['agency'] }}</td>
                <td>{{ $r['executive'] }}</td>
                <td>{{ $r['status'] }}</td>
                <td class="num">R$ {{ number_format($r['gross'], 2, ',', '.') }}</td>
                <td class="num green">R$ {{ number_format($r['net'], 2, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="11" style="text-align:center;">Nenhuma PI encontrada para os filtros selecionados.</td></tr>
        @endforelse
        @if ($dataset['rows'] !== [])
            <tr class="tot-row">
                <td colspan="9">TOTAL ({{ $totals['count'] }} PIs)</td>
                <td class="num">R$ {{ number_format($totals['gross'], 2, ',', '.') }}</td>
                <td class="num green">R$ {{ number_format($totals['net'], 2, ',', '.') }}</td>
            </tr>
        @endif
    </tbody>
</table>

@if ($dataset['rows'] !== [])
<table class="split-table" style="margin-top:8px;">
    <tr>
        <td class="half" style="padding-right:6px;">
            <h2>Resumo por Executivo</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Executivo</th>
                        <th class="num">PIs</th>
                        <th class="num">Bruto</th>
                        <th class="num">Líquido</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dataset['by_executive'] as $g)
                        <tr>
                            <td>{{ $g['name'] }}</td>
                            <td class="num">{{ $g['count'] }}</td>
                            <td class="num">R$ {{ number_format($g['gross'], 2, ',', '.') }}</td>
                            <td class="num green">R$ {{ number_format($g['net'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </td>
        <td class="half" style="padding-left:6px;">
            <h2>Resumo por Agência / Direto</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Agência</th>
                        <th class="num">PIs</th>
                        <th class="num">Bruto</th>
                        <th class="num">Líquido</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dataset['by_agency'] as $g)
                        <tr>
                            <td>{{ $g['name'] }}</td>
                            <td class="num">{{ $g['count'] }}</td>
                            <td class="num">R$ {{ number_format($g['gross'], 2, ',', '.') }}</td>
                            <td class="num green">R$ {{ number_format($g['net'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </td>
    </tr>
</table>
@endif
</body>
</html>
