<?php

namespace App\Http\Controllers;

use App\Models\ModuleSetting;
use App\Services\HrExcelBuilder;
use App\Services\HrReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HrReportExportController extends Controller
{
    private function authorizeHr(Request $request): void
    {
        $user = $request->user();
        if (! $user || ! method_exists($user, 'hasPermission') || ! $user->hasPermission('admin_hr')) {
            abort(403, 'Sem permissão para acessar os relatórios de Gestão de Pessoas.');
        }
        if (! ModuleSetting::isEnabled('admin_hr', true)) {
            abort(403, 'O módulo de Gestão de Pessoas está desativado.');
        }
    }

    private function filtersFrom(Request $request): array
    {
        return [
            'company_id' => $request->query('company_id'),
            'unit_code' => $request->query('unit_code'),
            'team' => $request->query('team'),
            'search' => $request->query('search'),
            'only_open' => (bool) $request->query('only_open', false),
        ];
    }

    public function schedulesPdf(Request $request, HrReportService $service): Response
    {
        $this->authorizeHr($request);
        $report = $service->buildSchedulesReport($this->filtersFrom($request));

        $pdf = Pdf::loadView('filament.admin.pages.hr-schedules-pdf', [
            'report' => $report,
        ])->setPaper('a4', 'landscape');
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('isFontSubsettingEnabled', false);

        $binary = $pdf->output();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="quadro-escalas-horarios-' . now()->format('Y-m-d') . '.pdf"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function schedulesExcel(Request $request, HrReportService $service, HrExcelBuilder $excel): Response
    {
        $this->authorizeHr($request);
        $report = $service->buildSchedulesReport($this->filtersFrom($request));
        $binary = $excel->buildSchedulesXlsx($report);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="quadro-escalas-horarios-' . now()->format('Y-m-d') . '.xlsx"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function vacationsPdf(Request $request, HrReportService $service): Response
    {
        $this->authorizeHr($request);
        $report = $service->buildVacationsReport($this->filtersFrom($request));

        $pdf = Pdf::loadView('filament.admin.pages.hr-vacations-pdf', [
            'report' => $report,
        ])->setPaper('a4', 'landscape');
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('isFontSubsettingEnabled', false);

        $binary = $pdf->output();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="controle-ferias-' . now()->format('Y-m-d') . '.pdf"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function vacationsExcel(Request $request, HrReportService $service, HrExcelBuilder $excel): Response
    {
        $this->authorizeHr($request);
        $report = $service->buildVacationsReport($this->filtersFrom($request));
        $binary = $excel->buildVacationsXlsx($report);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="controle-ferias-' . now()->format('Y-m-d') . '.xlsx"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
