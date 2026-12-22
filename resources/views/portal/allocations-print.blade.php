<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <title>Memorando de Divisão de Verba • {{ $allocation->code }}</title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; font-size: 11.5pt; margin: 0; padding: 24px; }
    .no-print { margin-bottom: 18px; display: flex; gap: 8px; flex-wrap: wrap; background: #f1f5f9; padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; }
    .btn { padding: 7px 13px; border-radius: 6px; border: 1px solid #94a3b8; background: #fff; font-weight: bold; font-size: 12px; cursor: pointer; text-decoration: none; color: #0f172a; }
    .btn-primary { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
    @media print {
      .no-print { display: none !important; }
      body { padding: 10mm 14mm; }
      .page-break { page-break-before: always; }
    }
    .memo-sheet { max-width: 780px; margin: 0 auto; }
    .memo-title { text-align: center; font-weight: bold; font-size: 13pt; margin: 0 0 22px; letter-spacing: .04em; }
    .memo-date { text-align: right; margin-bottom: 18px; }
    .memo-block { margin-bottom: 16px; line-height: 1.45; }
    table.memo-table { width: 100%; border-collapse: collapse; margin: 18px 0 28px; font-size: 10.5pt; }
    table.memo-table th, table.memo-table td { border: 1px solid #64748b; padding: 6px 10px; text-align: center; }
    table.memo-table th { background: #f1f5f9; font-weight: bold; }
    table.memo-table tfoot td { font-weight: bold; background: #f8fafc; }
    .signature-wrap { margin-top: 34px; page-break-inside: avoid; break-inside: avoid; }
    .sig-line { width: 320px; margin: 54px auto 0; border-top: 1px solid #0f172a; text-align: center; padding-top: 5px; line-height: 1.35; }
  </style>
</head>
<body>
  @php
    $clientName = $allocation->client?->trade_name ?: ($allocation->client?->name ?: ($allocation->client_name ?: 'Cliente'));
    $campaignName = $allocation->campaign_name ?: $allocation->title;
    $piNumbers = trim((string) ($allocation->pi_numbers ?: $allocation->code));
    $memoFrom = trim((string) ($allocation->memo_from ?: 'Alexandre Gadret'));
    $memoRole = trim((string) ($allocation->memo_from_role ?: 'Presidente'));
    $toLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $allocation->memo_to))));
        if ($toLines === []) {
            $praiaAdded = false;
            foreach ($matrixRows as $r) {
                if (preg_match('/cap[aã]o|imb[eé]|torres|tramanda[ií]|xangri/iu', (string) $r['name'])) {
                    if (! $praiaAdded) {
                        $toLines[] = 'Rede Praia';
                        $praiaAdded = true;
                    }
                } else {
                    $toLines[] = $r['name'];
                }
            }
        }
    $periodLabels = array_map(fn ($p) => $p['label'], $periods);
    $competenciasTexto = count($periodLabels) > 1
        ? implode(', ', array_slice($periodLabels, 0, -1)) . ' e ' . end($periodLabels)
        : ($periodLabels[0] ?? 'competência vigente');
    $periodoGeral = trim((string) $allocation->period_label) ?: $competenciasTexto;
    $mesesPt = [1=>'janeiro',2=>'fevereiro',3=>'março',4=>'abril',5=>'maio',6=>'junho',7=>'julho',8=>'agosto',9=>'setembro',10=>'outubro',11=>'novembro',12=>'dezembro'];
    $now = now();
    $dataExtenso = 'Porto Alegre, ' . $now->day . ' de ' . ($mesesPt[$now->month] ?? '') . ' de ' . $now->year;
  @endphp

  <div class="no-print">
    <button onclick="window.print()" class="btn btn-primary">Imprimir / Salvar PDF</button>
    <a href="{{ route('portal.allocations.memorando_docx', $allocation) }}" class="btn">Baixar Memorando Word (.docx)</a>
    <a href="{{ route('portal.allocations.excel', $allocation) }}" class="btn">Baixar Planilha Rateio (.xlsx)</a>
    <button onclick="window.close()" class="btn">Fechar</button>
  </div>

  <div class="memo-sheet">
    <div class="memo-title">MEMORANDO</div>
    <div class="memo-date">{{ $dataExtenso }}</div>

    <div class="memo-block">De: {{ $memoFrom }}</div>

    <div class="memo-block">
      Para:<br>
      @foreach($toLines as $dest)
        {{ $dest }}<br>
      @endforeach
    </div>

    <div class="memo-block">
      Assunto: Divisão de Verba Cliente {{ $clientName }}@if($piNumbers) / PI {{ $piNumbers }}@endif @if($campaignName) – {{ $campaignName }}.@endif<br>
      período: {{ $periodoGeral }}
    </div>

    <div class="memo-block">
      Informo para fins de lançamento no faturamento de {{ $competenciasTexto }} que os valores de divisão deste cliente ficarão da seguinte forma:
    </div>

    @php
      $showTotalCol = count($periods) > 1;
      $grandTotal = round(array_sum(array_map(fn ($p) => (float) ($p['net_total'] ?? 0), $periods)), 2);
    @endphp
    <table class="memo-table">
      <thead>
        <tr>
          <th>EMISSORA</th>
          @foreach($periods as $per)
            <th>{{ mb_strtoupper($per['label']) }} &nbsp;(líquidos)</th>
          @endforeach
          @if($showTotalCol)
            <th style="background:#e2e8f0;">TOTAL &nbsp;(líquidos)</th>
          @endif
        </tr>
      </thead>
      <tbody>
        @foreach($matrixRows as $row)
          @php
            $rowTotal = isset($row['total'])
              ? (float) $row['total']
              : round(array_sum(array_map('floatval', $row['values'] ?? [])), 2);
          @endphp
          <tr>
            <td>{{ $row['name'] }}</td>
            @foreach($periods as $pIdx => $per)
              <td>R$ {{ number_format((float) ($row['values'][$pIdx] ?? 0), 2, ',', '.') }}</td>
            @endforeach
            @if($showTotalCol)
              <td style="font-weight:bold;background:#f8fafc;">R$ {{ number_format($rowTotal, 2, ',', '.') }}</td>
            @endif
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <td>Valor (líquido)</td>
          @foreach($periods as $per)
            <td>R$ {{ number_format((float) $per['net_total'], 2, ',', '.') }}</td>
          @endforeach
          @if($showTotalCol)
            <td style="background:#e2e8f0;">R$ {{ number_format($grandTotal, 2, ',', '.') }}</td>
          @endif
        </tr>
      </tfoot>
    </table>

    <div class="signature-wrap">
      <div>Atenciosamente,</div>
      <div class="sig-line">
        {{ $memoFrom }}<br>
        {{ $memoRole }}
      </div>
    </div>
  </div>
</body>
</html>
