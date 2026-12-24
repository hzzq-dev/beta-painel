<?php

namespace App\Http\Controllers;

use App\Mail\OpecGamReportMail;
use App\Models\InsertionOrder;
use App\Models\MailSetting;
use App\Models\ModuleSetting;
use App\Models\OpecGamReport;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\GoogleAdManagerService;
use App\Services\OpecGamPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PortalOpecGamController extends Controller
{
    private function authorizeGam(?User $user): void
    {
        abort_unless($user && method_exists($user, 'canAccessOpec') && $user->canAccessOpec(), 403);
        if (ModuleSetting::isEnabled('block_hidden_module_routes', true)) {
            abort_unless(ModuleSetting::isEnabled('module_opec', true), 403);
            abort_unless(ModuleSetting::isEnabled('portal_opec_gam', true), 403);
        }
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeGam($user);

        return view('portal.opec-gam', [
            'user' => $user,
            'activeSection' => 'gam',
        ]);
    }

    public function bootstrap(Request $request, GoogleAdManagerService $gam): JsonResponse
    {
        $this->authorizeGam($request->user());

        $setting = $gam->setting();
        $vehicles = Vehicle::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', \Illuminate\Support\Facades\DB::raw('`sigla` as `acronym`'), \Illuminate\Support\Facades\DB::raw('`media_type` as `media_group`')]);

        $pis = InsertionOrder::query()
            ->with(['vehicle:id,name', 'client:id,name,email', 'agency:id,name', 'items'])
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(function (InsertionOrder $order): array {
                $contracted = $this->extractContractedImpressions($order);
                $cliSnap = is_array($order->client_snapshot) ? $order->client_snapshot : [];
                $agSnap = is_array($order->agency_snapshot) ? $order->agency_snapshot : [];

                $email = trim((string) (
                    $cliSnap['emailNf']
                    ?? $cliSnap['emailCob']
                    ?? $order->client?->nf_email
                    ?? $order->client?->billing_email
                    ?? ''
                ));

                return [
                    'id' => $order->id,
                    'pi_number' => (string) $order->pi_number,
                    'client_name' => (string) ($order->client?->name ?: ($cliSnap['nome'] ?? '')),
                    'agency_name' => (string) ($order->agency?->name ?: ($agSnap['razao'] ?? '')),
                    'campaign_name' => (string) ($order->campaign_name ?? ''),
                    'vehicle_id' => $order->vehicle_id,
                    'vehicle_name' => (string) ($order->vehicle?->name ?? ''),
                    'start_date' => optional($order->start_date)->format('Y-m-d') ?: '',
                    'end_date' => optional($order->end_date)->format('Y-m-d') ?: '',
                    'contracted_impressions' => $contracted,
                    'suggested_email' => $email,
                ];
            })
            ->values();

        $reports = OpecGamReport::query()
            ->with(['vehicle:id,name', 'creator:id,name'])
            ->latest('id')
            ->limit(150)
            ->get()
            ->map(fn (OpecGamReport $r) => $this->serializeReport($r))
            ->values();

        return response()->json([
            'gam_ready' => $gam->isReady(),
            'gam_network' => [
                'code' => (string) ($setting?->network_code ?? ''),
                'name' => (string) ($setting?->network_name ?? ''),
                'email' => (string) ($setting?->service_account_email ?? ''),
            ],
            'vehicles' => $vehicles,
            'pis' => $pis,
            'reports' => $reports,
        ]);
    }

    public function gamOrders(Request $request, GoogleAdManagerService $gam): JsonResponse
    {
        $this->authorizeGam($request->user());

        try {
            $q = trim((string) $request->query('q', ''));
            $orders = $gam->listOrders($q, 120);

            return response()->json(['orders' => $orders]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function fetchMetrics(Request $request, GoogleAdManagerService $gam): JsonResponse
    {
        $this->authorizeGam($request->user());

        $validated = $request->validate([
            'gam_order_id' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        try {
            $result = $gam->fetchOrderReport(
                $validated['gam_order_id'],
                $validated['start_date'],
                $validated['end_date']
            );

            return response()->json(['data' => $result]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function save(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizeGam($user);

        $validated = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'insertion_order_id' => ['nullable', 'integer', 'exists:insertion_orders,id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'pi_number' => ['nullable', 'string', 'max:120'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'campaign_name' => ['nullable', 'string', 'max:255'],
            'gam_order_id' => ['nullable', 'string', 'max:80'],
            'gam_order_name' => ['nullable', 'string', 'max:255'],
            'gam_advertiser_name' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'contracted_impressions' => ['nullable', 'integer', 'min:0'],
            'delivered_impressions' => ['nullable', 'integer', 'min:0'],
            'total_clicks' => ['nullable', 'integer', 'min:0'],
            'viewable_impressions' => ['nullable', 'integer', 'min:0'],
            'measurable_impressions' => ['nullable', 'integer', 'min:0'],
            'viewability_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', 'in:draft,ready,sent'],
            'daily_breakdown' => ['nullable', 'array'],
            'creative_breakdown' => ['nullable', 'array'],
            'ad_unit_breakdown' => ['nullable', 'array'],
            'device_breakdown' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
        ]);

        $report = ! empty($validated['id'])
            ? OpecGamReport::findOrFail((int) $validated['id'])
            : new OpecGamReport();

        $contracted = (int) ($validated['contracted_impressions'] ?? 0);
        $delivered = (int) ($validated['delivered_impressions'] ?? 0);
        $clicks = (int) ($validated['total_clicks'] ?? 0);
        $viewable = (int) ($validated['viewable_impressions'] ?? 0);
        $measurable = (int) ($validated['measurable_impressions'] ?? 0);

        $ctr = $delivered > 0 ? round(($clicks / $delivered) * 100, 4) : 0.0;
        $viewRate = $measurable > 0
            ? round(($viewable / $measurable) * 100, 2)
            : round((float) ($validated['viewability_rate'] ?? 0), 2);
        $deliveryPct = $contracted > 0 ? round(($delivered / $contracted) * 100, 2) : 0.0;

        $report->fill([
            'title' => trim($validated['title']),
            'insertion_order_id' => $validated['insertion_order_id'] ?? null,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'pi_number' => $validated['pi_number'] ?? null,
            'client_name' => $validated['client_name'] ?? null,
            'agency_name' => $validated['agency_name'] ?? null,
            'campaign_name' => $validated['campaign_name'] ?? null,
            'gam_order_id' => $validated['gam_order_id'] ?? null,
            'gam_order_name' => $validated['gam_order_name'] ?? null,
            'gam_advertiser_name' => $validated['gam_advertiser_name'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'contracted_impressions' => $contracted,
            'delivered_impressions' => $delivered,
            'total_clicks' => $clicks,
            'ctr' => $ctr,
            'viewable_impressions' => $viewable,
            'measurable_impressions' => $measurable,
            'viewability_rate' => $viewRate,
            'delivery_percent' => $deliveryPct,
            'source' => 'api',
            'status' => $validated['status'] ?? ($delivered > 0 ? 'ready' : 'draft'),
            'daily_breakdown' => $validated['daily_breakdown'] ?? [],
            'creative_breakdown' => $validated['creative_breakdown'] ?? [],
            'ad_unit_breakdown' => $validated['ad_unit_breakdown'] ?? [],
            'device_breakdown' => $validated['device_breakdown'] ?? [],
            'notes' => $validated['notes'] ?? null,
            'updated_by' => $user->id,
        ]);

        if (! $report->exists) {
            $report->created_by = $user->id;
        }

        $report->save();
        $report->load(['vehicle:id,name', 'creator:id,name']);

        return response()->json([
            'report' => $this->serializeReport($report),
        ]);
    }

    public function destroy(Request $request, OpecGamReport $opecGamReport): JsonResponse
    {
        $this->authorizeGam($request->user());
        $opecGamReport->delete();

        return response()->json(['deleted' => true]);
    }

    public function uploadScreenshots(Request $request, OpecGamReport $opecGamReport): JsonResponse
    {
        $this->authorizeGam($request->user());

        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $shots = is_array($opecGamReport->screenshots) ? $opecGamReport->screenshots : [];
        $defaultCaption = trim((string) $request->input('caption', ''));

        foreach ($request->file('files', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $name = now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $ext;
            $dir = 'opec/gam-prints/' . $opecGamReport->id;
            $path = $file->storeAs($dir, $name, 'public');

            $fallbackLabel = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
            $shots[] = [
                'id' => (string) Str::uuid(),
                'path' => $path,
                'caption' => $defaultCaption !== '' ? $defaultCaption : $fallbackLabel,
                'uploaded_at' => now()->toIso8601String(),
            ];
        }

        $opecGamReport->screenshots = array_values($shots);
        $opecGamReport->updated_by = $request->user()->id;
        $opecGamReport->save();
        $opecGamReport->load(['vehicle:id,name', 'creator:id,name']);

        return response()->json([
            'report' => $this->serializeReport($opecGamReport),
        ]);
    }

    public function updateScreenshotCaption(Request $request, OpecGamReport $opecGamReport, string $shotId): JsonResponse
    {
        $this->authorizeGam($request->user());

        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $shots = is_array($opecGamReport->screenshots) ? $opecGamReport->screenshots : [];
        foreach ($shots as &$shot) {
            if (($shot['id'] ?? '') === $shotId) {
                $shot['caption'] = trim((string) ($validated['caption'] ?? ''));
            }
        }
        unset($shot);

        $opecGamReport->screenshots = array_values($shots);
        $opecGamReport->updated_by = $request->user()->id;
        $opecGamReport->save();

        return response()->json(['ok' => true]);
    }

    public function deleteScreenshot(Request $request, OpecGamReport $opecGamReport, string $shotId): JsonResponse
    {
        $this->authorizeGam($request->user());

        $shots = is_array($opecGamReport->screenshots) ? $opecGamReport->screenshots : [];
        $remaining = [];
        foreach ($shots as $shot) {
            if (($shot['id'] ?? '') === $shotId) {
                $path = ltrim((string) ($shot['path'] ?? ''), '/');
                if ($path !== '' && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
                continue;
            }
            $remaining[] = $shot;
        }

        $opecGamReport->screenshots = array_values($remaining);
        $opecGamReport->updated_by = $request->user()->id;
        $opecGamReport->save();
        $opecGamReport->load(['vehicle:id,name', 'creator:id,name']);

        return response()->json([
            'report' => $this->serializeReport($opecGamReport),
        ]);
    }

    public function pdf(Request $request, OpecGamReport $opecGamReport, OpecGamPdfService $pdfService)
    {
        $this->authorizeGam($request->user());

        $pdf = $pdfService->buildPdf($opecGamReport);

        return $pdf->stream($pdfService->filename($opecGamReport));
    }

    public function sendEmail(Request $request, OpecGamReport $opecGamReport, OpecGamPdfService $pdfService): JsonResponse
    {
        $this->authorizeGam($request->user());

        $validated = $request->validate([
            'recipients' => ['required', 'string', 'max:1000'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:3000'],
        ]);

        $parts = preg_split('/[,;\s]+/', trim($validated['recipients'])) ?: [];
        $valid = [];
        foreach ($parts as $email) {
            $email = trim($email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $valid[] = $email;
            }
        }
        $to = array_values(array_unique($valid));

        if ($to === []) {
            return response()->json(['message' => 'Informe pelo menos um endereço de e-mail válido.'], 422);
        }

        try {
            MailSetting::applyRuntimeConfig();

            $subject = trim((string) ($validated['subject'] ?? ''));
            if ($subject === '') {
                $subject = 'Relatório de Entrega Digital — ' . ($opecGamReport->campaign_name ?: $opecGamReport->title);
            }

            $pdfBytes = $pdfService->output($opecGamReport);
            $pdfName = $pdfService->filename($opecGamReport);

            Mail::to($to)->send(new OpecGamReportMail(
                report: $opecGamReport,
                mailSubject: $subject,
                customMessage: (string) ($validated['message'] ?? ''),
                pdfBytes: $pdfBytes,
                pdfFilename: $pdfName,
            ));

            $opecGamReport->update([
                'sent_to_emails' => implode(', ', $to),
                'sent_at' => now(),
                'status' => 'sent',
                'updated_by' => $request->user()->id,
            ]);
            $opecGamReport->load(['vehicle:id,name', 'creator:id,name']);

            return response()->json([
                'sent' => true,
                'recipients' => $to,
                'report' => $this->serializeReport($opecGamReport),
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Falha ao enviar e-mail: ' . $e->getMessage()], 422);
        }
    }

    private function extractContractedImpressions(InsertionOrder $order): int
    {
        $total = 0;
        foreach ($order->items as $item) {
            $attrs = $item->getAttributes();
            $imp = (int) ($attrs['impressions'] ?? $attrs['contracted_impressions'] ?? $attrs['impressoes'] ?? 0);
            if ($imp > 0) {
                $total += $imp;
                continue;
            }
            $type = strtolower((string) ($attrs['charge_type'] ?? $attrs['billing_model'] ?? $attrs['billing_type'] ?? $attrs['tipo_cobranca'] ?? ''));
            if ($type === 'cpm') {
                $total += (int) ($attrs['quantity'] ?? $attrs['total_insertions'] ?? 0);
            }
        }

        return $total;
    }

        public function updateShare(Request $request, OpecGamReport $opecGamReport): JsonResponse
    {
        $this->authorizeGam($request->user());

        $validated = $request->validate([
            'action' => ['required', 'in:enable,disable,regenerate'],
        ]);

        $action = $validated['action'];
        if ($action === 'disable') {
            $opecGamReport->share_enabled = false;
        } elseif ($action === 'regenerate') {
            $opecGamReport->share_token = \Illuminate\Support\Str::random(48);
            $opecGamReport->share_enabled = true;
        } else {
            if (empty($opecGamReport->share_token)) {
                $opecGamReport->share_token = \Illuminate\Support\Str::random(48);
            }
            $opecGamReport->share_enabled = true;
        }

        $opecGamReport->updated_by = $request->user()?->id;
        $opecGamReport->save();
        $opecGamReport->load('vehicle');

        return response()->json([
            'ok' => true,
            'report' => $this->serializeReport($opecGamReport),
        ]);
    }

    private function serializeReport(OpecGamReport $r): array
    {
        $shots = [];
        foreach (($r->screenshots ?? []) as $shot) {
            $path = ltrim((string) ($shot['path'] ?? ''), '/');
            $shots[] = [
                'id' => (string) ($shot['id'] ?? ''),
                'path' => $path,
                'url' => $path !== '' ? asset('storage/' . $path) : '',
                'caption' => (string) ($shot['caption'] ?? ''),
                'uploaded_at' => (string) ($shot['uploaded_at'] ?? ''),
            ];
        }

        return [
            'id' => $r->id,
            'title' => (string) $r->title,
            'insertion_order_id' => $r->insertion_order_id,
            'vehicle_id' => $r->vehicle_id,
            'vehicle_name' => (string) ($r->vehicle?->name ?? ''),
            'pi_number' => (string) ($r->pi_number ?? ''),
            'client_name' => (string) ($r->client_name ?? ''),
            'agency_name' => (string) ($r->agency_name ?? ''),
            'campaign_name' => (string) ($r->campaign_name ?? ''),
            'gam_order_id' => (string) ($r->gam_order_id ?? ''),
            'share_enabled' => (bool) ($r->share_enabled ?? false),
            'share_token' => (string) ($r->share_token ?? ''),
            'share_url' => ($r->share_enabled && ! empty($r->share_token)) ? route('public.checking.show', ['token' => $r->share_token]) : '',
            'share_views' => (int) ($r->share_views ?? 0),
            'share_last_viewed_at' => $r->share_last_viewed_at?->format('d/m/Y H:i'),
            'gam_order_name' => (string) ($r->gam_order_name ?? ''),
            'gam_advertiser_name' => (string) ($r->gam_advertiser_name ?? ''),
            'start_date' => optional($r->start_date)->format('Y-m-d') ?: '',
            'end_date' => optional($r->end_date)->format('Y-m-d') ?: '',
            'contracted_impressions' => (int) $r->contracted_impressions,
            'delivered_impressions' => (int) $r->delivered_impressions,
            'total_clicks' => (int) $r->total_clicks,
            'ctr' => (float) $r->ctr,
            'viewable_impressions' => (int) $r->viewable_impressions,
            'measurable_impressions' => (int) $r->measurable_impressions,
            'viewability_rate' => (float) $r->viewability_rate,
            'delivery_percent' => (float) $r->delivery_percent,
            'status' => (string) ($r->status ?: 'draft'),
            'daily_breakdown' => $r->daily_breakdown ?? [],
            'creative_breakdown' => $r->creative_breakdown ?? [],
            'ad_unit_breakdown' => $r->ad_unit_breakdown ?? [],
            'device_breakdown' => $r->device_breakdown ?? [],
            'screenshots' => $shots,
            'notes' => (string) ($r->notes ?? ''),
            'sent_to_emails' => (string) ($r->sent_to_emails ?? ''),
            'sent_at' => optional($r->sent_at)->format('d/m/Y H:i') ?: '',
            'creator_name' => (string) ($r->creator?->name ?? ''),
            'updated_at' => optional($r->updated_at)->format('d/m/Y H:i') ?: '',
        ];
    }
}
