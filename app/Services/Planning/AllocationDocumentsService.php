<?php

namespace App\Services\Planning;

use App\Models\PlanAllocation;
use Illuminate\Support\Str;
use ZipArchive;

class AllocationDocumentsService
{
    public function resolvePeriodsAndMatrix(PlanAllocation $allocation): array
    {
        $allocation->loadMissing(['client', 'agency', 'executive', 'items.vehicle']);

        $rawPeriods = is_array($allocation->periods) && count($allocation->periods) > 0
            ? array_values($allocation->periods)
            : [[
                'label' => $allocation->period_label ?: 'COMPETÊNCIA ÚNICA',
                'date_range' => $allocation->period_label ?: '',
                'start_date' => $allocation->start_date?->toDateString(),
                'end_date' => $allocation->end_date?->toDateString(),
                'gross_total' => (float) $allocation->gross_total,
                'discount_percent' => (float) $allocation->discount_percent,
                'net_total' => (float) $allocation->net_total,
            ]];

        $periods = [];
        foreach ($rawPeriods as $pIdx => $p) {
            $pItems = $allocation->items->filter(fn ($it) => (int) ($it->period_index ?? 0) === $pIdx)->values();
            if ($pItems->isEmpty() && count($rawPeriods) === 1) {
                $pItems = $allocation->items->values();
            }

            $tableSum = round((float) $pItems->sum(fn ($it) => round((float) $it->quantity * round((float) $it->table_unit_price * (float) ($it->conversion_multiplier ?: 1), 2), 2)), 2);
            $grossSum = round((float) $pItems->sum('gross_total'), 2);
            $netSum = round((float) $pItems->sum('net_total'), 2);
            if ($netSum <= 0 && isset($p['net_total'])) {
                $netSum = round((float) $p['net_total'], 2);
            }

            $periods[] = [
                'index' => $pIdx,
                'label' => trim((string) ($p['label'] ?? ('Período ' . ($pIdx + 1)))),
                'date_range' => trim((string) ($p['date_range'] ?? '')),
                'start_date' => $p['start_date'] ?? null,
                'end_date' => $p['end_date'] ?? null,
                'table_total' => $tableSum,
                'gross_total' => $grossSum > 0 ? $grossSum : round((float) ($p['gross_total'] ?? 0), 2),
                'net_total' => $netSum,
                'items' => $pItems,
            ];
        }

        // Matriz Emissora x Período (líquidos) para o Memorando
        $emitterOrder = [];
        $matrix = [];

        foreach ($periods as $pIdx => $per) {
            foreach ($per['items'] as $it) {
                $name = trim((string) ($it->vehicle?->name ?: ($it->vehicle_name ?: 'Geral / Multi-veículo')));
                $key = mb_strtolower($name);
                if (! isset($matrix[$key])) {
                    $emitterOrder[] = $key;
                    $matrix[$key] = [
                        'name' => $name,
                        'values' => array_fill(0, count($periods), 0.0),
                        'total' => 0.0,
                    ];
                }
                $val = round((float) $it->net_total, 2);
                $matrix[$key]['values'][$pIdx] = round($matrix[$key]['values'][$pIdx] + $val, 2);
                $matrix[$key]['total'] = round($matrix[$key]['total'] + $val, 2);
            }
        }

        $rows = array_map(fn ($k) => $matrix[$k], $emitterOrder);

        return [
            'periods' => $periods,
            'rows' => $rows,
        ];
    }

    /**
     * Gera a Planilha Excel (.xlsx) no modelo "RATEIO DE VERBAS" com abas por período e fórmulas dinâmicas.
     */
    public function generateExcel(PlanAllocation $allocation): string
    {
        $resolved = $this->resolvePeriodsAndMatrix($allocation);
        $periods = $resolved['periods'];
        $rows = $resolved['rows'];

        $clientName = $allocation->client?->trade_name ?: ($allocation->client?->name ?: ($allocation->client_name ?: ''));
        $campaignName = $allocation->campaign_name ?: $allocation->title;
        $piNumbers = $allocation->pi_numbers ?: $allocation->code;
        $totalGross = round((float) $allocation->gross_total, 2);

        $sheets = [];
        $usedTitles = [];

        foreach ($periods as $pIdx => $per) {
            $baseSheetName = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $per['label'] ?: ('Periodo ' . ($pIdx + 1)));
            $baseSheetName = trim(mb_substr($baseSheetName, 0, 28)) ?: ('Periodo ' . ($pIdx + 1));
            $sheetName = $baseSheetName;
            $suffix = 2;
            while (in_array(mb_strtolower($sheetName), $usedTitles, true)) {
                $sheetName = mb_substr($baseSheetName, 0, 25) . ' ' . $suffix;
                $suffix++;
            }
            $usedTitles[] = mb_strtolower($sheetName);

            $cells = [];
            $cells['A3'] = ['t' => 's', 'v' => 'Cliente', 's' => 1];
            $cells['B3'] = ['t' => 's', 'v' => $clientName, 's' => 2];
            $cells['A4'] = ['t' => 's', 'v' => 'Campanha', 's' => 1];
            $cells['B4'] = ['t' => 's', 'v' => $campaignName, 's' => 2];
            $cells['A5'] = ['t' => 's', 'v' => 'Número do(s) PI(s)', 's' => 1];
            $cells['B5'] = ['t' => 's', 'v' => (string) $piNumbers, 's' => 2];
            $cells['A6'] = ['t' => 's', 'v' => 'Valor BRUTO total', 's' => 1];
            $cells['B6'] = ['t' => 'n', 'v' => $totalGross, 's' => 4];

            $periodSubtitle = trim($per['label'] . ($per['date_range'] ? ' — ' . $per['date_range'] : ''));
            $cells['A8'] = ['t' => 's', 'v' => 'Divisão / Rateio de Verbas:', 's' => 1];
            $cells['B8'] = ['t' => 's', 'v' => $periodSubtitle, 's' => 1];

            $cells['A11'] = ['t' => 's', 'v' => 'Veículos', 's' => 3];
            $cells['B11'] = ['t' => 's', 'v' => 'Tipo de Veiculação', 's' => 3];
            $cells['C11'] = ['t' => 's', 'v' => 'Valor Tabela', 's' => 3];
            $cells['D11'] = ['t' => 's', 'v' => '', 's' => 3];
            $cells['E11'] = ['t' => 's', 'v' => 'QTD', 's' => 3];
            $cells['F11'] = ['t' => 's', 'v' => 'Participação Tabela', 's' => 3];
            $cells['G11'] = ['t' => 's', 'v' => 'Participação Proporcional Negociada LÍQUIDO', 's' => 3];

            $itemCount = $per['items']->count();
            $lastRow = max(13, 12 + $itemCount);

            $cells['A12'] = ['t' => 's', 'v' => 'Total', 's' => 5];
            $cells['B12'] = ['t' => 'n', 'v' => (float) $per['gross_total'], 's' => 6];
            $cells['C12'] = ['t' => 's', 'v' => '', 's' => 5];
            $cells['D12'] = ['t' => 's', 'v' => '', 's' => 5];
            $cells['E12'] = ['t' => 'n', 'v' => (float) $per['items']->sum('quantity'), 'f' => "SUM(E13:E{$lastRow})", 's' => 7];
            $cells['F12'] = ['t' => 'n', 'v' => (float) $per['table_total'], 'f' => "SUM(F13:F{$lastRow})", 's' => 6];
            $cells['G12'] = ['t' => 'n', 'v' => (float) $per['net_total'], 's' => 6];

            foreach ($per['items'] as $idx => $it) {
                $r = 13 + $idx;
                $vehName = $it->vehicle?->name ?: ($it->vehicle_name ?: 'Geral');
                $baseLabel = trim((string) ($it->format_label ?: $it->item_name));
                $dur = trim((string) ($it->duration_label ?? ''));
                if ($dur !== '' && preg_match('/30["”]/u', $baseLabel)) {
                    $tipoVeic = preg_replace('/30["”]/u', $dur, $baseLabel, 1);
                } elseif ($dur !== '' && ! str_contains(mb_strtolower($baseLabel), mb_strtolower($dur))) {
                    $tipoVeic = trim($baseLabel . ' ' . $dur);
                } else {
                    $tipoVeic = $baseLabel;
                }
                $mult = (float) ($it->conversion_multiplier ?: 1);
                $valTabela = round((float) $it->table_unit_price * $mult, 2);
                $qtd = (float) $it->quantity;
                $partTabela = round($valTabela * $qtd, 2);
                $partLiq = round((float) $it->net_total, 2);

                $cells["A{$r}"] = ['t' => 's', 'v' => $vehName, 's' => 2];
                $cells["B{$r}"] = ['t' => 's', 'v' => $tipoVeic, 's' => 2];
                $cells["C{$r}"] = ['t' => 'n', 'v' => $valTabela, 's' => 4];
                $cells["D{$r}"] = ['t' => 's', 'v' => '', 's' => 2];
                $cells["E{$r}"] = ['t' => 'n', 'v' => $qtd, 's' => 8];
                $cells["F{$r}"] = ['t' => 'n', 'v' => $partTabela, 'f' => "C{$r}*E{$r}", 's' => 4];
                $cells["G{$r}"] = ['t' => 'n', 'v' => $partLiq, 'f' => "IF(\$F\$12>0,(F{$r}/\$F\$12)*\$G\$12,0)", 's' => 4];
            }

            $sheets[] = [
                'name' => $sheetName,
                'cells' => $cells,
                'cols' => [26, 30, 16, 4, 10, 20, 26],
            ];
        }

        // Aba Consolidada para Conferência do Memorando
        $sumCells = [];
        $sumCells['A2'] = ['t' => 's', 'v' => 'RESUMO CONSOLIDADO POR EMISSORA (VALORES LÍQUIDOS)', 's' => 1];
        $sumCells['A3'] = ['t' => 's', 'v' => 'Cliente: ' . $clientName . ' | Campanha: ' . $campaignName . ' | PI: ' . $piNumbers, 's' => 2];

        $sumCells['A5'] = ['t' => 's', 'v' => 'EMISSORA', 's' => 3];
        $sumCols = [28];
        foreach ($periods as $pIdx => $per) {
            $colLetter = $this->colName(2 + $pIdx);
            $sumCells["{$colLetter}5"] = ['t' => 's', 'v' => mb_strtoupper($per['label']) . ' (líquidos)', 's' => 3];
            $sumCols[] = 22;
        }
        $totColLetter = $this->colName(2 + count($periods));
        $sumCells["{$totColLetter}5"] = ['t' => 's', 'v' => 'TOTAL LÍQUIDO', 's' => 3];
        $sumCols[] = 20;

        foreach ($rows as $rIdx => $row) {
            $r = 6 + $rIdx;
            $sumCells["A{$r}"] = ['t' => 's', 'v' => $row['name'], 's' => 2];
            foreach ($periods as $pIdx => $per) {
                $colLetter = $this->colName(2 + $pIdx);
                $sumCells["{$colLetter}{$r}"] = ['t' => 'n', 'v' => (float) ($row['values'][$pIdx] ?? 0), 's' => 4];
            }
            $lastPeriodCol = $this->colName(1 + count($periods));
            $sumCells["{$totColLetter}{$r}"] = ['t' => 'n', 'v' => (float) $row['total'], 'f' => "SUM(B{$r}:{$lastPeriodCol}{$r})", 's' => 6];
        }

        $totalRowIdx = 6 + count($rows);
        $lastDataRow = max(6, $totalRowIdx - 1);
        $sumCells["A{$totalRowIdx}"] = ['t' => 's', 'v' => 'Valor (líquido)', 's' => 5];
        foreach ($periods as $pIdx => $per) {
            $colLetter = $this->colName(2 + $pIdx);
            $sumCells["{$colLetter}{$totalRowIdx}"] = ['t' => 'n', 'v' => (float) $per['net_total'], 'f' => "SUM({$colLetter}6:{$colLetter}{$lastDataRow})", 's' => 6];
        }
        $sumCells["{$totColLetter}{$totalRowIdx}"] = [
            't' => 'n',
            'v' => round((float) array_sum(array_column($periods, 'net_total')), 2),
            'f' => "SUM({$totColLetter}6:{$totColLetter}{$lastDataRow})",
            's' => 6,
        ];

        $sheets[] = [
            'name' => 'RESUMO MEMORANDO',
            'cells' => $sumCells,
            'cols' => $sumCols,
        ];

        return $this->writeXlsxPackage($sheets);
    }

    /**
     * Gera o Memorando Oficial em Word (.docx) idêntico ao padrão "SECOM DEZ 26 E JANEIRO 27doc.doc".
     */
    public function generateMemorandoDocx(PlanAllocation $allocation): string
    {
        $resolved = $this->resolvePeriodsAndMatrix($allocation);
        $periods = $resolved['periods'];
        $rows = $resolved['rows'];

        $clientName = $allocation->client?->trade_name ?: ($allocation->client?->name ?: ($allocation->client_name ?: 'Cliente'));
        $campaignName = $allocation->campaign_name ?: $allocation->title;
        $piNumbers = trim((string) ($allocation->pi_numbers ?: $allocation->code));
        $memoFrom = trim((string) ($allocation->memo_from ?: 'Alexandre Gadret'));
        $memoRole = trim((string) ($allocation->memo_from_role ?: 'Presidente'));

        $toLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $allocation->memo_to))));
        if ($toLines === []) {
            $toLines = array_map(fn ($r) => $r['name'], $rows);
        }

        $periodLabels = array_map(fn ($p) => $p['label'], $periods);
        $competenciasTexto = count($periodLabels) > 1
            ? implode(', ', array_slice($periodLabels, 0, -1)) . ' e ' . end($periodLabels)
            : ($periodLabels[0] ?? 'competência vigente');

        $periodoGeral = trim((string) $allocation->period_label);
        if ($periodoGeral === '') {
            $firstStart = $periods[0]['start_date'] ?? null;
            $lastEnd = $periods[count($periods) - 1]['end_date'] ?? null;
            if ($firstStart && $lastEnd) {
                $periodoGeral = date('d/m/y', strtotime($firstStart)) . ' a ' . date('d/m/y', strtotime($lastEnd));
            } else {
                $periodoGeral = $competenciasTexto;
            }
        }

        $mesesPt = [
            1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
            5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
            9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
        ];
        $now = now();
        $dataExtenso = 'Porto Alegre, ' . $now->day . ' de ' . ($mesesPt[$now->month] ?? '') . ' de ' . $now->year;

        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $p = function (string $text, array $opts = []) use ($esc): string {
            $align = $opts['align'] ?? 'left';
            $bold = ! empty($opts['bold']);
            $size = (int) ($opts['size'] ?? 22); // half-points (22 = 11pt)
            $spaceAfter = (int) ($opts['after'] ?? 120);
            $spaceBefore = (int) ($opts['before'] ?? 0);
            $keepNext = ! empty($opts['keepNext']) ? '<w:keepNext/>' : '';

            $rPr = '<w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
                . ($bold ? '<w:b/><w:bCs/>' : '')
                . "<w:sz w:val=\"{$size}\"/><w:szCs w:val=\"{$size}\"/></w:rPr>";

            return "<w:p><w:pPr><w:jc w:val=\"{$align}\"/>{$keepNext}<w:spacing w:before=\"{$spaceBefore}\" w:after=\"{$spaceAfter}\"/></w:pPr>"
                . "<w:r>{$rPr}<w:t xml:space=\"preserve\">" . $esc($text) . '</w:t></w:r></w:p>';
        };

        $body = '';
        $body .= $p('MEMORANDO', ['align' => 'center', 'bold' => true, 'size' => 24, 'after' => 240]);
        $body .= $p($dataExtenso, ['align' => 'right', 'size' => 22, 'after' => 220]);
        $body .= $p('De: ' . $memoFrom, ['size' => 22, 'after' => 160]);

        $body .= $p('Para:', ['size' => 22, 'after' => 20, 'keepNext' => true]);
        foreach ($toLines as $idx => $dest) {
            $isLast = $idx === count($toLines) - 1;
            $body .= $p($dest, ['size' => 22, 'after' => $isLast ? 220 : 20, 'keepNext' => ! $isLast]);
        }

        $assunto = "Assunto: Divisão de Verba Cliente {$clientName}"
            . ($piNumbers !== '' ? " / PI {$piNumbers}" : '')
            . ($campaignName !== '' ? " – {$campaignName}." : '.')
            . " período: {$periodoGeral}";
        $body .= $p($assunto, ['size' => 22, 'after' => 220]);

        $intro = "Informo para fins de lançamento no faturamento de {$competenciasTexto} que os valores de divisão deste cliente ficarão da seguinte forma:";
        $body .= $p($intro, ['size' => 22, 'after' => 220]);

        // Tabela Emissora x Períodos (líquidos) + Total consolidado por mídia
        $showTotalCol = count($periods) > 1;
        $dataColCount = count($periods) + ($showTotalCol ? 1 : 0);
        $colCount = 1 + $dataColCount;
        $totalTwips = 9360; // ~16.5cm útil em A4
        $firstColTwips = $colCount === 2 ? 4680 : ($colCount >= 5 ? 2400 : 2800);
        $otherColTwips = (int) floor(($totalTwips - $firstColTwips) / max(1, $dataColCount));

        $gridXml = "<w:tblGrid><w:gridCol w:w=\"{$firstColTwips}\"/>";
        for ($i = 0; $i < $dataColCount; $i++) {
            $gridXml .= "<w:gridCol w:w=\"{$otherColTwips}\"/>";
        }
        $gridXml .= '</w:tblGrid>';

        $cellXml = function (string $text, int $width, string $align = 'center', bool $bold = false, ?string $fill = null) use ($esc): string {
            $shd = $fill ? "<w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"{$fill}\"/>" : '';
            $bTag = $bold ? '<w:b/><w:bCs/>' : '';
            return "<w:tc><w:tcPr><w:tcW w:w=\"{$width}\" w:type=\"dxa\"/>{$shd}<w:vAlign w:val=\"center\"/></w:tcPr>"
                . "<w:p><w:pPr><w:jc w:val=\"{$align}\"/><w:spacing w:before=\"40\" w:after=\"40\"/></w:pPr>"
                . "<w:r><w:rPr><w:rFonts w:ascii=\"Arial\" w:hAnsi=\"Arial\" w:cs=\"Arial\"/>{$bTag}<w:sz w:val=\"20\"/><w:szCs w:val=\"20\"/></w:rPr>"
                . '<w:t xml:space="preserve">' . $esc($text) . '</w:t></w:r></w:p></w:tc>';
        };

        $tblRows = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>';
        $tblRows .= $cellXml('EMISSORA', $firstColTwips, 'center', true, 'F1F5F9');
        foreach ($periods as $per) {
            $hdr = mb_strtoupper($per['label']) . '  (líquidos)';
            $tblRows .= $cellXml($hdr, $otherColTwips, 'center', true, 'F1F5F9');
        }
        if ($showTotalCol) {
            $tblRows .= $cellXml('TOTAL  (líquidos)', $otherColTwips, 'center', true, 'E2E8F0');
        }
        $tblRows .= '</w:tr>';

        foreach ($rows as $row) {
            $tblRows .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>';
            $tblRows .= $cellXml($row['name'], $firstColTwips, 'center', false, null);
            foreach ($periods as $pIdx => $per) {
                $valFmt = 'R$ ' . number_format((float) ($row['values'][$pIdx] ?? 0), 2, ',', '.');
                $tblRows .= $cellXml($valFmt, $otherColTwips, 'center', false, null);
            }
            if ($showTotalCol) {
                $rowTotal = isset($row['total'])
                    ? (float) $row['total']
                    : round(array_sum(array_map('floatval', $row['values'] ?? [])), 2);
                $rowTotFmt = 'R$ ' . number_format($rowTotal, 2, ',', '.');
                $tblRows .= $cellXml($rowTotFmt, $otherColTwips, 'center', true, 'F8FAFC');
            }
            $tblRows .= '</w:tr>';
        }

        // Linha final: Valor (líquido)
        $grandTotal = round(array_sum(array_map(fn ($p) => (float) ($p['net_total'] ?? 0), $periods)), 2);
        $tblRows .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>';
        $tblRows .= $cellXml('Valor (líquido)', $firstColTwips, 'center', true, 'F8FAFC');
        foreach ($periods as $per) {
            $totFmt = 'R$ ' . number_format((float) $per['net_total'], 2, ',', '.');
            $tblRows .= $cellXml($totFmt, $otherColTwips, 'center', true, 'F8FAFC');
        }
        if ($showTotalCol) {
            $grandTotFmt = 'R$ ' . number_format($grandTotal, 2, ',', '.');
            $tblRows .= $cellXml($grandTotFmt, $otherColTwips, 'center', true, 'E2E8F0');
        }
        $tblRows .= '</w:tr>';

        $body .= '<w:tbl><w:tblPr><w:tblW w:w="' . $totalTwips . '" w:type="dxa"/><w:jc w:val="center"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="6" w:space="0" w:color="94A3B8"/>'
            . '<w:left w:val="single" w:sz="6" w:space="0" w:color="94A3B8"/>'
            . '<w:bottom w:val="single" w:sz="6" w:space="0" w:color="94A3B8"/>'
            . '<w:right w:val="single" w:sz="6" w:space="0" w:color="94A3B8"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            . '</w:tblBorders></w:tblPr>'
            . $gridXml . $tblRows . '</w:tbl>';

        // Fechamento e assinatura mantidos juntos na mesma página
        $body .= $p('Atenciosamente,', ['before' => 360, 'after' => 540, 'keepNext' => true]);
        $body .= $p('________________________________________', ['align' => 'center', 'after' => 40, 'keepNext' => true]);
        $body .= $p($memoFrom, ['align' => 'center', 'after' => 20, 'keepNext' => true]);
        if ($memoRole !== '') {
            $body .= $p($memoRole, ['align' => 'center', 'after' => 0]);
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $body
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            . '</w:body></w:document>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'memo_') . '.docx';
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>');
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        return $tmpFile;
    }

    private function colName(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $name = chr(65 + $mod) . $name;
            $index = intdiv($index - $mod, 26);
        }
        return $name;
    }

    private function writeXlsxPackage(array $sheets): string
    {
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $sharedStrings = [];
        $sharedMap = [];
        $getStrIdx = function (string $s) use (&$sharedStrings, &$sharedMap): int {
            if (! array_key_exists($s, $sharedMap)) {
                $sharedMap[$s] = count($sharedStrings);
                $sharedStrings[] = $s;
            }
            return $sharedMap[$s];
        };

        $sheetXmls = [];
        foreach ($sheets as $sheet) {
            $rowsGrouped = [];
            foreach ($sheet['cells'] as $coord => $cell) {
                preg_match('/^([A-Z]+)(\d+)$/', $coord, $m);
                $rNum = (int) $m[2];
                $rowsGrouped[$rNum][$coord] = $cell;
            }
            ksort($rowsGrouped);

            $colsXml = '<cols>';
            foreach ($sheet['cols'] as $i => $w) {
                $cIdx = $i + 1;
                $colsXml .= "<col min=\"{$cIdx}\" max=\"{$cIdx}\" width=\"{$w}\" customWidth=\"1\"/>";
            }
            $colsXml .= '</cols>';

            $sheetData = '<sheetData>';
            foreach ($rowsGrouped as $rNum => $rowCells) {
                $sheetData .= "<row r=\"{$rNum}\">";
                foreach ($rowCells as $coord => $cell) {
                    $style = (int) ($cell['s'] ?? 0);
                    if (($cell['t'] ?? 's') === 's') {
                        $idx = $getStrIdx((string) $cell['v']);
                        $sheetData .= "<c r=\"{$coord}\" s=\"{$style}\" t=\"s\"><v>{$idx}</v></c>";
                    } else {
                        $val = is_numeric($cell['v']) ? $cell['v'] : 0;
                        $fXml = ! empty($cell['f']) ? '<f>' . $esc($cell['f']) . '</f>' : '';
                        $sheetData .= "<c r=\"{$coord}\" s=\"{$style}\">{$fXml}<v>{$val}</v></c>";
                    }
                }
                $sheetData .= '</row>';
            }
            $sheetData .= '</sheetData>';

            $sheetXmls[] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . $colsXml . $sheetData . '</worksheet>';
        }

        $ssXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($sharedStrings) . '" uniqueCount="' . count($sharedStrings) . '">';
        foreach ($sharedStrings as $s) {
            $ssXml .= '<si><t xml:space="preserve">' . $esc($s) . '</t></si>';
        }
        $ssXml .= '</sst>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="&quot;R$ &quot;#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.##"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="10"/><name val="Arial"/></font>'
            . '<font><b/><sz val="10"/><name val="Arial"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border/>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="9">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="164" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="165" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';

        $wbSheetsXml = '<sheets>';
        $wbRelsXml = '';
        $ctOverrides = '';
        foreach ($sheets as $i => $sh) {
            $id = $i + 1;
            $wbSheetsXml .= '<sheet name="' . $esc($sh['name']) . "\" sheetId=\"{$id}\" r:id=\"rId{$id}\"/>";
            $wbRelsXml .= "<Relationship Id=\"rId{$id}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$id}.xml\"/>";
            $ctOverrides .= "<Override PartName=\"/xl/worksheets/sheet{$id}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }
        $wbSheetsXml .= '</sheets>';
        $ssRelId = count($sheets) + 1;
        $stRelId = count($sheets) + 2;

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . $wbSheetsXml . '</workbook>';

        $wbRelsFull = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $wbRelsXml
            . "<Relationship Id=\"rId{$ssRelId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings\" Target=\"sharedStrings.xml\"/>"
            . "<Relationship Id=\"rId{$stRelId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>"
            . '</Relationships>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'rateio_') . '.xlsx';
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $ctOverrides . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRelsFull);
        $zip->addFromString('xl/sharedStrings.xml', $ssXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        foreach ($sheetXmls as $i => $sXml) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $sXml);
        }
        $zip->close();

        return $tmpFile;
    }
}
