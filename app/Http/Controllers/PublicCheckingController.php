<?php

namespace App\Http\Controllers;

use App\Models\OpecGamReport;
use App\Services\GoogleAdManagerService;
use App\Services\OpecGamPdfService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class PublicCheckingController extends Controller
{
    public function show(Request $request, string $token, GoogleAdManagerService $gam)
    {
        $report = OpecGamReport::query()
            ->with('vehicle')
            ->where('share_token', $token)
            ->where('share_enabled', true)
            ->firstOrFail();

        OpecGamReport::whereKey($report->id)->update([
            'share_views' => (int) ($report->share_views ?? 0) + 1,
            'share_last_viewed_at' => now(),
        ]);

        $screenshots = [];
        foreach (($report->screenshots ?? []) as $shot) {
            $path = ltrim((string) ($shot['path'] ?? ''), '/');
            if ($path === '') {
                continue;
            }
            $screenshots[] = [
                'url' => asset('storage/' . $path),
                'caption' => (string) ($shot['caption'] ?? ''),
            ];
        }

        $canLiveRefresh = ! empty($report->gam_order_id)
            && $report->start_date !== null
            && $report->end_date !== null
            && $gam->isReady();

        $months = $this->buildCampaignMonths($report);

        return response()
            ->view('portal.opec-gam-public', [
                'report' => $report,
                'token' => $token,
                'pdfUrl' => route('public.checking.pdf', ['token' => $token]),
                'refreshUrl' => route('public.checking.refresh', ['token' => $token]),
                'canLiveRefresh' => $canLiveRefresh,
                'campaignStart' => $report->start_date?->format('Y-m-d') ?? '',
                'campaignEnd' => $report->end_date?->format('Y-m-d') ?? '',
                'months' => $months,
                'daily' => array_values($report->daily_breakdown ?? []),
                'creatives' => $this->sanitizeCreatives($report->creative_breakdown ?? []),
                'adUnits' => array_values($report->ad_unit_breakdown ?? []),
                'devices' => array_values($report->device_breakdown ?? []),
                'screenshots' => $screenshots,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function refresh(Request $request, string $token, GoogleAdManagerService $gam): JsonResponse
    {
        @set_time_limit(60);

        $report = OpecGamReport::query()
            ->with('vehicle')
            ->where('share_token', $token)
            ->where('share_enabled', true)
            ->firstOrFail();

        [$startStr, $endStr, $isFullRange] = $this->resolveClampedRange(
            $report,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $canGam = ! empty($report->gam_order_id)
            && $startStr !== ''
            && $endStr !== ''
            && $gam->isReady();

        // Fallback para relatórios sem GAM vinculado: filtra o snapshot diário local
        if (! $canGam) {
            if (! $isFullRange && $startStr !== '' && $endStr !== '') {
                return response()
                    ->json([
                        'ok' => true,
                        'refreshed' => false,
                        'local_filter' => true,
                        'data' => $this->buildLocalFilteredPayload($report, $startStr, $endStr),
                    ])
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            return response()
                ->json([
                    'ok' => true,
                    'refreshed' => false,
                    'reason' => 'snapshot_only',
                    'data' => $this->buildClientPayload($report, $startStr, $endStr, true),
                ])
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $force = $request->boolean('force', false);

        // -----------------------------------------------------------------
        // Recorte parcial (mês ou intervalo personalizado): nunca sobrescreve o banco
        // -----------------------------------------------------------------
        if (! $isFullRange) {
            $subCacheKey = "public_checking_sub_{$report->id}_{$startStr}_{$endStr}";
            if (! $force && ($cached = Cache::get($subCacheKey))) {
                return response()
                    ->json([
                        'ok' => true,
                        'refreshed' => false,
                        'cached' => true,
                        'data' => $this->buildPayloadFromMetrics($report, $cached, $startStr, $endStr, false),
                    ])
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            $lock = Cache::lock("public_checking_lock_{$report->id}_{$startStr}_{$endStr}", 45);
            if (! $lock->get()) {
                return response()
                    ->json([
                        'ok' => true,
                        'refreshed' => false,
                        'busy' => true,
                        'data' => $this->buildLocalFilteredPayload($report, $startStr, $endStr),
                    ])
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            try {
                $res = $gam->fetchOrderReport((string) $report->gam_order_id, $startStr, $endStr);
                $metrics = $this->extractGamMetrics($res, (int) ($report->contracted_impressions ?? 0));
                $metrics['fetched_at'] = now()->format('d/m/Y \à\s H:i');
                $metrics['fetched_time'] = now()->format('H:i');

                Cache::put($subCacheKey, $metrics, 300);

                return response()
                    ->json([
                        'ok' => true,
                        'refreshed' => true,
                        'data' => $this->buildPayloadFromMetrics($report, $metrics, $startStr, $endStr, false),
                    ])
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            } catch (Throwable $e) {
                return response()
                    ->json([
                        'ok' => false,
                        'refreshed' => false,
                        'message' => 'Ad Manager indisponível agora; exibindo recorte calculado sobre o último retrato salvo.',
                        'data' => $this->buildLocalFilteredPayload($report, $startStr, $endStr),
                    ], 200)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            } finally {
                optional($lock)->release();
            }
        }

        // -----------------------------------------------------------------
        // Período completo: atualiza e persiste o snapshot principal
        // -----------------------------------------------------------------
        $cdKey = "public_checking_cd_{$report->id}";
        $lockKey = "public_checking_lock_{$report->id}";

        if (! $force && Cache::has($cdKey)) {
            return response()
                ->json([
                    'ok' => true,
                    'refreshed' => false,
                    'cached' => true,
                    'data' => $this->buildClientPayload($report, $startStr, $endStr, true),
                ])
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $lock = Cache::lock($lockKey, 45);
        if (! $lock->get()) {
            return response()
                ->json([
                    'ok' => true,
                    'refreshed' => false,
                    'busy' => true,
                    'data' => $this->buildClientPayload($report, $startStr, $endStr, true),
                ])
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        try {
            $res = $gam->fetchOrderReport((string) $report->gam_order_id, $startStr, $endStr);
            $metrics = $this->extractGamMetrics($res, (int) ($report->contracted_impressions ?? 0));

            $report->delivered_impressions = $metrics['delivered'];
            $report->total_clicks = $metrics['clicks'];
            $report->ctr = $metrics['ctr'];
            $report->viewable_impressions = $metrics['viewable'];
            $report->measurable_impressions = $metrics['measurable'];
            $report->viewability_rate = $metrics['viewability'];
            $report->delivery_percent = $metrics['delivery_percent'];
            $report->daily_breakdown = $metrics['daily'];
            $report->creative_breakdown = $metrics['creatives'];
            $report->ad_unit_breakdown = $metrics['adUnits'];
            $report->device_breakdown = $metrics['devices'];
            $report->updated_at = now();
            $report->save();

            Cache::put($cdKey, now()->timestamp, 45);

            return response()
                ->json([
                    'ok' => true,
                    'refreshed' => true,
                    'data' => $this->buildClientPayload($report, $startStr, $endStr, true),
                ])
                ->header('X-Robots-Tag', 'noindex, nofollow');
        } catch (Throwable $e) {
            return response()
                ->json([
                    'ok' => false,
                    'refreshed' => false,
                    'message' => 'Exibindo o último retrato salvo (o Ad Manager não respondeu agora).',
                    'data' => $this->buildClientPayload($report, $startStr, $endStr, true),
                ], 200)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        } finally {
            optional($lock)->release();
        }
    }

    public function pdf(Request $request, string $token, OpecGamPdfService $pdfService, GoogleAdManagerService $gam)
    {
        @set_time_limit(60);

        $report = OpecGamReport::query()
            ->with('vehicle')
            ->where('share_token', $token)
            ->where('share_enabled', true)
            ->firstOrFail();

        [$startStr, $endStr, $isFullRange] = $this->resolveClampedRange(
            $report,
            $request->query('start'),
            $request->query('end')
        );

        // Se o cliente filtrou um mês/período, aplica os dados em memória (sem salvar no banco)
        if (! $isFullRange && $startStr !== '' && $endStr !== '') {
            $subCacheKey = "public_checking_sub_{$report->id}_{$startStr}_{$endStr}";
            $metrics = Cache::get($subCacheKey);

            if (! $metrics && ! empty($report->gam_order_id) && $gam->isReady()) {
                try {
                    $res = $gam->fetchOrderReport((string) $report->gam_order_id, $startStr, $endStr);
                    $metrics = $this->extractGamMetrics($res, (int) ($report->contracted_impressions ?? 0));
                    $metrics['fetched_at'] = now()->format('d/m/Y \à\s H:i');
                    $metrics['fetched_time'] = now()->format('H:i');
                    Cache::put($subCacheKey, $metrics, 300);
                } catch (Throwable $e) {
                    $metrics = null;
                }
            }

            if (is_array($metrics)) {
                $report->start_date = Carbon::createFromFormat('Y-m-d', $startStr);
                $report->end_date = Carbon::createFromFormat('Y-m-d', $endStr);
                $report->delivered_impressions = $metrics['delivered'];
                $report->total_clicks = $metrics['clicks'];
                $report->ctr = $metrics['ctr'];
                $report->viewable_impressions = $metrics['viewable'];
                $report->measurable_impressions = $metrics['measurable'];
                $report->viewability_rate = $metrics['viewability'];
                $report->delivery_percent = $metrics['delivery_percent'];
                $report->daily_breakdown = $metrics['daily'];
                $report->creative_breakdown = $metrics['creatives'];
                $report->ad_unit_breakdown = $metrics['adUnits'];
                $report->device_breakdown = $metrics['devices'];
            }
        }

        $pdf = $pdfService->buildPdf($report);

        return $pdf->stream($pdfService->filename($report))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function buildCampaignMonths(OpecGamReport $report): array
    {
        if (! $report->start_date || ! $report->end_date) {
            return [];
        }

        $ptMonths = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        $months = [];
        $cursor = $report->start_date->copy()->startOfMonth();
        $limit = $report->end_date->copy()->startOfMonth();
        $guard = 0;

        while ($cursor->lte($limit) && $guard < 36) {
            $mStart = $cursor->copy()->startOfMonth();
            if ($mStart->lt($report->start_date)) {
                $mStart = $report->start_date->copy();
            }
            $mEnd = $cursor->copy()->endOfMonth();
            if ($mEnd->gt($report->end_date)) {
                $mEnd = $report->end_date->copy();
            }

            $months[] = [
                'key' => $cursor->format('Y-m'),
                'label' => ($ptMonths[(int) $cursor->format('n')] ?? $cursor->format('m')) . '/' . $cursor->format('y'),
                'start' => $mStart->format('Y-m-d'),
                'end' => $mEnd->format('Y-m-d'),
            ];

            $cursor->addMonthNoOverflow();
            $guard++;
        }

        return $months;
    }

    private function resolveClampedRange(OpecGamReport $report, mixed $rawStart, mixed $rawEnd): array
    {
        if (! $report->start_date || ! $report->end_date) {
            return ['', '', true];
        }

        $campStart = $report->start_date->copy()->startOfDay();
        $campEnd = $report->end_date->copy()->startOfDay();
        $start = $campStart->copy();
        $end = $campEnd->copy();

        if (is_string($rawStart) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart)) {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $rawStart)->startOfDay();
                if ($parsed->lt($campStart)) {
                    $parsed = $campStart->copy();
                } elseif ($parsed->gt($campEnd)) {
                    $parsed = $campEnd->copy();
                }
                $start = $parsed;
            } catch (Throwable $e) {
            }
        }

        if (is_string($rawEnd) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd)) {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $rawEnd)->startOfDay();
                if ($parsed->lt($campStart)) {
                    $parsed = $campStart->copy();
                } elseif ($parsed->gt($campEnd)) {
                    $parsed = $campEnd->copy();
                }
                $end = $parsed;
            } catch (Throwable $e) {
            }
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');
        $isFullRange = ($startStr === $campStart->format('Y-m-d') && $endStr === $campEnd->format('Y-m-d'));

        return [$startStr, $endStr, $isFullRange];
    }

    private function extractGamMetrics(array $res, int $contracted): array
    {
        $daily = array_values(
            $res['daily_breakdown']
                ?? $res['daily']
                ?? $res['breakdowns']['daily']
                ?? []
        );
        $creatives = array_values(
            $res['creative_breakdown']
                ?? $res['creatives']
                ?? $res['breakdowns']['creatives']
                ?? []
        );
        $adUnits = array_values(
            $res['ad_unit_breakdown']
                ?? $res['ad_units']
                ?? $res['adUnits']
                ?? $res['breakdowns']['ad_units']
                ?? []
        );
        $devices = array_values(
            $res['device_breakdown']
                ?? $res['devices']
                ?? $res['breakdowns']['devices']
                ?? []
        );

        $delivered = (int) round((float) (
            $res['delivered_impressions']
                ?? $res['impressions']
                ?? $res['totals']['impressions']
                ?? $res['summary']['impressions']
                ?? array_sum(array_map(fn ($x) => (int) ($x['impressions'] ?? 0), $daily))
        ));
        $clicks = (int) round((float) (
            $res['total_clicks']
                ?? $res['clicks']
                ?? $res['totals']['clicks']
                ?? $res['summary']['clicks']
                ?? array_sum(array_map(fn ($x) => (int) ($x['clicks'] ?? 0), $daily))
        ));
        $viewable = (int) round((float) (
            $res['viewable_impressions']
                ?? $res['viewable']
                ?? $res['totals']['viewable']
                ?? $res['summary']['viewable']
                ?? array_sum(array_map(fn ($x) => (int) ($x['viewable'] ?? 0), $daily))
        ));
        $measurable = (int) round((float) (
            $res['measurable_impressions']
                ?? $res['measurable']
                ?? $res['totals']['measurable']
                ?? $res['summary']['measurable']
                ?? array_sum(array_map(fn ($x) => (int) ($x['measurable'] ?? 0), $daily))
        ));

        $ctr = $delivered > 0 ? round(($clicks / $delivered) * 100, 4) : 0.0;
        $viewability = $measurable > 0
            ? round(($viewable / $measurable) * 100, 2)
            : round((float) (
                $res['viewability_rate']
                    ?? $res['viewability']
                    ?? $res['totals']['viewability']
                    ?? $res['summary']['viewability']
                    ?? 0
            ), 2);

        $deliveryPercent = $contracted > 0 ? round(($delivered / $contracted) * 100, 2) : 0.0;

        return [
            'delivered' => $delivered,
            'clicks' => $clicks,
            'ctr' => $ctr,
            'viewable' => $viewable,
            'measurable' => $measurable,
            'viewability' => $viewability,
            'delivery_percent' => $deliveryPercent,
            'daily' => $daily,
            'creatives' => $creatives,
            'adUnits' => $adUnits,
            'devices' => $devices,
        ];
    }

    private function sanitizeCreatives(array $raw): array
    {
        $out = [];
        foreach ($raw as $c) {
            $out[] = [
                'size' => (string) ($c['size'] ?? '—'),
                'name' => (string) ($c['name'] ?? 'Criativo'),
                'impressions' => (int) ($c['impressions'] ?? 0),
                'clicks' => (int) ($c['clicks'] ?? 0),
                'ctr' => (float) ($c['ctr'] ?? 0),
                'viewability' => (float) ($c['viewability'] ?? 0),
                'image_url' => ! empty($c['image_url']) ? (string) $c['image_url'] : null,
                'preview_url' => ! empty($c['preview_url']) ? (string) $c['preview_url'] : null,
                'destination_url' => ! empty($c['destination_url']) ? (string) $c['destination_url'] : null,
                'width' => ! empty($c['width']) ? (int) $c['width'] : null,
                'height' => ! empty($c['height']) ? (int) $c['height'] : null,
            ];
        }

        return $out;
    }

    private function formatRangeLabel(string $startStr, string $endStr): string
    {
        $s = preg_match('/^\d{4}-\d{2}-\d{2}$/', $startStr) ? Carbon::createFromFormat('Y-m-d', $startStr)->format('d/m/Y') : '—';
        $e = preg_match('/^\d{4}-\d{2}-\d{2}$/', $endStr) ? Carbon::createFromFormat('Y-m-d', $endStr)->format('d/m/Y') : '—';

        return "{$s} a {$e}";
    }

    private function buildClientPayload(OpecGamReport $report, string $startStr, string $endStr, bool $isFullRange): array
    {
        $delivered = (int) ($report->delivered_impressions ?? 0);
        $contracted = (int) ($report->contracted_impressions ?? 0);
        $clicks = (int) ($report->total_clicks ?? 0);
        $ctr = (float) ($report->ctr ?? ($delivered > 0 ? ($clicks / $delivered) * 100 : 0));
        $viewability = (float) ($report->viewability_rate ?? 0);
        $pctGoal = $contracted > 0 ? round(($delivered / $contracted) * 100, 1) : null;

        return [
            'start_date' => $startStr,
            'end_date' => $endStr,
            'period_label' => $this->formatRangeLabel($startStr, $endStr),
            'is_full_range' => $isFullRange,
            'delivered' => $delivered,
            'contracted' => $contracted,
            'clicks' => $clicks,
            'ctr' => $ctr,
            'viewability' => $viewability,
            'pct_goal' => $pctGoal,
            'daily' => array_values($report->daily_breakdown ?? []),
            'creatives' => $this->sanitizeCreatives($report->creative_breakdown ?? []),
            'adUnits' => array_values($report->ad_unit_breakdown ?? []),
            'devices' => array_values($report->device_breakdown ?? []),
            'updated_at_label' => $report->updated_at
                ? $report->updated_at->format('d/m/Y \à\s H:i')
                : now()->format('d/m/Y \à\s H:i'),
            'updated_time' => $report->updated_at
                ? $report->updated_at->format('H:i')
                : now()->format('H:i'),
        ];
    }

    private function buildPayloadFromMetrics(OpecGamReport $report, array $metrics, string $startStr, string $endStr, bool $isFullRange): array
    {
        $delivered = (int) ($metrics['delivered'] ?? 0);
        $contracted = (int) ($report->contracted_impressions ?? 0);
        $pctGoal = $contracted > 0 ? round(($delivered / $contracted) * 100, 1) : null;

        return [
            'start_date' => $startStr,
            'end_date' => $endStr,
            'period_label' => $this->formatRangeLabel($startStr, $endStr),
            'is_full_range' => $isFullRange,
            'delivered' => $delivered,
            'contracted' => $contracted,
            'clicks' => (int) ($metrics['clicks'] ?? 0),
            'ctr' => (float) ($metrics['ctr'] ?? 0),
            'viewability' => (float) ($metrics['viewability'] ?? 0),
            'pct_goal' => $pctGoal,
            'daily' => array_values($metrics['daily'] ?? []),
            'creatives' => $this->sanitizeCreatives($metrics['creatives'] ?? []),
            'adUnits' => array_values($metrics['adUnits'] ?? []),
            'devices' => array_values($metrics['devices'] ?? []),
            'updated_at_label' => (string) ($metrics['fetched_at'] ?? now()->format('d/m/Y \à\s H:i')),
            'updated_time' => (string) ($metrics['fetched_time'] ?? now()->format('H:i')),
        ];
    }

    private function buildLocalFilteredPayload(OpecGamReport $report, string $startStr, string $endStr): array
    {
        $daily = array_values(array_filter(
            $report->daily_breakdown ?? [],
            fn ($row) => isset($row['date']) && $row['date'] >= $startStr && $row['date'] <= $endStr
        ));

        $delivered = array_sum(array_map(fn ($r) => (int) ($r['impressions'] ?? 0), $daily));
        $clicks = array_sum(array_map(fn ($r) => (int) ($r['clicks'] ?? 0), $daily));
        $viewable = array_sum(array_map(fn ($r) => (int) ($r['viewable'] ?? 0), $daily));
        $measurable = array_sum(array_map(fn ($r) => (int) ($r['measurable'] ?? 0), $daily));
        $ctr = $delivered > 0 ? round(($clicks / $delivered) * 100, 4) : 0.0;
        $viewability = $measurable > 0 ? round(($viewable / $measurable) * 100, 2) : 0.0;
        $contracted = (int) ($report->contracted_impressions ?? 0);
        $pctGoal = $contracted > 0 ? round(($delivered / $contracted) * 100, 1) : null;

        return [
            'start_date' => $startStr,
            'end_date' => $endStr,
            'period_label' => $this->formatRangeLabel($startStr, $endStr),
            'is_full_range' => false,
            'delivered' => $delivered,
            'contracted' => $contracted,
            'clicks' => $clicks,
            'ctr' => $ctr,
            'viewability' => $viewability,
            'pct_goal' => $pctGoal,
            'daily' => $daily,
            'creatives' => $this->sanitizeCreatives($report->creative_breakdown ?? []),
            'adUnits' => array_values($report->ad_unit_breakdown ?? []),
            'devices' => array_values($report->device_breakdown ?? []),
            'updated_at_label' => $report->updated_at
                ? $report->updated_at->format('d/m/Y \à\s H:i')
                : now()->format('d/m/Y \à\s H:i'),
            'updated_time' => $report->updated_at
                ? $report->updated_at->format('H:i')
                : now()->format('H:i'),
        ];
    }
}
