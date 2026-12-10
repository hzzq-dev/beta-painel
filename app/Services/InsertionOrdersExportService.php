<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\User;
use App\Models\Vehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class InsertionOrdersExportService
{
    public const STATUS_LABELS = [
        'draft' => 'Rascunho',
        'pending' => 'Aguardando Aprovação',
        'approved' => 'Aprovada',
        'invoiced' => 'Faturada',
        'cancelled' => 'Cancelada',
    ];

    public const MONTH_LABELS = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
    ];

    public function buildDataset(Collection $orders, array $tableFilters = [], ?string $search = null): array
    {
        $rows = [];
        $totals = [
            'count' => 0,
            'gross' => 0.0,
            'discount' => 0.0,
            'net' => 0.0,
        ];

        $byExecutive = [];
        $byVehicle = [];
        $byAgency = [];
        $byStatus = [];

        foreach ($orders as $order) {
            $gross = round((float) $order->gross_total, 2);
            $net = round((float) $order->net_total, 2);
            $discount = round(max(0, $gross - $net), 2);

            $statusLabel = self::STATUS_LABELS[$order->status] ?? (string) $order->status;
            $originLabel = ($order->origin ?? 'internal') === 'external' ? 'Externa (Agência)' : 'Sistema';
            $billingLabel = $order->billing_type === 'agency' ? 'Com Agência' : 'Direto';
            $agencyDisplay = $order->agency?->display_name ?: '';
            $agencyName = $order->billing_type === 'agency'
                ? ($agencyDisplay !== '' ? $agencyDisplay : 'Agência não informada')
                : 'Direto (Sem Agência)';
            $executiveName = $order->executive?->name ?: 'Sem Executivo';
            $vehicleName = $order->vehicle?->name ?: 'Sem Veículo';
            $clientName = $order->client?->trade_name ?: ($order->client?->name ?: '—');
            $competencia = str_pad((string) $order->reference_month, 2, '0', STR_PAD_LEFT) . '/' . $order->reference_year;
            $issueDate = $order->issue_date ? $order->issue_date->format('d/m/Y') : '—';

            $rows[] = [
                'pi_number' => (string) $order->pi_number,
                'origin' => $originLabel,
                'competencia' => $competencia,
                'issue_date' => $issueDate,
                'vehicle' => $vehicleName,
                'client' => $clientName,
                'billing_type' => $billingLabel,
                'agency' => $order->billing_type === 'agency' ? ($agencyDisplay !== '' ? $agencyDisplay : '—') : '—',
                'executive' => $executiveName,
                'status' => $statusLabel,
                'gross' => $gross,
                'discount' => $discount,
                'net' => $net,
                'campaign' => (string) ($order->campaign_name ?? ''),
            ];

            $totals['count'] += 1;
            $totals['gross'] += $gross;
            $totals['discount'] += $discount;
            $totals['net'] += $net;

            $this->accumulate($byExecutive, $executiveName, $gross, $net);
            $this->accumulate($byVehicle, $vehicleName, $gross, $net);
            $this->accumulate($byAgency, $agencyName, $gross, $net);
            $this->accumulate($byStatus, $statusLabel, $gross, $net);
        }

        $totals['gross'] = round($totals['gross'], 2);
        $totals['discount'] = round($totals['discount'], 2);
        $totals['net'] = round($totals['net'], 2);

        return [
            'rows' => $rows,
            'totals' => $totals,
            'filters_summary' => $this->describeFilters($tableFilters, $search),
            'by_executive' => $this->sortGroup($byExecutive),
            'by_vehicle' => $this->sortGroup($byVehicle),
            'by_agency' => $this->sortGroup($byAgency),
            'by_status' => $this->sortGroup($byStatus),
        ];
    }

    public function buildXlsx(array $dataset): string
    {
        $piRows = [
            [['v' => 'REDE PAMPA — RELATÓRIO DE PEDIDOS DE INSERÇÃO (PI)', 's' => 4]],
            [['v' => 'Filtros: ' . $dataset['filters_summary'] . ' | Emitido em ' . now()->format('d/m/Y H:i'), 's' => 0]],
            [],
            [
                ['v' => 'Nº PI', 's' => 1],
                ['v' => 'Origem', 's' => 1],
                ['v' => 'Competência', 's' => 1],
                ['v' => 'Emissão', 's' => 1],
                ['v' => 'Veículo', 's' => 1],
                ['v' => 'Anunciante', 's' => 1],
                ['v' => 'Modalidade', 's' => 1],
                ['v' => 'Agência', 's' => 1],
                ['v' => 'Executivo', 's' => 1],
                ['v' => 'Status', 's' => 1],
                ['v' => 'Bruto (R$)', 's' => 1],
                ['v' => 'Desc./Com. (R$)', 's' => 1],
                ['v' => 'Líquido (R$)', 's' => 1],
                ['v' => 'Campanha', 's' => 1],
            ],
        ];

        foreach ($dataset['rows'] as $r) {
            $piRows[] = [
                $r['pi_number'],
                $r['origin'],
                $r['competencia'],
                $r['issue_date'],
                $r['vehicle'],
                $r['client'],
                $r['billing_type'],
                $r['agency'],
                $r['executive'],
                $r['status'],
                ['v' => (float) $r['gross'], 's' => 2],
                ['v' => (float) $r['discount'], 's' => 2],
                ['v' => (float) $r['net'], 's' => 2],
                $r['campaign'],
            ];
        }

        $piRows[] = [
            ['v' => 'TOTAL (' . $dataset['totals']['count'] . ' PIs)', 's' => 1],
            '', '', '', '', '', '', '', '', '',
            ['v' => (float) $dataset['totals']['gross'], 's' => 2],
            ['v' => (float) $dataset['totals']['discount'], 's' => 2],
            ['v' => (float) $dataset['totals']['net'], 's' => 2],
            '',
        ];

        $sheets = [
            [
                'title' => 'PIs Filtradas',
                'widths' => [16, 18, 13, 13, 24, 30, 14, 26, 22, 20, 16, 16, 16, 28],
                'rows' => $piRows,
            ],
            [
                'title' => 'Por Executivo',
                'widths' => [28, 12, 20, 20],
                'rows' => $this->groupSheetRows('Executivo', $dataset['by_executive']),
            ],
            [
                'title' => 'Por Veiculo',
                'widths' => [28, 12, 20, 20],
                'rows' => $this->groupSheetRows('Veículo', $dataset['by_vehicle']),
            ],
            [
                'title' => 'Por Agencia',
                'widths' => [30, 12, 20, 20],
                'rows' => $this->groupSheetRows('Agência', $dataset['by_agency']),
            ],
            [
                'title' => 'Por Status',
                'widths' => [24, 12, 20, 20],
                'rows' => $this->groupSheetRows('Status', $dataset['by_status']),
            ],
        ];

        return SimpleXlsxExporter::toString($sheets);
    }

    public function buildCsv(array $dataset): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($handle, ['RELATORIO DE PEDIDOS DE INSERCAO (PI)'], ';');
        fputcsv($handle, ['Filtros', $dataset['filters_summary']], ';');
        fputcsv($handle, [], ';');
        fputcsv($handle, [
            'No PI', 'Origem', 'Competencia', 'Emissao', 'Veiculo', 'Anunciante',
            'Modalidade', 'Agencia', 'Executivo', 'Status', 'Bruto (R$)', 'Desc/Com (R$)', 'Liquido (R$)', 'Campanha',
        ], ';');

        foreach ($dataset['rows'] as $r) {
            fputcsv($handle, [
                $r['pi_number'],
                $r['origin'],
                $r['competencia'],
                $r['issue_date'],
                $r['vehicle'],
                $r['client'],
                $r['billing_type'],
                $r['agency'],
                $r['executive'],
                $r['status'],
                number_format($r['gross'], 2, ',', '.'),
                number_format($r['discount'], 2, ',', '.'),
                number_format($r['net'], 2, ',', '.'),
                $r['campaign'],
            ], ';');
        }

        fputcsv($handle, [
            'TOTAL (' . $dataset['totals']['count'] . ' PIs)', '', '', '', '', '', '', '', '', '',
            number_format($dataset['totals']['gross'], 2, ',', '.'),
            number_format($dataset['totals']['discount'], 2, ',', '.'),
            number_format($dataset['totals']['net'], 2, ',', '.'),
            '',
        ], ';');

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    public function buildPdf(array $dataset): string
    {
        $pdf = Pdf::loadView('filament.admin.pages.insertion-orders-report-pdf', [
            'dataset' => $dataset,
        ])->setPaper('a4', 'landscape');
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('isFontSubsettingEnabled', false);

        return $pdf->output();
    }

    private function accumulate(array &$bucket, string $key, float $gross, float $net): void
    {
        if (! isset($bucket[$key])) {
            $bucket[$key] = ['name' => $key, 'count' => 0, 'gross' => 0.0, 'net' => 0.0];
        }
        $bucket[$key]['count'] += 1;
        $bucket[$key]['gross'] = round($bucket[$key]['gross'] + $gross, 2);
        $bucket[$key]['net'] = round($bucket[$key]['net'] + $net, 2);
    }

    private function sortGroup(array $bucket): array
    {
        $list = array_values($bucket);
        usort($list, fn ($a, $b) => $b['net'] <=> $a['net']);

        return $list;
    }

    private function groupSheetRows(string $label, array $items): array
    {
        $rows = [[
            ['v' => $label, 's' => 1],
            ['v' => 'Qtd. PIs', 's' => 1],
            ['v' => 'Total Bruto (R$)', 's' => 1],
            ['v' => 'Total Líquido (R$)', 's' => 1],
        ]];

        foreach ($items as $it) {
            $rows[] = [
                $it['name'],
                (int) $it['count'],
                ['v' => (float) $it['gross'], 's' => 2],
                ['v' => (float) $it['net'], 's' => 2],
            ];
        }

        return $rows;
    }

    private function describeFilters(array $filters, ?string $search): string
    {
        $parts = [];

        if (filled($filters['executive_id']['value'] ?? null)) {
            $name = User::whereKey($filters['executive_id']['value'])->value('name');
            $parts[] = 'Executivo: ' . ($name ?: '#' . $filters['executive_id']['value']);
        }
        if (filled($filters['vehicle_id']['value'] ?? null)) {
            $name = Vehicle::whereKey($filters['vehicle_id']['value'])->value('name');
            $parts[] = 'Veículo: ' . ($name ?: '#' . $filters['vehicle_id']['value']);
        }
        if (filled($filters['agency_id']['value'] ?? null)) {
            $ag = Agency::find($filters['agency_id']['value']);
            $parts[] = 'Agência: ' . ($ag?->display_name ?: '#' . $filters['agency_id']['value']);
        }
        if (filled($filters['billing_type']['value'] ?? null)) {
            $parts[] = 'Modalidade: ' . ($filters['billing_type']['value'] === 'agency' ? 'Com Agência' : 'Direto');
        }
        if (filled($filters['status']['value'] ?? null)) {
            $st = (string) $filters['status']['value'];
            $parts[] = 'Status: ' . (self::STATUS_LABELS[$st] ?? $st);
        }
        if (filled($filters['origin']['value'] ?? null)) {
            $parts[] = 'Origem: ' . ($filters['origin']['value'] === 'external' ? 'Externa (Agência)' : 'Sistema');
        }
        if (filled($filters['reference_month']['value'] ?? null)) {
            $m = (int) $filters['reference_month']['value'];
            $parts[] = 'Mês: ' . (self::MONTH_LABELS[$m] ?? $m);
        }
        if (filled($filters['reference_year']['year'] ?? null)) {
            $parts[] = 'Ano: ' . $filters['reference_year']['year'];
        }
        $from = $filters['issue_period']['from'] ?? null;
        $until = $filters['issue_period']['until'] ?? null;
        if (filled($from) or filled($until)) {
            $fFmt = filled($from) ? date('d/m/Y', strtotime((string) $from)) : '...';
            $uFmt = filled($until) ? date('d/m/Y', strtotime((string) $until)) : '...';
            $parts[] = 'Emissão: ' . $fFmt . ' a ' . $uFmt;
        }
        if (filled($search)) {
            $parts[] = 'Busca: "' . trim((string) $search) . '"';
        }

        return $parts !== [] ? implode(' | ', $parts) : 'Todas as PIs (sem filtro)';
    }
}
