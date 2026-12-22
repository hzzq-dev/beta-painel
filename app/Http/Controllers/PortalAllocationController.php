<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Client;
use App\Models\InsertionOrder;
use App\Models\InvoicingType;
use App\Models\PlanAllocation;
use App\Models\PricingPlan;
use App\Services\PricingAllocationSyncService;
use App\Models\PlanProduct;
use App\Models\PlanProposal;
use App\Models\PriceTable;
use App\Models\PriceTableEntry;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Planning\AllocationDocumentsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalAllocationController extends Controller
{
    private function authorizePortalAllocation(?User $user): void
    {
        abort_unless(
            $user && ($user->canAccessCommercial() || $user->canAccessPlanning() || $user->canAccessCrm()),
            403
        );
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizePortalAllocation($user);

        return view('portal.allocations', [
            'user' => $user,
            'isAdmin' => $user->isAdminOrManager(),
            'initialAllocationId' => $request->query('rateio'),
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizePortalAllocation($user);

        $vehicles = Vehicle::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sigla', 'group_name']);

        $priceTables = PriceTable::with([
            'vehicle:id,name,sigla',
            'entries' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
            'entries.vehicle:id,name,sigla',
            'conversions',
        ])
            ->where('is_active', true)
            ->orderBy('title')
            ->get();

        $products = PlanProduct::with(['vehicle:id,name,sigla', 'items.vehicle:id,name,sigla'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $clients = Client::orderBy('name')->get(['id', 'name', 'trade_name']);
        $agencies = Agency::orderBy('name')->get(['id', 'name', 'default_commission_percent']);
        $executives = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);

        $proposalsQuery = PlanProposal::with([
            'client:id,name,trade_name',
            'agency:id,name',
            'executive:id,name',
            'products.vehicle:id,name,sigla',
            'products.items.vehicle:id,name,sigla',
            'products.modifiers',
        ])->orderByDesc('id');

        if (! $user->isAdminOrManager() && ! $user->isPlanningAdmin()) {
            $proposalsQuery->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('executive_id', $user->id);
            });
        }

        $proposals = $proposalsQuery->limit(60)->get();

        $allocationsQuery = PlanAllocation::with([
            'client:id,name,trade_name',
            'agency:id,name',
            'executive:id,name',
            'items.vehicle:id,name,sigla',
        ])->orderByDesc('id');

        if (! $user->isAdminOrManager() && ! $user->isPlanningAdmin()) {
            $allocationsQuery->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('executive_id', $user->id);
            });
        }

        $allocations = $allocationsQuery->limit(100)->get();

                $pricingPlansQ = PricingPlan::with(['client:id,name,trade_name'])->orderByDesc('updated_at');
        if (! $user->isAdminOrManager() && ! $user->isPlanningAdmin()) {
            $pricingPlansQ->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('executive_id', $user->id);
            });
        }
        $pricingPlans = $pricingPlansQ->limit(100)->get();

        return response()->json([
            'vehicles' => $vehicles,
            'priceTables' => $priceTables,
            'entryTypes' => PriceTableEntry::entryTypeOptions(),
            'defaultConversions' => PriceTable::defaultConversions(),
            'products' => $products,
            'clients' => $clients,
            'agencies' => $agencies,
            'executives' => $executives,
            'proposals' => $proposals,
            'allocations' => $allocations,
            'pricingPlans' => $pricingPlans,
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizePortalAllocation($user);

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'campaign_name' => ['nullable', 'string', 'max:255'],
            'pi_numbers' => ['nullable', 'string', 'max:120'],
            'client_id' => ['nullable', 'integer'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'agency_id' => ['nullable', 'integer'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'executive_id' => ['nullable', 'integer'],
            'plan_proposal_id' => ['nullable', 'integer'],
            'billing_type' => ['required', 'in:direct,agency'],
            'period_label' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'memo_from' => ['nullable', 'string', 'max:160'],
            'memo_from_role' => ['nullable', 'string', 'max:120'],
            'memo_to' => ['nullable', 'string'],
            'periods' => ['nullable', 'array'],
            'plan_description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'allocation_mode' => ['required', 'in:proportional,manual'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'agency_commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'deduct_agency_commission' => ['nullable', 'boolean'],
            'extra_deduction_value' => ['nullable', 'numeric', 'min:0'],
            'extra_deduction_label' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:draft,approved,converted'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.period_index' => ['nullable', 'integer', 'min:0'],
            'items.*.period_label' => ['nullable', 'string', 'max:120'],
            'items.*.vehicle_id' => ['nullable', 'integer'],
            'items.*.vehicle_name' => ['nullable', 'string', 'max:255'],
            'items.*.price_table_id' => ['nullable', 'integer'],
            'items.*.price_table_entry_id' => ['nullable', 'integer'],
            'items.*.commercial_format_id' => ['nullable', 'integer'],
            'items.*.entry_type' => ['nullable', 'string', 'max:60'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.format_label' => ['nullable', 'string', 'max:120'],
            'items.*.duration_label' => ['nullable', 'string', 'max:40'],
            'items.*.conversion_multiplier' => ['nullable', 'numeric', 'min:0'],
            'items.*.frequency_schedule' => ['nullable', 'string', 'max:160'],
            'items.*.delivery_summary' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.table_unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.share_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.net_total' => ['nullable', 'numeric', 'min:0'],
            'items.*.is_locked' => ['nullable', 'boolean'],
        ]);

        $allocation = DB::transaction(function () use ($data, $user) {
            $year = (int) now()->year;
            $allocation = ! empty($data['id'])
                ? PlanAllocation::findOrFail($data['id'])
                : new PlanAllocation();

            if (! $allocation->exists) {
                $seq = (int) PlanAllocation::withTrashed()->where('reference_year', $year)->max('sequential_number') + 1;
                $allocation->sequential_number = $seq;
                $allocation->reference_year = $year;
                $allocation->code = 'RAT-' . $year . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $allocation->created_by = $user->id;
            }

            $vehiclesMap = Vehicle::pluck('name', 'id');

            $periodsInput = is_array($data['periods'] ?? null) && count($data['periods']) > 0
                ? array_values($data['periods'])
                : [[
                    'label' => $data['period_label'] ?: 'COMPETÊNCIA ÚNICA',
                    'date_range' => $data['period_label'] ?: '',
                    'start_date' => $data['start_date'] ?? null,
                    'end_date' => $data['end_date'] ?? null,
                    'gross_total' => 0,
                    'discount_percent' => (float) ($data['discount_percent'] ?? 0),
                    'net_total' => 0,
                ]];

            $normalizedItems = [];
            $tableGrossTotal = 0.0;
            $grossTotal = 0.0;

            foreach ($data['items'] as $idx => $raw) {
                $pIdx = max(0, min(count($periodsInput) - 1, (int) ($raw['period_index'] ?? 0)));
                $qty = max(0.01, (float) ($raw['quantity'] ?? 1));
                $mult = max(0.0, (float) ($raw['conversion_multiplier'] ?? 1));
                if ($mult <= 0) {
                    $mult = 1.0;
                }
                $tableUnit = round((float) ($raw['table_unit_price'] ?? $raw['unit_price'] ?? 0), 2);
                $unit = round((float) ($raw['unit_price'] ?? 0), 2);
                $itemTableGross = round($qty * round($tableUnit * $mult, 2), 2);
                $itemGross = round($qty * $unit, 2);

                $tableGrossTotal += $itemTableGross;
                $grossTotal += $itemGross;

                $vId = ! empty($raw['vehicle_id']) ? (int) $raw['vehicle_id'] : null;
                $vName = trim((string) ($raw['vehicle_name'] ?? ''));
                if ($vName === '' && $vId && isset($vehiclesMap[$vId])) {
                    $vName = $vehiclesMap[$vId];
                }

                $normalizedItems[] = [
                    'period_index' => $pIdx,
                    'period_label' => $periodsInput[$pIdx]['label'] ?? null,
                    'vehicle_id' => $vId,
                    'vehicle_name' => $vName ?: 'Geral / Multi-veículo',
                    'price_table_id' => $raw['price_table_id'] ?? null,
                    'price_table_entry_id' => $raw['price_table_entry_id'] ?? null,
                    'commercial_format_id' => $raw['commercial_format_id'] ?? null,
                    'entry_type' => $raw['entry_type'] ?? null,
                    'item_name' => $raw['item_name'],
                    'format_label' => $raw['format_label'] ?? null,
                    'duration_label' => $raw['duration_label'] ?? null,
                    'conversion_multiplier' => $mult,
                    'frequency_schedule' => $raw['frequency_schedule'] ?? null,
                    'delivery_summary' => $raw['delivery_summary'] ?? null,
                    'description' => $raw['description'] ?? null,
                    'quantity' => $qty,
                    'table_unit_price' => $tableUnit,
                    'unit_price' => $unit,
                    'gross_total' => $itemGross,
                    'share_percent' => (float) ($raw['share_percent'] ?? 0),
                    'net_total' => round((float) ($raw['net_total'] ?? 0), 2),
                    'is_locked' => (bool) ($raw['is_locked'] ?? false),
                    'sort_order' => $idx + 1,
                ];
            }

            $tableGrossTotal = round($tableGrossTotal, 2);
            $grossTotal = round($grossTotal, 2);
            $isAgency = ($data['billing_type'] ?? 'direct') === 'agency';
            $bvPct = $isAgency ? round((float) ($data['agency_commission_percent'] ?? 0), 4) : 0.0;
            $deductBv = $isAgency && (bool) ($data['deduct_agency_commission'] ?? false);
            $extraDed = round((float) ($data['extra_deduction_value'] ?? 0), 2);

            // Calcula e rateia cada período proporcionalmente à Participação Tabela (Valor Tabela × QTD)
            $normalizedPeriods = [];
            $sumPeriodsGross = 0.0;
            $sumPeriodsNet = 0.0;

            foreach ($periodsInput as $pIdx => $per) {
                $pIndices = [];
                $pTableSum = 0.0;
                $pItemsGross = 0.0;
                foreach ($normalizedItems as $iIdx => $it) {
                    if ($it['period_index'] === $pIdx) {
                        $pIndices[] = $iIdx;
                        $pTableSum += round((float) $it['quantity'] * round((float) $it['table_unit_price'] * (float) $it['conversion_multiplier'], 2), 2);
                        $pItemsGross += (float) $it['gross_total'];
                    }
                }

                $pGross = round((float) ($per['gross_total'] ?? 0) > 0 ? (float) $per['gross_total'] : $pItemsGross, 2);
                $pDiscPct = round((float) ($per['discount_percent'] ?? $data['discount_percent'] ?? 0), 4);
                $pNet = round((float) ($per['net_total'] ?? 0), 2);
                if ($pNet <= 0 && $pGross > 0) {
                    $pNet = round($pGross * (1 - $pDiscPct / 100), 2);
                }

                $sumPeriodsGross += $pGross;
                $sumPeriodsNet += $pNet;

                $normalizedPeriods[] = [
                    'label' => trim((string) ($per['label'] ?? ('Período ' . ($pIdx + 1)))),
                    'date_range' => trim((string) ($per['date_range'] ?? '')),
                    'start_date' => $per['start_date'] ?? null,
                    'end_date' => $per['end_date'] ?? null,
                    'gross_total' => $pGross,
                    'discount_percent' => $pDiscPct,
                    'net_total' => $pNet,
                ];

                if (($data['allocation_mode'] ?? 'proportional') === 'proportional' && count($pIndices) > 0) {
                    $allocNet = 0.0;
                    $allocPct = 0.0;
                    $lastIdx = end($pIndices);
                    foreach ($pIndices as $iIdx) {
                        $w = round((float) $normalizedItems[$iIdx]['quantity'] * round((float) $normalizedItems[$iIdx]['table_unit_price'] * (float) $normalizedItems[$iIdx]['conversion_multiplier'], 2), 2);
                        if ($w > 0) {
                            $lastIdx = $iIdx;
                        }
                    }

                    foreach ($pIndices as $iIdx) {
                        $w = round((float) $normalizedItems[$iIdx]['quantity'] * round((float) $normalizedItems[$iIdx]['table_unit_price'] * (float) $normalizedItems[$iIdx]['conversion_multiplier'], 2), 2);
                        if ($pTableSum <= 0) {
                            $share = round(100 / count($pIndices), 4);
                            $itemNet = $iIdx === $lastIdx
                                ? round(max(0, $pNet - $allocNet), 2)
                                : round($pNet / count($pIndices), 2);
                        } elseif ($w <= 0) {
                            $share = 0.0;
                            $itemNet = 0.0;
                        } elseif ($iIdx === $lastIdx) {
                            $share = round(max(0, 100 - $allocPct), 4);
                            $itemNet = round(max(0, $pNet - $allocNet), 2);
                        } else {
                            $ratio = $w / $pTableSum;
                            $share = round($ratio * 100, 4);
                            $itemNet = round($pNet * $ratio, 2);
                        }
                        $allocPct += $share;
                        $allocNet += $itemNet;
                        $normalizedItems[$iIdx]['share_percent'] = $share;
                        $normalizedItems[$iIdx]['net_total'] = $itemNet;
                    }
                }
            }

            $effectiveGross = round($sumPeriodsGross > 0 ? $sumPeriodsGross : $grossTotal, 2);
            $effectiveNet = round(max(0, $sumPeriodsNet - $extraDed), 2);
            $discVal = round(max(0, $effectiveGross - $sumPeriodsNet), 2);
            $discPct = $effectiveGross > 0 ? round(($discVal / $effectiveGross) * 100, 4) : 0.0;
            $bvVal = $isAgency ? round($effectiveNet * ($bvPct / 100), 2) : 0.0;
            if ($deductBv) {
                $effectiveNet = round(max(0, $effectiveNet - $bvVal), 2);
            }

            $status = $data['status'] ?? ($allocation->status ?: 'draft');
            if ($status === 'approved' && ! $allocation->approved_at) {
                $allocation->approved_at = now();
            }

            $allocation->fill([
                'title' => $data['title'],
                'campaign_name' => $data['campaign_name'] ?? null,
                'pi_numbers' => $data['pi_numbers'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'client_name' => $data['client_name'] ?? null,
                'agency_id' => $isAgency ? ($data['agency_id'] ?? null) : null,
                'agency_name' => $isAgency ? ($data['agency_name'] ?? null) : null,
                'executive_id' => $data['executive_id'] ?? $user->id,
                'plan_proposal_id' => $data['plan_proposal_id'] ?? null,
                'billing_type' => $isAgency ? 'agency' : 'direct',
                'period_label' => $data['period_label'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? '10 DFQ',
                'memo_from' => $data['memo_from'] ?? 'Alexandre Gadret',
                'memo_from_role' => $data['memo_from_role'] ?? 'Presidente',
                'memo_to' => $data['memo_to'] ?? null,
                'periods' => $normalizedPeriods,
                'plan_description' => $data['plan_description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'allocation_mode' => $data['allocation_mode'],
                'table_gross_total' => $tableGrossTotal,
                'gross_total' => $effectiveGross,
                'discount_percent' => $discPct,
                'discount_value' => $discVal,
                'agency_commission_percent' => $bvPct,
                'agency_commission_value' => $bvVal,
                'deduct_agency_commission' => $deductBv,
                'extra_deduction_value' => $extraDed,
                'extra_deduction_label' => $data['extra_deduction_label'] ?? null,
                'net_total' => $effectiveNet,
                'status' => $status,
            ]);
            $allocation->save();

            $allocation->items()->delete();
            foreach ($normalizedItems as $it) {
                $allocation->items()->create($it);
            }

            return $allocation->fresh(['client:id,name,trade_name', 'agency:id,name', 'executive:id,name', 'items.vehicle:id,name,sigla']);
        });

        return response()->json([
            'ok' => true,
            'allocation' => $allocation,
        ]);
    }

    public function destroy(Request $request, PlanAllocation $planAllocation): JsonResponse
    {
        $this->authorizePortalAllocation($request->user());
        $planAllocation->delete();

        return response()->json(['ok' => true]);
    }

    public function exportExcel(Request $request, PlanAllocation $planAllocation, AllocationDocumentsService $docs): BinaryFileResponse
    {
        $this->authorizePortalAllocation($request->user());
        $path = $docs->generateExcel($planAllocation);
        $slug = Str::slug($planAllocation->pi_numbers ?: ($planAllocation->title ?: $planAllocation->code));
        $filename = "RATEIO-DE-VERBAS-{$slug}.xlsx";

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportMemorandoDocx(Request $request, PlanAllocation $planAllocation, AllocationDocumentsService $docs): BinaryFileResponse
    {
        $this->authorizePortalAllocation($request->user());
        $path = $docs->generateMemorandoDocx($planAllocation);
        $slug = Str::slug($planAllocation->client_name ?: ($planAllocation->title ?: $planAllocation->code));
        $filename = "MEMORANDO-DIVISAO-VERBA-{$slug}.docx";

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    public function print(Request $request, PlanAllocation $planAllocation, AllocationDocumentsService $docs): View
    {
        $this->authorizePortalAllocation($request->user());
        $resolved = $docs->resolvePeriodsAndMatrix($planAllocation);

        return view('portal.allocations-print', [
            'allocation' => $planAllocation,
            'periods' => $resolved['periods'],
            'matrixRows' => $resolved['rows'],
        ]);
    }

    public function convertToPis(Request $request, PlanAllocation $planAllocation, AllocationDocumentsService $docs): JsonResponse
    {
        $user = $request->user();
        $this->authorizePortalAllocation($user);

        $resolved = $docs->resolvePeriodsAndMatrix($planAllocation);
        $periods = $resolved['periods'];

        if ($planAllocation->items->isEmpty()) {
            return response()->json(['message' => 'Adicione itens ao plano antes de gerar PIs.'], 422);
        }

        $created = DB::transaction(function () use ($planAllocation, $periods, $user) {
            $isAgency = $planAllocation->billing_type === 'agency';
            $defaultInvId = InvoicingType::defaultId();

            $clientSnap = $planAllocation->client ? [
                'id' => $planAllocation->client->id,
                'codigo' => $planAllocation->client->code ?? 0,
                'tipoPessoa' => $planAllocation->client->person_type ?? 'PJ',
                'nome' => $planAllocation->client->trade_name ?: $planAllocation->client->name,
                'razao' => $planAllocation->client->name,
                'cnpj' => ($planAllocation->client->person_type ?? 'PJ') === 'PJ' ? ($planAllocation->client->document ?? '') : '',
                'cpf' => ($planAllocation->client->person_type ?? 'PJ') !== 'PJ' ? ($planAllocation->client->document ?? '') : '',
            ] : ['nome' => $planAllocation->client_name ?: 'Cliente'];

            $agencySnap = ($isAgency && $planAllocation->agency) ? [
                'id' => $planAllocation->agency->id,
                'razao' => $planAllocation->agency->name,
                'cnpj' => $planAllocation->agency->cnpj ?? '',
            ] : null;

            $orders = [];

            foreach ($periods as $per) {
                $refDate = ! empty($per['start_date']) ? \Carbon\Carbon::parse($per['start_date']) : ($planAllocation->start_date ?: now());
                $year = (int) $refDate->year;
                $month = (int) $refDate->month;

                $groupedByVeh = $per['items']->groupBy(fn ($it) => (int) ($it->vehicle_id ?: 0));
                foreach ($groupedByVeh as $vId => $rows) {
                    $vehicle = $vId > 0 ? Vehicle::find($vId) : Vehicle::where('is_active', true)->first();
                    $seq = (int) InsertionOrder::where('reference_year', $year)->max('sequential_number') + 1;
                    $sigla = $vehicle?->sigla ?: 'PI';
                    $piNumber = $sigla . '-' . $year . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

                    $vehNet = round((float) $rows->sum('net_total'), 2);
                    $vehShare = round((float) $rows->sum('share_percent'), 2);

                    $order = InsertionOrder::create([
                        'sequential_number' => $seq,
                        'manual_number' => false,
                        'pi_number' => $piNumber,
                        'billing_type' => $isAgency ? 'agency' : 'direct',
                        'invoicing_type_id' => $defaultInvId,
                        'plan_proposal_id' => $planAllocation->plan_proposal_id,
                        'vehicle_id' => $vehicle?->id,
                        'client_id' => $planAllocation->client_id,
                        'agency_id' => $isAgency ? $planAllocation->agency_id : null,
                        'executive_id' => $planAllocation->executive_id ?: $user->id,
                        'campaign_name' => $planAllocation->campaign_name ?: $planAllocation->title,
                        'product_name' => $planAllocation->title,
                        'reference_month' => $month,
                        'reference_year' => $year,
                        'issue_date' => now()->toDateString(),
                        'start_date' => $per['start_date'] ?: $planAllocation->start_date?->toDateString(),
                        'end_date' => $per['end_date'] ?: $planAllocation->end_date?->toDateString(),
                        'payment_terms' => $planAllocation->payment_terms ?: '10 DFQ',
                        'media_seller' => $planAllocation->executive?->name ?: $user->name,
                        'discount_percent' => 0,
                        'agency_commission_percent' => 0,
                        'status' => 'draft',
                        'notes' => trim(
                            "Gerada a partir da Gestão de Rateio {$planAllocation->code} ({$per['label']}).\n"
                            . "Líquido rateado da emissora: R$ " . number_format($vehNet, 2, ',', '.') . " (" . number_format($vehShare, 2, ',', '.') . "%)."
                            . (filled($planAllocation->notes) ? "\n\nObservações:\n" . trim((string) $planAllocation->notes) : '')
                        ),
                        'vehicle_snapshot' => $vehicle ? ['id' => $vehicle->id, 'nome' => $vehicle->name, 'sigla' => $vehicle->sigla] : null,
                        'client_snapshot' => $clientSnap,
                        'agency_snapshot' => $agencySnap,
                    ]);

                    foreach ($rows->values() as $idx => $it) {
                        $qtyTxt = (float) $it->quantity > 0 ? ((rtrim(rtrim(number_format((float) $it->quantity, 2, ',', '.'), '0'), ',')) . 'x ') : '';
                        $durTxt = filled($it->duration_label) ? " [{$it->duration_label}]" : '';
                        $order->items()->create([
                            'vehicle_id' => $it->vehicle_id ?: $vehicle?->id,
                            'commercial_format_id' => $it->commercial_format_id,
                            'description' => trim($qtyTxt . $it->item_name . $durTxt),
                            'format_label' => $it->format_label ?: $it->item_name,
                            'material' => 'A DEFINIR',
                            'placement' => $it->frequency_schedule ?: 'CONFORME PLANO',
                            'pricing_model' => 'pacote',
                            'delivery_channel' => 'on_air',
                            'start_date' => $per['start_date'] ?: $planAllocation->start_date?->toDateString(),
                            'end_date' => $per['end_date'] ?: $planAllocation->end_date?->toDateString(),
                            'unit_price' => round((float) $it->net_total, 2),
                            'discount_percent' => 0,
                            'days' => [],
                            'sort_order' => $idx + 1,
                        ]);
                    }

                    $order->recalculateTotals();
                    $orders[] = $order->fresh(['vehicle']);
                }
            }

            $planAllocation->update([
                'status' => 'converted',
                'approved_at' => $planAllocation->approved_at ?: now(),
                'converted_at' => now(),
            ]);

            return $orders;
        });

        return response()->json([
            'ok' => true,
            'message' => count($created) . ' PI(s) gerada(s) por emissora e competência.',
            'orders' => $created,
        ]);
    }

    public function syncToPricing(Request $request, PlanAllocation $planAllocation, PricingAllocationSyncService $sync): JsonResponse
    {
        $user = $request->user();
        $this->authorizePortalAllocation($user);

        $mode = (string) $request->input('mode', 'auto');
        $existing = $planAllocation->pricing_plan_id ? PricingPlan::find($planAllocation->pricing_plan_id) : null;

        if ($mode === 'check') {
            return response()->json([
                'ok' => true,
                'linked' => (bool) $existing,
                'pricing_plan_id' => $existing?->id,
                'pricing_plan_title' => $existing?->title,
                'url' => $existing ? route('portal.pricing.index', ['open' => $existing->id]) : null,
            ]);
        }

        try {
            $res = $sync->syncToPricing($planAllocation, $user, $mode === 'create');
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $plan = $res['plan'];

        return response()->json([
            'ok' => true,
            'action' => $res['action'],
            'pricing_plan_id' => $plan->id,
            'pricing_plan_title' => $plan->title,
            'url' => route('portal.pricing.index', ['open' => $plan->id]),
        ]);
    }
}
