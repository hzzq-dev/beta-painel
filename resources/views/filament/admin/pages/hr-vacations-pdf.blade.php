<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Controle de Férias</title>
<style>
  @page { size: A4 landscape; margin: 9mm 9mm 9mm 9mm; }
  body { font-family: Helvetica, Arial, sans-serif; font-size: 8px; color: #111; margin: 0; padding: 0; }
  table.vac { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  table.vac th, table.vac td { border: 1px solid #333; padding: 3px 4px; text-align: center; vertical-align: middle; }
  table.vac th { background: #dcdcdc; font-weight: bold; font-size: 7.5px; }
  td.unit-cell { background: #e8e8e8; font-weight: bold; width: 22px; padding: 2px; }
  td.unit-cell span { display: inline-block; transform: rotate(-90deg); white-space: nowrap; }
  td.emp-name { font-weight: bold; }
</style>
</head>
<body>
@forelse($report['units'] as $unit)
  @php
    $unitTotalRows = $unit['total_rows'] + count($unit['employees']);
    $printedUnit = false;
  @endphp
  <table class="vac">
    <tbody>
      @foreach($unit['employees'] as $emp)
        <tr>
          @if(! $printedUnit)
            @php $printedUnit = true; @endphp
            <td rowspan="{{ $unitTotalRows }}" class="unit-cell"><span>{{ $unit['unit_code'] }}</span></td>
          @endif
          <th style="width:7%;">MATRÍCULA</th>
          <th style="width:21%;">COLABORADOR</th>
          <th style="width:8%;">ADMISSÃO</th>
          <th style="width:10%;">PERÍODO AQUISITIVO</th>
          <th style="width:8%;">VENCIMENTO</th>
          <th style="width:8%;">LIMITE</th>
          <th style="width:14%;">SITUAÇÃO PAGAMENTO</th>
          <th style="width:5%;">DIAS GOZO</th>
          <th style="width:8%;">INÍCIO GOZO</th>
          <th style="width:8%;">TÉRMINO GOZO</th>
          <th style="width:6%;">GOZO RESTANTE</th>
        </tr>

        @php $printedEmp = false; @endphp
        @foreach($emp['periods'] as $per)
          @foreach($per['enjoyments'] as $eIdx => $enj)
            <tr>
              @if(! $printedEmp)
                @php $printedEmp = true; @endphp
                <td rowspan="{{ $emp['rowspan'] }}"><strong>{{ $emp['registration_number'] }}</strong></td>
                <td rowspan="{{ $emp['rowspan'] }}" class="emp-name">{{ $emp['name'] }}</td>
                <td rowspan="{{ $emp['rowspan'] }}">{{ $emp['admission_date'] }}</td>
              @endif

              @if($eIdx === 0)
                <td rowspan="{{ $per['rowspan'] }}">{{ $per['label'] }}</td>
                <td rowspan="{{ $per['rowspan'] }}">{{ $per['due_date'] }}</td>
                <td rowspan="{{ $per['rowspan'] }}">{{ $per['limit_date'] }}</td>
              @endif

              <td>{{ $enj['payment_status'] }}</td>
              <td>{{ $enj['days_count'] }}</td>
              <td>{{ $enj['start_date'] }}</td>
              <td>{{ $enj['end_date'] }}</td>

              @if($eIdx === 0)
                <td rowspan="{{ $per['rowspan'] }}"><strong>{{ $per['remaining_days'] }}</strong></td>
              @endif
            </tr>
          @endforeach
        @endforeach
      @endforeach
    </tbody>
  </table>
@empty
  <p>Nenhum registro de férias encontrado para os filtros selecionados.</p>
@endforelse
</body>
</html>
