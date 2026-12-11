<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CommercialReportService;
use Illuminate\Support\Facades\Schema;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PortalReportController extends Controller
{
    public function data(Request $request, CommercialReportService $service): JsonResponse
    {
        return response()->json(
            $service->buildReport($this->extractFilters($request))
        );
    }

    public function exportExcel(Request $request, CommercialReportService $service): Response
    {
        $filters = $this->extractFilters($request);
        $data = $service->buildReport($filters);
        $filename = $this->safeFilename('meu-relatorio-comercial', $filters['year'], $filters['month'], 'xlsx');
        $statusMap = ['approved' => 'Aprovada', 'invoiced' => 'Faturada', 'pending' => 'Aguardando Aprovação'];
        $comp = str_pad((string) $filters['month'], 2, '0', STR_PAD_LEFT) . '/' . $filters['year'];

        $execRows = [
            [['v' => 'MEU RELATÓRIO FINANCEIRO & METAS — ' . $request->user()->name . ' (' . $comp . ')', 's' => 4]],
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
            ['title' => 'Meu Desempenho', 'widths' => [28, 18, 24, 14, 24, 24, 14, 18], 'rows' => $execRows],
            ['title' => 'Grupos', 'widths' => [24, 22, 22, 22, 22], 'rows' => $groupRows],
            ['title' => 'Veiculos', 'widths' => [28, 18, 14, 22, 22, 22], 'rows' => $vehicleRows],
            ['title' => 'Minhas PIs', 'widths' => [18, 18, 22, 16, 24, 34, 14, 18, 18, 18, 18], 'rows' => $piRows],
        ];

        $binary = SimpleXlsxExporter::toString($sheets);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportCsv(Request $request, CommercialReportService $service): Response
    {
        $filters = $this->extractFilters($request);
        $data = $service->buildReport($filters);
        $filename = $this->safeFilename('meu-relatorio-comercial', $filters['year'], $filters['month'], 'csv');
        $statusMap = ['approved' => 'Aprovada', 'invoiced' => 'Faturada', 'pending' => 'Aguardando Aprovação'];

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($handle, ['MEU DESEMPENHO'], ';');
        fputcsv($handle, ['Executivo', 'Meta (R$)', 'Realizado Base Meta (R$)', '% Atingimento', 'Aguardando Aprovacao (R$)', 'Projetado Base Meta (R$)', '% Projetado', 'Saldo Meta (R$)'], ';');
        foreach ($data['executives'] as $row) {
            fputcsv($handle, [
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

        fputcsv($handle, [], ';');
        fputcsv($handle, ['MINHAS PIS CONSIDERADAS'], ';');
        fputcsv($handle, ['No PI', 'Origem', 'Status', 'Grupo', 'Veiculo', 'Cliente', 'Modalidade', 'Tipo Faturamento', 'Bruto (R$)', 'Liquido (R$)', 'Base Meta (R$)'], ';');
        foreach ($data['orders'] as $o) {
            fputcsv($handle, [
                $o['pi_number'],
                $o['origin'] ?? 'Sistema',
                $statusMap[$o['status']] ?? $o['status'],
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

        rewind($handle);
        $csvContent = (string) stream_get_contents($handle);
        fclose($handle);

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($csvContent),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportPdf(Request $request, CommercialReportService $service): Response
    {
        $filters = $this->extractFilters($request);
        $report = $service->buildReport($filters);
        $filename = $this->safeFilename('meu-relatorio-comercial', $filters['year'], $filters['month'], 'pdf');

        $pdf = Pdf::loadView('filament.admin.pages.commercial-report-pdf', [
            'report' => $report,
            'month' => $filters['month'],
            'year' => $filters['year'],
        ])->setPaper('a4', 'landscape');
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('isFontSubsettingEnabled', false);

        $binary = $pdf->output();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function safeFilename(string $prefix, int $year, int $month, string $ext): string
    {
        $y = str_pad((string) $year, 4, '0', STR_PAD_LEFT);
        $m = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
        $raw = $prefix . '-' . $y . '-' . $m . '.' . $ext;

        return str_replace(['/', chr(92)], '-', $raw);
    }

        private function allowedTeamIds(User $user): array
    {
        if ($user->role === 'admin') {
            return User::where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $ids = [(int) $user->id];
        if (Schema::hasColumn('users', 'manager_id')) {
            $subIds = User::where('manager_id', $user->id)
                ->where('is_active', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids = array_values(array_unique(array_merge($ids, $subIds)));
        }

        return $ids;
    }

    private function extractFilters(Request $request): array
    {
        $user = $request->user();
        $month = (int) $request->query('month', now()->month);
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }

        $year = (int) $request->query('year', now()->year);
        if ($year < 2020) {
            $year = (int) now()->year;
        }

        $billingType = (string) $request->query('billing_type', 'all');
        if (! in_array($billingType, ['all', 'direct', 'agency'], true)) {
            $billingType = 'all';
        }

        $invoicingRaw = trim((string) $request->query('invoicing_type', 'all'));
        $invoicingType = ($invoicingRaw === 'goal_only' || (is_numeric($invoicingRaw) && (int) $invoicingRaw > 0))
            ? $invoicingRaw
            : 'all';

        $vehicleRaw = $request->query('vehicle_id');
        $vehicleId = is_numeric($vehicleRaw) ? (int) $vehicleRaw : null;

        $allowedIds = $this->allowedTeamIds($user);
        $hasTeam = count($allowedIds) > 1;
        $execRaw = trim((string) $request->query('executive_id', ''));

        $executiveId = null;
        $executiveIds = null;

        if (! $hasTeam) {
            $executiveId = (int) $user->id;
        } elseif ($execRaw !== '' && is_numeric($execRaw) && in_array((int) $execRaw, $allowedIds, true)) {
            $executiveId = (int) $execRaw;
        } elseif ($user->role !== 'admin') {
            $executiveIds = $allowedIds;
        }

        return [
            'month' => $month,
            'year' => $year,
            'billing_type' => $billingType,
            'invoicing_type' => $invoicingType,
            'group_name' => trim((string) $request->query('group_name', '')),
            'vehicle_id' => $vehicleId,
            'executive_id' => $executiveId,
            'executive_ids' => $executiveIds,
            'manager_scope_id' => (int) $user->id,
        ];
    }
}