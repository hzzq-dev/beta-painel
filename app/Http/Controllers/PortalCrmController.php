<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CrmActivity;
use App\Models\CrmContactType;
use App\Models\CrmJustification;
use App\Models\CrmSegment;
use App\Models\CrmSituation;
use App\Models\CrmWorklog;
use App\Models\ExecutiveTarget;
use App\Models\InsertionOrder;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PortalCrmController extends Controller
{
    private static array $tableColumnsCache = [];

    protected function isAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'isAdmin')) {
            return (bool) $user->isAdmin();
        }
        return in_array(
            strtolower((string) ($user->role ?? '')),
            ['admin', 'administrador', 'super_admin'],
            true
        );
    }

    protected function tableColumns(string $table): array
    {
        if (! isset(self::$tableColumnsCache[$table])) {
            self::$tableColumnsCache[$table] = Schema::hasTable($table)
                ? Schema::getColumnListing($table)
                : [];
        }
        return self::$tableColumnsCache[$table];
    }

    protected function pickColumn(string $table, array $candidates): ?string
    {
        $cols = $this->tableColumns($table);
        foreach ($candidates as $c) {
            if (in_array($c, $cols, true)) {
                return $c;
            }
        }
        return null;
    }

        protected function allowedExecutiveIds(?User $user): array
    {
        if (! $user) {
            return [];
        }
        if ($this->isAdmin($user)) {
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

    protected function resolveTargetUserId(Request $request): int
    {
        $user = $request->user();
        $allowed = $this->allowedExecutiveIds($user);
        if ($request->filled('user_id') && is_numeric($request->input('user_id'))) {
            $reqId = (int) $request->input('user_id');
            if (in_array($reqId, $allowed, true)) {
                return $reqId;
            }
        }
        return (int) $user->id;
    }

        public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $this->isAdmin($user) || (method_exists($user, 'isAdminOrManager') && $user->isAdminOrManager());
        $allowedIds = $this->allowedExecutiveIds($user);
        $executives = User::whereIn('id', $allowedIds)->orderBy('name')->get(['id', 'name']);

        return view('portal.crm', [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'executives' => $executives,
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $userId = $this->resolveTargetUserId($request);
        $dateStr = $request->input('date');
        try {
            $date = $dateStr ? Carbon::parse($dateStr)->startOfDay() : now()->startOfDay();
        } catch (\Throwable $e) {
            $date = now()->startOfDay();
        }
        $today = now()->startOfDay();

        $worklog = CrmWorklog::where('user_id', $userId)
            ->whereDate('work_date', $date->toDateString())
            ->first();

        $activities = CrmActivity::with(['contactType:id,name', 'segment:id,name', 'situation:id,name,color,requires_followup,is_closed_deal'])
            ->where('user_id', $userId)
            ->whereDate('activity_date', $date->toDateString())
            ->orderBy('activity_time')
            ->orderBy('id')
            ->get();

        $overdueFollowups = CrmActivity::with(['situation:id,name,color', 'contactType:id,name'])
            ->where('user_id', $userId)
            ->whereNotNull('followup_date')
            ->whereNull('followup_completed_at')
            ->whereDate('followup_date', '<', $today->toDateString())
            ->orderBy('followup_date')
            ->limit(50)
            ->get();

        $todayFollowups = CrmActivity::with(['situation:id,name,color', 'contactType:id,name'])
            ->where('user_id', $userId)
            ->whereNotNull('followup_date')
            ->whereNull('followup_completed_at')
            ->whereDate('followup_date', '=', $today->toDateString())
            ->orderBy('followup_date')
            ->limit(50)
            ->get();

        $activeClientIds = $this->getOnAirClientIds((int) $date->month, (int) $date->year);

        $clientCols = $this->tableColumns('clients');
        $clients = Client::orderBy('name')->get()->map(function ($c) use ($clientCols, $activeClientIds) {
            $contact = in_array('contact_name', $clientCols, true)
                ? ($c->contact_name ?? '')
                : (in_array('contact', $clientCols, true) ? ($c->contact ?? '') : '');
            return [
                'id' => $c->id,
                'name' => (string) ($c->name ?? ''),
                'address' => in_array('address', $clientCols, true) ? (string) ($c->address ?? '') : '',
                'phone' => in_array('phone', $clientCols, true) ? (string) ($c->phone ?? '') : '',
                'mobile' => in_array('mobile', $clientCols, true) ? (string) ($c->mobile ?? '') : '',
                'email' => in_array('email', $clientCols, true) ? (string) ($c->email ?? '') : '',
                'contact_name' => (string) $contact,
                'on_air' => in_array($c->id, $activeClientIds, true),
            ];
        })->values();

        $thermometer = $this->buildThermometer($userId, (int) $date->month, (int) $date->year);

        return response()->json([
            'date' => $date->toDateString(),
            'user_id' => $userId,
            'is_admin' => $this->isAdmin($request->user()),
            'options' => [
                'contact_types' => CrmContactType::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
                'segments' => CrmSegment::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
                'situations' => CrmSituation::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'color', 'requires_followup', 'is_closed_deal']),
                'justifications' => CrmJustification::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
                'vehicles' => Vehicle::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sigla']),
                'clients' => $clients,
            ],
            'worklog' => $worklog ? [
                'id' => $worklog->id,
                'work_date' => $worklog->work_date?->toDateString(),
                'started_at' => $worklog->started_at ? substr($worklog->started_at, 0, 5) : '',
                'lunch_start_at' => $worklog->lunch_start_at ? substr($worklog->lunch_start_at, 0, 5) : '',
                'lunch_end_at' => $worklog->lunch_end_at ? substr($worklog->lunch_end_at, 0, 5) : '',
                'ended_at' => $worklog->ended_at ? substr($worklog->ended_at, 0, 5) : '',
                'crm_justification_id' => $worklog->crm_justification_id,
                'notes' => (string) ($worklog->notes ?? ''),
            ] : null,
            'activities' => $activities->map(fn (CrmActivity $a) => $this->serializeActivity($a))->values(),
            'overdue_followups' => $overdueFollowups->map(fn (CrmActivity $a) => $this->serializeActivity($a))->values(),
            'today_followups' => $todayFollowups->map(fn (CrmActivity $a) => $this->serializeActivity($a))->values(),
            'thermometer' => $thermometer,
        ]);
    }

    protected function serializeActivity(CrmActivity $a): array
    {
        return [
            'id' => $a->id,
            'user_id' => $a->user_id,
            'client_id' => $a->client_id,
            'insertion_order_id' => $a->insertion_order_id,
            'activity_date' => $a->activity_date?->toDateString(),
            'activity_time' => $a->activity_time ? substr($a->activity_time, 0, 5) : '',
            'crm_contact_type_id' => $a->crm_contact_type_id,
            'contact_type_name' => $a->contactType?->name ?? '-',
            'advertiser_name' => $a->advertiser_name,
            'address' => (string) ($a->address ?? ''),
            'address_number' => (string) ($a->address_number ?? ''),
            'address_complement' => (string) ($a->address_complement ?? ''),
            'phone' => (string) ($a->phone ?? ''),
            'mobile' => (string) ($a->mobile ?? ''),
            'contact_name' => (string) ($a->contact_name ?? ''),
            'email' => (string) ($a->email ?? ''),
            'crm_segment_id' => $a->crm_segment_id,
            'segment_name' => $a->segment?->name ?? '-',
            'client_on_air' => (bool) $a->client_on_air,
            'development' => (string) $a->development,
            'crm_situation_id' => $a->crm_situation_id,
            'situation_name' => $a->situation?->name ?? '-',
            'situation_color' => $a->situation?->color ?? 'gray',
            'requires_followup' => (bool) ($a->situation?->requires_followup ?? false),
            'is_closed_deal' => (bool) ($a->situation?->is_closed_deal ?? false),
            'followup_days' => $a->followup_days,
            'followup_date' => $a->followup_date?->toDateString(),
            'followup_completed_at' => $a->followup_completed_at?->toIso8601String(),
            'deal_vehicle_ids' => array_map('intval', is_array($a->deal_vehicle_ids) ? $a->deal_vehicle_ids : []),
            'deal_value' => $a->deal_value !== null ? (float) $a->deal_value : null,
            'deal_start_date' => $a->deal_start_date?->toDateString(),
            'deal_end_type' => $a->deal_end_type,
            'deal_end_date' => $a->deal_end_date?->toDateString(),
        ];
    }

    protected function normalizeTime(?string $value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $v, $m)) {
            $h = min(23, max(0, (int) $m[1]));
            $i = min(59, max(0, (int) $m[2]));
            return sprintf('%02d:%02d:00', $h, $i);
        }
        return null;
    }

    public function saveWorklog(Request $request): JsonResponse
    {
        $data = $request->validate([
            'work_date' => ['required', 'date'],
            'started_at' => ['nullable', 'string', 'max:8'],
            'lunch_start_at' => ['nullable', 'string', 'max:8'],
            'lunch_end_at' => ['nullable', 'string', 'max:8'],
            'ended_at' => ['nullable', 'string', 'max:8'],
            'crm_justification_id' => ['nullable', 'integer', 'exists:crm_justifications,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'user_id' => ['nullable', 'integer'],
        ]);

        $userId = $this->resolveTargetUserId($request);

        $worklog = CrmWorklog::updateOrCreate(
            [
                'user_id' => $userId,
                'work_date' => Carbon::parse($data['work_date'])->toDateString(),
            ],
            [
                'started_at' => $this->normalizeTime($data['started_at'] ?? null),
                'lunch_start_at' => $this->normalizeTime($data['lunch_start_at'] ?? null),
                'lunch_end_at' => $this->normalizeTime($data['lunch_end_at'] ?? null),
                'ended_at' => $this->normalizeTime($data['ended_at'] ?? null),
                'crm_justification_id' => $data['crm_justification_id'] ?: null,
                'notes' => $data['notes'] ?? null,
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Expediente salvo com sucesso.',
            'worklog' => $worklog,
        ]);
    }

    public function saveActivity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'activity_date' => ['required', 'date'],
            'activity_time' => ['required', 'string', 'max:8'],
            'crm_contact_type_id' => ['required', 'integer', 'exists:crm_contact_types,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'advertiser_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'address_number' => ['nullable', 'string', 'max:30'],
            'address_complement' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'mobile' => ['nullable', 'string', 'max:40'],
            'contact_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:180'],
            'crm_segment_id' => ['required', 'integer', 'exists:crm_segments,id'],
            'client_on_air' => ['required', 'boolean'],
            'development' => ['required', 'string'],
            'crm_situation_id' => ['required', 'integer', 'exists:crm_situations,id'],
            'followup_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'followup_date' => ['nullable', 'date'],
            'deal_vehicle_ids' => ['nullable', 'array'],
            'deal_vehicle_ids.*' => ['integer'],
            'deal_value' => ['nullable', 'numeric', 'min:0'],
            'deal_start_date' => ['nullable', 'date'],
            'deal_end_type' => ['nullable', 'in:por_dia,indeterminada'],
            'deal_end_date' => ['nullable', 'date'],
            'complete_followup_id' => ['nullable', 'integer'],
        ]);

        $userId = $this->resolveTargetUserId($request);
        $situation = CrmSituation::findOrFail($data['crm_situation_id']);
        $actDate = Carbon::parse($data['activity_date']);

        $followupDays = null;
        $followupDate = null;
        if ($situation->requires_followup) {
            $followupDays = isset($data['followup_days']) && $data['followup_days'] !== ''
                ? (int) $data['followup_days']
                : null;
            if (! empty($data['followup_date'])) {
                $followupDate = Carbon::parse($data['followup_date'])->toDateString();
                if ($followupDays === null) {
                    $followupDays = max(0, (int) $actDate->diffInDays(Carbon::parse($followupDate), false));
                }
            } elseif ($followupDays !== null) {
                $followupDate = $actDate->copy()->addDays($followupDays)->toDateString();
            }
        }

        $dealVehicleIds = null;
        $dealValue = null;
        $dealStartDate = null;
        $dealEndType = null;
        $dealEndDate = null;
        if ($situation->is_closed_deal) {
            $dealVehicleIds = array_values(array_unique(array_map('intval', $data['deal_vehicle_ids'] ?? [])));
            $dealValue = isset($data['deal_value']) && $data['deal_value'] !== '' ? (float) $data['deal_value'] : null;
            $dealStartDate = ! empty($data['deal_start_date']) ? Carbon::parse($data['deal_start_date'])->toDateString() : null;
            $dealEndType = $data['deal_end_type'] ?? null;
            $dealEndDate = ($dealEndType === 'por_dia' && ! empty($data['deal_end_date']))
                ? Carbon::parse($data['deal_end_date'])->toDateString()
                : null;
        }

        $payload = [
            'user_id' => $userId,
            'client_id' => $data['client_id'] ?? null,
            'activity_date' => $actDate->toDateString(),
            'activity_time' => $this->normalizeTime($data['activity_time']) ?? now()->format('H:i:00'),
            'crm_contact_type_id' => $data['crm_contact_type_id'],
            'advertiser_name' => trim($data['advertiser_name']),
            'address' => $data['address'] ?? null,
            'address_number' => $data['address_number'] ?? null,
            'address_complement' => $data['address_complement'] ?? null,
            'phone' => trim($data['phone']),
            'mobile' => $data['mobile'] ?? null,
            'contact_name' => trim($data['contact_name']),
            'email' => $data['email'] ?? null,
            'crm_segment_id' => $data['crm_segment_id'],
            'client_on_air' => (bool) $data['client_on_air'],
            'development' => trim($data['development']),
            'crm_situation_id' => $situation->id,
            'followup_days' => $followupDays,
            'followup_date' => $followupDate,
            'deal_vehicle_ids' => $dealVehicleIds,
            'deal_value' => $dealValue,
            'deal_start_date' => $dealStartDate,
            'deal_end_type' => $dealEndType,
            'deal_end_date' => $dealEndDate,
        ];

        if (! empty($data['id'])) {
            $activity = CrmActivity::findOrFail($data['id']);
            if ((int) $activity->user_id !== (int) $request->user()->id && ! $this->isAdmin($request->user())) {
                abort(403, 'Sem permissão para editar esta atividade.');
            }
            $activity->update($payload);
        } else {
            $activity = CrmActivity::create($payload);
        }

        // Se este registro foi um retorno de uma atividade agendada, conclui o agendamento anterior
        if (! empty($data['complete_followup_id'])) {
            $orig = CrmActivity::find($data['complete_followup_id']);
            if ($orig && ((int) $orig->user_id === (int) $request->user()->id || $this->isAdmin($request->user()))) {
                $orig->update(['followup_completed_at' => now()]);
            }
        }

        $activity->load(['contactType:id,name', 'segment:id,name', 'situation:id,name,color,requires_followup,is_closed_deal']);

        return response()->json([
            'ok' => true,
            'message' => ! empty($data['id']) ? 'Registro atualizado com sucesso.' : 'Informação salva com sucesso.',
            'activity' => $this->serializeActivity($activity),
            'is_closed_deal' => (bool) $situation->is_closed_deal,
        ]);
    }

    public function deleteActivity(Request $request, CrmActivity $activity): JsonResponse
    {
        if ((int) $activity->user_id !== (int) $request->user()->id && ! $this->isAdmin($request->user())) {
            abort(403, 'Sem permissão para excluir este registro.');
        }

        $activity->delete();

        return response()->json(['ok' => true, 'message' => 'Registro excluído.']);
    }

    public function updateFollowup(Request $request, CrmActivity $activity): JsonResponse
    {
        if ((int) $activity->user_id !== (int) $request->user()->id && ! $this->isAdmin($request->user())) {
            abort(403, 'Sem permissão para alterar este retorno.');
        }

        $action = (string) $request->input('action', 'complete');
        if ($action === 'reschedule') {
            $request->validate(['followup_date' => ['required', 'date']]);
            $newDate = Carbon::parse($request->input('followup_date'))->toDateString();
            $activity->update([
                'followup_date' => $newDate,
                'followup_completed_at' => null,
            ]);
            return response()->json(['ok' => true, 'message' => 'Retorno reagendado para ' . Carbon::parse($newDate)->format('d/m/Y') . '.']);
        }

        $activity->update(['followup_completed_at' => now()]);
        return response()->json(['ok' => true, 'message' => 'Retorno marcado como concluído.']);
    }

    protected function getOnAirClientIds(int $month, int $year): array
    {
        if (! Schema::hasTable('insertion_orders')) {
            return [];
        }
        $clientCol = $this->pickColumn('insertion_orders', ['client_id']);
        if (! $clientCol) {
            return [];
        }

        $q = DB::table('insertion_orders')->whereNotNull($clientCol);
        $monthCol = $this->pickColumn('insertion_orders', ['month', 'reference_month', 'mes']);
        $yearCol = $this->pickColumn('insertion_orders', ['year', 'reference_year', 'ano']);
        $dateCol = $this->pickColumn('insertion_orders', ['issue_date', 'created_at']);

        if ($monthCol && $yearCol) {
            $q->where($monthCol, $month)->where($yearCol, $year);
        } elseif ($dateCol) {
            $q->whereMonth($dateCol, $month)->whereYear($dateCol, $year);
        }

        return $q->distinct()->pluck($clientCol)->map(fn ($id) => (int) $id)->all();
    }

    protected function getPiMonthlySales(int $userId, int $month, int $year, bool $goalOnly = false): array
    {
        if (! Schema::hasTable('insertion_orders')) {
            return ['total' => 0.0, 'rows' => []];
        }

        $userCol = $this->pickColumn('insertion_orders', ['user_id', 'executive_id', 'created_by']);
        $monthCol = $this->pickColumn('insertion_orders', ['month', 'reference_month', 'mes']);
        $yearCol = $this->pickColumn('insertion_orders', ['year', 'reference_year', 'ano']);
        $dateCol = $this->pickColumn('insertion_orders', ['issue_date', 'created_at']);
        $valCol = $this->pickColumn('insertion_orders', ['net_total', 'total_net', 'net_value', 'total_liquido', 'gross_total', 'total_value']);
        $numCol = $this->pickColumn('insertion_orders', ['number', 'pi_number', 'numero']);
        $campCol = $this->pickColumn('insertion_orders', ['campaign', 'campanha']);

        $q = DB::table('insertion_orders as io')
            ->leftJoin('clients as c', 'c.id', '=', 'io.client_id')
            ->leftJoin('vehicles as v', 'v.id', '=', 'io.vehicle_id');
        if (Schema::hasTable('invoicing_types') && in_array('invoicing_type_id', $this->tableColumns('insertion_orders'), true)) {
            $q->leftJoin('invoicing_types as it', 'it.id', '=', 'io.invoicing_type_id');
            if ($goalOnly) {
                $q->where(function ($sub) {
                    $sub->whereNull('io.invoicing_type_id')->orWhere('it.counts_for_goal', true);
                });
            }
        }

        if ($userCol) {
            $q->where("io.{$userCol}", $userId);
        }
        if ($monthCol && $yearCol) {
            $q->where("io.{$monthCol}", $month)->where("io.{$yearCol}", $year);
        } elseif ($dateCol) {
            $q->whereMonth("io.{$dateCol}", $month)->whereYear("io.{$dateCol}", $year);
        }

        $selects = ['io.id', 'c.name as client_name', 'v.name as vehicle_name'];
        $selects[] = $valCol ? "io.{$valCol} as amount" : DB::raw('0 as amount');
        $selects[] = $numCol ? "io.{$numCol} as pi_number" : DB::raw("'' as pi_number");
        $selects[] = $campCol ? "io.{$campCol} as campaign" : DB::raw("'' as campaign");
        $selects[] = $dateCol ? "io.{$dateCol} as ref_date" : DB::raw('io.created_at as ref_date');

        $rows = $q->select($selects)->orderByDesc('io.id')->get();
        $total = (float) $rows->sum(fn ($r) => (float) ($r->amount ?? 0));

        return ['total' => $total, 'rows' => $rows->all()];
    }

    protected function getExecutiveMonthlyTarget(int $userId, int $month, int $year): float
    {
        if (! Schema::hasTable('executive_targets')) {
            return 0.0;
        }

        $userCol = $this->pickColumn('executive_targets', ['user_id', 'executive_id']);
        $monthCol = $this->pickColumn('executive_targets', ['month', 'reference_month', 'mes']);
        $yearCol = $this->pickColumn('executive_targets', ['year', 'reference_year', 'ano']);
        $valCol = $this->pickColumn('executive_targets', ['target_amount', 'amount', 'target_value', 'value', 'goal', 'meta']);

        if (! $valCol) {
            return 0.0;
        }

        $q = DB::table('executive_targets');
        if ($userCol) {
            $q->where($userCol, $userId);
        }
        if ($monthCol && $yearCol) {
            $q->where($monthCol, $month)->where($yearCol, $year);
        }

        return (float) $q->sum($valCol);
    }

    protected function buildThermometer(int $userId, int $month, int $year): array
    {
        $piSales = $this->getPiMonthlySales($userId, $month, $year, true);
        $crmClosed = (float) CrmActivity::where('user_id', $userId)
            ->whereHas('situation', fn ($q) => $q->where('is_closed_deal', true))
            ->whereMonth('activity_date', $month)
            ->whereYear('activity_date', $year)
            ->sum('deal_value');

        $target = $this->getExecutiveMonthlyTarget($userId, $month, $year);
        $realized = $piSales['total'] > 0 ? $piSales['total'] : $crmClosed;
        $percent = $target > 0 ? round(($realized / $target) * 100, 1) : 0.0;

                $teamLock = null;
        if (Schema::hasColumn('users', 'manager_id') && Schema::hasColumn('users', 'require_team_goal')) {
            $targetUser = User::with(['subordinates' => fn ($q) => $q->where('is_active', true)->orderBy('name')])->find($userId);
            if ($targetUser && ($targetUser->require_team_goal || $targetUser->subordinates->isNotEmpty())) {
                $teamRealized = $realized;
                $teamTarget = $target;
                $withTarget = 0;
                $metCount = 0;
                $missing = [];
                foreach ($targetUser->subordinates as $sub) {
                    $subPi = $this->getPiMonthlySales((int) $sub->id, $month, $year, true);
                    $subT = $this->getExecutiveMonthlyTarget((int) $sub->id, $month, $year);
                    $teamRealized += $subPi['total'];
                    $teamTarget += $subT;
                    if ($subT > 0) {
                        $withTarget++;
                        if (round($subPi['total'], 2) >= round($subT, 2)) {
                            $metCount++;
                        } else {
                            $missing[] = $sub->name . ' (' . round(($subPi['total'] / $subT) * 100, 1) . '%)';
                        }
                    }
                }
                if ($targetUser->subordinates->isNotEmpty()) {
                    $realized = $teamRealized;
                    $target = $teamTarget;
                    $percent = $target > 0 ? round(($realized / $target) * 100, 1) : 0.0;
                    $ownOk = ($this->getExecutiveMonthlyTarget($userId, $month, $year) <= 0)
                        || (round($piSales['total'], 2) >= round($this->getExecutiveMonthlyTarget($userId, $month, $year), 2));
                    $allMet = ($withTarget === 0 || $metCount === $withTarget) && $ownOk;
                    $teamLock = [
                        'enabled' => (bool) $targetUser->require_team_goal,
                        'members_with_target' => $withTarget,
                        'members_met' => $metCount,
                        'all_met' => $allMet,
                        'missing' => $missing,
                    ];
                }
            }
        }

        return [
            'month' => $month,
            'year' => $year,
            'label' => sprintf('%02d/%04d', $month, $year),
            'pi_total' => round($piSales['total'], 2),
            'crm_closed_total' => round($crmClosed, 2),
            'realized' => round($realized, 2),
            'target' => round($target, 2),
            'percent' => $percent,
            'team_lock' => $teamLock,
        ];
    }

    public function reports(Request $request): JsonResponse
    {
        $userId = $this->resolveTargetUserId($request);
        $type = (string) $request->input('type', 'atividades');
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : now()->startOfMonth();
        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : now()->endOfMonth();
        $month = (int) ($request->input('month') ?: now()->month);
        $year = (int) ($request->input('year') ?: now()->year);
        $search = trim((string) $request->input('search', ''));

        $vehiclesMap = Vehicle::pluck('name', 'id')->all();

        switch ($type) {
            case 'agenda':
                $items = CrmActivity::with(['situation:id,name,color', 'contactType:id,name'])
                    ->where('user_id', $userId)
                    ->whereNotNull('followup_date')
                    ->whereNull('followup_completed_at')
                    ->orderBy('followup_date')
                    ->get();

                $todayStr = now()->toDateString();
                $rows = $items->map(function (CrmActivity $a) use ($todayStr) {
                    $fDate = $a->followup_date?->toDateString() ?? '';
                    $status = $fDate < $todayStr ? 'Vencido' : ($fDate === $todayStr ? 'Hoje' : 'Agendado');
                    return [
                        'data_retorno' => $a->followup_date?->format('d/m/Y') ?? '-',
                        'status' => $status,
                        'anunciante' => $a->advertiser_name,
                        'contato' => trim(($a->contact_name ?? '') . ' ' . ($a->phone ? "({$a->phone})" : '')),
                        'situacao' => $a->situation?->name ?? '-',
                        'desenvolvimento' => $a->development,
                    ];
                })->values()->all();

                return response()->json([
                    'title' => 'Agenda de Contatos e Retornos',
                    'subtitle' => 'Todos os retornos e reuniões pendentes em aberto',
                    'columns' => ['Data Retorno', 'Status', 'Anunciante', 'Contato / Fone', 'Situação', 'Observações'],
                    'keys' => ['data_retorno', 'status', 'anunciante', 'contato', 'situacao', 'desenvolvimento'],
                    'rows' => $rows,
                    'summary' => sprintf('%d retorno(s) pendente(s)', count($rows)),
                ]);

            case 'negocio_fechado':
                $items = CrmActivity::with(['contactType:id,name', 'segment:id,name'])
                    ->where('user_id', $userId)
                    ->whereHas('situation', fn ($q) => $q->where('is_closed_deal', true))
                    ->whereBetween('activity_date', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orderByDesc('activity_date')
                    ->get();

                $total = 0.0;
                $rows = $items->map(function (CrmActivity $a) use ($vehiclesMap, &$total) {
                    $val = (float) ($a->deal_value ?? 0);
                    $total += $val;
                    $vNames = collect(is_array($a->deal_vehicle_ids) ? $a->deal_vehicle_ids : [])
                        ->map(fn ($id) => $vehiclesMap[$id] ?? "#{$id}")
                        ->implode(', ');
                    $termino = $a->deal_end_type === 'indeterminada'
                        ? 'Indeterminada'
                        : ($a->deal_end_date?->format('d/m/Y') ?? '-');

                    return [
                        'data' => $a->activity_date?->format('d/m/Y') ?? '-',
                        'anunciante' => $a->advertiser_name,
                        'veiculos' => $vNames ?: '-',
                        'inicio' => $a->deal_start_date?->format('d/m/Y') ?? '-',
                        'termino' => $termino,
                        'valor' => 'R$ ' . number_format($val, 2, ',', '.'),
                    ];
                })->values()->all();

                return response()->json([
                    'title' => 'Relatório de Negócios Fechados',
                    'subtitle' => $startDate->format('d/m/Y') . ' até ' . $endDate->format('d/m/Y'),
                    'columns' => ['Data', 'Anunciante', 'Veículos', 'Início', 'Término', 'Valor'],
                    'keys' => ['data', 'anunciante', 'veiculos', 'inicio', 'termino', 'valor'],
                    'rows' => $rows,
                    'summary' => sprintf('%d negócio(s) • Total: R$ %s', count($rows), number_format($total, 2, ',', '.')),
                ]);

            case 'expediente':
                $items = CrmWorklog::with('justification:id,name')
                    ->where('user_id', $userId)
                    ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orderByDesc('work_date')
                    ->get();

                $rows = $items->map(function (CrmWorklog $w) {
                    return [
                        'data' => $w->work_date?->format('d/m/Y') ?? '-',
                        'inicio' => $w->started_at ? substr($w->started_at, 0, 5) : '-',
                        'almoco_ini' => $w->lunch_start_at ? substr($w->lunch_start_at, 0, 5) : '-',
                        'almoco_fim' => $w->lunch_end_at ? substr($w->lunch_end_at, 0, 5) : '-',
                        'fim' => $w->ended_at ? substr($w->ended_at, 0, 5) : '-',
                        'justificativa' => $w->justification?->name ?? '-',
                    ];
                })->values()->all();

                return response()->json([
                    'title' => 'Relatório de Controle de Expediente',
                    'subtitle' => $startDate->format('d/m/Y') . ' até ' . $endDate->format('d/m/Y'),
                    'columns' => ['Data', 'Início', 'Saída Almoço', 'Volta Almoço', 'Término', 'Justificativa'],
                    'keys' => ['data', 'inicio', 'almoco_ini', 'almoco_fim', 'fim', 'justificativa'],
                    'rows' => $rows,
                    'summary' => sprintf('%d dia(s) registrado(s)', count($rows)),
                ]);

            case 'contatos_cliente':
                $q = CrmActivity::with(['contactType:id,name', 'situation:id,name', 'segment:id,name'])
                    ->where('user_id', $userId)
                    ->orderByDesc('activity_date')
                    ->orderByDesc('activity_time');

                if ($search !== '') {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('advertiser_name', 'like', "%{$search}%")
                            ->orWhere('contact_name', 'like', "%{$search}%");
                    });
                }

                $items = $q->limit(200)->get();
                $rows = $items->map(fn (CrmActivity $a) => [
                    'data' => ($a->activity_date?->format('d/m/Y') ?? '-') . ' ' . ($a->activity_time ? substr($a->activity_time, 0, 5) : ''),
                    'anunciante' => $a->advertiser_name,
                    'tipo' => $a->contactType?->name ?? '-',
                    'contato' => $a->contact_name ?? '-',
                    'situacao' => $a->situation?->name ?? '-',
                    'desenvolvimento' => $a->development,
                ])->values()->all();

                return response()->json([
                    'title' => 'Relatório de Contatos por Cliente',
                    'subtitle' => $search !== '' ? "Filtro: \"{$search}\"" : 'Últimos 200 contatos registrados (use o campo de busca para filtrar um cliente)',
                    'columns' => ['Data/Hora', 'Anunciante', 'Tipo', 'Contato', 'Situação', 'Desenvolvimento'],
                    'keys' => ['data', 'anunciante', 'tipo', 'contato', 'situacao', 'desenvolvimento'],
                    'rows' => $rows,
                    'summary' => sprintf('%d contato(s) encontrado(s)', count($rows)),
                ]);

            case 'vendas_mensal':
                $pi = $this->getPiMonthlySales($userId, $month, $year);
                $rows = [];
                foreach ($pi['rows'] as $r) {
                    $rows[] = [
                        'origem' => 'PI ' . ($r->pi_number ?: '#' . $r->id),
                        'anunciante' => $r->client_name ?: '-',
                        'veiculo' => $r->vehicle_name ?: '-',
                        'referencia' => $r->campaign ?: sprintf('%02d/%04d', $month, $year),
                        'valor' => 'R$ ' . number_format((float) $r->amount, 2, ',', '.'),
                    ];
                }
                $crmDeals = CrmActivity::where('user_id', $userId)
                    ->whereHas('situation', fn ($q) => $q->where('is_closed_deal', true))
                    ->whereMonth('activity_date', $month)
                    ->whereYear('activity_date', $year)
                    ->get();
                $crmSum = 0.0;
                foreach ($crmDeals as $d) {
                    $val = (float) ($d->deal_value ?? 0);
                    $crmSum += $val;
                    $vNames = collect(is_array($d->deal_vehicle_ids) ? $d->deal_vehicle_ids : [])
                        ->map(fn ($id) => $vehiclesMap[$id] ?? "#{$id}")
                        ->implode(', ');
                    $rows[] = [
                        'origem' => 'CRM Fechado',
                        'anunciante' => $d->advertiser_name,
                        'veiculo' => $vNames ?: '-',
                        'referencia' => $d->activity_date?->format('d/m/Y') ?? '-',
                        'valor' => 'R$ ' . number_format($val, 2, ',', '.'),
                    ];
                }

                return response()->json([
                    'title' => sprintf('Relatório de Vendas Mensal (%02d/%04d)', $month, $year),
                    'subtitle' => 'PIs registradas no Portal + Negócios Fechados no CRM no período',
                    'columns' => ['Origem', 'Anunciante / Cliente', 'Veículo(s)', 'Campanha / Data', 'Valor'],
                    'keys' => ['origem', 'anunciante', 'veiculo', 'referencia', 'valor'],
                    'rows' => $rows,
                    'summary' => sprintf(
                        'PIs: R$ %s • CRM Fechados: R$ %s',
                        number_format($pi['total'], 2, ',', '.'),
                        number_format($crmSum, 2, ',', '.')
                    ),
                ]);

            case 'vendas_agrupado':
                $pi = $this->getPiMonthlySales($userId, $month, $year);
                $grouped = [];
                foreach ($pi['rows'] as $r) {
                    $key = $r->client_name ?: 'Sem Cliente';
                    if (! isset($grouped[$key])) {
                        $grouped[$key] = ['anunciante' => $key, 'qtd' => 0, 'total' => 0.0];
                    }
                    $grouped[$key]['qtd']++;
                    $grouped[$key]['total'] += (float) ($r->amount ?? 0);
                }
                uasort($grouped, fn ($a, $b) => $b['total'] <=> $a['total']);
                $grandTotal = array_sum(array_column($grouped, 'total'));
                $rows = array_values(array_map(fn ($g) => [
                    'anunciante' => $g['anunciante'],
                    'qtd' => (string) $g['qtd'],
                    'total' => 'R$ ' . number_format($g['total'], 2, ',', '.'),
                ], $grouped));

                return response()->json([
                    'title' => sprintf('Vendas Mensais Agrupadas por Cliente (%02d/%04d)', $month, $year),
                    'subtitle' => 'Consolidado de PIs por anunciante',
                    'columns' => ['Anunciante / Cliente', 'Qtd. PIs', 'Total Consolidado'],
                    'keys' => ['anunciante', 'qtd', 'total'],
                    'rows' => $rows,
                    'summary' => sprintf('%d cliente(s) • Total: R$ %s', count($rows), number_format($grandTotal, 2, ',', '.')),
                ]);

            case 'ultimos_12_meses':
                $rows = [];
                $sumPi = 0.0;
                $sumCrm = 0.0;
                for ($i = 11; $i >= 0; $i--) {
                    $ref = now()->startOfMonth()->subMonths($i);
                    $pi = $this->getPiMonthlySales($userId, (int) $ref->month, (int) $ref->year);
                    $crmVal = (float) CrmActivity::where('user_id', $userId)
                        ->whereHas('situation', fn ($q) => $q->where('is_closed_deal', true))
                        ->whereMonth('activity_date', $ref->month)
                        ->whereYear('activity_date', $ref->year)
                        ->sum('deal_value');
                    $meta = $this->getExecutiveMonthlyTarget($userId, (int) $ref->month, (int) $ref->year);
                    $sumPi += $pi['total'];
                    $sumCrm += $crmVal;
                    $rows[] = [
                        'competencia' => $ref->format('m/Y'),
                        'pis' => 'R$ ' . number_format($pi['total'], 2, ',', '.'),
                        'crm' => 'R$ ' . number_format($crmVal, 2, ',', '.'),
                        'meta' => $meta > 0 ? 'R$ ' . number_format($meta, 2, ',', '.') : '-',
                        'atingido' => $meta > 0 ? number_format(($pi['total'] / $meta) * 100, 1, ',', '.') . '%' : '-',
                    ];
                }

                return response()->json([
                    'title' => 'Vendas — Últimos 12 Meses',
                    'subtitle' => 'Evolução mensal de PIs, fechamentos CRM e metas',
                    'columns' => ['Mês/Ano', 'Total PIs', 'CRM Fechado', 'Meta', '% Atingido'],
                    'keys' => ['competencia', 'pis', 'crm', 'meta', 'atingido'],
                    'rows' => $rows,
                    'summary' => sprintf('Acumulado 12m — PIs: R$ %s • CRM: R$ %s', number_format($sumPi, 2, ',', '.'), number_format($sumCrm, 2, ',', '.')),
                ]);

            case 'proximos_6_meses':
                $rows = [];
                $sumPi = 0.0;
                for ($i = 0; $i < 6; $i++) {
                    $ref = now()->startOfMonth()->addMonths($i);
                    $pi = $this->getPiMonthlySales($userId, (int) $ref->month, (int) $ref->year);
                    $activeCrm = (float) CrmActivity::where('user_id', $userId)
                        ->whereHas('situation', fn ($q) => $q->where('is_closed_deal', true))
                        ->where(function ($q) use ($ref) {
                            $q->where('deal_end_type', 'indeterminada')
                              ->orWhereDate('deal_end_date', '>=', $ref->toDateString());
                        })
                        ->where(function ($q) use ($ref) {
                            $q->whereNull('deal_start_date')
                              ->orWhereDate('deal_start_date', '<=', $ref->copy()->endOfMonth()->toDateString());
                        })
                        ->sum('deal_value');
                    $meta = $this->getExecutiveMonthlyTarget($userId, (int) $ref->month, (int) $ref->year);
                    $sumPi += $pi['total'];
                    $rows[] = [
                        'competencia' => $ref->format('m/Y'),
                        'pis' => 'R$ ' . number_format($pi['total'], 2, ',', '.'),
                        'crm_carteira' => 'R$ ' . number_format($activeCrm, 2, ',', '.'),
                        'meta' => $meta > 0 ? 'R$ ' . number_format($meta, 2, ',', '.') : '-',
                    ];
                }

                return response()->json([
                    'title' => 'Projeção de Vendas — Próximos 6 Meses',
                    'subtitle' => 'PIs já lançadas para meses futuros e contratos recorrentes/ativos do CRM',
                    'columns' => ['Mês/Ano', 'PIs Lançadas', 'Contratos CRM Ativos', 'Meta'],
                    'keys' => ['competencia', 'pis', 'crm_carteira', 'meta'],
                    'rows' => $rows,
                    'summary' => sprintf('PIs já programadas (6m): R$ %s', number_format($sumPi, 2, ',', '.')),
                ]);

            case 'atividades':
            default:
                $items = CrmActivity::with(['contactType:id,name', 'segment:id,name', 'situation:id,name'])
                    ->where('user_id', $userId)
                    ->whereBetween('activity_date', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orderByDesc('activity_date')
                    ->orderByDesc('activity_time')
                    ->get();

                $rows = $items->map(fn (CrmActivity $a) => [
                    'data' => ($a->activity_date?->format('d/m/Y') ?? '-') . ' ' . ($a->activity_time ? substr($a->activity_time, 0, 5) : ''),
                    'tipo' => $a->contactType?->name ?? '-',
                    'anunciante' => $a->advertiser_name,
                    'segmento' => $a->segment?->name ?? '-',
                    'contato' => $a->contact_name ?? '-',
                    'situacao' => $a->situation?->name ?? '-',
                    'no_ar' => $a->client_on_air ? 'Sim' : 'Não',
                ])->values()->all();

                return response()->json([
                    'title' => 'Relatório de Atividades por Período',
                    'subtitle' => $startDate->format('d/m/Y') . ' até ' . $endDate->format('d/m/Y'),
                    'columns' => ['Data/Hora', 'Tipo', 'Anunciante', 'Segmento', 'Contato', 'Situação', 'No Ar?'],
                    'keys' => ['data', 'tipo', 'anunciante', 'segmento', 'contato', 'situacao', 'no_ar'],
                    'rows' => $rows,
                    'summary' => sprintf('%d atividade(s) no período', count($rows)),
                ]);
        }
    }
}