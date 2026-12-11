<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Client;
use App\Models\PlanProduct;
use App\Models\PlanProposal;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Planning\ConvertPlanProposalToPiService;
use App\Services\Planning\PlanPptxExporterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortalPlanningController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        return view('portal.planning', [
            'user' => $user,
            'isAdmin' => $user->isAdminOrManager(),
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $vehicles = Vehicle::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sigla', 'group_name', 'pptx_bg_color', 'pptx_accent_color']);

        $products = PlanProduct::with(['vehicle:id,name,sigla,group_name', 'items.vehicle:id,name', 'modifiers'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $clients = Client::orderBy('name')->get(['id', 'name', 'trade_name']);
        $agencies = Agency::orderBy('name')->get(['id', 'name']);
        $executives = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);

        $proposalsQuery = PlanProposal::with([
            'client:id,name,trade_name',
            'agency:id,name',
            'executive:id,name',
            'products.vehicle:id,name,sigla',
            'products.items.vehicle:id,name',
            'products.modifiers',
            'insertionOrders:id,plan_proposal_id,pi_number,vehicle_id',
        ])->orderByDesc('id');

        if (! $user->isSuperAdmin() && ! $user->isPlanningAdmin()) {
            $proposalsQuery->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('executive_id', $user->id);
            });
        }

        $proposals = $proposalsQuery->limit(80)->get();

        return response()->json([
            'vehicles' => $vehicles,
            'categories' => PlanProduct::categoryOptions(),
            'pricingModes' => PlanProduct::pricingModeOptions(),
            'products' => $products,
            'clients' => $clients,
            'agencies' => $agencies,
            'executives' => $executives,
            'proposals' => $proposals,
        ]);
    }

    public function saveProposal(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'campaign_name' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'agency_id' => ['nullable', 'integer'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'executive_id' => ['nullable', 'integer'],
            'period_label' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'billing_type' => ['required', 'in:direct,agency'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'objective_briefing' => ['nullable', 'string'],
            'general_observations' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,sent,approved,converted,rejected'],
            'products' => ['nullable', 'array'],
        ]);

        $proposal = DB::transaction(function () use ($data, $user): PlanProposal {
            $proposal = ! empty($data['id'])
                ? PlanProposal::findOrFail((int) $data['id'])
                : new PlanProposal();

            if (! $proposal->exists) {
                $year = now()->year;
                $seq = PlanProposal::nextSequenceForYear($year);
                $proposal->reference_year = $year;
                $proposal->sequential_number = $seq;
                $proposal->proposal_number = 'PROP-' . $year . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $proposal->created_by = $user->id;
            }

            $client = ! empty($data['client_id']) ? Client::find((int) $data['client_id']) : null;
            $agency = ($data['billing_type'] === 'agency' && ! empty($data['agency_id']))
                ? Agency::find((int) $data['agency_id'])
                : null;

            $proposal->fill([
                'client_id' => $client?->id,
                'client_name' => $client ? ($client->trade_name ?: $client->name) : ($data['client_name'] ?? null),
                'agency_id' => $agency?->id,
                'agency_name' => $agency?->name ?? ($data['agency_name'] ?? null),
                'executive_id' => ! empty($data['executive_id']) ? (int) $data['executive_id'] : ($proposal->executive_id ?: $user->id),
                'title' => $data['title'],
                'campaign_name' => $data['campaign_name'] ?? null,
                'period_label' => $data['period_label'] ?? null,
                'start_date' => $data['start_date'] ?: null,
                'end_date' => $data['end_date'] ?: null,
                'valid_until' => $data['valid_until'] ?: null,
                'billing_type' => $data['billing_type'],
                'discount_percent' => (float) ($data['discount_percent'] ?? 0),
                'payment_terms' => $data['payment_terms'] ?? '10 DFQ',
                'objective_briefing' => $data['objective_briefing'] ?? null,
                'general_observations' => $data['general_observations'] ?? null,
                'status' => $data['status'] ?? ($proposal->status ?: 'draft'),
            ]);
            $proposal->save();

            // Recria produtos/itens/modificadores da proposta
            $proposal->products()->each(function ($p) {
                $p->items()->delete();
                $p->modifiers()->delete();
                $p->delete();
            });

            foreach (array_values($data['products'] ?? []) as $pIdx => $pData) {
                $itemsInput = array_values($pData['items'] ?? []);
                $selectedCount = collect($itemsInput)->where('is_selected', true)->count();
                $isPartial = count($itemsInput) > 0 && $selectedCount < count($itemsInput);

                $pModel = $proposal->products()->create([
                    'plan_product_id' => ! empty($pData['plan_product_id']) ? (int) $pData['plan_product_id'] : null,
                    'vehicle_id' => ! empty($pData['vehicle_id']) ? (int) $pData['vehicle_id'] : null,
                    'name' => (string) ($pData['name'] ?? 'Produto'),
                    'category' => (string) ($pData['category'] ?? 'patrocinio'),
                    'determination' => $pData['determination'] ?? null,
                    'frequency_schedule' => $pData['frequency_schedule'] ?? null,
                    'hosts_cast' => $pData['hosts_cast'] ?? null,
                    'editorial_synopsis' => $pData['editorial_synopsis'] ?? null,
                    'selected_quota' => $pData['selected_quota'] ?? null,
                    'pricing_mode' => (string) ($pData['pricing_mode'] ?? 'monthly'),
                    'quantity_multiplier' => max(0.01, (float) ($pData['quantity_multiplier'] ?? 1)),
                    'base_price' => (float) ($pData['base_price'] ?? 0),
                    'negotiated_price' => (float) ($pData['negotiated_price'] ?? 0),
                    'net_talent_fee' => isset($pData['net_talent_fee']) && $pData['net_talent_fee'] !== '' ? (float) $pData['net_talent_fee'] : null,
                    'is_partial' => $isPartial,
                    'include_vehicle_institutional' => (bool) ($pData['include_vehicle_institutional'] ?? true),
                    'observations' => $pData['observations'] ?? null,
                    'sort_order' => $pIdx + 1,
                ]);

                foreach ($itemsInput as $iIdx => $it) {
                    $pModel->items()->create([
                        'plan_product_item_id' => ! empty($it['plan_product_item_id']) ? (int) $it['plan_product_item_id'] : null,
                        'vehicle_id' => ! empty($it['vehicle_id']) ? (int) $it['vehicle_id'] : $pModel->vehicle_id,
                        'commercial_format_id' => ! empty($it['commercial_format_id']) ? (int) $it['commercial_format_id'] : null,
                        'channel' => (string) ($it['channel'] ?? 'radio'),
                        'title' => (string) ($it['title'] ?? 'Entrega'),
                        'specifications' => $it['specifications'] ?? null,
                        'quantity' => max(0, (float) ($it['quantity'] ?? 1)),
                        'unit_label' => (string) ($it['unit_label'] ?? 'inserções'),
                        'unit_value' => (float) ($it['unit_value'] ?? 0),
                        'is_selected' => (bool) ($it['is_selected'] ?? true),
                        'sort_order' => $iIdx + 1,
                    ]);
                }

                foreach (array_values($pData['modifiers'] ?? []) as $mIdx => $mod) {
                    $pModel->modifiers()->create([
                        'plan_product_modifier_id' => ! empty($mod['plan_product_modifier_id']) ? (int) $mod['plan_product_modifier_id'] : null,
                        'label' => (string) ($mod['label'] ?? 'Ajuste'),
                        'modifier_type' => (string) ($mod['modifier_type'] ?? 'percent_add'),
                        'value' => (float) ($mod['value'] ?? 0),
                        'is_applied' => (bool) ($mod['is_applied'] ?? false),
                        'sort_order' => $mIdx + 1,
                    ]);
                }
            }

            $proposal->recalculateTotals();

            return $proposal->fresh([
                'client:id,name,trade_name',
                'agency:id,name',
                'executive:id,name',
                'products.vehicle:id,name,sigla',
                'products.items.vehicle:id,name',
                'products.modifiers',
                'insertionOrders:id,plan_proposal_id,pi_number,vehicle_id',
            ]);
        });

        return response()->json([
            'proposal' => $proposal,
        ]);
    }

    public function deleteProposal(Request $request, PlanProposal $proposal): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $isElevated = (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || (method_exists($user, 'isPlanningAdmin') && $user->isPlanningAdmin());

        $isOwner = (int) $proposal->created_by === (int) $user->id
            || (int) $proposal->executive_id === (int) $user->id;

        abort_unless($isElevated || $isOwner, 403);

        $proposal->delete();

        return response()->json(['ok' => true]);
    }

    public function exportPptx(Request $request, PlanProposal $proposal, PlanPptxExporterService $exporter): Response
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $includePrices = $request->query('prices', '1') !== '0';
        $binary = $exporter->exportBinary($proposal, $includePrices);

        $suffix = $includePrices ? '' : '-sem-valores';
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $proposal->proposal_number . '-' . $proposal->title . $suffix) . '.pptx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function convertToPis(Request $request, PlanProposal $proposal, ConvertPlanProposalToPiService $converter): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $orders = $converter->convert($proposal, $user);

        return response()->json([
            'orders' => collect($orders)->map(fn ($o) => [
                'id' => $o->id,
                'pi_number' => $o->pi_number,
                'vehicle_name' => $o->vehicle?->name ?: '—',
                'edit_url' => route('portal.orders.edit', $o->id),
            ])->values(),
        ]);
    }
}