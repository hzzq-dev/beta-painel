<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>PI {{ $pi['numero'] }}</title>
    <style>
        @page { size: A4 landscape; margin: 7mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.4px; color: #111827; margin: 0; line-height: 1.18; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .pdf-page { page-break-after: always; }
        .pdf-page.last-page { page-break-after: auto; }
        .top-table { border: 1.5px solid #1e293b; margin-bottom: 5px; }
        .top-table td { border: 1px solid #334155; padding: 2px 3.5px; vertical-align: middle; word-wrap: break-word; }
        .head-left { padding: 4px 6px; border-bottom: 1.5px solid #1e293b; }
        .head-center { padding: 4px 6px; background: #f1f5f9; text-align: center; border-bottom: 1.5px solid #1e293b; }
        .head-right { padding: 4px 6px; text-align: center; border-bottom: 1.5px solid #1e293b; }
        .logo-box { background: #0f172a; color: #ffffff; padding: 4px 6px; text-align: center; }
        .lbl { background: #f1f5f9; font-weight: bold; text-transform: uppercase; font-size: 6.5px; }
        .grid-table { margin-bottom: 5px; }
        .grid-table th, .grid-table td { border: 1px solid #334155; padding: 2px 2px; vertical-align: middle; word-wrap: break-word; }
        .day-col { text-align: center; font-size: 6.8px; padding: 1.5px 0; }
        .period-bar { background: #eff6ff; color: #1e3a8a; font-weight: bold; font-size: 7.1px; text-align: center; padding: 2.5px 4px; }
        .wknd { background: #f1f5f9; }
        .inv { background: #e2e8f0; color: #94a3b8; }
        .tc { text-align: center; }
        .tr { text-align: right; }
        .fb { font-weight: bold; }
        .sub-meta { display: block; font-size: 6px; font-weight: normal; color: #475569; }
        .email-cell { font-size: 6.6px; }
        .footer-wrap td { border: none; padding: 0; vertical-align: top; }
        .sub-table td { border: 1px solid #334155; padding: 2.5px 4px; }
        .sig-table { margin-top: 12px; }
        .sig-table td { border: none; width: 33.33%; text-align: center; padding: 0 12px; }
        .sig-line { border-top: 1px solid #1e293b; padding-top: 3px; font-weight: bold; font-size: 7px; text-transform: uppercase; }
        .sig-name { font-size: 7.6px; color: #334155; margin-top: 1.5px; }
        .page-foot { margin-top: 6px; padding-top: 3px; border-top: 1px dashed #cbd5e1; font-size: 6.8px; color: #64748b; }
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

    $normalizeDaysMap = function ($raw): array {
        $map = [];
        if (! is_array($raw) || $raw === []) {
            return $map;
        }
        if (array_is_list($raw)) {
            foreach ($raw as $d) {
                $dInt = (int) $d;
                if ($dInt >= 1 && $dInt <= 31) {
                    $map[$dInt] = min(99, ($map[$dInt] ?? 0) + 1);
                }
            }
        } else {
            foreach ($raw as $k => $v) {
                $dInt = (int) $k;
                $qInt = min(99, max(0, (int) $v));
                if ($dInt >= 1 && $dInt <= 31 && $qInt > 0) {
                    $map[$dInt] = $qInt;
                }
            }
        }
        return $map;
    };

    $totalInsercoes = 0;
    $totalImpressoes = 0;
    $totalPacotes = 0;
    $bruto = 0.0;

    $fmtPct = function (float $v): string {
        $v = min(100.0, max(0.0, round($v, 2)));
        return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';
    };

    foreach ($pi['linhas'] as $l) {
        $tipo = $l['tipoCobranca'] ?? 'insercao';
        $unit = max(0.0, (float) ($l['custoUnitario'] ?? 0));
        $itemDesc = min(100.0, max(0.0, (float) ($l['descontoItem'] ?? 0)));
        if ($tipo === 'cpm') {
            $imp = max(0, (int) ($l['impressoes'] ?? 0));
            $totalImpressoes += $imp;
            $lineGross = ($imp / 1000) * $unit;
        } elseif ($tipo === 'pacote') {
            $totalPacotes += 1;
            $lineGross = $unit;
        } else {
            $daysMap = $normalizeDaysMap($l['dias'] ?? []);
            $qtd = array_sum($daysMap);
            $totalInsercoes += $qtd;
            $lineGross = $qtd * $unit;
        }
        $bruto += round($lineGross * (1 - ($itemDesc / 100)), 2);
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

    // Paginação automática em folhas A4 paisagem (altura útil ~188mm)
    $estimateRowMm = function (array $l): float {
        $lines = max(
            1,
            (int) ceil(mb_strlen((string) ($l['peca'] ?? '')) / 25),
            (int) ceil(mb_strlen((string) ($l['aproveitamento'] ?? '')) / 23),
            (int) ceil(mb_strlen((string) ($l['material'] ?? '')) / 10),
            (int) ceil(mb_strlen((string) ($l['colocacao'] ?? '')) / 13)
        );
        return ($lines * 3.1) + 2.4;
    };

    $allLines = array_values($pi['linhas']);
    $rowMms = array_map($estimateRowMm, $allLines);

    $pageMaxMm = 186.0;
    $head1Mm = $isAg ? 42.0 : 38.0;
    $contHeadMm = 15.0;
    $theadMm = 13.0;
    $tfootMm = 6.5;
    $footerMm = 38.0;
    $pageFootMm = 6.0;

    $pages = [];
    $cur = [];
    $curMm = 0.0;

    foreach ($allLines as $idx => $line) {
        $rMm = $rowMms[$idx];
        $topMm = count($pages) === 0 ? $head1Mm : $contHeadMm;
        $budget = $pageMaxMm - $topMm - $theadMm - $tfootMm - $pageFootMm;
        if (count($cur) > 0 && ($curMm + $rMm) > $budget) {
            $pages[] = ['rows' => $cur, 'mm' => $curMm];
            $cur = [$idx];
            $curMm = $rMm;
        } else {
            $cur[] = $idx;
            $curMm += $rMm;
        }
    }
    if (count($cur) > 0 || count($pages) === 0) {
        $pages[] = ['rows' => $cur, 'mm' => $curMm];
    }

    $lastIdx = count($pages) - 1;
    $lastTopMm = $lastIdx === 0 ? $head1Mm : $contHeadMm;
    $lastNeededMm = $lastTopMm + $theadMm + $pages[$lastIdx]['mm'] + $tfootMm + $footerMm + $pageFootMm;
    if ($lastNeededMm > $pageMaxMm) {
        if (count($pages[$lastIdx]['rows']) > 1) {
            $moved = [];
            $movedMm = 0.0;
            $maxLastRowsMm = $pageMaxMm - $contHeadMm - $theadMm - $tfootMm - $footerMm - $pageFootMm;
            while (count($pages[$lastIdx]['rows']) > 1) {
                $rIdx = array_pop($pages[$lastIdx]['rows']);
                $pages[$lastIdx]['mm'] -= $rowMms[$rIdx];
                array_unshift($moved, $rIdx);
                $movedMm += $rowMms[$rIdx];
                $prevFits = ($lastTopMm + $theadMm + $pages[$lastIdx]['mm'] + $tfootMm + $pageFootMm) <= $pageMaxMm;
                if ($prevFits && $movedMm <= $maxLastRowsMm) {
                    break;
                }
            }
            $pages[] = ['rows' => $moved, 'mm' => $movedMm];
        } else {
            $pages[] = ['rows' => [], 'mm' => 0.0];
        }
    }

    $totalPages = count($pages);
@endphp

@foreach ($pages as $pIndex => $page)
    @php
        $pageNum = $pIndex + 1;
        $isLastPage = $pageNum === $totalPages;
    @endphp
    <div class="pdf-page {{ $isLastPage ? 'last-page' : '' }}">
        @if ($pIndex === 0)
            <table class="top-table">
                @if ($isAg)
                    <tr>
                        <td colspan="2" class="head-left" style="width:44%;">
                            <table>
                                <tr>
                                    <td style="border:none; width:34%; padding:0 5px 0 0; vertical-align:middle;">
                                        @if ($logoDataUri && $logoModo !== 'texto')
                                            <img src="{{ $logoDataUri }}" style="max-height:32px; max-width:88px;" alt="Logo">
                                            @if ($logoModo === 'imagem_texto')
                                                <div style="font-size:6px; font-weight:bold; text-align:center;">{{ $pi['veiculo']['sigla'] }}</div>
                                            @endif
                                        @else
                                            <div class="logo-box">
                                                <div style="font-size:11px; font-weight:bold;">{{ $pi['veiculo']['sigla'] ?: 'REDE PAMPA' }}</div>
                                                <div style="font-size:5.5px; color:#cbd5e1;">REDE PAMPA</div>
                                            </div>
                                        @endif
                                    </td>
                                    <td style="border:none; padding:0; font-size:7px; vertical-align:middle;">
                                        <div style="font-weight:bold; font-size:8.4px; text-transform:uppercase;">{{ $pi['veiculo']['empresa'] }}</div>
                                        <div>{{ $pi['veiculo']['endereco'] }}</div>
                                        <div>{{ $veiLoc }}@if ($veiLoc && !empty($pi['veiculo']['fone'])) &bull; @endif @if (!empty($pi['veiculo']['fone'])) Fone: {{ $pi['veiculo']['fone'] }} @endif</div>
                                        <div style="font-weight:bold; margin-top:1px; text-transform:uppercase;">VEÍCULO: {{ $pi['veiculo']['nome'] }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        @php
                            $__campanha = trim((string) ($pi['campanha'] ?? ''));
                            $__hasCampanha = $__campanha !== '' && $__campanha !== '-';
                        @endphp
                        <td colspan="2" class="head-center" style="width:34%;">
                            <div style="font-size:12px; font-weight:bold;">PEDIDO DE INSERÇÃO</div>
                            @if ($__hasCampanha)
                                <div style="font-size:7.6px; margin-top:2px;"><span style="font-weight:bold; color:#475569;">AGÊNCIA</span> / Campanha: <strong>{{ $__campanha }}</strong></div>
                            @endif
                        </td>
                        <td colspan="2" class="head-right" style="width:22%;">
                            <div style="font-size:7.2px; font-weight:bold; color:#475569;">Nº DO PI</div>
                            <div style="font-size:13px; font-weight:bold;">{{ $pi['numero'] }}</div>
                            <div style="font-size:7px; color:#475569;">Período: <strong>{{ $periodo }}</strong> &bull; <strong>Pág. {{ $pageNum }}/{{ $totalPages }}</strong></div>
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
                    @php
                        $__produto = trim((string) ($pi['produto'] ?? ''));
                        $__hasProduto = $__produto !== '' && $__produto !== '-';
                    @endphp
                    <tr>
                        <td class="lbl">{{ $isPf ? ($__hasProduto ? 'Produto:' : '') : ($__hasProduto ? 'CNPJ / Produto:' : 'CNPJ:') }}</td>
                        <td>
                            @if ($isPf)
                                @if ($__hasProduto)
                                    <strong>{{ $__produto }}</strong>
                                @endif
                            @else
                                <strong>{{ $pi['cliente']['cnpj'] }}</strong>@if ($__hasProduto) &nbsp; PRODUTO: <strong>{{ $__produto }}</strong>@endif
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
                                    <td style="border:none; width:34%; padding:0 5px 0 0; vertical-align:middle;">
                                        @if ($logoDataUri && $logoModo !== 'texto')
                                            <img src="{{ $logoDataUri }}" style="max-height:32px; max-width:88px;" alt="Logo">
                                            @if ($logoModo === 'imagem_texto')
                                                <div style="font-size:6px; font-weight:bold; text-align:center;">{{ $pi['veiculo']['sigla'] }}</div>
                                            @endif
                                        @else
                                            <div class="logo-box">
                                                <div style="font-size:11px; font-weight:bold;">{{ $pi['veiculo']['sigla'] ?: 'REDE PAMPA' }}</div>
                                                <div style="font-size:5.5px; color:#cbd5e1;">REDE PAMPA</div>
                                            </div>
                                        @endif
                                    </td>
                                    <td style="border:none; padding:0; font-size:7px; vertical-align:middle;">
                                        <div style="font-weight:bold; font-size:8.4px; text-transform:uppercase;">{{ $pi['veiculo']['empresa'] }}</div>
                                        <div>{{ $pi['veiculo']['endereco'] }}</div>
                                        <div>{{ $veiLoc }}@if ($veiLoc && !empty($pi['veiculo']['fone'])) &bull; @endif @if (!empty($pi['veiculo']['fone'])) Fone: {{ $pi['veiculo']['fone'] }} @endif</div>
                                        <div style="font-weight:bold; margin-top:1px; text-transform:uppercase;">VEÍCULO: {{ $pi['veiculo']['nome'] }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        @php
                            $__campanha = trim((string) ($pi['campanha'] ?? ''));
                            $__hasCampanha = $__campanha !== '' && $__campanha !== '-';
                        @endphp
                        <td class="head-center" style="width:34%;">
                            <div style="font-size:12px; font-weight:bold;">PEDIDO DE INSERÇÃO</div>
                            @if ($__hasCampanha)
                                <div style="font-size:7.6px; margin-top:2px;"><span style="font-weight:bold; color:#475569;">DIRETO</span> / Campanha: <strong>{{ $__campanha }}</strong></div>
                            @endif
                        </td>
                        <td colspan="2" class="head-right" style="width:22%;">
                            <div style="font-size:7.2px; font-weight:bold; color:#475569;">Nº DO PI</div>
                            <div style="font-size:13px; font-weight:bold;">{{ $pi['numero'] }}</div>
                            <div style="font-size:7px; color:#475569;">Período: <strong>{{ $periodo }}</strong> &bull; <strong>Pág. {{ $pageNum }}/{{ $totalPages }}</strong></div>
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
                    @php
                        $__produto = trim((string) ($pi['produto'] ?? ''));
                        $__hasProduto = $__produto !== '' && $__produto !== '-';
                    @endphp
                    @if ($isPf && !$__hasProduto)
                        <tr>
                            <td class="lbl">Local Cobrança:</td>
                            <td colspan="2" class="email-cell">{{ $pi['cliente']['emailCob'] }}</td>
                            <td class="lbl">Local NF/F:</td>
                            <td class="email-cell">{{ $pi['cliente']['emailNf'] }}</td>
                        </tr>
                    @else
                        <tr>
                            <td class="lbl">{{ $isPf ? 'Produto:' : ($__hasProduto ? 'CNPJ / Produto:' : 'CNPJ:') }}</td>
                            <td colspan="2">
                                @if ($isPf)
                                    <strong>{{ $__produto }}</strong>
                                @else
                                    <strong>{{ $pi['cliente']['cnpj'] }}</strong>@if ($__hasProduto) &nbsp; PRODUTO: <strong>{{ $__produto }}</strong>@endif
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
                @endif
            </table>
        @else
            <table class="top-table">
                <tr>
                    <td class="head-left" style="width:38%;">
                        <table>
                            <tr>
                                <td style="border:none; width:28%; padding:0 5px 0 0; vertical-align:middle;">
                                    @if ($logoDataUri && $logoModo !== 'texto')
                                        <img src="{{ $logoDataUri }}" style="max-height:24px; max-width:72px;" alt="Logo">
                                    @else
                                        <div class="logo-box" style="padding:3px 5px;"><div style="font-size:9px; font-weight:bold;">{{ $pi['veiculo']['sigla'] ?: 'REDE PAMPA' }}</div></div>
                                    @endif
                                </td>
                                <td style="border:none; padding:0; font-size:7px; vertical-align:middle;">
                                    <div style="font-weight:bold; text-transform:uppercase;">{{ $pi['veiculo']['nome'] }}</div>
                                    <div>Cliente: <strong>{{ $pi['cliente']['nome'] }}</strong></div>
                                    @if ($isAg && !empty($pi['agencia']['razao']))
                                        <div>Agência: <strong>{{ $pi['agencia']['razao'] }}</strong></div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                    @php
                        $__campanha = trim((string) ($pi['campanha'] ?? ''));
                        $__hasCampanha = $__campanha !== '' && $__campanha !== '-';
                    @endphp
                    <td class="head-center" style="width:38%;">
                        <div style="font-size:10px; font-weight:bold;">PEDIDO DE INSERÇÃO &mdash; CONTINUAÇÃO</div>
                        <div style="font-size:7.2px;">@if ($__hasCampanha)<span style="font-weight:bold; color:#475569;">{{ $isAg ? 'AGÊNCIA' : 'DIRETO' }}</span> / Campanha: <strong>{{ $__campanha }}</strong> &bull; @endif Período: <strong>{{ $periodo }}</strong></div>
                    </td>
                    <td class="head-right" style="width:24%;">
                        <div style="font-size:6.8px; font-weight:bold; color:#475569;">Nº DO PI</div>
                        <div style="font-size:11.5px; font-weight:bold;">{{ $pi['numero'] }}</div>
                        <div style="font-size:7px; font-weight:bold; color:#334155;">Página {{ $pageNum }} de {{ $totalPages }}</div>
                    </td>
                </tr>
            </table>
        @endif

        @if (count($page['rows']) > 0 || $isLastPage)
            <table class="grid-table">
                <thead>
                    <tr style="background:#e2e8f0;">
                        <th rowspan="2" style="width:10.5%; text-align:left;">PEÇA</th>
                        <th rowspan="2" style="width:10.0%; font-size:6.2px;">APROVEITAMENTO<br>COMERCIAL</th>
                        <th rowspan="2" style="width:4.0%; font-size:6.2px;">MAT.</th>
                        <th rowspan="2" style="width:5.0%; font-size:6.2px;">COLOCAÇÃO</th>
                        <th colspan="31" style="background:#0f172a; color:#ffffff; font-size:7.8px; padding:2.5px;">{{ $mesNome }} / {{ $ano }}</th>
                        <th rowspan="2" style="width:4.5%; font-size:6.0px;">QTD /<br>IMP.</th>
                        <th rowspan="2" style="width:6.8%; text-align:right; font-size:6.0px;">VLR.<br>TABELA</th>
                        <th rowspan="2" style="width:4.4%; font-size:6.0px;">DESC.<br>(%)</th>
                        <th rowspan="2" style="width:7.2%; text-align:right; font-size:6.0px;">VLR. C/<br>DESC.</th>
                        <th rowspan="2" style="width:7.92%; text-align:right; font-size:6.0px;">CUSTO<br>TOTAL</th>
                    </tr>
                    <tr style="background:#f8fafc;">
                        @for ($d = 1; $d <= 31; $d++)
                            @php
                                $valid = $d <= $daysInMonth;
                                $dow = $valid ? (int) date('w', mktime(0, 0, 0, $mes, $d, $ano)) : -1;
                                $cls = ! $valid ? 'inv' : (($dow === 0 || $dow === 6) ? 'wknd' : '');
                            @endphp
                            <th class="day-col {{ $cls }}" style="width:1.28%;">{{ $d }}</th>
                        @endfor
                    </tr>
                    <tr style="background:#f8fafc;">
                        <th colspan="4" style="text-align:right; font-size:6.5px; color:#64748b; padding-right:3px;">Dia da Semana &rarr;</th>
                        @for ($d = 1; $d <= 31; $d++)
                            @php
                                $valid = $d <= $daysInMonth;
                                $dow = $valid ? (int) date('w', mktime(0, 0, 0, $mes, $d, $ano)) : -1;
                                $cls = ! $valid ? 'inv' : (($dow === 0 || $dow === 6) ? 'wknd' : '');
                            @endphp
                            <th class="day-col {{ $cls }}" style="color:#475569; font-weight:normal;">{{ $valid ? $dowLetters[$dow] : '' }}</th>
                        @endfor
                        <th colspan="5"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($page['rows'] as $rIdx)
                        @php
                            $l = $allLines[$rIdx];
                            $tipo = $l['tipoCobranca'] ?? 'insercao';
                            $unit = max(0.0, (float) ($l['custoUnitario'] ?? 0));
                            $itemDesc = min(100.0, max(0.0, (float) ($l['descontoItem'] ?? 0)));
                            $unitNet = round($unit * (1 - ($itemDesc / 100)), 2);
                            $daysMap = $normalizeDaysMap($l['dias'] ?? []);
                            $qtdInsercoes = array_sum($daysMap);
                            $imp = max(0, (int) ($l['impressoes'] ?? 0));
                            $dIni = $fmtDate($l['dataInicio'] ?? ($pi['inicio'] ?? ''));
                            $dFim = $fmtDate($l['dataFim'] ?? ($pi['termino'] ?? ''));
                            $periodoStr = ($dIni && $dFim) ? "{$dIni} a {$dFim}" : ($dIni ?: ($dFim ?: 'A definir'));

                            if ($tipo === 'cpm') {
                                $lineGross = ($imp / 1000) * $unit;
                            } elseif ($tipo === 'pacote') {
                                $lineGross = $unit;
                            } else {
                                $lineGross = $qtdInsercoes * $unit;
                            }
                            $sub = round($lineGross * (1 - ($itemDesc / 100)), 2);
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
                                <td class="tc">{{ $fmtPct($itemDesc) }}</td>
                                <td class="tr">R$ {{ number_format($unitNet, 2, ',', '.') }}</td>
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
                                <td class="tc">{{ $fmtPct($itemDesc) }}</td>
                                <td class="tr">R$ {{ number_format($unitNet, 2, ',', '.') }}</td>
                            @else
                                @for ($d = 1; $d <= 31; $d++)
                                    @php
                                        $valid = $d <= $daysInMonth;
                                        $dow = $valid ? (int) date('w', mktime(0, 0, 0, $mes, $d, $ano)) : -1;
                                        $cls = ! $valid ? 'inv' : (($dow === 0 || $dow === 6) ? 'wknd' : '');
                                        $dayQty = $valid ? (int) ($daysMap[$d] ?? 0) : 0;
                                    @endphp
                                    <td class="day-col fb {{ $cls }}">{{ $dayQty > 0 ? $dayQty : '' }}</td>
                                @endfor
                                <td class="tc fb">{{ $qtdInsercoes }}</td>
                                <td class="tr">R$ {{ number_format($unit, 2, ',', '.') }}</td>
                                <td class="tc">{{ $fmtPct($itemDesc) }}</td>
                                <td class="tr">R$ {{ number_format($unitNet, 2, ',', '.') }}</td>
                            @endif
                            <td class="tr fb">R$ {{ number_format($sub, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @if ($isLastPage)
                        <tr style="background:#e2e8f0; font-weight:bold;">
                            <td colspan="35" style="text-align:right; padding-right:6px;">TOTAL CONTRATADO &rarr;</td>
                            <td class="tc" style="background:#dbeafe; font-size:6.4px;">{{ $volumeResumo }}</td>
                            <td colspan="3" style="text-align:right; font-size:6.6px; color:#475569;">SUBTOTAL:</td>
                            <td class="tr" style="background:#dbeafe;">R$ {{ number_format($bruto, 2, ',', '.') }}</td>
                        </tr>
                    @else
                        <tr style="background:#f8fafc;">
                            <td colspan="40" style="text-align:right; font-size:6.8px; color:#475569; font-style:italic; padding:2.5px 6px;">Continua na próxima página...</td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        @endif

        @if ($isLastPage)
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
                                <td colspan="3" style="height:26px; vertical-align:top; white-space:pre-line;">{{ $pi['observacoes'] ?: '—' }}</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width:37%;">
                        @php $somenteBruto = ! empty($pi['exibirSomenteBruto']); @endphp
                        <table class="sub-table">
                            <tr><td class="lbl" style="width:58%;">Volume Contratado</td><td class="tr fb">{{ $volumeResumo }}</td></tr>
                            @if ($somenteBruto)
                                <tr style="background:#0f172a; color:#ffffff;"><td class="fb">VALOR TOTAL</td><td class="tr fb">R$ {{ number_format($bruto, 2, ',', '.') }}</td></tr>
                            @else
                                <tr><td class="lbl">Total Bruto</td><td class="tr fb">R$ {{ number_format($bruto, 2, ',', '.') }}</td></tr>
                                <tr><td class="lbl">Desconto Padrão ({{ number_format($descPct, 2, ',', '.') }}%)</td><td class="tr">{{ $descVal > 0 ? '- R$ ' . number_format($descVal, 2, ',', '.') : 'R$ 0,00' }}</td></tr>
                                <tr style="background:#0f172a; color:#ffffff;"><td class="fb">TOTAL LÍQUIDO</td><td class="tr fb">R$ {{ number_format($liquido, 2, ',', '.') }}</td></tr>
                            @endif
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
        @endif

        <table class="page-foot">
            <tr>
                <td style="border:none; padding:0;">PI {{ $pi['numero'] }} &bull; {{ $pi['veiculo']['nome'] }}</td>
                <td style="border:none; padding:0; text-align:right;">Página {{ $pageNum }} de {{ $totalPages }}</td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>