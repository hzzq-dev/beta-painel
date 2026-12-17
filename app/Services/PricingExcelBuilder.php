<?php

namespace App\Services;

use App\Models\PricingPlan;
use ZipArchive;

class PricingExcelBuilder
{
    public function build(PricingPlan $plan): string
    {
        $items = PricingPlan::normalizeItems(is_array($plan->items) ? $plan->items : []);
        $gDisc = min(100, max(0, (float) $plan->global_discount_percent));
        $comm = min(100, max(0, (float) $plan->agency_commission_percent));
        $round = (bool) $plan->round_totals;
        $summary = PricingPlan::computeSummary($items, $gDisc, $comm, $round);

        $sheet1 = $this->buildMainSheet($plan, $items, $summary, $gDisc, $comm, $round);
        $sheet2 = $this->buildVehicleSheet($items, $summary, $gDisc, $round);

        $tmp = tempnam(sys_get_temp_dir(), 'prc_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Falha ao criar arquivo XLSX.');
        }

        $nsMain = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $nsRel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $nsPkgRel = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $ctPrefix = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . "<Override PartName=\"/xl/workbook.xml\" ContentType=\"{$ctPrefix}sheet.main+xml\"/>"
            . "<Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"{$ctPrefix}worksheet+xml\"/>"
            . "<Override PartName=\"/xl/worksheets/sheet2.xml\" ContentType=\"{$ctPrefix}worksheet+xml\"/>"
            . "<Override PartName=\"/xl/styles.xml\" ContentType=\"{$ctPrefix}styles+xml\"/>"
            . '</Types>'
        );

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . "<Relationships xmlns=\"{$nsPkgRel}\">"
            . "<Relationship Id=\"rId1\" Type=\"{$nsRel}/officeDocument\" Target=\"xl/workbook.xml\"/>"
            . '</Relationships>'
        );

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . "<workbook xmlns=\"{$nsMain}\" xmlns:r=\"{$nsRel}\">"
            . '<sheets>'
            . '<sheet name="Precificação" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Resumo por Veículo" sheetId="2" r:id="rId2"/>'
            . '</sheets>'
            . '<calcPr calcId="191029" fullCalcOnLoad="1"/>'
            . '</workbook>'
        );

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . "<Relationships xmlns=\"{$nsPkgRel}\">"
            . "<Relationship Id=\"rId1\" Type=\"{$nsRel}/worksheet\" Target=\"worksheets/sheet1.xml\"/>"
            . "<Relationship Id=\"rId2\" Type=\"{$nsRel}/worksheet\" Target=\"worksheets/sheet2.xml\"/>"
            . "<Relationship Id=\"rId3\" Type=\"{$nsRel}/styles\" Target=\"styles.xml\"/>"
            . '</Relationships>'
        );

        $zip->addFromString('xl/styles.xml', $this->buildStylesXml($nsMain));
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1);
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2);

        $zip->close();
        $bin = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $bin;
    }

    private function buildMainSheet(PricingPlan $plan, array $items, array $summary, float $gDisc, float $comm, bool $round): string
    {
        $rows = '';
        $merges = [];

        $client = $plan->client?->trade_name ?: ($plan->client?->name ?: ($plan->client_name ?: '—'));
        $agency = $plan->billing_mode === 'agency'
            ? ($plan->agency?->name ?: ($plan->agency_name ?: 'Agência'))
            : 'Atendimento Direto';
        $exec = $plan->executive?->name ?: '—';
        $valid = $plan->valid_until ? $plan->valid_until->format('d/m/Y') : '—';

        $merges[] = 'A1:O1';
        $rows .= $this->row(1, $this->spanStr('A', 'O', 'PLANO DE PRECIFICAÇÃO — ' . ($plan->title ?: 'Novo Plano'), 1), 28);

        $merges = array_merge($merges, ['A2:B2', 'C2:F2', 'G2:H2', 'I2:K2', 'L2:M2', 'N2:O2']);
        $rows .= $this->row(2, [
            ...$this->spanStr('A', 'B', 'Cliente:', 2),
            ...$this->spanStr('C', 'F', $client, 3),
            ...$this->spanStr('G', 'H', 'Agência / Mod.:', 2),
            ...$this->spanStr('I', 'K', $agency, 3),
            ...$this->spanStr('L', 'M', 'Executivo:', 2),
            ...$this->spanStr('N', 'O', $exec, 3),
        ], 20);

        $merges = array_merge($merges, ['A3:B3', 'C3:F3', 'G3:H3', 'I3:K3', 'L3:M3', 'N3:O3']);
        $rows .= $this->row(3, [
            ...$this->spanStr('A', 'B', 'Período:', 2),
            ...$this->spanStr('C', 'F', $plan->period_label ?: '—', 3),
            ...$this->spanStr('G', 'H', 'Validade:', 2),
            ...$this->spanStr('I', 'K', $valid, 3),
            ...$this->spanStr('L', 'M', 'Pagamento:', 2),
            ...$this->spanStr('N', 'O', $plan->payment_terms ?: '—', 3),
        ], 20);

        $rows .= '<row r="4" ht="8" customHeight="1"/>';

        $merges[] = 'A5:O5';
        $rows .= $this->row(5, $this->spanStr('A', 'O', 'PARÂMETROS GERAIS — Edite apenas as células amarelas para recalcular toda a planilha automaticamente', 4), 20);

        $merges = array_merge($merges, ['A6:C6', 'E6:G6', 'I6:K6', 'M6:O6']);
        $rows .= $this->row(6, [
            ...$this->spanStr('A', 'C', 'Desconto Global (%):', 2),
            $this->cNum('D', $gDisc / 100.0, 5),
            ...$this->spanStr('E', 'G', 'Comissão Agência (%):', 2),
            $this->cNum('H', $comm / 100.0, 5),
            ...$this->spanStr('I', 'K', 'Arredondar p/ R$ ,00? (SIM/NAO):', 2),
            $this->cStr('L', $round ? 'SIM' : 'NAO', 6),
            ...$this->spanStr('M', 'O', 'Para CPM, informe o total de impressões na coluna K.', 16),
        ], 22);

        $rows .= '<row r="7" ht="8" customHeight="1"/>';

        $headers = [
            'A' => '#', 'B' => 'ORIGEM', 'C' => 'VEÍCULO / EMISSORA', 'D' => 'ITEM / FORMATO',
            'E' => 'COBRANÇA', 'F' => 'PERÍODO', 'G' => 'TEMPO', 'H' => 'FATOR',
            'I' => 'VALOR BASE (R$)', 'J' => 'UNIT. APLICADO', 'K' => 'QTD / IMP.',
            'L' => 'BRUTO TABELA', 'M' => 'DESC. ITEM %', 'N' => 'TOTAL C/ DESC.', 'O' => 'OBSERVAÇÕES',
        ];
        $hCells = [];
        foreach ($headers as $col => $lbl) {
            $hCells[] = $this->cStr($col, $lbl, 7);
        }
        $rows .= $this->row(8, $hCells, 28);

        $startRow = 9;
        $renderItems = count($items) > 0 ? $items : [[
            'source' => 'custom', 'vehicle_name' => '', 'name' => '', 'format_label' => '',
            'billing_type' => 'insercao', 'period_label' => '', 'duration_label' => '',
            'multiplier' => 1.0, 'base_price' => 0.0, 'quantity' => 0.0,
            'item_discount_percent' => 0.0, 'observations' => '',
        ]];

        $r = $startRow;
        foreach ($renderItems as $idx => $it) {
            $lineCalc = $summary['lines'][$idx] ?? ['unit_applied' => 0.0, 'gross_table' => 0.0, 'after_item_discount' => 0.0];
            $isCustom = ($it['source'] ?? 'table') === 'custom';
            $billingTxt = match ($it['billing_type']) {
                'cpm' => 'CPM',
                'pacote' => 'Valor Fechado',
                default => 'Inserção',
            };
            $itemTitle = trim($it['name'] . ($it['format_label'] && ! str_contains($it['name'], $it['format_label']) ? " ({$it['format_label']})" : ''));

            $fUnit = "ROUND(I{$r}*H{$r},2)";
            $fGross = "IF(E{$r}=\"CPM\",ROUND((J{$r}*K{$r})/1000,2),ROUND(J{$r}*K{$r},2))";
            $fAfter = "IF(UPPER(\$L\$6)=\"SIM\",ROUND(L{$r}*(1-M{$r}),0),ROUND(L{$r}*(1-M{$r}),2))";

            $rows .= $this->row($r, [
                $this->cNum('A', $idx + 1, 9),
                $this->cStr('B', $isCustom ? 'Fora da Tabela' : 'Tabela', $isCustom ? 11 : 10),
                $this->cStr('C', $it['vehicle_name'] ?: 'Não informado', 8),
                $this->cStr('D', $itemTitle, 8),
                $this->cStr('E', $billingTxt, 9),
                $this->cStr('F', $it['period_label'] ?: '', 9),
                $this->cStr('G', $it['duration_label'] ?: '—', 9),
                $this->cNum('H', (float) $it['multiplier'], 12),
                $this->cNum('I', (float) $it['base_price'], 13),
                $this->cForm('J', $fUnit, $lineCalc['unit_applied'], 14),
                $this->cNum('K', (float) $it['quantity'], 15),
                $this->cForm('L', $fGross, $lineCalc['gross_table'], 14),
                $this->cNum('M', ((float) $it['item_discount_percent']) / 100.0, 5),
                $this->cForm('N', $fAfter, $lineCalc['after_item_discount'], 14),
                $this->cStr('O', $it['observations'] ?: '', 8),
            ], 22);
            $r++;
        }

        $endRow = $r - 1;
        $sumRow = $r;
        $merges[] = "A{$sumRow}:K{$sumRow}";
        $effItemPct = $summary['subtotal_table'] > 0
            ? ($summary['subtotal_table'] - $summary['subtotal_after_item_discount']) / $summary['subtotal_table']
            : 0.0;

        $rows .= $this->row($sumRow, [
            ...$this->spanStr('A', 'K', 'TOTAIS DAS LINHAS', 17),
            $this->cForm('L', "SUM(L{$startRow}:L{$endRow})", $summary['subtotal_table'], 18),
            $this->cForm('M', "IF(L{$sumRow}>0,(L{$sumRow}-N{$sumRow})/L{$sumRow},0)", $effItemPct, 19),
            $this->cForm('N', "SUM(N{$startRow}:N{$endRow})", $summary['subtotal_after_item_discount'], 18),
            $this->cStr('O', '', 17),
        ], 22);

        $rows .= '<row r="' . ($sumRow + 1) . '" ht="10" customHeight="1"/>';

        $s1 = $sumRow + 2;
        $s2 = $s1 + 1;
        $s3 = $s1 + 2;
        $s4 = $s1 + 3;
        $s5 = $s1 + 4;
        $s6 = $s1 + 5;
        $s7 = $s1 + 6;
        $s8 = $s1 + 7;

        $origTabCount = 0; $origTabGross = 0.0; $origTabAfter = 0.0;
        $origCusCount = 0; $origCusGross = 0.0; $origCusAfter = 0.0;
        foreach ($renderItems as $idx => $it) {
            $lc = $summary['lines'][$idx] ?? ['gross_table' => 0.0, 'after_item_discount' => 0.0];
            if (($it['source'] ?? 'table') === 'custom') {
                $origCusCount++; $origCusGross += $lc['gross_table']; $origCusAfter += $lc['after_item_discount'];
            } else {
                $origTabCount++; $origTabGross += $lc['gross_table']; $origTabAfter += $lc['after_item_discount'];
            }
        }

        $merges = array_merge($merges, [
            "A{$s1}:C{$s1}", "E{$s1}:F{$s1}", "G{$s1}:H{$s1}", "J{$s1}:M{$s1}",
            "A{$s2}:C{$s2}", "E{$s2}:F{$s2}", "G{$s2}:H{$s2}", "J{$s2}:L{$s2}",
            "A{$s3}:C{$s3}", "E{$s3}:F{$s3}", "G{$s3}:H{$s3}", "J{$s3}:M{$s3}",
            "J{$s4}:L{$s4}",
            "A{$s5}:H{$s8}", "J{$s5}:M{$s5}",
            "J{$s6}:L{$s6}", "J{$s7}:L{$s7}", "J{$s8}:M{$s8}",
        ]);

        $rows .= $this->row($s1, [
            ...$this->spanStr('A', 'C', 'RESUMO POR ORIGEM', 7),
            $this->cStr('D', 'ITENS', 7),
            ...$this->spanStr('E', 'F', 'BRUTO TABELA', 7),
            ...$this->spanStr('G', 'H', 'APÓS DESC. ITEM', 7),
            ...$this->spanStr('J', 'M', 'Total de Tabela (sem descontos)', 17),
            $this->cForm('N', "L{$sumRow}", $summary['subtotal_table'], 18),
        ], 21);

        $rows .= $this->row($s2, [
            ...$this->spanStr('A', 'C', 'Tabela de Preços', 10),
            $this->cForm('D', "COUNTIF(\$B\${$startRow}:\$B\${$endRow},\"Tabela\")", (float) $origTabCount, 24),
            $this->cForm('E', "SUMIF(\$B\${$startRow}:\$B\${$endRow},\"Tabela\",\$L\${$startRow}:\$L\${$endRow})", $origTabGross, 14),
            $this->cStr('F', '', 14),
            $this->cForm('G', "SUMIF(\$B\${$startRow}:\$B\${$endRow},\"Tabela\",\$N\${$startRow}:\$N\${$endRow})", $origTabAfter, 14),
            $this->cStr('H', '', 14),
            ...$this->spanStr('J', 'L', 'Descontos por Item', 17),
            $this->cForm('M', "IF(N{$s1}>0,N{$s2}/N{$s1},0)", $summary['subtotal_table'] > 0 ? $summary['discount_items_value'] / $summary['subtotal_table'] : 0.0, 19),
            $this->cForm('N', "N{$s1}-N{$s3}", $summary['discount_items_value'], 18),
        ], 21);

        $rows .= $this->row($s3, [
            ...$this->spanStr('A', 'C', 'Fora da Tabela (Manual)', 11),
            $this->cForm('D', "COUNTIF(\$B\${$startRow}:\$B\${$endRow},\"Fora da Tabela\")", (float) $origCusCount, 24),
            $this->cForm('E', "SUMIF(\$B\${$startRow}:\$B\${$endRow},\"Fora da Tabela\",\$L\${$startRow}:\$L\${$endRow})", $origCusGross, 14),
            $this->cStr('F', '', 14),
            $this->cForm('G', "SUMIF(\$B\${$startRow}:\$B\${$endRow},\"Fora da Tabela\",\$N\${$startRow}:\$N\${$endRow})", $origCusAfter, 14),
            $this->cStr('H', '', 14),
            ...$this->spanStr('J', 'M', 'Subtotal após Descontos por Item', 17),
            $this->cForm('N', "N{$sumRow}", $summary['subtotal_after_item_discount'], 18),
        ], 21);

        $rows .= $this->row($s4, [
            ...$this->spanStr('J', 'L', 'Desconto Global (Ref. D6)', 17),
            $this->cForm('M', 'D6', $gDisc / 100.0, 19),
            $this->cForm('N', "IF(UPPER(\$L\$6)=\"SIM\",ROUND(N{$s3}*\$D\$6,0),ROUND(N{$s3}*\$D\$6,2))", $summary['discount_global_value'], 18),
        ], 21);

        $notesTxt = 'OBSERVAÇÕES GERAIS: ' . (trim((string) ($plan->notes ?? '')) ?: '—');
        $rows .= $this->row($s5, [
            ...$this->spanStr('A', 'H', $notesTxt, 25),
            ...$this->spanStr('J', 'M', 'VALOR BRUTO FINAL', 20),
            $this->cForm('N', "IF(UPPER(\$L\$6)=\"SIM\",ROUND(N{$s3}-N{$s4},0),ROUND(N{$s3}-N{$s4},2))", $summary['total_gross'], 21),
        ], 23);

        $rows .= $this->row($s6, [
            ...$this->spanStr('A', 'H', '', 25),
            ...$this->spanStr('J', 'L', 'Comissão de Agência (Ref. H6)', 17),
            $this->cForm('M', 'H6', $comm / 100.0, 19),
            $this->cForm('N', "IF(UPPER(\$L\$6)=\"SIM\",ROUND(N{$s5}*\$H\$6,0),ROUND(N{$s5}*\$H\$6,2))", $summary['total_commission'], 18),
        ], 21);

        $rows .= $this->row($s7, [
            ...$this->spanStr('A', 'H', '', 25),
            ...$this->spanStr('J', 'L', 'VALOR LÍQUIDO (VEÍCULO)', 22),
            $this->cForm('M', '1-H6', 1.0 - ($comm / 100.0), 19),
            $this->cForm('N', "N{$s5}-N{$s6}", $summary['total_net'], 23),
        ], 24);

        $rows .= $this->row($s8, [
            ...$this->spanStr('A', 'H', '', 25),
            ...$this->spanStr('J', 'M', 'Economia Total vs. Tabela (%)', 17),
            $this->cForm('N', "IF(N{$s1}>0,(N{$s1}-N{$s5})/N{$s1},0)", $summary['savings_fraction'], 19),
        ], 21);

        $widths = [5, 14, 22, 36, 13, 14, 9, 9, 15, 15, 11, 16, 12, 16, 28];

        return $this->wrapWorksheet($rows, $merges, $widths, 8);
    }

    private function buildVehicleSheet(array $items, array $summary, float $gDisc, bool $round): string
    {
        $endRow = max(9, 8 + count($items));
        $byVeh = [];
        foreach ($items as $idx => $it) {
            $vName = trim((string) ($it['vehicle_name'] ?? '')) ?: 'Não informado';
            $lc = $summary['lines'][$idx] ?? ['gross_table' => 0.0, 'after_item_discount' => 0.0];
            if (! isset($byVeh[$vName])) {
                $byVeh[$vName] = ['count' => 0, 'gross' => 0.0, 'after' => 0.0];
            }
            $byVeh[$vName]['count']++;
            $byVeh[$vName]['gross'] += $lc['gross_table'];
            $byVeh[$vName]['after'] += $lc['after_item_discount'];
        }
        ksort($byVeh);

        $merges = ['A1:F1', 'A2:F2'];
        $rows = '';
        $rows .= $this->row(1, $this->spanStr('A', 'F', 'RESUMO POR VEÍCULO / EMISSORA', 1), 26);
        $rows .= $this->row(2, $this->spanStr('A', 'F', 'Valores calculados automaticamente por COUNTIF / SUMIF a partir da aba Precificação.', 16), 19);
        $rows .= '<row r="3" ht="8" customHeight="1"/>';
        $rows .= $this->row(4, [
            $this->cStr('A', 'VEÍCULO / EMISSORA', 7),
            $this->cStr('B', 'ITENS', 7),
            $this->cStr('C', 'BRUTO TABELA (R$)', 7),
            $this->cStr('D', 'APÓS DESC. ITEM (R$)', 7),
            $this->cStr('E', 'BRUTO C/ DESC. GLOBAL (R$)', 7),
            $this->cStr('F', '% PARTICIPAÇÃO', 7),
        ], 26);

        $refSheet = "'Precificação'";
        $r = 5;
        $totRow = $r + max(1, count($byVeh));
        $sumAfter = $summary['subtotal_after_item_discount'];

        if (count($byVeh) === 0) {
            $rows .= $this->row($r, [
                $this->cStr('A', 'Sem itens', 8),
                $this->cNum('B', 0, 24),
                $this->cNum('C', 0, 14),
                $this->cNum('D', 0, 14),
                $this->cNum('E', 0, 14),
                $this->cNum('F', 0, 19),
            ], 20);
            $r++;
        } else {
            foreach ($byVeh as $vName => $st) {
                $afterGlobal = round($st['after'] * (1.0 - $gDisc / 100.0), $round ? 0 : 2);
                $share = $sumAfter > 0 ? $st['after'] / $sumAfter : 0.0;
                $rows .= $this->row($r, [
                    $this->cStr('A', $vName, 8),
                    $this->cForm('B', "COUNTIF({$refSheet}!\$C\$9:\$C\${$endRow},A{$r})", (float) $st['count'], 24),
                    $this->cForm('C', "SUMIF({$refSheet}!\$C\$9:\$C\${$endRow},A{$r},{$refSheet}!\$L\$9:\$L\${$endRow})", $st['gross'], 14),
                    $this->cForm('D', "SUMIF({$refSheet}!\$C\$9:\$C\${$endRow},A{$r},{$refSheet}!\$N\$9:\$N\${$endRow})", $st['after'], 14),
                    $this->cForm('E', "IF(UPPER({$refSheet}!\$L\$6)=\"SIM\",ROUND(D{$r}*(1-{$refSheet}!\$D\$6),0),ROUND(D{$r}*(1-{$refSheet}!\$D\$6),2))", $afterGlobal, 14),
                    $this->cForm('F', "IF(\$D\${$totRow}>0,D{$r}/\$D\${$totRow},0)", $share, 19),
                ], 21);
                $r++;
            }
        }

        $lastData = $r - 1;
        $rows .= $this->row($r, [
            $this->cStr('A', 'TOTAL GERAL', 17),
            $this->cForm('B', "SUM(B5:B{$lastData})", (float) count($items), 24),
            $this->cForm('C', "SUM(C5:C{$lastData})", $summary['subtotal_table'], 18),
            $this->cForm('D', "SUM(D5:D{$lastData})", $summary['subtotal_after_item_discount'], 18),
            $this->cForm('E', "SUM(E5:E{$lastData})", $summary['total_gross'], 21),
            $this->cForm('F', "SUM(F5:F{$lastData})", $sumAfter > 0 ? 1.0 : 0.0, 19),
        ], 23);

        return $this->wrapWorksheet($rows, $merges, [32, 10, 20, 20, 24, 16], 4);
    }

    private function wrapWorksheet(string $rowsXml, array $merges, array $widths, int $freezeRow): string
    {
        $cols = '<cols>';
        foreach ($widths as $i => $w) {
            $idx = $i + 1;
            $cols .= "<col min=\"{$idx}\" max=\"{$idx}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $cols .= '</cols>';

        $mergeXml = '';
        if ($merges) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $m) {
                $mergeXml .= "<mergeCell ref=\"{$m}\"/>";
            }
            $mergeXml .= '</mergeCells>';
        }

        $topLeft = 'A' . ($freezeRow + 1);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . "<pane ySplit=\"{$freezeRow}\" topLeftCell=\"{$topLeft}\" activePane=\"bottomLeft\" state=\"frozen\"/>"
            . '</sheetView></sheetViews>'
            . $cols
            . "<sheetData>{$rowsXml}</sheetData>"
            . $mergeXml
            . '<pageMargins left="0.3" right="0.3" top="0.4" bottom="0.4" header="0.2" footer="0.2"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function buildStylesXml(string $ns): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . "<styleSheet xmlns=\"{$ns}\">"
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="&quot;R$ &quot;#,##0.00;-&quot;R$ &quot;#,##0.00;&quot;R$ &quot;0.00"/>'
            . '<numFmt numFmtId="165" formatCode="0.00&quot;x&quot;"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            . '<font><sz val="9"/><color rgb="FF0F172A"/><name val="Arial"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF0F172A"/><name val="Arial"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            . '<font><b/><sz val="8"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF1D4ED8"/><name val="Arial"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF15803D"/><name val="Arial"/></font>'
            . '</fonts>'
            . '<fills count="9">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF9C3"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="26">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="10" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="3" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="1" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="10" fontId="1" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="5" fillId="8" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="3" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function spanStr(string $from, string $to, string $val, int $style): array
    {
        $out = [];
        foreach (range($from, $to) as $i => $col) {
            $out[] = $this->cStr($col, $i === 0 ? $val : '', $style);
        }

        return $out;
    }

    private function cStr(string $col, string $val, int $style): array { return ['col' => $col, 't' => 's', 'v' => $val, 's' => $style]; }
    private function cNum(string $col, float|int $val, int $style): array { return ['col' => $col, 't' => 'n', 'v' => (float) $val, 's' => $style]; }
    private function cForm(string $col, string $f, float|int $v, int $style): array { return ['col' => $col, 't' => 'f', 'f' => $f, 'v' => (float) $v, 's' => $style]; }

    private function fmtNum(float $n): string
    {
        if (abs($n) < 0.0000001) {
            return '0';
        }

        return rtrim(rtrim(number_format($n, 6, '.', ''), '0'), '.');
    }

    private function row(int $num, array $cells, int $ht = 20): string
    {
        $xml = "<row r=\"{$num}\" ht=\"{$ht}\" customHeight=\"1\">";
        foreach ($cells as $c) {
            $ref = $c['col'] . $num;
            $s = (int) $c['s'];
            if ($c['t'] === 'f') {
                $f = htmlspecialchars((string) $c['f'], ENT_XML1 | ENT_NOQUOTES, 'UTF-8');
                $xml .= "<c r=\"{$ref}\" s=\"{$s}\"><f>{$f}</f><v>{$this->fmtNum((float) $c['v'])}</v></c>";
            } elseif ($c['t'] === 'n') {
                $xml .= "<c r=\"{$ref}\" s=\"{$s}\"><v>{$this->fmtNum((float) $c['v'])}</v></c>";
            } else {
                $val = (string) $c['v'];
                if ($val === '') {
                    $xml .= "<c r=\"{$ref}\" s=\"{$s}\"/>";
                } else {
                    $esc = htmlspecialchars($val, ENT_XML1 | ENT_NOQUOTES, 'UTF-8');
                    $xml .= "<c r=\"{$ref}\" s=\"{$s}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$esc}</t></is></c>";
                }
            }
        }

        return $xml . '</row>';
    }
}
