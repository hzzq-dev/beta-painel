<?php

namespace App\Services;

use App\Models\Company;
use App\Models\EmployeeLeave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class HrReportService
{
    public function filterOptions(): array
    {
        return [
            'companies' => Company::query()
                ->orderBy('code')
                ->orderBy('legal_name')
                ->get()
                ->mapWithKeys(fn (Company $c) => [$c->id => $c->display_name])
                ->all(),
            'units' => Company::query()
                ->whereNotNull('unit_code')
                ->where('unit_code', '!=', '')
                ->distinct()
                ->orderBy('unit_code')
                ->pluck('unit_code', 'unit_code')
                ->all(),
            'teams' => User::query()
                ->whereNotNull('work_team')
                ->where('work_team', '!=', '')
                ->distinct()
                ->orderBy('work_team')
                ->pluck('work_team', 'work_team')
                ->all(),
        ];
    }

    /**
     * Relatório 1: Quadro de Escalas e Horários por Equipe (igual à folha 1)
     */
    public function buildSchedulesReport(array $filters = []): array
    {
        $query = User::query()
            ->with(['company', 'vehicle'])
            ->where(function ($q) {
                $q->whereNull('employment_status')
                    ->orWhere('employment_status', '!=', 'terminated');
            });

        if (! empty($filters['company_id'])) {
            $query->where('company_id', (int) $filters['company_id']);
        }
        if (! empty($filters['unit_code'])) {
            $unit = trim((string) $filters['unit_code']);
            $query->whereHas('company', fn ($q) => $q->where('unit_code', $unit));
        }
        if (! empty($filters['team'])) {
            $query->where('work_team', trim((string) $filters['team']));
        }
        if (! empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('job_title', 'like', "%{$s}%")
                    ->orWhere('registration_number', 'like', "%{$s}%");
            });
        }

        // Quando não houver filtro de equipe, mostra apenas quem tem equipe/escala/cargo preenchidos ou todos ativos
        $users = $query
            ->orderByRaw('CASE WHEN work_team IS NULL OR work_team = "" THEN 1 ELSE 0 END')
            ->orderBy('work_team')
            ->orderBy('name')
            ->get();

        $grouped = [];
        foreach ($users as $u) {
            $teamTitle = mb_strtoupper(trim((string) ($u->work_team ?: ($u->department ?: 'SEM EQUIPE DEFINIDA'))));
            if (! str_starts_with($teamTitle, 'EQUIPE')) {
                $teamTitle = 'EQUIPE - ' . $teamTitle;
            }

            $grouped[$teamTitle][] = [
                'id' => $u->id,
                'company_code' => trim((string) ($u->company?->code ?? '')),
                'company_name' => $u->company?->trade_name ?: ($u->company?->legal_name ?? ''),
                'job_title' => mb_strtoupper(trim((string) ($u->job_title ?? ''))),
                'name' => mb_strtoupper(trim((string) $u->name)),
                'schedule_type' => mb_strtoupper(trim((string) ($u->work_schedule_type ?: '5X2'))),
                'work_hours' => trim((string) ($u->work_hours ?? '')),
                'daily_hours' => trim((string) ($u->daily_hours ?: '08:24')),
                'weekly_hours' => trim((string) ($u->weekly_hours ?: '42')),
                'monthly_hours' => trim((string) ($u->monthly_hours ?: '210')),
            ];
        }

        $sections = [];
        foreach ($grouped as $title => $rows) {
            $sections[] = [
                'title' => $title,
                'rows' => $rows,
            ];
        }

        return [
            'sections' => $sections,
            'total_employees' => $users->count(),
            'generated_at' => now()->format('d/m/Y H:i'),
        ];
    }

    /**
     * Relatório 2: Controle de Férias por Período Aquisitivo (igual à folha 2)
     */
    public function buildVacationsReport(array $filters = []): array
    {
        $query = User::query()
            ->with([
                'company',
                'leaves' => fn ($q) => $q
                    ->where('leave_type', 'ferias')
                    ->where(function ($sq) {
                        $sq->whereNull('status')->orWhere('status', '!=', 'cancelled');
                    })
                    ->orderBy('acquisition_label')
                    ->orderBy('acquisition_due_date')
                    ->orderBy('start_date')
                    ->orderBy('id'),
            ])
            ->where(function ($q) {
                $q->whereNull('employment_status')
                    ->orWhere('employment_status', '!=', 'terminated');
            });

        if (! empty($filters['company_id'])) {
            $query->where('company_id', (int) $filters['company_id']);
        }
        if (! empty($filters['unit_code'])) {
            $unit = trim((string) $filters['unit_code']);
            $query->whereHas('company', fn ($q) => $q->where('unit_code', $unit));
        }
        if (! empty($filters['team'])) {
            $query->where('work_team', trim((string) $filters['team']));
        }
        if (! empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('registration_number', 'like', "%{$s}%");
            });
        }

        // Mostra colaboradores que têm lançamentos de férias OU data de admissão cadastrada
        $query->where(function ($q) {
            $q->whereHas('leaves', fn ($lq) => $lq->where('leave_type', 'ferias'))
                ->orWhereNotNull('admission_date');
        });

        $users = $query
            ->orderBy('name')
            ->get();

        $unitsMap = [];

        foreach ($users as $u) {
            $unitCode = mb_strtoupper(trim((string) ($u->company?->unit_code ?: ($u->company?->code ?: 'GERAL'))));
            $leaves = $u->leaves;

            // Agrupa lançamentos por Período Aquisitivo
            $periodsRaw = [];
            foreach ($leaves as $lv) {
                $label = trim((string) ($lv->acquisition_label ?? ''));
                if ($label === '' && $lv->acquisition_start) {
                    $y = (int) $lv->acquisition_start->year;
                    $label = $y . '/' . ($y + 1);
                }
                if ($label === '') {
                    $label = 'SEM PERÍODO';
                }

                if (! isset($periodsRaw[$label])) {
                    $periodsRaw[$label] = [
                        'label' => $label,
                        'due_date' => $lv->acquisition_due_date ? $lv->acquisition_due_date->format('d/m/Y') : '',
                        'limit_date' => $lv->acquisition_limit_date ? $lv->acquisition_limit_date->format('d/m/Y') : '',
                        'items' => [],
                    ];
                } else {
                    if ($periodsRaw[$label]['due_date'] === '' && $lv->acquisition_due_date) {
                        $periodsRaw[$label]['due_date'] = $lv->acquisition_due_date->format('d/m/Y');
                    }
                    if ($periodsRaw[$label]['limit_date'] === '' && $lv->acquisition_limit_date) {
                        $periodsRaw[$label]['limit_date'] = $lv->acquisition_limit_date->format('d/m/Y');
                    }
                }

                $periodsRaw[$label]['items'][] = $lv;
            }

            // Se o colaborador tem data de admissão mas ainda não tem períodos lançados, projeta o período atual
            if ($periodsRaw === [] && $u->admission_date) {
                $adm = $u->admission_date->copy();
                $due = $adm->copy()->addYear()->subDay();
                $lim = $due->copy()->addMonthsNoOverflow(11);
                $label = $adm->year . '/' . ($adm->year + 1);
                $periodsRaw[$label] = [
                    'label' => $label,
                    'due_date' => $due->format('d/m/Y'),
                    'limit_date' => $lim->format('d/m/Y'),
                    'items' => [],
                ];
            }

            // Tenta calcular Vencimento/Limite pela admissão se estiver em branco
            if ($u->admission_date) {
                $adm = $u->admission_date->copy();
                foreach ($periodsRaw as $lbl => &$pData) {
                    if (preg_match('/^(\d{4})\/(\d{4})$/', $lbl, $m)) {
                        $offset = max(0, (int) $m[1] - (int) $adm->year);
                        $due = $adm->copy()->addYears($offset + 1)->subDay();
                        $lim = $due->copy()->addMonthsNoOverflow(11);
                        if ($pData['due_date'] === '') {
                            $pData['due_date'] = $due->format('d/m/Y');
                        }
                        if ($pData['limit_date'] === '') {
                            $pData['limit_date'] = $lim->format('d/m/Y');
                        }
                    }
                }
                unset($pData);
            }

            ksort($periodsRaw);

            $periodsFormatted = [];
            $empRowspan = 0;

            foreach ($periodsRaw as $pData) {
                $enjoyments = [];
                $usedDays = 0;

                foreach ($pData['items'] as $lv) {
                    $hasDates = $lv->start_date && $lv->end_date;
                    $days = $hasDates ? max(0, (int) $lv->days_count) : 0;
                    $sell = max(0, (int) ($lv->sell_days ?? 0));
                    $usedDays += ($days + $sell);

                    $payText = trim((string) ($lv->payment_status ?? ''));
                    if ($payText === '') {
                        $payText = $hasDates ? 'PROGRAMADO' : 'EM ABERTO';
                    }

                    $enjoyments[] = [
                        'payment_status' => $payText,
                        'days_count' => $hasDates ? (string) $days : '',
                        'start_date' => $lv->start_date ? $lv->start_date->format('d/m/Y') : '',
                        'end_date' => $lv->end_date ? $lv->end_date->format('d/m/Y') : '',
                    ];
                }

                if ($enjoyments === []) {
                    $enjoyments[] = [
                        'payment_status' => 'EM ABERTO',
                        'days_count' => '',
                        'start_date' => '',
                        'end_date' => '',
                    ];
                }

                $remaining = max(0, 30 - $usedDays);

                if (! empty($filters['only_open']) && $remaining <= 0) {
                    continue;
                }

                $pRowspan = count($enjoyments);
                $empRowspan += $pRowspan;

                $periodsFormatted[] = [
                    'label' => $pData['label'],
                    'due_date' => $pData['due_date'],
                    'limit_date' => $pData['limit_date'],
                    'remaining_days' => $remaining,
                    'rowspan' => $pRowspan,
                    'enjoyments' => $enjoyments,
                ];
            }

            if ($periodsFormatted === []) {
                continue;
            }

            if (! isset($unitsMap[$unitCode])) {
                $unitsMap[$unitCode] = [
                    'unit_code' => $unitCode,
                    'total_rows' => 0,
                    'employees' => [],
                ];
            }

            $unitsMap[$unitCode]['total_rows'] += $empRowspan;
            $unitsMap[$unitCode]['employees'][] = [
                'id' => $u->id,
                'registration_number' => trim((string) ($u->registration_number ?? '')),
                'name' => mb_strtoupper(trim((string) $u->name)),
                'admission_date' => $u->admission_date ? $u->admission_date->format('d/m/Y') : '',
                'rowspan' => $empRowspan,
                'periods' => $periodsFormatted,
            ];
        }

        ksort($unitsMap);

        return [
            'units' => array_values($unitsMap),
            'total_employees' => collect($unitsMap)->sum(fn ($u) => count($u['employees'])),
            'generated_at' => now()->format('d/m/Y H:i'),
        ];
    }
}
