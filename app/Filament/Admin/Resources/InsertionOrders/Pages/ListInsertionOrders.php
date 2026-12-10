<?php

namespace App\Filament\Admin\Resources\InsertionOrders\Pages;

use App\Filament\Admin\Resources\InsertionOrders\InsertionOrderResource;
use App\Services\InsertionOrdersExportService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListInsertionOrders extends ListRecords
{
    protected static string $resource = InsertionOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('export_excel')
                    ->label('Excel / Sheets (.xlsx)')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->action(fn (): StreamedResponse => $this->exportFiltered('xlsx')),
                Action::make('export_csv')
                    ->label('CSV (LibreOffice)')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->action(fn (): StreamedResponse => $this->exportFiltered('csv')),
                Action::make('export_pdf')
                    ->label('Exportar PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('danger')
                    ->action(fn (): StreamedResponse => $this->exportFiltered('pdf')),
            ])
                ->label('Gerar Relatório')
                ->icon('heroicon-o-document-chart-bar')
                ->color('gray')
                ->button(),
            Action::make('create_external')
                ->label('Lançar PI de Agência (Externa)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(fn (): string => InsertionOrderResource::getUrl('create', ['origin' => 'external'])),
            CreateAction::make()->label('Nova PI'),
        ];
    }

    private function exportFiltered(string $format): StreamedResponse
    {
        $query = method_exists($this, 'getFilteredSortedTableQuery')
            ? $this->getFilteredSortedTableQuery()
            : $this->getFilteredTableQuery();

        $orders = (clone $query)
            ->with(['vehicle', 'client', 'agency', 'executive'])
            ->get();

        $svc = app(InsertionOrdersExportService::class);
        $dataset = $svc->buildDataset(
            $orders,
            is_array($this->tableFilters) ? $this->tableFilters : [],
            is_string($this->tableSearch) ? $this->tableSearch : null
        );

        $stamp = now()->format('Y-m-d-His');

        if ($format === 'xlsx') {
            $binary = $svc->buildXlsx($dataset);

            return response()->streamDownload(function () use ($binary) {
                echo $binary;
            }, 'relatorio-pis-' . $stamp . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        if ($format === 'csv') {
            $csv = $svc->buildCsv($dataset);

            return response()->streamDownload(function () use ($csv) {
                echo $csv;
            }, 'relatorio-pis-' . $stamp . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $pdf = $svc->buildPdf($dataset);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf;
        }, 'relatorio-pis-' . $stamp . '.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
