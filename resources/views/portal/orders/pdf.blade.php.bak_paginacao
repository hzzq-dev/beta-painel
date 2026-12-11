<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>PI {{ $pi['numero'] }}</title>
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.2px; color: #111827; margin: 0; line-height: 1.25; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .top-table { border: 1.5px solid #1e293b; margin-bottom: 6px; }
        .top-table td { border: 1px solid #334155; padding: 3px 4px; vertical-align: middle; word-wrap: break-word; }
        .head-left { padding: 5px 7px; border-bottom: 1.5px solid #1e293b; }
        .head-center { padding: 5px 7px; background: #f1f5f9; text-align: center; border-bottom: 1.5px solid #1e293b; }
        .head-right { padding: 5px 7px; text-align: center; border-bottom: 1.5px solid #1e293b; }
        .logo-box { background: #0f172a; color: #ffffff; padding: 5px 7px; text-align: center; }
        .lbl { background: #f1f5f9; font-weight: bold; text-transform: uppercase; font-size: 7px; }
        .grid-table { margin-bottom: 6px; }
        .grid-table th, .grid-table td { border: 1px solid #334155; padding: 2.5px 2px; vertical-align: middle; word-wrap: break-word; }
        .day-col { text-align: center; font-size: 7.4px; padding: 2px 0; }
        .period-bar { background: #eff6ff; color: #1e3a8a; font-weight: bold; font-size: 7.6px; text-align: center; padding: 3px 4px; }
        .wknd { background: #f1f5f9; }
        .inv { background: #e2e8f0; color: #94a3b8; }
        .tc { text-align: center; }
        .tr { text-align: right; }
        .fb { font-weight: bold; }
        .sub-meta { display: block; font-size: 6.5px; font-weight: normal; color: #475569; }
        .email-cell { font-size: 7px; }
        .footer-wrap td { border: none; padding: 0; vertical-align: top; }
        .sub-table td { border: 1px solid #334155; padding: 3px 5px; }
        .sig-table { margin-top: 18px; }
        .sig-table td { border: none; width: 33.33%; text-align: center; padding: 0 14px; }
        .sig-line { border-top: 1px solid #1e293b; padding-top: 3px; font-weight: bold; font-size: 7.5px; text-transform: uppercase; }
        .sig-name { font-size: 8.2px; color: #334155; margin-top: 2px; }
    </style>
</head>
<body>
@php
    $meses = [1=>'JANEIRO',2=>'FEVEREIRO',3=>'MARÇO',4=>'ABRIL',5=>'MAIO',6=>'JUNHO',7=>'JULHO',8=>'AGOSTO',9=>'SETEMBRO',10=>'OUTUBRO',11=>'NOVEMBRO',12=>'DEZEMBRO'];
    $dowLetters = ['D','S','T','Q','Q','S','S'];
    $mes = (int) $pi['mes'];
    $ano = (int) $pi['ano'];
    $mesNome = $meses[$mes] ?? (string) $mes;
    $periodo = str_pad((string) $mes, 2, '0', STR_PAD_LEFT) . '-' . $ano;
    $isAg = $pi['modalidade'] === 'AGENCIA';
    $isPf = ($pi['cliente']['tipoPessoa'] ?? 'PJ') === 'PF';

    $fmtDate = function ($iso) {
        if (! $iso) return '';
        $p = explode('-', (string) $iso);
        return count($p) === 3 ? "{$p[2]}/{$p[1]}/{$p[0]}" : (string) $iso;
    };

    $fmtLoc = function ($obj, $prefixCep = false) {
        $cep = trim((string) ($obj['cep'] ?? ''));
        $cid = trim((string) ($obj['cidade'] ?? ''));
        $uf = strtoupper(trim((string) ($obj['uf'] ?? '')));
        $cidUf = ($cid && $uf) ? "{$cid}/{$uf}" : ($cid ?: $uf);
        $cepStr = $cep ? ($prefixCep ? "CEP {$cep}" : $cep) : '';
        if ($cepStr && $cidUf) return "{$cepStr} - {$cidUf}";
        return $cepStr ?: $cidUf;
    };

    $veiLoc = $fmtLoc($pi['veiculo'], true);
    $cliLoc = $fmtLoc($pi['cliente'], false);
    $agLoc = $fmtLoc($pi['agencia'], false);

    $totalInsercoes = 0;
    $totalImpressoes = 0;
    $totalPacotes = 0;
    $bruto = 0.0;

    foreach ($pi['linhas'] as $l) {
        $tipo = $l['tipoCobranca'] ?? 'insercao';
        $unit = (float) ($l['custoUnitario'] ?? 0);
        if ($tipo === 'cpm') {
            $imp = max(0, (int) ($l['impressoes'] ?? 0));
            $totalImpressoes += $imp;
            $bruto += ($imp / 1000) * $unit;
        } elseif ($tipo === 'pacote') {
            $totalPacotes += 1;
            $bruto += $unit;
        } else {
            $qtd = count($l['dias'] ?? []);
            $totalInsercoes += $qtd;
            $bruto += $qtd * $unit;
        }
    }

    $volParts = [];
    if ($totalInsercoes > 0) $volParts[] = $totalInsercoes . ' inser.';
    if ($totalImpressoes > 0) $volParts[] = number_format($totalImpressoes, 0, ',', '.') . ' imp.';
    if ($totalPacotes > 0) $volParts[] = $totalPacotes . ' pct.';
    $volumeResumo = $volParts !== [] ? implode(' + ', $volParts) : '0';

    $descPct = (float) ($pi['descontoPadrao'] ?? 0);
    $descVal = $bruto * ($descPct / 100);
    $liquido = $bruto - $descVal;
    $logoModo = $pi['veiculo']['logoModo'] ?? 'imagem';
@endphp

<table class="top-table">
    @if ($isAg)
        <tr>
            <td colspan="2" class="head-left" style="width:44%;">
                <table>
                    <tr>
                        <td style="border:none; width:34%; padding:0 6px 0 0; vertical-align:middle;">
                            @if ($logoDataUri && $logoModo !== 'texto')
                                <img src="{{ $logoDataUri }}" style="max-height:38px; max-width:95px;" alt="Logo">
                                @if ($logoModo === 'imagem_texto')
                                    <div style="font-size:6.5px; font-weight:bold; text-align:center;">{{ $pi['veiculo']['sigla'] }}</div>
                                @endif
                            @else
                                <div class="logo-box">
                                    <div style="font-size:12px; font-weight:bold;">{{ $pi['veiculo']['sigla'] ?: 'REDE PAMPA' }}</div>
                                    <div style="font-size:6px; color:#cbd5e1;">REDE PAMPA</div>
                                </div>
                            @endif
                        </td>
                        <td style="border:none; padding:0; font-size:7.6px; vertical-align:middle;">
                            <div style="font-weight:bold; font-size:9px; text-transform:uppercase;">{{ $pi['veiculo']['empresa'] }}</div>
                            <div>{{ $pi['veiculo']['endereco'] }}</div>
                            <div>{{ $veiLoc }}@if ($veiLoc && !empty($pi['veiculo']['fone'])) &bull; @endif @if (!empty($pi['veiculo']['fone'])) Fone: {{ $pi['veiculo']['fone'] }} @endif</div>
                            <div style="font-weight:bold; margin-top:2px; text-transform:uppercase;">VEÍCULO: {{ $pi['veiculo']['nome'] }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td colspan="2" class="head-center" style="width:34%;">
                <div style="font-size:7.8px; font-weight:bold; color:#475569;">AGÊNCIA</div>
                <div style="font-size:13px; font-weight:bold;">PEDIDO DE INSERÇÃO</div>
                <div style="font-size:8.2px; margin-top:2px;">Campanha: <strong>{{ $pi['campanha'] }}</strong></div>
            </td>
            <td colspan="2" class="head-right" style="width:22%;">
                <div style="font-size:7.8px; font-weight:bold; color:#475569;">Nº DO PI</div>
                <div style="font-size:14px; font-weight:bold;">{{ $pi['numero'] }}</div>
                <div style="font-size:7.5px; color:#475569;">Período: <strong>{{ $periodo }}</strong></div>
            </td>
        </tr>
        <tr>
            <td class="lbl" style="width:11%;">{{ $isPf ? 'Nome Completo:' : 'Nome Empresa:' }}</td>
            <td class="fb" style="width:33%;">{{ $pi['cliente']['nome'] }}</td>
            <td colspan="2" class="lbl tc" style="width:34%; background:#e2e8f0;">Dados da Agência</td>
            <td class="lbl" style="width:9%;">Período:</td>
            <td class="tc fb" style="width:13%;">{{ $periodo }}</td>
        </tr>
        <tr>
            <td class="lbl">{{ $isPf ? 'CPF / Nasc.:' : 'Razão Social:' }}</td>
            <td>
                @if ($isPf)
                    <strong>{{ $pi['cliente']['cpf'] }}</strong> &nbsp; NASC.: <strong>{{ $fmtDate($pi['cliente']['dataNascimento']) ?: '-' }}</strong>
                @else
                    {{ $pi['cliente']['razao'] }}
                @endif
            </td>
            <td class="lbl" style="width:11%;">Razão Social:</td>
            <td class="fb" style="width:23%;">{{ $pi['agencia']['razao'] }}</td>
            <td class="lbl">Data Emissão:</td>
            <td class="tc">{{ $fmtDate($pi['emissao']) }}</td>
        </tr>
        <tr>
            <td class="lbl">Endereço:</td>
            <td>{{ $pi['cliente']['endereco'] }}</td>
            <td class="lbl">Endereço:</td>
            <td>{{ $pi['agencia']['endereco'] }}</td>
            <td class="lbl">Início:</td>
            <td class="tc fb">{{ $fmtDate($pi['inicio']) }}</td>
        </tr>
        <tr>
            <td class="lbl">CEP / Munic / UF:</td>
            <td>{{ $cliLoc }}</td>
            <td class="lbl">CEP / Munic / UF:</td>
            <td>{{ $agLoc }}</td>
            <td class="lbl">Término:</td>
            <td class="tc fb">{{ $fmtDate($pi['termino']) }}</td>
        </tr>
        <tr>
            <td class="lbl">{{ $isPf ? 'Produto:' : 'CNPJ / Produto:' }}</td>
            <td>
                @if ($isPf)
                    <strong>{{ $pi['produto'] }}</strong>
                @else
                    <strong>{{ $pi['cliente']['cnpj'] }}</strong> &nbsp; PRODUTO: <strong>{{ $pi['produto'] }}</strong>
                @endif
            </td>
            <td class="lbl">CNPJ:</td>
            <td>{{ $pi['agencia']['cnpj'] }}</td>
            <td rowspan="2" class="lbl">Local NF/F:</td>
            <td rowspan="2" class="email-cell">{{ $pi['cliente']['emailNf'] }}</td>
        </tr>
        <tr>
            <td class="lbl">Local Cobrança:</td>
            <td class="email-cell">{{ $pi['cliente']['emailCob'] }}</td>
            <td class="lbl">Fone:</td>
            <td>{{ $pi['agencia']['fone'] }}</td>
        </tr>
    @else
        <tr>
            <td colspan="2" class="head-left" style="width:44%;">
                <table>
                    <tr>
                        <td style="border:none; width:34%; padding:0 6px 0 0; vertical-align:middle;">
                            @if ($logoDataUri && $logoModo !== 'texto')
                                <img src="{{ $logoDataUri }}" style="max-height:38px; max-width:95px;" alt="Logo">
                                @if ($logoModo === 'imagem_texto')
                                    <div style="font-size:6.5px; font-weight:bold; text-align:center;">{{ $pi['veiculo']['sigla'] }}</div>
                                @endif
                            @else
                                <div class="logo-box">
                                    <div style="font-size:12px; font-weight:bold;">{{ $pi['veiculo']['sigla'] ?: 'REDE PAMPA' }}</div>
                                    <div style="font-size:6px; color:#cbd5e1;">REDE PAMPA</div>
                                </div>
                            @endif
                        </td>
                        <td style="border:none; padding:0; font-size:7.6px; vertical-align:middle;">
                            <div style="font-weight:bold; font-size:9px; text-transform:uppercase;">{{ $pi['veiculo']['empresa'] }}</div>
                            <div>{{ $pi['veiculo']['endereco'] }}</div>
                            <div>{{ $veiLoc }}@if ($veiLoc && !empty($pi['veiculo']['fone'])) &bull; @endif @if (!empty($pi['veiculo']['fone'])) Fone: {{ $pi['veiculo']['fone'] }} @endif</div>
                            <div style="font-weight:bold; margin-top:2px; text-transform:uppercase;">VEÍCULO: {{ $pi['veiculo']['nome'] }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="head-center" style="width:34%;">
                <div style="font-size:7.8px; font-weight:bold; color:#475569;">DIRETO</div>
                <div style="font-size:13px; font-weight:bold;">PEDIDO DE INSERÇÃO</div>
                <div style="font-size:8.2px; margin-top:2px;">Campanha: <strong>{{ $pi['campanha'] }}</strong></div>
            </td>
            <td colspan="2" class="head-right" style="width:22%;">
                <div style="font-size:7.8px; font-weight:bold; color:#475569;">Nº DO PI</div>
                <div style="font-size:14px; font-weight:bold;">{{ $pi['numero'] }}</div>
                <div style="font-size:7.5px; color:#475569;">Período: <strong>{{ $periodo }}</strong></div>
            </td>
        </tr>
        <tr>
            <td class="lbl" style="width:12%;">{{ $isPf ? 'Nome Completo:' : 'Nome Empresa:' }}</td>
            <td colspan="2" class="fb" style="width:66%;">{{ $pi['cliente']['nome'] }}</td>
            <td class="lbl" style="width:9%;">Período:</td>
            <td class="tc fb" style="width:13%;">{{ $periodo }}</td>
        </tr>
        <tr>
            <td class="lbl">{{ $isPf ? 'CPF / Nasc.:' : 'Razão Social:' }}</td>
            <td colspan="2">
                @if ($isPf)
                    <strong>{{ $pi['cliente']['cpf'] }}</strong> &nbsp; NASC.: <strong>{{ $fmtDate($pi['cliente']['dataNascimento']) ?: '-' }}</strong>
                @else
                    {{ $pi['cliente']['razao'] }}
                @endif
            </td>
            <td class="lbl">Data Emissão:</td>
            <td class="tc">{{ $fmtDate($pi['emissao']) }}</td>
        </tr>
        <tr>
            <td class="lbl">Endereço:</td>
            <td colspan="2">{{ $pi['cliente']['endereco'] }}</td>
            <td class="lbl">Início:</td>
            <td class="tc fb">{{ $fmtDate($pi['inicio']) }}</td>
        </tr>
        <tr>
            <td class="lbl">CEP / Munic / UF:</td>
            <td colspan="2">{{ $cliLoc }}</td>
            <td class="lbl">Término:</td>
            <td class="tc fb">{{ $fmtDate($pi['termino']) }}</td>
        </tr>
        <tr>
            <td class="lbl">{{ $isPf ? 'Produto:' : 'CNPJ / Produto:' }}</td>
            <td colspan="2">
                @if ($isPf)
                    <strong>{{ $pi['produto'] }}</strong>
                @else
                    <strong>{{ $pi['cliente']['cnpj'] }}</strong> &nbsp; PRODUTO: <strong>{{ $pi['produto'] }}</strong>
                @endif
            </td>
            <td rowspan="2" class="lbl">Local NF/F:</td>
            <td rowspan="2" class="email-cell">{{ $pi['cliente']['emailNf'] }}</td>
        </tr>
        <tr>
            <td class="lbl">Local Cobrança:</td>
            <td colspan="2" class="email-cell">{{ $pi['cliente']['emailCob'] }}</td>
        </tr>
    @endif
</table>

<table class="grid-table">
    <thead>
        <tr style="background:#e2e8f0;">
            <th rowspan="2" style="width:9.5%; text-align:left;">PEÇA</th>
            <th rowspan="2" style="width:10.5%; font-size:6.8px;">APROVEITAMENTO<br>COMERCIAL</th>
            <th rowspan="2" style="width:6%;">MATERIAL</th>
            <th rowspan="2" style="width:8.5%;">COLOCAÇÃO</th>
            <th colspan="31" style="background:#0f172a; color:#ffffff; font-size:8.5px; padding:3px;">{{ $mesNome }} / {{ $ano }}</th>
            <th rowspan="2" style="width:5.5%; font-size:6.6px;">QTD /<br>IMP.</th>
            <th rowspan="2" style="width:7.5%; text-align:right; font-size:6.6px;">UNIT. /<br>CPM</th>
            <th rowspan="2" style="width:8%; text-align:right; font-size:6.6px;">CUSTO<br>TOTAL</th>
        </tr>
        <tr style="background:#f8fafc;">
            @for ($d = 1; $d <= 31; $d++)
                @php
                    $valid = $d <= $daysInMonth;
                    $dow = $valid ? (int) date('w', mktime(0, 0, 0, $mes, $d, $ano)) : -1;
                    $cls = ! $valid ? 'inv' : (($dow === 0 || $dow === 6) ? 'wknd' : '');
                @endphp
                <th class="day-col {{ $cls }}" style="width:1.43%;">{{ $d }}</th>
            @endfor
        </tr>
        <tr style="background:#f8fafc;">
            <th colspan="4" style="text-align:right; font-size:7px; color:#64748b; padding-right:4px;">Dia da Semana &rarr;</th>
            @for ($d = 1; $d <= 31; $d++)
                @php
                    $valid = $d <= $daysInMonth;
                    $dow = $valid ? (int) date('w', mktime(0, 0, 0, $mes, $d, $ano)) : -1;
                    $cls = ! $valid ? 'inv' : (($dow === 0 || $dow === 6) ? 'wknd' : '');
                @endphp
                <th class="day-col {{ $cls }}" style="color:#475569; font-weight:normal;">{{ $valid ? $dowLetters[$dow] : '' }}</th>
            @endfor
            <th colspan="3"></th>
        </tr>
    </thead>
    <tbody>
        @foreach ($pi['linhas'] as $l)
            @php
                $tipo = $l['tipoCobranca'] ?? 'insercao';
                $unit = (float) ($l['custoUnitario'] ?? 0);
                $dias = $l['dias'] ?? [];
                $imp = max(0, (int) ($l['impressoes'] ?? 0));
                $dIni = $fmtDate($l['dataInicio'] ?? ($pi['inicio'] ?? ''));
                $dFim = $fmtDate($l['dataFim'] ?? ($pi['termino'] ?? ''));
                $periodoStr = ($dIni && $dFim) ? "{$dIni} a {$dFim}" : ($dIni ?: ($dFim ?: 'A definir'));

                if ($tipo === 'cpm') {
                    $sub = ($imp / 1000) * $unit;
                } elseif ($tipo === 'pacote') {
                    $sub = $unit;
                } else {
                    $sub = count($dias) * $unit;
                }
            @endphp
            <tr>
                <td class="fb">{{ $l['peca'] }}</td>
                <td class="tc">{{ $l['aproveitamento'] }}</td>
                <td class="tc">{{ $l['material'] }}</td>
                <td class="tc">{{ $l['colocacao'] }}</td>
                @if ($tipo === 'cpm')
                    <td colspan="31" class="period-bar">
                        PERÍODO: {{ $periodoStr }} &bull; CPM ({{ number_format($imp, 0, ',', '.') }} impressões)
                    </td>
                    <td class="tc fb">
                        {{ number_format($imp, 0, ',', '.') }}
                        <span class="sub-meta">imp.</span>
                    </td>
                    <td class="tr">
                        R$ {{ number_format($unit, 2, ',', '.') }}
                        <span class="sub-meta">CPM</span>
                    </td>
                @elseif ($tipo === 'pacote')
                    <td colspan="31" class="period-bar">
                        PERÍODO: {{ $periodoStr }} &bull; VALOR FECHADO / PACOTE
                    </td>
                    <td class="tc fb">
                        1
                        <span class="sub-meta">pct.</span>
                    </td>
                    <td class="tr">
                        R$ {{ number_format($unit, 2, ',', '.') }}
                        <span class="sub-meta">fechado</span>
                    </td>
                @else
                    @for ($d = 1; $d <= 31; $d++)
                        @php
                            $valid = $d <= $daysInMonth;
                            $dow = $valid ? (int) date('w', mktime(0, 0, 0, $mes, $d, $ano)) : -1;
                            $cls = ! $valid ? 'inv' : (($dow === 0 || $dow === 6) ? 'wknd' : '');
                            $marked = $valid && in_array($d, $dias, true);
                        @endphp
                        <td class="day-col fb {{ $cls }}">{{ $marked ? 'X' : '' }}</td>
                    @endfor
                    <td class="tc fb">{{ count($dias) }}</td>
                    <td class="tr">R$ {{ number_format($unit, 2, ',', '.') }}</td>
                @endif
                <td class="tr fb">R$ {{ number_format($sub, 2, ',', '.') }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr style="background:#e2e8f0; font-weight:bold;">
            <td colspan="35" style="text-align:right; padding-right:6px;">TOTAL CONTRATADO &rarr;</td>
            <td class="tc" style="background:#dbeafe; font-size:7px;">{{ $volumeResumo }}</td>
            <td style="text-align:right; font-size:7.2px; color:#475569;">SUBTOTAL:</td>
            <td class="tr" style="background:#dbeafe;">R$ {{ number_format($bruto, 2, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>

<table class="footer-wrap">
    <tr>
        <td style="width:63%; padding-right:6px;">
            <table class="sub-table">
                <tr>
                    <td class="lbl" style="width:26%;">Prazo Pagamento:</td>
                    <td class="fb" style="width:24%;">{{ $pi['prazo'] }}</td>
                    <td class="lbl" style="width:20%;">Vencimento:</td>
                    <td class="fb" style="width:30%;">{{ $fmtDate($pi['vencimento']) }}</td>
                </tr>
                <tr>
                    <td class="lbl" style="vertical-align:top;">Observações:</td>
                    <td colspan="3" style="height:34px; vertical-align:top;">{{ $pi['observacoes'] ?: '—' }}</td>
                </tr>
            </table>
        </td>
        <td style="width:37%;">
            <table class="sub-table">
                <tr><td class="lbl" style="width:58%;">Volume Contratado</td><td class="tr fb">{{ $volumeResumo }}</td></tr>
                <tr><td class="lbl">Total Bruto</td><td class="tr fb">R$ {{ number_format($bruto, 2, ',', '.') }}</td></tr>
                <tr><td class="lbl">Desconto Padrão ({{ number_format($descPct, 2, ',', '.') }}%)</td><td class="tr">{{ $descVal > 0 ? '- R$ ' . number_format($descVal, 2, ',', '.') : 'R$ 0,00' }}</td></tr>
                <tr style="background:#0f172a; color:#ffffff;"><td class="fb">TOTAL LÍQUIDO</td><td class="tr fb">R$ {{ number_format($liquido, 2, ',', '.') }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="sig-table">
    <tr>
        <td><div class="sig-line">Mídia / Vendedor</div><div class="sig-name">{{ $pi['midia'] }}</div></td>
        <td><div class="sig-line">Veículo</div><div class="sig-name">{{ $pi['veiculo']['nome'] }}</div></td>
        <td><div class="sig-line">Cliente / Aprovação</div><div class="sig-name">{{ $pi['contatoCliente'] }}</div></td>
    </tr>
</table>
</body>
</html>
