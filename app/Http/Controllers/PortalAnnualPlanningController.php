<?php

namespace App\Http\Controllers;

use App\Models\AnnualPlan;
use App\Models\AnnualPlanClientNote;
use App\Models\AnnualPlanMonth;
use App\Models\ModuleSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PortalAnnualPlanningController extends Controller
{
    private function authorizeAnnual(?User $user): void
    {
        abort_unless($user && method_exists($user, 'canAccessPlanning') && $user->canAccessPlanning(), 403);
        if (ModuleSetting::isEnabled('block_hidden_module_routes', true)) {
            abort_unless(
                ModuleSetting::isEnabled('module_planning', true)
                && ModuleSetting::isEnabled('portal_planning_annual', true),
                403
            );
        }
    }

    private function canViewAllExecutives(User $user): bool
    {
        if (method_exists($user, 'hasPermission')) {
            if ($user->hasPermission('manager_scope') || $user->hasPermission('admin_panel')) {
                return true;
            }
        }

        return method_exists($user, 'isAdminOrManager') && $user->isAdminOrManager();
    }

    private function resolveExecutiveId(User $user, mixed $requested): int
    {
        if (! $this->canViewAllExecutives($user)) {
            return (int) $user->id;
        }
        if ($requested === null || $requested === '' || (int) $requested === 0) {
            return 0; // Consolidado equipe
        }

        return (int) $requested;
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeAnnual($user);

        $canAll = $this->canViewAllExecutives($user);

        $executives = [];
        if ($canAll) {
            $q = DB::table('users')->select('id', 'name')->orderBy('name');
            if (Schema::hasColumn('users', 'is_active')) {
                $q->where('is_active', true);
            }
            $executives = $q->get()->map(fn ($u) => ['id' => (int) $u->id, 'name' => $u->name])->values()->all();
        } else {
            $executives = [['id' => (int) $user->id, 'name' => $user->name]];
        }

        $groups = collect();
        if (Schema::hasTable('executive_targets') && Schema::hasColumn('executive_targets', 'group_name')) {
            $groups = $groups->merge(
                DB::table('executive_targets')
                    ->whereNotNull('group_name')
                    ->where('group_name', '!=', '')
                    ->distinct()
                    ->pluck('group_name')
            );
        }
        if (Schema::hasTable('vehicle_groups') && Schema::hasColumn('vehicle_groups', 'name')) {
            $groups = $groups->merge(
                DB::table('vehicle_groups')->whereNotNull('name')->where('name', '!=', '')->distinct()->pluck('name')
            );
        }
        $groups = $groups->map(fn ($g) => trim((string) $g))->filter()->unique()->sort()->values()->all();

        $currentYear = (int) now()->year;
        $years = collect([$currentYear - 2, $currentYear - 1, $currentYear, $currentYear + 1]);
        if (Schema::hasTable('insertion_orders')) {
            $years = $years->merge(DB::table('insertion_orders')->distinct()->pluck('reference_year'));
        }
        if (Schema::hasTable('executive_targets')) {
            $years = $years->merge(DB::table('executive_targets')->distinct()->pluck('reference_year'));
        }
        $years = $years->map(fn ($y) => (int) $y)->filter(fn ($y) => $y >= 2020 && $y <= 2035)->unique()->sort()->values()->all();

        $clientsCatalog = [];
        if (Schema::hasTable('clients')) {
            $nameCol = Schema::hasColumn('clients', 'name') ? 'name'
                : (Schema::hasColumn('clients', 'trade_name') ? 'trade_name' : 'company_name');
            $clientsCatalog = DB::table('clients')
                ->select('id', DB::raw("{$nameCol} as name"))
                ->whereNotNull($nameCol)
                ->orderBy($nameCol)
                ->limit(1500)
                ->get()
                ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name])
                ->values()
                ->all();
        }

        return view('portal.planning-annual', [
            'user' => $user,
            'activeSection' => 'anual',
            'canViewAllExecutives' => $canAll,
            'executives' => $executives,
            'groups' => $groups,
            'years' => $years,
            'clientsCatalog' => $clientsCatalog,
            'defaultBaseYear' => $currentYear - 1,
            'defaultCompareYear' => $currentYear,
            'defaultExecutiveId' => $canAll ? 0 : (int) $user->id,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAnnual($user);

        $baseYear = max(2020, min(2035, (int) $request->query('base_year', now()->year - 1)));
        $compareYear = max(2020, min(2035, (int) $request->query('compare_year', now()->year)));
        $executiveId = $this->resolveExecutiveId($user, $request->query('executive_id'));
        $groupName = trim((string) $request->query('group_name', 'ALL')) ?: 'ALL';
        $valueField = $request->query('value_field', 'net_total') === 'gross_total' ? 'gross_total' : 'net_total';
        $includeDrafts = filter_var($request->query('include_drafts', false), FILTER_VALIDATE_BOOLEAN);

        $yearsPair = array_values(array_unique([$baseYear, $compareYear]));

        // 1. Metas reais do banco (executive_targets)
        $targetsByYearMonth = [];
        if (Schema::hasTable('executive_targets')) {
            $tq = DB::table('executive_targets')
                ->select('reference_year', 'reference_month', DB::raw('SUM(target_amount) as total'))
                ->whereIn('reference_year', $yearsPair);

            if ($executiveId > 0) {
                $tq->where('user_id', $executiveId);
            }
            if ($groupName !== 'ALL' && Schema::hasColumn('executive_targets', 'group_name')) {
                $tq->where('group_name', $groupName);
            }

            foreach ($tq->groupBy('reference_year', 'reference_month')->get() as $row) {
                $targetsByYearMonth[(int) $row->reference_year][(int) $row->reference_month] = round((float) $row->total, 2);
            }
        }

        // 2. Faturado real do banco (insertion_orders) — mensal e por cliente
        $billedByYearMonth = [];
        $clientsMap = [];

        if (Schema::hasTable('insertion_orders')) {
            $excludedStatuses = $includeDrafts
                ? ['cancelled', 'canceled', 'rejected']
                : ['draft', 'cancelled', 'canceled', 'rejected'];

            $baseOrderQuery = function () use ($yearsPair, $executiveId, $groupName, $excludedStatuses) {
                $q = DB::table('insertion_orders')
                    ->whereNull('insertion_orders.deleted_at')
                    ->whereIn('insertion_orders.reference_year', $yearsPair)
                    ->where(function ($sub) use ($excludedStatuses) {
                        $sub->whereNull('insertion_orders.status')
                            ->orWhereNotIn('insertion_orders.status', $excludedStatuses);
                    });

                if ($executiveId > 0) {
                    $q->where('insertion_orders.executive_id', $executiveId);
                }

                if ($groupName !== 'ALL' && Schema::hasTable('vehicles')) {
                    $q->leftJoin('vehicles', 'vehicles.id', '=', 'insertion_orders.vehicle_id');
                    if (Schema::hasTable('vehicle_groups') && Schema::hasColumn('vehicles', 'vehicle_group_id')) {
                        $q->leftJoin('vehicle_groups', 'vehicle_groups.id', '=', 'vehicles.vehicle_group_id')
                            ->where('vehicle_groups.name', $groupName);
                    } elseif (Schema::hasColumn('vehicles', 'group_name')) {
                        $q->where('vehicles.group_name', $groupName);
                    }
                }

                return $q;
            };

            // Agregado mensal
            $monthlyRows = $baseOrderQuery()
                ->select(
                    'insertion_orders.reference_year',
                    'insertion_orders.reference_month',
                    DB::raw("SUM(COALESCE(insertion_orders.{$valueField}, 0)) as total")
                )
                ->groupBy('insertion_orders.reference_year', 'insertion_orders.reference_month')
                ->get();

            foreach ($monthlyRows as $r) {
                $billedByYearMonth[(int) $r->reference_year][(int) $r->reference_month] = round((float) $r->total, 2);
            }

            // Agregado por cliente
            $clientNameCol = null;
            if (Schema::hasTable('clients')) {
                $clientNameCol = Schema::hasColumn('clients', 'name') ? 'clients.name'
                    : (Schema::hasColumn('clients', 'trade_name') ? 'clients.trade_name' : 'clients.company_name');
            }

            $cq = $baseOrderQuery();
            if ($clientNameCol) {
                $cq->leftJoin('clients', 'clients.id', '=', 'insertion_orders.client_id')
                    ->select(
                        'insertion_orders.client_id',
                        DB::raw("COALESCE({$clientNameCol}, 'Cliente não identificado') as client_name"),
                        'insertion_orders.reference_year',
                        DB::raw("SUM(COALESCE(insertion_orders.{$valueField}, 0)) as total"),
                        DB::raw('COUNT(insertion_orders.id) as pi_count')
                    )
                    ->groupBy('insertion_orders.client_id', $clientNameCol, 'insertion_orders.reference_year');
            } else {
                $cq->select(
                    'insertion_orders.client_id',
                    DB::raw("'Cliente' as client_name"),
                    'insertion_orders.reference_year',
                    DB::raw("SUM(COALESCE(insertion_orders.{$valueField}, 0)) as total"),
                    DB::raw('COUNT(insertion_orders.id) as pi_count')
                )->groupBy('insertion_orders.client_id', 'insertion_orders.reference_year');
            }

            foreach ($cq->get() as $cr) {
                $key = $cr->client_id ? ('id:' . (int) $cr->client_id) : ('name:' . mb_strtolower(trim((string) $cr->client_name)));
                if (! isset($clientsMap[$key])) {
                    $clientsMap[$key] = [
                        'key' => $key,
                        'client_id' => $cr->client_id ? (int) $cr->client_id : null,
                        'client_name' => trim((string) $cr->client_name) ?: 'Sem cliente',
                        'db_base_billed' => 0.0,
                        'db_compare_billed' => 0.0,
                        'base_pis' => 0,
                        'compare_pis' => 0,
                    ];
                }
                if ((int) $cr->reference_year === $baseYear) {
                    $clientsMap[$key]['db_base_billed'] = round($clientsMap[$key]['db_base_billed'] + (float) $cr->total, 2);
                    $clientsMap[$key]['base_pis'] += (int) $cr->pi_count;
                }
                if ((int) $cr->reference_year === $compareYear) {
                    $clientsMap[$key]['db_compare_billed'] = round($clientsMap[$key]['db_compare_billed'] + (float) $cr->total, 2);
                    $clientsMap[$key]['compare_pis'] += (int) $cr->pi_count;
                }
            }
        }

        // 3. Carrega o planejamento salvo (observações, tags e overrides manuais)
        $plan = AnnualPlan::with(['months', 'clientNotes'])
            ->where('executive_id', $executiveId)
            ->where('base_year', $baseYear)
            ->where('compare_year', $compareYear)
            ->where('group_name', $groupName)
            ->first();

        $savedMonths = $plan ? $plan->months->keyBy('month') : collect();
        $monthNames = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $sm = $savedMonths->get($m);
            $dbBaseTarget = (float) ($targetsByYearMonth[$baseYear][$m] ?? 0.0);
            $dbBaseBilled = (float) ($billedByYearMonth[$baseYear][$m] ?? 0.0);
            $dbCompTarget = (float) ($targetsByYearMonth[$compareYear][$m] ?? 0.0);
            $dbCompBilled = (float) ($billedByYearMonth[$compareYear][$m] ?? 0.0);

            $baseTarget = $sm && $sm->base_target_override !== null ? (float) $sm->base_target_override : $dbBaseTarget;
            $baseBilled = $sm && $sm->base_billed_override !== null ? (float) $sm->base_billed_override : $dbBaseBilled;
            $compTarget = $sm && $sm->compare_target_override !== null ? (float) $sm->compare_target_override : $dbCompTarget;
            $compBilled = $sm && $sm->compare_billed_override !== null ? (float) $sm->compare_billed_override : $dbCompBilled;

            $months[] = [
                'month' => $m,
                'label' => $monthNames[$m - 1],
                'db_base_target' => $dbBaseTarget,
                'db_base_billed' => $dbBaseBilled,
                'db_compare_target' => $dbCompTarget,
                'db_compare_billed' => $dbCompBilled,
                'base_target_override' => $sm?->base_target_override,
                'base_billed_override' => $sm?->base_billed_override,
                'compare_target_override' => $sm?->compare_target_override,
                'compare_billed_override' => $sm?->compare_billed_override,
                'base_target' => round($baseTarget, 2),
                'base_billed' => round($baseBilled, 2),
                'compare_target' => round($compTarget, 2),
                'compare_billed' => round($compBilled, 2),
                'tags' => is_array($sm?->tags) ? array_values($sm->tags) : [],
                'notes' => (string) ($sm?->notes ?? ''),
            ];
        }

        // Mescla notas/tags de clientes
        $savedClients = $plan ? $plan->clientNotes : collect();
        foreach ($savedClients as $cn) {
            $key = $cn->client_id ? ('id:' . (int) $cn->client_id) : ('name:' . mb_strtolower(trim((string) $cn->client_name)));
            if (! isset($clientsMap[$key])) {
                $clientsMap[$key] = [
                    'key' => $key,
                    'client_id' => $cn->client_id ? (int) $cn->client_id : null,
                    'client_name' => $cn->client_name,
                    'db_base_billed' => 0.0,
                    'db_compare_billed' => 0.0,
                    'base_pis' => 0,
                    'compare_pis' => 0,
                ];
            }
            $clientsMap[$key]['note_id'] = (int) $cn->id;
            $clientsMap[$key]['base_billed_override'] = $cn->base_billed_override;
            $clientsMap[$key]['compare_billed_override'] = $cn->compare_billed_override;
            $clientsMap[$key]['next_year_goal'] = $cn->next_year_goal;
            $clientsMap[$key]['tags'] = is_array($cn->tags) ? array_values($cn->tags) : [];
            $clientsMap[$key]['notes'] = (string) ($cn->notes ?? '');
        }

        $clients = collect($clientsMap)->map(function ($c) {
            $baseVal = array_key_exists('base_billed_override', $c) && $c['base_billed_override'] !== null
                ? (float) $c['base_billed_override']
                : (float) $c['db_base_billed'];
            $compVal = array_key_exists('compare_billed_override', $c) && $c['compare_billed_override'] !== null
                ? (float) $c['compare_billed_override']
                : (float) $c['db_compare_billed'];

            return array_merge([
                'note_id' => null,
                'base_billed_override' => null,
                'compare_billed_override' => null,
                'next_year_goal' => null,
                'tags' => [],
                'notes' => '',
            ], $c, [
                'base_billed' => round($baseVal, 2),
                'compare_billed' => round($compVal, 2),
            ]);
        })->sortByDesc(fn ($c) => max($c['compare_billed'], $c['base_billed'], (float) ($c['next_year_goal'] ?? 0)))->values()->all();

        return response()->json([
            'scope' => [
                'executive_id' => $executiveId,
                'base_year' => $baseYear,
                'compare_year' => $compareYear,
                'group_name' => $groupName,
                'value_field' => $valueField,
                'include_drafts' => $includeDrafts,
            ],
            'plan' => [
                'id' => $plan?->id,
                'title' => $plan?->title ?? "Planejamento Anual {$baseYear} × {$compareYear}",
                'tags' => is_array($plan?->tags) ? array_values($plan->tags) : [],
                'executive_summary' => (string) ($plan?->executive_summary ?? ''),
                'highlights' => (string) ($plan?->highlights ?? ''),
                'risks_attention' => (string) ($plan?->risks_attention ?? ''),
                'action_plan' => (string) ($plan?->action_plan ?? ''),
                'updated_at' => optional($plan?->updated_at)->format('d/m/Y H:i'),
            ],
            'months' => $months,
            'clients' => $clients,
        ]);
    }

    public function savePlan(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAnnual($user);

        $data = $request->validate([
            'executive_id' => ['nullable', 'integer', 'min:0'],
            'base_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'compare_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'group_name' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:40'],
            'executive_summary' => ['nullable', 'string', 'max:10000'],
            'highlights' => ['nullable', 'string', 'max:10000'],
            'risks_attention' => ['nullable', 'string', 'max:10000'],
            'action_plan' => ['nullable', 'string', 'max:10000'],
            'months' => ['nullable', 'array'],
            'months.*.month' => ['required', 'integer', 'min:1', 'max:12'],
            'months.*.base_target_override' => ['nullable', 'numeric', 'min:0'],
            'months.*.base_billed_override' => ['nullable', 'numeric', 'min:0'],
            'months.*.compare_target_override' => ['nullable', 'numeric', 'min:0'],
            'months.*.compare_billed_override' => ['nullable', 'numeric', 'min:0'],
            'months.*.tags' => ['nullable', 'array'],
            'months.*.tags.*' => ['string', 'max:40'],
            'months.*.notes' => ['nullable', 'string', 'max:3000'],
            'clients' => ['nullable', 'array'],
            'clients.*.client_id' => ['nullable', 'integer'],
            'clients.*.client_name' => ['required', 'string', 'max:255'],
            'clients.*.base_billed_override' => ['nullable', 'numeric', 'min:0'],
            'clients.*.compare_billed_override' => ['nullable', 'numeric', 'min:0'],
            'clients.*.next_year_goal' => ['nullable', 'numeric', 'min:0'],
            'clients.*.tags' => ['nullable', 'array'],
            'clients.*.tags.*' => ['string', 'max:40'],
            'clients.*.notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $executiveId = $this->resolveExecutiveId($user, $data['executive_id'] ?? 0);
        $groupName = trim((string) ($data['group_name'] ?? 'ALL')) ?: 'ALL';

        $plan = DB::transaction(function () use ($data, $executiveId, $groupName, $user) {
            $plan = AnnualPlan::updateOrCreate(
                [
                    'executive_id' => $executiveId,
                    'base_year' => (int) $data['base_year'],
                    'compare_year' => (int) $data['compare_year'],
                    'group_name' => $groupName,
                ],
                [
                    'title' => trim((string) ($data['title'] ?? '')) ?: "Planejamento Anual {$data['base_year']} × {$data['compare_year']}",
                    'tags' => array_values(array_unique(array_filter(array_map('trim', $data['tags'] ?? [])))),
                    'executive_summary' => $data['executive_summary'] ?? null,
                    'highlights' => $data['highlights'] ?? null,
                    'risks_attention' => $data['risks_attention'] ?? null,
                    'action_plan' => $data['action_plan'] ?? null,
                    'updated_by' => $user->id,
                ]
            );

            foreach ($data['months'] ?? [] as $m) {
                $cleanTags = array_values(array_unique(array_filter(array_map('trim', $m['tags'] ?? []))));
                $cleanNotes = trim((string) ($m['notes'] ?? ''));
                $hasAny = $m['base_target_override'] !== null
                    || $m['base_billed_override'] !== null
                    || $m['compare_target_override'] !== null
                    || $m['compare_billed_override'] !== null
                    || ! empty($cleanTags)
                    || $cleanNotes !== '';

                if ($hasAny) {
                    AnnualPlanMonth::updateOrCreate(
                        ['annual_plan_id' => $plan->id, 'month' => (int) $m['month']],
                        [
                            'base_target_override' => $m['base_target_override'] !== null ? round((float) $m['base_target_override'], 2) : null,
                            'base_billed_override' => $m['base_billed_override'] !== null ? round((float) $m['base_billed_override'], 2) : null,
                            'compare_target_override' => $m['compare_target_override'] !== null ? round((float) $m['compare_target_override'], 2) : null,
                            'compare_billed_override' => $m['compare_billed_override'] !== null ? round((float) $m['compare_billed_override'], 2) : null,
                            'tags' => $cleanTags,
                            'notes' => $cleanNotes !== '' ? $cleanNotes : null,
                        ]
                    );
                } else {
                    AnnualPlanMonth::where('annual_plan_id', $plan->id)
                        ->where('month', (int) $m['month'])
                        ->delete();
                }
            }

            if (array_key_exists('clients', $data)) {
                AnnualPlanClientNote::where('annual_plan_id', $plan->id)->delete();
                foreach ($data['clients'] ?? [] as $c) {
                    $cleanTags = array_values(array_unique(array_filter(array_map('trim', $c['tags'] ?? []))));
                    $cleanNotes = trim((string) ($c['notes'] ?? ''));
                    $hasAny = ($c['base_billed_override'] ?? null) !== null
                        || ($c['compare_billed_override'] ?? null) !== null
                        || ($c['next_year_goal'] ?? null) !== null
                        || ! empty($cleanTags)
                        || $cleanNotes !== '';

                    if ($hasAny) {
                        AnnualPlanClientNote::create([
                            'annual_plan_id' => $plan->id,
                            'client_id' => ! empty($c['client_id']) ? (int) $c['client_id'] : null,
                            'client_name' => trim((string) $c['client_name']),
                            'base_billed_override' => isset($c['base_billed_override']) && $c['base_billed_override'] !== null ? round((float) $c['base_billed_override'], 2) : null,
                            'compare_billed_override' => isset($c['compare_billed_override']) && $c['compare_billed_override'] !== null ? round((float) $c['compare_billed_override'], 2) : null,
                            'next_year_goal' => isset($c['next_year_goal']) && $c['next_year_goal'] !== null ? round((float) $c['next_year_goal'], 2) : null,
                            'tags' => $cleanTags,
                            'notes' => $cleanNotes !== '' ? $cleanNotes : null,
                        ]);
                    }
                }
            }

            return $plan;
        });

        return response()->json([
            'ok' => true,
            'plan_id' => $plan->id,
            'updated_at' => optional($plan->updated_at)->format('d/m/Y H:i'),
        ]);
    }
}
