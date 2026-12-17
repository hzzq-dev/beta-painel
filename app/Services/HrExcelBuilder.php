<?php

namespace App\Services;

use ZipArchive;

class HrExcelBuilder
{
    public function buildSchedulesXlsx(array $report): string
    {
        $rowsXml = '';
        $merges = [];
        $r = 1;

        foreach ($report['sections'] as $sec) {
            // Título da equipe (mesclado A..H)
            $merges[] = "A{$r}:H{$r}";
            $rowsXml .= $this->makeRow($r, [
                ['col' => 'A', 'val' => $sec['title'], 'style' => 1],
                ['col' => 'B', 'val' => '', 'style' => 1],
                ['col' => 'C', 'val' => '', 'style' => 1],
                ['col' => 'D', 'val' => '', 'style' => 1],
                ['col' => 'E', 'val' => '', 'style' => 1],
                ['col' => 'F', 'val' => '', 'style' => 1],
                ['col' => 'G', 'val' => '', 'style' => 1],
                ['col' => 'H', 'val' => '', 'style' => 1],
            ], 22);
            $r++;

            // Cabeçalho da tabela
            $headers = ['EMPRESA', 'FUNÇÃO', 'NOME', 'ESCALA', 'HORÁRIOS', 'CARGA HORÁRIA DIÁRIA', 'CARGA HORÁRIA SEMANAL', 'CARGA HORÁRIA MENSAL'];
            $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
            $hCells = [];
            foreach ($headers as $idx => $hText) {
                $hCells[] = ['col' => $cols[$idx], 'val' => $hText, 'style' => 2];
            }
            $rowsXml .= $this->makeRow($r, $hCells, 26);
            $r++;

            // Linhas dos colaboradores
            foreach ($sec['rows'] as $row) {
                $rowsXml .= $this->makeRow($r, [
                    ['col' => 'A', 'val' => $row['company_code'], 'style' => 4],
                    ['col' => 'B', 'val' => $row['job_title'], 'style' => 3],
                    ['col' => 'C', 'val' => $row['name'], 'style' => 3],
                    ['col' => 'D', 'val' => $row['schedule_type'], 'style' => 4],
                    ['col' => 'E', 'val' => $row['work_hours'], 'style' => 4],
                    ['col' => 'F', 'val' => $row['daily_hours'], 'style' => 4],
                    ['col' => 'G', 'val' => $row['weekly_hours'], 'style' => 4],
                    ['col' => 'H', 'val' => $row['monthly_hours'], 'style' => 4],
                ], 19);
                $r++;
            }

            // Linha em branco entre equipes
            $r++;
        }

        if ($rowsXml === '') {
            $rowsXml = $this->makeRow(1, [
                ['col' => 'A', 'val' => 'Nenhum colaborador encontrado para os filtros selecionados.', 'style' => 3],
            ], 20);
        }

        $colWidths = [11, 34, 38, 12, 32, 18, 18, 18];

        return $this->packXlsx('Escalas e Horários', $rowsXml, $merges, $colWidths);
    }

    public function buildVacationsXlsx(array $report): string
    {
        $rowsXml = '';
        $merges = [];
        $r = 1;
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

        foreach ($report['units'] as $unit) {
            $unitStartRow = $r;

            foreach ($unit['employees'] as $emp) {
                // Cabeçalho repetido do colaborador (igual à folha impressa)
                $headers = [
                    '',
                    'MATRÍCULA',
                    'COLABORADOR',
                    'ADMISSÃO',
                    'PERÍODO AQUISITIVO',
                    'VENCIMENTO',
                    'LIMITE',
                    'SITUAÇÃO PAGAMENTO',
                    'DIAS GOZO',
                    'INÍCIO GOZO',
                    'TÉRMINO GOZO',
                    'GOZO RESTANTE',
                ];
                $hCells = [];
                foreach ($headers as $idx => $hText) {
                    $hCells[] = ['col' => $cols[$idx], 'val' => $hText, 'style' => $idx === 0 ? 5 : 2];
                }
                $rowsXml .= $this->makeRow($r, $hCells, 24);
                $r++;

                $empDataStart = $r;
                foreach ($emp['periods'] as $per) {
                    $perStart = $r;
                    foreach ($per['enjoyments'] as $eIdx => $enj) {
                        $isFirstOfEmp = ($r === $empDataStart);
                        $isFirstOfPer = ($eIdx === 0);

                        $rowsXml .= $this->makeRow($r, [
                            ['col' => 'A', 'val' => ($r === $unitStartRow) ? $unit['unit_code'] : '', 'style' => 5],
                            ['col' => 'B', 'val' => $isFirstOfEmp ? $emp['registration_number'] : '', 'style' => 4],
                            ['col' => 'C', 'val' => $isFirstOfEmp ? $emp['name'] : '', 'style' => 4],
                            ['col' => 'D', 'val' => $isFirstOfEmp ? $emp['admission_date'] : '', 'style' => 4],
                            ['col' => 'E', 'val' => $isFirstOfPer ? $per['label'] : '', 'style' => 4],
                            ['col' => 'F', 'val' => $isFirstOfPer ? $per['due_date'] : '', 'style' => 4],
                            ['col' => 'G', 'val' => $isFirstOfPer ? $per['limit_date'] : '', 'style' => 4],
                            ['col' => 'H', 'val' => $enj['payment_status'], 'style' => 4],
                            ['col' => 'I', 'val' => $enj['days_count'], 'style' => 4],
                            ['col' => 'J', 'val' => $enj['start_date'], 'style' => 4],
                            ['col' => 'K', 'val' => $enj['end_date'], 'style' => 4],
                            ['col' => 'L', 'val' => $isFirstOfPer ? (string) $per['remaining_days'] : '', 'style' => 4],
                        ], 19);
                        $r++;
                    }
                    $perEnd = $r - 1;
                    if ($perEnd > $perStart) {
                        $merges[] = "E{$perStart}:E{$perEnd}";
                        $merges[] = "F{$perStart}:F{$perEnd}";
                        $merges[] = "G{$perStart}:G{$perEnd}";
                        $merges[] = "L{$perStart}:L{$perEnd}";
                    }
                }

                $empDataEnd = $r - 1;
                if ($empDataEnd > $empDataStart) {
                    $merges[] = "B{$empDataStart}:B{$empDataEnd}";
                    $merges[] = "C{$empDataStart}:C{$empDataEnd}";
                    $merges[] = "D{$empDataStart}:D{$empDataEnd}";
                }
            }

            $unitEndRow = $r - 1;
            if ($unitEndRow > $unitStartRow) {
                $merges[] = "A{$unitStartRow}:A{$unitEndRow}";
            }
            $r++;
        }

        if ($rowsXml === '') {
            $rowsXml = $this->makeRow(1, [
                ['col' => 'A', 'val' => 'Nenhum registro de férias encontrado para os filtros selecionados.', 'style' => 3],
            ], 20);
        }

        $colWidths = [8, 13, 34, 13, 18, 13, 13, 24, 11, 13, 13, 14];

        return $this->packXlsx('Controle de Férias', $rowsXml, $merges, $colWidths);
    }

    private function makeRow(int $rowNum, array $cells, int $height = 19): string
    {
        $xml = "<row r=\"{$rowNum}\" ht=\"{$height}\" customHeight=\"1\">";
        foreach ($cells as $c) {
            $ref = $c['col'] . $rowNum;
            $style = (int) ($c['style'] ?? 3);
            $val = htmlspecialchars((string) ($c['val'] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "<c r=\"{$ref}\" s=\"{$style}\" t=\"inlineStr\"><is><t>{$val}</t></is></c>";
        }
        $xml .= '</row>';

        return $xml;
    }

    private function packXlsx(string $sheetName, string $rowsXml, array $merges, array $colWidths): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'hr_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $safeSheet = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $colsXml = '<cols>';
        foreach ($colWidths as $i => $w) {
            $idx = $i + 1;
            $colsXml .= "<col min=\"{$idx}\" max=\"{$idx}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $colsXml .= '</cols>';

        $mergeXml = '';
        if ($merges !== []) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $m) {
                $mergeXml .= "<mergeCell ref=\"{$m}\"/>";
            }
            $mergeXml .= '</mergeCells>';
        }

        $zip->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML);

        $zip->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML);

        $zip->addFromString('xl/workbook.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="{$safeSheet}" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML);

        $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML);

        $zip->addFromString('xl/styles.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="3">
    <font><sz val="9"/><name val="Arial"/></font>
    <font><b/><sz val="9"/><name val="Arial"/></font>
    <font><b/><sz val="10"/><name val="Arial"/></font>
  </fonts>
  <fills count="4">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE6E6E6"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FF333333"/></left>
      <right style="thin"><color rgb="FF333333"/></right>
      <top style="thin"><color rgb="FF333333"/></top>
      <bottom style="thin"><color rgb="FF333333"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="6">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" textRotation="90"/></xf>
  </cellXfs>
</styleSheet>
XML);

        $zip->addFromString('xl/worksheets/sheet1.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  {$colsXml}
  <sheetData>{$rowsXml}</sheetData>
  {$mergeXml}
  <pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>
</worksheet>
XML);

        $zip->close();
        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }
}
