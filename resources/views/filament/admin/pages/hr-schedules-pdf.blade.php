<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Quadro de Escalas e Horários</title>
<style>
  @page { size: A4 landscape; margin: 10mm 10mm 10mm 10mm; }
  body { font-family: Helvetica, Arial, sans-serif; font-size: 8.5px; color: #111; margin: 0; padding: 0; }
  table.grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; page-break-inside: auto; }
  table.grid tr { page-break-inside: avoid; }
  table.grid th, table.grid td { border: 1px solid #333; padding: 3.5px 5px; }
  table.grid th.team-banner { background: #d9d9d9; font-size: 9.5px; font-weight: bold; text-align: center; letter-spacing: 0.4px; }
  table.grid th.col-head { background: #e6e6e6; font-size: 8px; font-weight: bold; text-align: center; }
  td.c { text-align: center; }
  td.l { text-align: left; }
</style>
</head>
<body>
@forelse($report['sections'] as $sec)
  <table class="grid">
    <thead>
      <tr>
        <th colspan="8" class="team-banner">{{ $sec['title'] }}</th>
      </tr>
      <tr>
        <th class="col-head" style="width:6%;">EMPRESA</th>
        <th class="col-head" style="width:23%;">FUNÇÃO</th>
        <th class="col-head" style="width:27%;">NOME</th>
        <th class="col-head" style="width:7%;">ESCALA</th>
        <th class="col-head" style="width:16%;">HORÁRIOS</th>
        <th class="col-head" style="width:7%;">CARGA HORÁRIA<br>DIÁRIA</th>
        <th class="col-head" style="width:7%;">CARGA HORÁRIA<br>SEMANAL</th>
        <th class="col-head" style="width:7%;">CARGA HORÁRIA<br>MENSAL</th>
      </tr>
    </thead>
    <tbody>
      @foreach($sec['rows'] as $row)
        <tr>
          <td class="c">{{ $row['company_code'] }}</td>
          <td class="l">{{ $row['job_title'] }}</td>
          <td class="l">{{ $row['name'] }}</td>
          <td class="c">{{ $row['schedule_type'] }}</td>
          <td class="c">{{ $row['work_hours'] }}</td>
          <td class="c">{{ $row['daily_hours'] }}</td>
          <td class="c">{{ $row['weekly_hours'] }}</td>
          <td class="c">{{ $row['monthly_hours'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
@empty
  <p>Nenhum colaborador encontrado para os filtros selecionados.</p>
@endforelse
</body>
</html>
