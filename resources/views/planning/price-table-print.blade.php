<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>{{ $table->title }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            line-height: 1.25;
            color: #111827;
            margin: 0;
            padding: 10mm;
        }
        .no-print {
            margin-bottom: 8px;
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .btn-print {
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 600;
            background: #111827;
            color: #ffffff;
            border: 0;
            border-radius: 4px;
            cursor: pointer;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            border-bottom: 1.5px solid #111827;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .logo-box img {
            max-height: 34px;
            max-width: 110px;
            object-fit: contain;
            display: block;
        }
        .title {
            font-size: 13px;
            font-weight: 700;
            margin: 0 0 2px 0;
        }
        .meta {
            font-size: 8.5px;
            color: #374151;
        }
        .section-title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            background: #e5e7eb;
            color: #111827;
            padding: 3px 6px;
            margin: 7px 0 3px 0;
            break-after: avoid;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 2.5px 4px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        th {
            background: #f8fafc;
            font-weight: 700;
            font-size: 8.5px;
            text-align: left;
        }
        tr { break-inside: avoid; }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .muted { color: #6b7280; }
        .grid-2 {
            display: flex;
            gap: 10px;
            margin-top: 8px;
            align-items: flex-start;
        }
        .col-conv { width: 34%; }
        .col-cond { width: 66%; }
        .cond-box {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 8px;
            line-height: 1.3;
            white-space: pre-line;
            background: #fafafa;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Imprimir / Salvar PDF</button>
        <span class="muted">Dica: na janela de impressão, escolha <strong>Salvar como PDF</strong> e margens <strong>Mínimas / Padrão</strong>.</span>
    </div>

    <div class="header">
        <div class="header-left">
            @if(!empty($logoDataUri))
                <div class="logo-box">
                    <img src="{{ $logoDataUri }}" alt="{{ $table->vehicle?->name ?? 'Logo' }}">
                </div>
            @endif
            <div>
                <h1 class="title">{{ $table->title }}</h1>
                <div class="meta">
                    <strong>Veículo:</strong> {{ $table->vehicle?->name ?? 'Geral' }}
                    @if($table->region_label) • <strong>Praça/Rede:</strong> {{ $table->region_label }} @endif
                    • <strong>Vigência:</strong> {{ $table->valid_from?->format('d/m/Y') ?? '-' }} a {{ $table->valid_until?->format('d/m/Y') ?? '-' }}
                </div>
            </div>
        </div>
        <div class="meta" style="text-align:right;">
            @if($table->payment_terms)
                <div><strong>Pagamento:</strong> {{ $table->payment_terms }}</div>
            @endif
            <div class="muted">{{ $table->entries->count() }} item(ns)</div>
        </div>
    </div>

    @php
        $grouped = $table->entries->groupBy('entry_type');
        $typeLabels = \App\Models\PriceTableEntry::entryTypeOptions();
    @endphp

    @foreach($grouped as $type => $items)
        <div class="section-title">{{ $typeLabels[$type] ?? $type }}</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 26%;">Item / Programa / Faixa</th>
                    <th style="width: 11%;">Formato</th>
                    <th style="width: 18%;">Freq. / Horário</th>
                    <th style="width: 33%;">Aproveitamento</th>
                    <th style="width: 12%;" class="num">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $entry)
                    @php
                        $freqHora = trim(implode(' ', array_filter([
                            $entry->frequency_schedule,
                            $entry->time_slot,
                        ])));
                        $aprov = $entry->monthly_delivery ?: $entry->daily_delivery;
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $entry->name }}</strong>
                            @if($entry->quota_label)
                                <span class="muted">(Cota {{ $entry->quota_label }})</span>
                            @endif
                        </td>
                        <td>{{ $entry->format_label ?: '-' }}</td>
                        <td>{{ $freqHora ?: '-' }}</td>
                        <td>{{ $aprov ?: '-' }}</td>
                        <td class="num"><strong>R$ {{ number_format((float) $entry->base_price, 2, ',', '.') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    @if($table->conversions->count() || $table->general_conditions)
        <div class="grid-2">
            @if($table->conversions->count())
                <div class="col-conv">
                    <div class="section-title" style="margin-top:0;">Conversão Secundagem</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Seg.</th>
                                <th class="num">Mult.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($table->conversions as $conv)
                                <tr>
                                    <td>{{ $conv->duration_label }}</td>
                                    <td class="num">{{ number_format((float) $conv->multiplier, 2, ',', '.') }}x</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if($table->general_conditions)
                <div class="col-cond">
                    <div class="section-title" style="margin-top:0;">Condições Gerais & Observações</div>
                    <div class="cond-box">{{ $table->general_conditions }}@if($table->notes)

{{ $table->notes }}@endif</div>
                </div>
            @endif
        </div>
    @endif
</body>
</html>