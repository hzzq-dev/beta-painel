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
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PortalPlanningController extends Controller
{
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $showGenerator = \App\Models\ModuleSetting::isEnabled('portal_planning_proposal_generator', false);
        $showStudio = \App\Models\ModuleSetting::isEnabled('portal_planning_studio', true);
        $tools = \Illuminate\Support\Facades\Schema::hasTable('planning_tools')
            ? \App\Models\PlanningTool::visibleForUser($user)
            : collect();

        $requestedSlug = trim((string) $request->query('opcao', ''));

        if ($requestedSlug === 'propostas' && $showGenerator) {
            return view('portal.planning', [
                'user' => $user,
                'isAdmin' => $user->isAdminOrManager(),
                'initialProposalId' => $request->query('proposta'),
                'planningTools' => $tools,
                'activeTool' => null,
                'activeSection' => 'propostas',
                'showProposalGenerator' => $showGenerator,
                'showStudioBtn' => $showStudio,
            ]);
        }

        if ($requestedSlug === 'propostas' && ! $showGenerator) {
            $requestedSlug = '';
        }

        if ($requestedSlug === '' && $request->filled('proposta') && $showGenerator) {
            return view('portal.planning', [
                'user' => $user,
                'isAdmin' => $user->isAdminOrManager(),
                'initialProposalId' => $request->query('proposta'),
                'planningTools' => $tools,
                'activeTool' => null,
                'activeSection' => 'propostas',
                'showProposalGenerator' => $showGenerator,
                'showStudioBtn' => $showStudio,
            ]);
        }

        if ($requestedSlug !== '') {
            $selectedTool = $tools->firstWhere('slug', $requestedSlug);
            if ($selectedTool) {
                if ($selectedTool->tool_type === 'link') {
                    $ext = \App\Models\PlanningTool::safeUrl($selectedTool->external_url);
                    if ($ext) {
                        return redirect()->away($ext);
                    }
                }

                return view('portal.planning-hub', [
                    'user' => $user,
                    'isAdmin' => $user->isAdminOrManager(),
                    'planningTools' => $tools,
                    'activeTool' => $selectedTool,
                    'activeSection' => $selectedTool->slug,
                    'showProposalGenerator' => $showGenerator,
                    'showStudioBtn' => $showStudio,
                ]);
            }
        }

        $defaultTool = $tools->first(fn ($t) => $t->is_default && $t->tool_type !== 'link')
            ?? (! $showGenerator ? $tools->first(fn ($t) => $t->tool_type !== 'link') : null);

        if ($defaultTool) {
            return view('portal.planning-hub', [
                'user' => $user,
                'isAdmin' => $user->isAdminOrManager(),
                'planningTools' => $tools,
                'activeTool' => $defaultTool,
                'activeSection' => $defaultTool->slug,
                'showProposalGenerator' => $showGenerator,
                'showStudioBtn' => $showStudio,
            ]);
        }

        if ($showGenerator) {
            return view('portal.planning', [
                'user' => $user,
                'isAdmin' => $user->isAdminOrManager(),
                'initialProposalId' => $request->query('proposta'),
                'planningTools' => $tools,
                'activeTool' => null,
                'activeSection' => 'propostas',
                'showProposalGenerator' => $showGenerator,
                'showStudioBtn' => $showStudio,
            ]);
        }

        return view('portal.planning-hub', [
            'user' => $user,
            'isAdmin' => $user->isAdminOrManager(),
            'planningTools' => $tools,
            'activeTool' => null,
            'activeSection' => 'hub',
            'showProposalGenerator' => $showGenerator,
            'showStudioBtn' => $showStudio,
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $vehicles = Vehicle::where('is_active', true)
            ->orderBy('name')
            ->get([
                'id', 'name', 'sigla', 'group_name', 'logo_path',
                'pptx_bg_color', 'pptx_accent_color', 'pptx_text_color', 'pptx_dark_theme',
                'pptx_bg_image_path', 'pptx_cover_image_path',
                'institutional_headline', 'institutional_text', 'audience_summary', 'audience_source',
                'website_url', 'phone', 'address',
            ]);

        $products = PlanProduct::with(['vehicle:id,name,sigla,group_name', 'items.vehicle:id,name', 'modifiers'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        if (is_iterable($products)) { foreach ($products as $__p) { if (is_object($__p) && isset($__p->id) && ! isset($__p->preview_slides)) { $__p->setAttribute('preview_slides', $this->buildProductPreviewSlides((int) $__p->id)); } } }

        $clients = Client::orderBy('name')->get(['id', 'name', 'trade_name', 'logo_path']);
        $agencies = Agency::orderBy('name')->get(['id', 'name']);
        $executives = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);

        $proposalsQuery = PlanProposal::with([
            'client:id,name,trade_name,logo_path',
            'agency:id,name',
            'executive:id,name',
            'reviewer:id,name',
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

        $proposals = $proposalsQuery->limit(100)->get();

        return response()->json([
            'vehicles' => $vehicles,
            'categories' => PlanProduct::categoryOptions(),
            'pricingModes' => PlanProduct::pricingModeOptions(),
            'reviewStatuses' => PlanProposal::planningReviewStatusOptions(),
            'products' => $products,
            'clients' => $clients,
            'agencies' => $agencies,
            'executives' => $executives,
            'proposals' => $proposals,
            'canReviewPlanning' => $user->isSuperAdmin() || $user->isPlanningAdmin(),
            'storageBaseUrl' => asset('storage'),
        ]);
    }

    public function saveProposal(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'cover_title' => ['nullable', 'string', 'max:255'],
            'cover_subtitle' => ['nullable', 'string', 'max:255'],
            'campaign_name' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'client_logo_path' => ['nullable', 'string', 'max:255'],
            'agency_id' => ['nullable', 'integer'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'executive_id' => ['nullable', 'integer'],
            'period_label' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'billing_type' => ['required', 'in:direct,agency'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'show_prices_on_product_slides' => ['nullable', 'boolean'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'objective_briefing' => ['nullable', 'string'],
            'general_observations' => ['nullable', 'string'],
            'custom_slides' => ['nullable', 'array'],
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
                $proposal->planning_review_status = 'direct';
            }

            $client = ! empty($data['client_id']) ? Client::find((int) $data['client_id']) : null;
            $agency = ($data['billing_type'] === 'agency' && ! empty($data['agency_id']))
                ? Agency::find((int) $data['agency_id'])
                : null;

            $logoPath = array_key_exists('client_logo_path', $data)
                ? ($data['client_logo_path'] ?: null)
                : ($proposal->client_logo_path ?: $client?->logo_path);

            if ($client && $logoPath && empty($client->logo_path)) {
                $client->update(['logo_path' => $logoPath]);
            }

            $proposal->fill([
                'client_id' => $client?->id,
                'client_name' => $client ? ($client->trade_name ?: $client->name) : ($data['client_name'] ?? null),
                'client_logo_path' => $logoPath,
                'agency_id' => $agency?->id,
                'agency_name' => $agency?->name ?? ($data['agency_name'] ?? null),
                'executive_id' => ! empty($data['executive_id']) ? (int) $data['executive_id'] : ($proposal->executive_id ?: $user->id),
                'title' => $data['title'],
                'cover_title' => $data['cover_title'] ?? $proposal->cover_title,
                'cover_subtitle' => $data['cover_subtitle'] ?? $proposal->cover_subtitle,
                'campaign_name' => $data['campaign_name'] ?? null,
                'period_label' => $data['period_label'] ?? null,
                'start_date' => $data['start_date'] ?: null,
                'end_date' => $data['end_date'] ?: null,
                'valid_until' => $data['valid_until'] ?: null,
                'billing_type' => $data['billing_type'],
                'discount_percent' => (float) ($data['discount_percent'] ?? 0),
                'show_prices_on_product_slides' => (bool) ($data['show_prices_on_product_slides'] ?? false),
                'payment_terms' => $data['payment_terms'] ?? '10 DFQ',
                'objective_briefing' => $data['objective_briefing'] ?? null,
                'general_observations' => $data['general_observations'] ?? null,
                'custom_slides' => array_key_exists('custom_slides', $data) ? $data['custom_slides'] : $proposal->custom_slides,
                'status' => $data['status'] ?? ($proposal->status ?: 'draft'),
            ]);
            $proposal->save();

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
                'client:id,name,trade_name,logo_path',
                'agency:id,name',
                'executive:id,name',
                'reviewer:id,name',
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

    public function sendToPlanning(Request $request, PlanProposal $proposal): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $proposal->update([
            'planning_review_status' => 'pending_review',
            'sent_to_planning_at' => now(),
            'executive_request_notes' => $data['notes'] ?? $proposal->executive_request_notes,
        ]);

        return response()->json([
            'proposal' => $proposal->fresh([
                'client:id,name,trade_name,logo_path',
                'agency:id,name',
                'executive:id,name',
                'reviewer:id,name',
                'products.vehicle:id,name,sigla',
                'products.items.vehicle:id,name',
                'products.modifiers',
                'insertionOrders:id,plan_proposal_id,pi_number,vehicle_id',
            ]),
        ]);
    }

    public function uploadAsset(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $request->validate([
            'file' => ['required', 'image', 'max:8192'],
            'kind' => ['nullable', 'in:client_logo,slide_photo'],
        ]);

        $kind = $request->input('kind', 'slide_photo');
        $dir = $kind === 'client_logo' ? 'planning/client-logos' : 'planning/slide-photos';
        $path = $request->file('file')->store($dir, 'public');

        return response()->json([
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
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

        $forceSystem = $request->query('source') === 'system';
        $includePrices = $request->query('prices', '1') !== '0';

        $proposal->increment('pptx_downloaded_count');
        $proposal->forceFill(['last_pptx_downloaded_at' => now()])->saveQuietly();

        if (! $forceSystem && $proposal->hasRevisedPptx()) {
            $abs = storage_path('app/public/' . ltrim((string) $proposal->revised_pptx_path, '/'));
            $binary = file_get_contents($abs);
            $filename = $proposal->revised_pptx_original_name ?: ($proposal->proposal_number . '-revisado.pptx');
        } else {
            $binary = $exporter->exportBinary($proposal, $includePrices);
            $suffix = $includePrices ? '' : '-sem-valores';
            $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $proposal->proposal_number . '-' . $proposal->title . $suffix) . '.pptx';
        }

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

    public function exportPdf(\Illuminate\Http\Request $request, \App\Models\PlanProposal $proposal)
    {
        $proposal->loadMissing([
            'client',
            'agency',
            'executive',
            'products.vehicle',
            'products.items.vehicle',
            'products.modifiers',
        ]);

        $includePrices = filter_var($request->query('prices', '1'), FILTER_VALIDATE_BOOLEAN);
        $vehicles = \App\Models\Vehicle::all()->keyBy('id');
        $slides = is_array($proposal->custom_slides) ? $proposal->custom_slides : [];
        $activeSlides = array_values(array_filter(
            $slides,
            fn ($s) => is_array($s) && (($s['enabled'] ?? true) !== false)
        ));

        return response()->view('portal.planning-pdf', [
            'proposal' => $proposal,
            'includePrices' => $includePrices,
            'vehicles' => $vehicles,
            'activeSlides' => $activeSlides,
        ]);
    }

    public function importPptx(\Illuminate\Http\Request $request, \App\Services\Planning\PlanPptxImporterService $importer)
    {
        $request->validate([
            'pptx_file' => ['required', 'file', 'mimes:pptx,zip', 'max:51200'],
            'vehicle_id' => ['nullable', 'integer'],
        ]);

        $vehicleId = $request->filled('vehicle_id') ? (int) $request->input('vehicle_id') : null;
        $slides = $importer->importFromUploadedFile($request->file('pptx_file'), $vehicleId);

        if ($slides === []) {
            return response()->json([
                'message' => 'Não foi possível extrair lâminas deste arquivo .pptx.',
            ], 422);
        }

        return response()->json([
            'slides' => $slides,
            'count' => count($slides),
        ]);
    }

    public function studio(?\App\Models\PlanProduct $planProduct = null)
    {
        $products = \App\Models\PlanProduct::with(['vehicle', 'items', 'modifiers'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $vehicles = \App\Models\Vehicle::orderBy('name')->get();

        return view('portal.plan-studio', [
            'products' => $products,
            'vehicles' => $vehicles,
            'selectedProduct' => $planProduct ?? $products->first(),
        ]);
    }

    public function saveStudioReadySlides(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'plan_product_id' => ['required', 'integer', 'exists:plan_products,id'],
            'slides' => ['required', 'array'],
            'slides.*.title' => ['nullable', 'string', 'max:255'],
            'slides.*.subtitle' => ['nullable', 'string', 'max:255'],
            'slides.*.body' => ['nullable', 'string'],
            'slides.*.notes' => ['nullable', 'string', 'max:5000'],
            'slides.*.layout' => ['nullable', 'string', 'max:64'],
            'slides.*.background_image' => ['nullable', 'string', 'max:500'],
            'slides.*.canvas_json' => ['nullable'],
            'slides.*.image_data_url' => ['nullable', 'string'],
        ]);

        $product = \App\Models\PlanProduct::findOrFail($data['plan_product_id']);
        $savedSlides = [];

        foreach ($data['slides'] as $idx => $s) {
            $bgPath = $s['background_image'] ?? null;
            $previewPath = null;

            if (! empty($s['image_data_url']) && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', $s['image_data_url'], $m)) {
                $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
                $raw = base64_decode(preg_replace('/^data:image\/[a-z0-9+]+;base64,/i', '', $s['image_data_url']));
                if ($raw !== false && strlen($raw) > 20) {
                    $fileName = 'plan-ready-slides/plan-' . $product->id . '-s' . ($idx + 1) . '-' . uniqid() . '.' . $ext;
                    \Illuminate\Support\Facades\Storage::disk('public')->put($fileName, $raw);
                    $previewPath = $fileName;
                }
            }

            $canvasJson = $s['canvas_json'] ?? null;
            if (is_string($canvasJson)) {
                $decoded = json_decode($canvasJson, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $canvasJson = $decoded;
                }
            }

            $savedSlides[] = [
                'type' => 'custom',
                'enabled' => true,
                'layout' => $s['layout'] ?? 'canvas_16_9',
                'title' => $s['title'] ?? ('Lâmina ' . ($idx + 1)),
                'subtitle' => $s['subtitle'] ?? '',
                'body' => $s['body'] ?? '',
                'notes' => (string) ($s['notes'] ?? ''),
                'background_image' => $bgPath,
                'preview_image' => $previewPath ?? $bgPath,
                'photos' => ($previewPath ?? $bgPath) ? [($previewPath ?? $bgPath)] : [],
                'canvas_json' => $canvasJson,
                'text_boxes' => [],
            ];
        }

        $product->ready_slides = $savedSlides;
        $product->save();

        return response()->json([
            'ok' => true,
            'plan_product_id' => $product->id,
            'ready_slides' => $product->ready_slides,
        ]);
    }

    private function buildProductPreviewSlides(int $productId): array
    {
        $relDir = "plan-products/previews/prod_{$productId}";
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        if (! $disk->exists($relDir)) {
            return [];
        }
        $files = $disk->files($relDir);
        $imgFiles = array_values(array_filter($files, function ($f) {
            return (bool) preg_match('/\.(png|jpe?g|webp)$/i', $f);
        }));
        natsort($imgFiles);
        $imgFiles = array_values($imgFiles);

        $out = [];
        foreach ($imgFiles as $i => $f) {
            $out[] = [
                'title' => 'Lâmina ' . ($i + 1),
                'subtitle' => 'Prévia do PPTX',
                'body' => '',
                'preview_image' => $f,
                'background_image' => $f,
                'photos' => [$f],
            ];
        }
        return $out;
    }
}
