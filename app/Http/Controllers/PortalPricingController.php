<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Client;
use App\Models\ModuleSetting;
use App\Models\PriceTable;
use App\Models\PriceTableEntry;
use App\Models\PlanAllocation;
use App\Models\PricingPlan;
use App\Services\PricingAllocationSyncService;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PricingExcelBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalPricingController extends Controller
{
    private function authorizeAccess(?User $user): void
    {
        abort_unless($user && $user->canAccessPlanning(), 403);
        abort_unless(
            ModuleSetting::isEnabled('module_planning', true) && ModuleSetting::isEnabled('portal_planning_pricing', true),
            403
        );
    }

    private function canManageAll(User $user): bool
    {
        return (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || (method_exists($user, 'isAdminOrManager') && $user->isAdminOrManager())
            || (method_exists($user, 'isPlanningAdmin') && $user->isPlanningAdmin());
    }

    private function authorizePlanOwner(User $user, PricingPlan $plan): void
    {
        if (! $this->canManageAll($user) && (int) $plan->created_by !== (int) $user->id && (int) $plan->executive_id !== (int) $user->id) {
            abort(403);
        }
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeAccess($user);

        return view('portal.planning-pricing', [
            'user' => $user,
            'initialPlanId' => $request->query('plano'),
            'activeSection' => 'precificacao',
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAccess($user);

        $vehicles = Vehicle::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sigla', 'group_name']);
        $priceTables = PriceTable::with([
            'vehicle:id,name,sigla,group_name',
            'entries' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
            'entries.vehicle:id,name,sigla,group_name',
            'conversions',
        ])->where('is_active', true)->orderBy('title')->get();

        $clients = Client::orderBy('name')->get(['id', 'name', 'trade_name']);
        $agencies = Agency::orderBy('name')->get(['id', 'name', 'default_commission_percent']);
        $executives = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);

        $plansQ = PricingPlan::with(['client:id,name,trade_name', 'agency:id,name', 'executive:id,name'])
            ->orderByDesc('updated_at');

        if (! $this->canManageAll($user)) {
            $plansQ->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('executive_id', $user->id));
        }

                $allocsQ = PlanAllocation::with(['client:id,name,trade_name', 'items.vehicle:id,name,sigla'])
            ->orderByDesc('id');
        if (! $this->canManageAll($user)) {
            $allocsQ->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('executive_id', $user->id));
        }

        return response()->json([
            'currentUserId' => $user->id,
            'vehicles' => $vehicles,
            'priceTables' => $priceTables,
            'entryTypes' => PriceTableEntry::entryTypeOptions(),
            'defaultConversions' => PriceTable::defaultConversions(),
            'clients' => $clients,
            'agencies' => $agencies,
            'executives' => $executives,
            'plans' => $plansQ->limit(100)->get(),
            'allocations' => $allocsQ->limit(100)->get(),
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAccess($user);

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'agency_id' => ['nullable', 'integer', 'exists:agencies,id'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'executive_id' => ['nullable', 'integer', 'exists:users,id'],
            'billing_mode' => ['nullable', 'in:direct,agency'],
            'period_label' => ['nullable', 'string', 'max:120'],
            'valid_until' => ['nullable', 'date'],
            'payment_terms' => ['nullable', 'string', 'max:150'],
            'global_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'agency_commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'round_totals' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['nullable', 'array'],
        ]);

        if (! empty($data['id'])) {
            $plan = PricingPlan::findOrFail((int) $data['id']);
            $this->authorizePlanOwner($user, $plan);
        } else {
            $plan = new PricingPlan();
            $plan->created_by = $user->id;
        }

        $items = PricingPlan::normalizeItems($data['items'] ?? []);
        $gDisc = (float) ($data['global_discount_percent'] ?? 0);
        $mode = ($data['billing_mode'] ?? 'direct') === 'agency' ? 'agency' : 'direct';
        $comm = (float) ($data['agency_commission_percent'] ?? ($mode === 'agency' ? 20 : 0));
        $round = (bool) ($data['round_totals'] ?? false);

        $summary = PricingPlan::computeSummary($items, $gDisc, $comm, $round);

        $plan->fill([
            'title' => trim($data['title']),
            'client_id' => $data['client_id'] ?? null,
            'client_name' => $data['client_name'] ?? null,
            'agency_id' => $data['agency_id'] ?? null,
            'agency_name' => $data['agency_name'] ?? null,
            'executive_id' => $data['executive_id'] ?? $user->id,
            'billing_mode' => $mode,
            'period_label' => $data['period_label'] ?? null,
            'valid_until' => $data['valid_until'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'global_discount_percent' => $gDisc,
            'agency_commission_percent' => $comm,
            'round_totals' => $round,
            'notes' => $data['notes'] ?? null,
            'items' => $items,
            'subtotal_table' => $summary['subtotal_table'],
            'subtotal_after_item_discount' => $summary['subtotal_after_item_discount'],
            'total_gross' => $summary['total_gross'],
            'total_commission' => $summary['total_commission'],
            'total_net' => $summary['total_net'],
        ]);
        $plan->save();
        $plan->load(['client:id,name,trade_name', 'agency:id,name', 'executive:id,name']);

        return response()->json(['plan' => $plan]);
    }

    public function destroy(Request $request, PricingPlan $pricingPlan): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAccess($user);
        $this->authorizePlanOwner($user, $pricingPlan);
        $pricingPlan->delete();

        return response()->json(['ok' => true]);
    }

    public function exportExcel(Request $request, PricingPlan $pricingPlan, PricingExcelBuilder $builder): Response
    {
        $user = $request->user();
        $this->authorizeAccess($user);
        $this->authorizePlanOwner($user, $pricingPlan);

        $pricingPlan->load(['client', 'agency', 'executive']);
        $bin = $builder->build($pricingPlan);
        $slug = Str::slug($pricingPlan->title ?: 'plano', '-') ?: 'plano';
        $filename = "precificacao-{$slug}-" . now()->format('Y-m-d') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response($bin, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($bin),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function syncToAllocation(Request $request, PricingPlan $pricingPlan, PricingAllocationSyncService $sync): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAccess($user);
        $this->authorizePlanOwner($user, $pricingPlan);

        $mode = (string) $request->input('mode', 'auto');
        $existing = PlanAllocation::where('pricing_plan_id', $pricingPlan->id)->latest('id')->first();

        if ($mode === 'check') {
            return response()->json([
                'ok' => true,
                'linked' => (bool) $existing,
                'allocation_id' => $existing?->id,
                'allocation_code' => $existing?->code,
                'url' => $existing ? route('portal.allocations.index', ['open' => $existing->id]) : null,
            ]);
        }

        try {
            $res = $sync->syncToAllocation($pricingPlan, $user, $mode === 'create');
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $alloc = $res['allocation'];

        return response()->json([
            'ok' => true,
            'action' => $res['action'],
            'allocation_id' => $alloc->id,
            'allocation_code' => $alloc->code,
            'url' => route('portal.allocations.index', ['open' => $alloc->id]),
        ]);
    }
}
