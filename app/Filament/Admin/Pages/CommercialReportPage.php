<?php

namespace App\Filament\Admin\Pages;

use App\Models\InvoicingType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGroup;
use App\Services\CommercialReportService;
use App\Services\SimpleXlsxExporter;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class CommercialReportPage extends Page
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('admin_commercial') && $user->hasPermission('admin_commercial');
    }
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?string $navigationLabel = 'Relatório Financeiro';

    protected static ?string $title = 'Relatório Financeiro & Metas';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.admin.pages.commercial-report-page';

    public int $month;

    public int $year;

    public string $billingType = 'all';

    public string $invoicingType = 'all';

    public string $groupName = '';

    public string $vehicleId = '';

    public string $executiveId = '';

    public function mount(): void
    {
        $this->month = (int) request()->query('month', now()->month);
        $this->year = (int) request()->query('year', now()->year);
        $this->billingType = (string) request()->query('billing_type', 'all');
        $this->invoicingType = (string) request()->query('invoicing_type', 'all');
        $this->groupName = (string) request()->query('group_name', '');
        $this->vehicleId = (string) request()->query('vehicle_id', '');
        $this->executiveId = (string) request()->query('executive_id', '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Excel / Sheets')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->action(fn (): StreamedResponse => $this->exportExcel()),
            Action::make('export_csv')
                ->label('CSV (LibreOffice)')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->exportCsv()),
            Action::make('export_pdf')
                ->label('Exportar PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->action(fn (): StreamedResponse => $this->exportPdf()),
        ];
    }

    public function getReportDataProperty(): array
    {
        return app(CommercialReportService::class)->buildReport($this->currentFilters());
    }

    public function getFilterOptionsProperty(): array
    {
        return [
            'months' => [
                1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
            ],
            'groups' => VehicleGroup::where('is_active', true)->orderBy('name')->pluck('name', 'name')->all(),
            'vehicles' => Vehicle::orderBy('name')->pluck('name', 'id')->all(),
            'executives' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'invoicing_types' => InvoicingType::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    public function exportExcel(): StreamedResponse
    {
        $data = app(CommercialReportService::class)->buildReport($this->currentFilters());
        $filename = $this->buildFilename('xlsx');
        $statusMap = ['approved' => 'Aprovada', 'invoiced' => 'Faturada', 'pending' => 'Aguardando Aprovação'];

        $execRows = [
            [['v' => 'REDE PAMPA — RELATÓRIO FINANCEIRO & METAS (' . str_pad((string) $this->month, 2, '0', STR_PAD_LEFT) . '/' . $this->year . ')', 's' => 4]],
            [],
            [
                ['v' => 'Executivo', 's' => 1],
                ['v' => 'Meta (R$)', 's' => 1],
                ['v' => 'Realizado Base Meta (R$)', 's' => 1],
                ['v' => '% Atingido', 's' => 1],
                ['v' => 'Aguardando Aprovação (R$)', 's' => 1],
                ['v' => 'Projetado Base Meta (R$)', 's' => 1],
                ['v' => '% Projetado', 's' => 1],
                ['v' => 'Saldo Meta (R$)', 's' => 1],
            ],
        ];
        foreach ($data['executives'] as $row) {
            $execRows[] = [
                $row['name'],
                ['v' => (float) $row['target'], 's' => 2],
                ['v' => (float) $row['realized_goal_basis'], 's' => 2],
                $row['attainment_pct'] !== null ? ['v' => (float) $row['attainment_pct'], 's' => 3] : '—',
                ['v' => (float) $row['pending_goal_basis'], 's' => 2],
                ['v' => (float) $row['projected_goal_basis'], 's' => 2],
                $row['projected_pct'] !== null ? ['v' => (float) $row['projected_pct'], 's' => 3] : '—',
                ['v' => (float) $row['gap_amount'], 's' => 2],
            ];
        }

        $groupRows = [[
            ['v' => 'Grupo / Vertical', 's' => 1],
            ['v' => 'Realizado Bruto (R$)', 's' => 1],
            ['v' => 'Realizado Líquido (R$)', 's' => 1],
            ['v' => 'Aguardando Líquido (R$)', 's' => 1],
            ['v' => 'Projetado Líquido (R$)', 's' => 1],
        ]];
        foreach ($data['groups'] as $gRow) {
            $groupRows[] = [
                $gRow['name'],
                ['v' => (float) $gRow['realized_gross'], 's' => 2],
                ['v' => (float) $gRow['realized_net'], 's' => 2],
                ['v' => (float) $gRow['pending_net'], 's' => 2],
                ['v' => (float) $gRow['projected_net'], 's' => 2],
            ];
        }

        $invTypeRows = [[
            ['v' => 'Tipo de Faturamento', 's' => 1],
            ['v' => 'Conta na Meta?', 's' => 1],
            ['v' => 'Qtd. PIs', 's' => 1],
            ['v' => 'Realizado Líquido (R$)', 's' => 1],
            ['v' => 'Aguardando Líquido (R$)', 's' => 1],
            ['v' => 'Projetado Líquido (R$)', 's' => 1],
        ]];
        foreach ($data['invoicing_types'] ?? [] as $itRow) {
            $invTypeRows[] = [
                $itRow['name'],
                ! empty($itRow['counts_for_goal']) ? 'Sim' : 'Não',
                (int) ($itRow['projected_orders'] ?? 0),
                ['v' => (float) $itRow['realized_net'], 's' => 2],
                ['v' => (float) $itRow['pending_net'], 's' => 2],
                ['v' => (float) $itRow['projected_net'], 's' => 2],
            ];
        }

        $vehicleRows = [[
            ['v' => 'Veículo', 's' => 1],
            ['v' => 'Grupo', 's' => 1],
            ['v' => 'Base Meta', 's' => 1],
            ['v' => 'Realizado Bruto (R$)', 's' => 1],
            ['v' => 'Realizado Líquido (R$)', 's' => 1],
            ['v' => 'Projetado Líquido (R$)', 's' => 1],
        ]];
        foreach ($data['vehicles'] as $vRow) {
            $vehicleRows[] = [
                $vRow['name'],
                $vRow['group_name'],
                $vRow['target_basis'] === 'gross' ? 'Bruto' : 'Líquido',
                ['v' => (float) $vRow['realized_gross'], 's' => 2],
                ['v' => (float) $vRow['realized_net'], 's' => 2],
                ['v' => (float) $vRow['projected_net'], 's' => 2],
            ];
        }

        $piRows = [[
            ['v' => 'Nº PI', 's' => 1],
            ['v' => 'Origem', 's' => 1],
            ['v' => 'Status', 's' => 1],
            ['v' => 'Executivo', 's' => 1],
            ['v' => 'Grupo', 's' => 1],
            ['v' => 'Veículo', 's' => 1],
            ['v' => 'Cliente', 's' => 1],
            ['v' => 'Modalidade', 's' => 1],
            ['v' => 'Tipo Faturamento', 's' => 1],
            ['v' => 'Bruto (R$)', 's' => 1],
            ['v' => 'Líquido (R$)', 's' => 1],
            ['v' => 'Base Meta (R$)', 's' => 1],
        ]];
        foreach ($data['orders'] as $oRow) {
            $piRows[] = [
                $oRow['pi_number'],
                $oRow['origin'] ?? 'Sistema',
                $statusMap[$oRow['status']] ?? $oRow['status'],
                $oRow['executive_name'],
                $oRow['group_name'],
                $oRow['vehicle_name'],
                $oRow['client_name'],
                $oRow['billing_type'],
                $oRow['invoicing_type'] ?? 'Normal',
                ['v' => (float) $oRow['gross_total'], 's' => 2],
                ['v' => (float) $oRow['net_total'], 's' => 2],
                ['v' => (float) $oRow['goal_basis_value'], 's' => 2],
            ];
        }

        $sheets = [
            ['title' => 'Executivos', 'widths' => [28, 18, 24, 14, 24, 24, 14, 18], 'rows' => $execRows],
            ['title' => 'Tipos Faturamento', 'widths' => [24, 16, 12, 22, 22, 22], 'rows' => $invTypeRows],
            ['title' => 'Grupos', 'widths' => [24, 22, 22, 22, 22], 'rows' => $groupRows],
            ['title' => 'Veiculos', 'widths' => [28, 18, 14, 22, 22, 22], 'rows' => $vehicleRows],
            ['title' => 'PIs', 'widths' => [18, 18, 22, 24, 16, 24, 34, 14, 18, 18, 18, 18], 'rows' => $piRows],
        ];

        return response()->streamDownload(
            fn () => SimpleXlsxExporter::download($filename, $sheets),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportCsv(): StreamedResponse
    {
        $data = app(CommercialReportService::class)->buildReport($this->currentFilters());
        $filename = $this->buildFilename('csv');
        $statusMap = ['approved' => 'Aprovada', 'invoiced' => 'Faturada', 'pending' => 'Aguardando Aprovação'];

        return response()->streamDownload(function () use ($data, $statusMap) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, ['RESUMO POR EXECUTIVO'], ';');
            fputcsv($out, ['Executivo', 'Meta (R$)', 'Realizado Base Meta (R$)', '% Atingimento', 'Aguardando Aprovacao (R$)', 'Projetado Base Meta (R$)', '% Projetado', 'Saldo Meta (R$)'], ';');
            foreach ($data['executives'] as $row) {
                fputcsv($out, [
                    $row['name'],
                    number_format($row['target'], 2, ',', '.'),
                    number_format($row['realized_goal_basis'], 2, ',', '.'),
                    $row['attainment_pct'] !== null ? $row['attainment_pct'] . '%' : '-',
                    number_format($row['pending_goal_basis'], 2, ',', '.'),
                    number_format($row['projected_goal_basis'], 2, ',', '.'),
                    $row['projected_pct'] !== null ? $row['projected_pct'] . '%' : '-',
                    number_format($row['gap_amount'], 2, ',', '.'),
                ], ';');
            }

            fputcsv($out, [], ';');
            fputcsv($out, ['PIS CONSIDERADAS'], ';');
            fputcsv($out, ['No PI', 'Origem', 'Status', 'Executivo', 'Grupo', 'Veiculo', 'Cliente', 'Modalidade', 'Tipo Faturamento', 'Bruto (R$)', 'Liquido (R$)', 'Base Meta (R$)'], ';');
            foreach ($data['orders'] as $o) {
                fputcsv($out, [
                    $o['pi_number'],
                    $o['origin'] ?? 'Sistema',
                    $statusMap[$o['status']] ?? $o['status'],
                    $o['executive_name'],
                    $o['group_name'],
                    $o['vehicle_name'],
                    $o['client_name'],
                    $o['billing_type'],
                    $o['invoicing_type'] ?? 'Normal',
                    number_format($o['gross_total'], 2, ',', '.'),
                    number_format($o['net_total'], 2, ',', '.'),
                    number_format($o['goal_basis_value'], 2, ',', '.'),
                ], ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(): StreamedResponse
    {
        $report = app(CommercialReportService::class)->buildReport($this->currentFilters());
        $filename = $this->buildFilename('pdf');

        $pdf = Pdf::loadView('filament.admin.pages.commercial-report-pdf', [
            'report' => $report,
            'month' => $this->month,
            'year' => $this->year,
        ])->setPaper('a4', 'landscape');
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('isFontSubsettingEnabled', false);
        $binary = $pdf->output();

        return response()->streamDownload(function () use ($binary) {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function buildFilename(string $ext): string
    {
        $y = str_pad((string) $this->year, 4, '0', STR_PAD_LEFT);
        $m = str_pad((string) $this->month, 2, '0', STR_PAD_LEFT);

        return 'relatorio-comercial-' . $y . '-' . $m . '.' . $ext;
    }

    private function currentFilters(): array
    {
        return [
            'month' => $this->month,
            'year' => $this->year,
            'billing_type' => $this->billingType,
            'invoicing_type' => $this->invoicingType,
            'group_name' => $this->groupName,
            'vehicle_id' => $this->vehicleId ?: null,
            'executive_id' => $this->executiveId ?: null,
        ];
    }
}