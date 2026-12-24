<?php

namespace App\Services;

use App\Models\GamSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GoogleAdManagerService
{
    private const API_BASE = 'https://admanager.googleapis.com/v1';
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const OAUTH_SCOPE = 'https://www.googleapis.com/auth/admanager';

    public function setting(): ?GamSetting
    {
        return GamSetting::current();
    }

    public function isReady(): bool
    {
        $setting = $this->setting();

        return $setting !== null
            && $setting->is_active
            && filled($setting->network_code)
            && $setting->hasCredentials();
    }

    public function clearTokenCache(): void
    {
        $setting = $this->setting();
        if ($setting) {
            Cache::forget($this->tokenCacheKey($setting));
        }
    }

    public function testConnection(?GamSetting $override = null): array
    {
        $setting = $override ?: $this->setting();
        if (! $setting || blank($setting->network_code)) {
            throw new RuntimeException('Informe o Network Code da rede do Google Ad Manager.');
        }

        if (! $setting->hasCredentials()) {
            throw new RuntimeException('Credenciais JSON da Service Account não configuradas ou inválidas.');
        }

        $token = $this->getAccessToken($setting, forceRefresh: true);
        $networkCode = preg_replace('/\D+/', '', (string) $setting->network_code);

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->get(self::API_BASE . "/networks/{$networkCode}");

        if (! $response->successful()) {
            $err = $this->extractApiError($response->json(), $response->body(), $response->status());
            throw new RuntimeException("Falha ao consultar rede {$networkCode}: {$err}");
        }

        $data = $response->json();

        return [
            'network_code' => (string) ($data['networkCode'] ?? $networkCode),
            'display_name' => (string) ($data['displayName'] ?? 'Rede Google Ad Manager'),
            'currency_code' => (string) ($data['currencyCode'] ?? 'BRL'),
            'time_zone' => (string) ($data['timeZone'] ?? 'America/Sao_Paulo'),
            'test_network' => (bool) ($data['testNetwork'] ?? false),
        ];
    }

    public function listOrders(string $search = '', int $pageSize = 100): array
    {
        $setting = $this->requireReadySetting();
        $token = $this->getAccessToken($setting);
        $networkCode = preg_replace('/\D+/', '', (string) $setting->network_code);

        $query = ['pageSize' => max(10, min(200, $pageSize))];
        $url = self::API_BASE . "/networks/{$networkCode}/orders";

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(25)
            ->get($url, array_merge($query, ['orderBy' => 'update_time desc']));

        if ($response->status() === 400) {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(25)
                ->get($url, $query);
        }

        if (! $response->successful()) {
            $err = $this->extractApiError($response->json(), $response->body(), $response->status());
            throw new RuntimeException("Erro ao listar pedidos do Ad Manager: {$err}");
        }

        $rawOrders = $response->json('orders') ?? [];
        $needle = mb_strtolower(trim($search));
        $items = [];

        foreach ($rawOrders as $row) {
            $namePath = (string) ($row['name'] ?? '');
            $orderId = (string) ($row['orderId'] ?? '');
            if ($orderId === '' && preg_match('/orders\/(\d+)$/', $namePath, $m)) {
                $orderId = $m[1];
            }

            $displayName = (string) ($row['displayName'] ?? "Pedido #{$orderId}");
            $status = (string) ($row['status'] ?? '');

            if ($needle !== '') {
                $hay = mb_strtolower("{$orderId} {$displayName} {$status}");
                if (! str_contains($hay, $needle)) {
                    continue;
                }
            }

            $items[] = [
                'id' => $orderId,
                'name' => $displayName,
                'status' => $status,
                'start_date' => $this->parseIsoDate($row['startTime'] ?? null),
                'end_date' => $this->parseIsoDate($row['endTime'] ?? null),
                'advertiser' => (string) ($row['advertiser'] ?? ''),
                'delivered_impressions' => (int) ($row['totalImpressionsDelivered'] ?? 0),
                'delivered_clicks' => (int) ($row['totalClicksDelivered'] ?? 0),
            ];
        }

        return $items;
    }

    public function fetchOrderReport(string $gamOrderId, string $startDate, string $endDate): array
    {
        $setting = $this->requireReadySetting();
        $token = $this->getAccessToken($setting);
        $networkCode = preg_replace('/\D+/', '', (string) $setting->network_code);
        $cleanOrderId = preg_replace('/\D+/', '', $gamOrderId);

        if ($cleanOrderId === '') {
            throw new RuntimeException('ID do Pedido (Order ID) no Ad Manager inválido.');
        }

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        if ($end->lt($start)) {
            throw new RuntimeException('A data final não pode ser anterior à data inicial.');
        }

        $fullMetrics = [
            'AD_SERVER_IMPRESSIONS',
            'AD_SERVER_CLICKS',
            'AD_SERVER_CTR',
            'AD_SERVER_ACTIVE_VIEW_VIEWABLE_IMPRESSIONS',
            'AD_SERVER_ACTIVE_VIEW_MEASURABLE_IMPRESSIONS',
            'AD_SERVER_ACTIVE_VIEW_VIEWABLE_IMPRESSIONS_RATE',
        ];
        $basicMetrics = [
            'AD_SERVER_IMPRESSIONS',
            'AD_SERVER_CLICKS',
            'AD_SERVER_CTR',
        ];

        $dailyRows = $this->runAdHocReportWithFallback($token, $networkCode, $cleanOrderId, $start, $end, ['DATE'], $fullMetrics, $basicMetrics);
        $creativeRows = $this->runAdHocReportWithFallback($token, $networkCode, $cleanOrderId, $start, $end, ['RENDERED_CREATIVE_SIZE', 'CREATIVE_NAME', 'CREATIVE_ID'], $fullMetrics, $basicMetrics);
        $adUnitRows = $this->runAdHocReportWithFallback($token, $networkCode, $cleanOrderId, $start, $end, ['AD_UNIT_NAME'], $fullMetrics, $basicMetrics);
        $deviceRows = $this->runAdHocReportWithFallback($token, $networkCode, $cleanOrderId, $start, $end, ['DEVICE_CATEGORY_NAME'], $fullMetrics, $basicMetrics);

        $daily = [];
        $totImp = 0;
        $totClicks = 0;
        $totViewable = 0;
        $totMeasurable = 0;

        foreach ($dailyRows as $r) {
            $d = $this->normalizeDateDimension($r['dims'][0] ?? '');
            $imp = (int) round($r['metrics'][0] ?? 0);
            $clk = (int) round($r['metrics'][1] ?? 0);
            $ctr = $imp > 0 ? round(($clk / $imp) * 100, 4) : 0.0;
            $viewable = (int) round($r['metrics'][3] ?? 0);
            $measurable = (int) round($r['metrics'][4] ?? 0);
            $vRate = $measurable > 0 ? round(($viewable / $measurable) * 100, 2) : round(((float) ($r['metrics'][5] ?? 0)) * 100, 2);

            $totImp += $imp;
            $totClicks += $clk;
            $totViewable += $viewable;
            $totMeasurable += $measurable;

            $daily[] = [
                'date' => $d,
                'impressions' => $imp,
                'clicks' => $clk,
                'ctr' => $ctr,
                'viewable' => $viewable,
                'measurable' => $measurable,
                'viewability' => $vRate,
            ];
        }
        usort($daily, fn ($a, $b) => strcmp($a['date'], $b['date']));

        $creatives = [];
        $creativeIds = [];
        foreach ($creativeRows as $r) {
            $size = trim((string) ($r['dims'][0] ?? ''));
            $name = trim((string) ($r['dims'][1] ?? ''));
            $creativeId = preg_replace('/\D+/', '', (string) ($r['dims'][2] ?? ''));
            $imp = (int) round($r['metrics'][0] ?? 0);
            $clk = (int) round($r['metrics'][1] ?? 0);
            $viewable = (int) round($r['metrics'][3] ?? 0);
            $measurable = (int) round($r['metrics'][4] ?? 0);

            if ($creativeId !== '' && $creativeId !== '0') {
                $creativeIds[$creativeId] = $creativeId;
            }

            $creatives[] = [
                'creative_id' => $creativeId !== '' && $creativeId !== '0' ? $creativeId : null,
                'size' => $size !== '' ? $size : 'Não informado',
                'name' => $name !== '' ? $name : 'Criativo sem nome',
                'impressions' => $imp,
                'clicks' => $clk,
                'ctr' => $imp > 0 ? round(($clk / $imp) * 100, 4) : 0.0,
                'viewability' => $measurable > 0 ? round(($viewable / $measurable) * 100, 2) : 0.0,
                'image_url' => null,
                'preview_url' => null,
                'destination_url' => null,
                'width' => null,
                'height' => null,
                'gam_url' => $creativeId !== '' && $creativeId !== '0'
                    ? "https://admanager.google.com/{$networkCode}#creatives/creative/detail/creative_id={$creativeId}"
                    : null,
            ];
        }
        usort($creatives, fn ($a, $b) => $b['impressions'] <=> $a['impressions']);

        // Buscar prévia e imagem dos criativos em lote (máx. 40 únicos, com fallback silencioso)
        $creativeMeta = [];
        $idsToFetch = array_slice(array_values($creativeIds), 0, 40);
        if (!empty($idsToFetch)) {
            foreach (array_chunk($idsToFetch, 12) as $chunk) {
                try {
                    $responses = \Illuminate\Support\Facades\Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($chunk, $token, $networkCode) {
                        foreach ($chunk as $cid) {
                            $pool->as($cid)
                                ->withToken($token)
                                ->acceptJson()
                                ->timeout(8)
                                ->get("https://admanager.googleapis.com/v1/networks/{$networkCode}/creatives/{$cid}");
                        }
                    });
                    foreach ($chunk as $cid) {
                        $res = $responses[$cid] ?? null;
                        if ($res instanceof \Illuminate\Http\Client\Response && $res->successful()) {
                            $d = $res->json() ?? [];
                            $imgAsset = $d['imageCreative']['primaryImageAsset'] ?? [];
                            $creativeMeta[$cid] = [
                                'image_url' => !empty($imgAsset['assetUrl']) ? (string) $imgAsset['assetUrl'] : null,
                                'preview_url' => !empty($d['previewUrl']) ? (string) $d['previewUrl'] : null,
                                'destination_url' => !empty($d['imageCreative']['destinationUrl'])
                                    ? (string) $d['imageCreative']['destinationUrl']
                                    : (!empty($d['destinationUrl']) ? (string) $d['destinationUrl'] : null),
                                'width' => (int) ($imgAsset['size']['width'] ?? $d['size']['width'] ?? 0) ?: null,
                                'height' => (int) ($imgAsset['size']['height'] ?? $d['size']['height'] ?? 0) ?: null,
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    // Falha pontual de prévia nunca deve bloquear o relatório principal
                }
            }
        }

        foreach ($creatives as &$crItem) {
            $cid = $crItem['creative_id'] ?? null;
            if ($cid && isset($creativeMeta[$cid])) {
                $crItem = array_merge($crItem, $creativeMeta[$cid]);
            }
        }
        unset($crItem);

        $adUnits = [];
        foreach ($adUnitRows as $r) {
            $unit = trim((string) ($r['dims'][0] ?? ''));
            $imp = (int) round($r['metrics'][0] ?? 0);
            $clk = (int) round($r['metrics'][1] ?? 0);
            $viewable = (int) round($r['metrics'][3] ?? 0);
            $measurable = (int) round($r['metrics'][4] ?? 0);
            $adUnits[] = [
                'name' => $unit !== '' ? $unit : 'Bloco padrão',
                'impressions' => $imp,
                'clicks' => $clk,
                'ctr' => $imp > 0 ? round(($clk / $imp) * 100, 4) : 0.0,
                'viewability' => $measurable > 0 ? round(($viewable / $measurable) * 100, 2) : 0.0,
            ];
        }
        usort($adUnits, fn ($a, $b) => $b['impressions'] <=> $a['impressions']);

        $devices = [];
        foreach ($deviceRows as $r) {
            $dev = trim((string) ($r['dims'][0] ?? ''));
            $imp = (int) round($r['metrics'][0] ?? 0);
            $clk = (int) round($r['metrics'][1] ?? 0);
            $viewable = (int) round($r['metrics'][3] ?? 0);
            $measurable = (int) round($r['metrics'][4] ?? 0);
            $devices[] = [
                'name' => $this->translateDevice($dev),
                'impressions' => $imp,
                'clicks' => $clk,
                'ctr' => $imp > 0 ? round(($clk / $imp) * 100, 4) : 0.0,
                'viewability' => $measurable > 0 ? round(($viewable / $measurable) * 100, 2) : 0.0,
            ];
        }
        usort($devices, fn ($a, $b) => $b['impressions'] <=> $a['impressions']);

        $overallCtr = $totImp > 0 ? round(($totClicks / $totImp) * 100, 4) : 0.0;
        $overallViewability = $totMeasurable > 0 ? round(($totViewable / $totMeasurable) * 100, 2) : 0.0;

        return [
            'totals' => [
                'impressions' => $totImp,
                'clicks' => $totClicks,
                'ctr' => $overallCtr,
                'viewable_impressions' => $totViewable,
                'measurable_impressions' => $totMeasurable,
                'viewability_rate' => $overallViewability,
            ],
            'daily_breakdown' => $daily,
            'creative_breakdown' => $creatives,
            'ad_unit_breakdown' => $adUnits,
            'device_breakdown' => $devices,
            'synced_at' => now()->toIso8601String(),
        ];
    }

    private function runAdHocReportWithFallback(
        string $token,
        string $networkCode,
        string $orderId,
        Carbon $start,
        Carbon $end,
        array $dimensions,
        array $primaryMetrics,
        array $fallbackMetrics
    ): array {
        try {
            return $this->runAdHocReport($token, $networkCode, $orderId, $start, $end, $dimensions, $primaryMetrics);
        } catch (Throwable $e) {
            if ($fallbackMetrics !== $primaryMetrics && str_contains(mb_strtolower($e->getMessage()), 'active_view')) {
                return $this->runAdHocReport($token, $networkCode, $orderId, $start, $end, $dimensions, $fallbackMetrics);
            }
            throw $e;
        }
    }

    private function runAdHocReport(
        string $token,
        string $networkCode,
        string $orderId,
        Carbon $start,
        Carbon $end,
        array $dimensions,
        array $metrics
    ): array {
        $createPayload = [
            'displayName' => '[OPEC Auto] ' . $orderId . ' ' . implode('_', $dimensions) . ' ' . now()->format('YmdHis'),
            'visibility' => 'HIDDEN',
            'reportDefinition' => [
                'reportType' => 'HISTORICAL',
                'dimensions' => $dimensions,
                'metrics' => $metrics,
                'dateRange' => [
                    'fixed' => [
                        'startDate' => [
                            'year' => (int) $start->year,
                            'month' => (int) $start->month,
                            'day' => (int) $start->day,
                        ],
                        'endDate' => [
                            'year' => (int) $end->year,
                            'month' => (int) $end->month,
                            'day' => (int) $end->day,
                        ],
                    ],
                ],
                'filters' => [
                    [
                        'fieldFilter' => [
                            'field' => ['dimension' => 'ORDER_ID'],
                            'operation' => 'IN',
                            'values' => [
                                ['intValue' => $orderId],
                            ],
                        ],
                    ],
                ],
                'timeZoneSource' => 'PUBLISHER',
            ],
        ];

        $createResp = Http::withToken($token)
            ->acceptJson()
            ->timeout(25)
            ->post(self::API_BASE . "/networks/{$networkCode}/reports", $createPayload);

        if (! $createResp->successful()) {
            $err = $this->extractApiError($createResp->json(), $createResp->body(), $createResp->status());
            throw new RuntimeException("Erro ao criar relatório ({$dimensions[0]}): {$err}");
        }

        $reportName = (string) ($createResp->json('name') ?? '');
        if ($reportName === '') {
            throw new RuntimeException('A API do Ad Manager não retornou o identificador do relatório.');
        }

        try {
            $runResp = Http::withToken($token)
                ->acceptJson()
                ->timeout(25)
                ->post(self::API_BASE . "/{$reportName}:run", (object) []);

            if (! $runResp->successful()) {
                $err = $this->extractApiError($runResp->json(), $runResp->body(), $runResp->status());
                throw new RuntimeException("Erro ao executar relatório ({$dimensions[0]}): {$err}");
            }

            $op = $runResp->json();
            $opName = (string) ($op['name'] ?? '');
            $done = (bool) ($op['done'] ?? false);

            $attempts = 0;
            while (! $done && $opName !== '' && $attempts < 20) {
                usleep(1200000);
                $attempts++;
                $pollResp = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(20)
                    ->get(self::API_BASE . "/{$opName}");

                if (! $pollResp->successful()) {
                    $err = $this->extractApiError($pollResp->json(), $pollResp->body(), $pollResp->status());
                    throw new RuntimeException("Erro ao consultar status do relatório: {$err}");
                }

                $op = $pollResp->json();
                $done = (bool) ($op['done'] ?? false);
            }

            if (! $done) {
                throw new RuntimeException('Tempo limite excedido aguardando o processamento do relatório no Ad Manager.');
            }

            if (! empty($op['error'])) {
                $msg = (string) ($op['error']['message'] ?? json_encode($op['error']));
                throw new RuntimeException("Erro no processamento do Ad Manager: {$msg}");
            }

            $resultName = (string) ($op['response']['reportResult'] ?? '');
            if ($resultName === '') {
                return [];
            }

            $rows = [];
            $pageToken = null;
            do {
                $params = ['pageSize' => 1000];
                if ($pageToken) {
                    $params['pageToken'] = $pageToken;
                }

                $fetchResp = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(25)
                    ->get(self::API_BASE . "/{$resultName}:fetchRows", $params);

                if (! $fetchResp->successful()) {
                    $err = $this->extractApiError($fetchResp->json(), $fetchResp->body(), $fetchResp->status());
                    throw new RuntimeException("Erro ao baixar linhas do relatório: {$err}");
                }

                $payload = $fetchResp->json();
                foreach (($payload['rows'] ?? []) as $row) {
                    $dims = [];
                    foreach (($row['dimensionValues'] ?? []) as $dv) {
                        $dims[] = $this->extractTypedValue($dv);
                    }

                    $mets = [];
                    $group = $row['metricValueGroups'][0]['primaryValues'] ?? [];
                    foreach ($group as $mv) {
                        $mets[] = (float) $this->extractNumericValue($mv);
                    }

                    $rows[] = ['dims' => $dims, 'metrics' => $mets];
                }

                $pageToken = $payload['nextPageToken'] ?? null;
            } while ($pageToken);

            return $rows;
        } finally {
            try {
                Http::withToken($token)->timeout(10)->delete(self::API_BASE . "/{$reportName}");
            } catch (Throwable) {
                // limpeza silenciosa
            }
        }
    }

    private function requireReadySetting(): GamSetting
    {
        $setting = $this->setting();
        if (! $setting || ! $setting->is_active) {
            throw new RuntimeException('A integração com o Google Ad Manager está desativada. Ative em Admin → Google Ad Manager (API).');
        }
        if (blank($setting->network_code) || ! $setting->hasCredentials()) {
            throw new RuntimeException('Configure o Network Code e o JSON da Service Account em Admin → Google Ad Manager (API).');
        }

        return $setting;
    }

    private function getAccessToken(GamSetting $setting, bool $forceRefresh = false): string
    {
        $cacheKey = $this->tokenCacheKey($setting);
        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $creds = $setting->decryptedCredentials();
        if (! is_array($creds)) {
            throw new RuntimeException('JSON da Service Account inválido ou corrompido.');
        }

        $clientEmail = (string) ($creds['client_email'] ?? '');
        $privateKey = (string) ($creds['private_key'] ?? '');
        $tokenUri = (string) ($creds['token_uri'] ?? self::OAUTH_TOKEN_URL);

        if ($clientEmail === '' || $privateKey === '') {
            throw new RuntimeException('O JSON da Service Account precisa conter "client_email" e "private_key".');
        }

        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $clientEmail,
            'scope' => self::OAUTH_SCOPE,
            'aud' => $tokenUri,
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $unsignedJwt = "{$header}.{$claims}";
        $signature = '';
        $ok = @openssl_sign($unsignedJwt, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (! $ok) {
            throw new RuntimeException('Não foi possível assinar o token JWT com a private_key informada. Verifique se o JSON foi colado inteiro.');
        }

        $assertion = $unsignedJwt . '.' . $this->base64UrlEncode($signature);

        $resp = Http::asForm()
            ->acceptJson()
            ->timeout(20)
            ->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);

        if (! $resp->successful()) {
            $err = $this->extractApiError($resp->json(), $resp->body(), $resp->status());
            throw new RuntimeException("Falha na autenticação OAuth2 do Google: {$err}");
        }

        $token = (string) ($resp->json('access_token') ?? '');
        if ($token === '') {
            throw new RuntimeException('O Google não retornou o access_token esperado.');
        }

        $ttl = max(300, ((int) ($resp->json('expires_in') ?? 3600)) - 300);
        Cache::put($cacheKey, $token, $ttl);

        return $token;
    }

    private function tokenCacheKey(GamSetting $setting): string
    {
        return 'gam_oauth_token_' . $setting->id . '_' . md5((string) $setting->updated_at);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function extractTypedValue(array $val): string
    {
        if (isset($val['stringValue'])) {
            return (string) $val['stringValue'];
        }
        if (isset($val['intValue'])) {
            return (string) $val['intValue'];
        }
        if (isset($val['doubleValue'])) {
            return (string) $val['doubleValue'];
        }
        if (isset($val['dateValue']) && is_array($val['dateValue'])) {
            $d = $val['dateValue'];
            return sprintf('%04d-%02d-%02d', (int) ($d['year'] ?? 0), (int) ($d['month'] ?? 0), (int) ($d['day'] ?? 0));
        }

        return '';
    }

    private function extractNumericValue(array $val): float
    {
        if (isset($val['intValue'])) {
            return (float) $val['intValue'];
        }
        if (isset($val['doubleValue'])) {
            return (float) $val['doubleValue'];
        }
        if (isset($val['stringValue']) && is_numeric($val['stringValue'])) {
            return (float) $val['stringValue'];
        }

        return 0.0;
    }

    private function normalizeDateDimension(string $raw): string
    {
        $raw = trim($raw);
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $raw, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }

        return $raw;
    }

    private function parseIsoDate(?string $iso): string
    {
        if (! $iso) {
            return '';
        }
        try {
            return Carbon::parse($iso)->format('Y-m-d');
        } catch (Throwable) {
            return '';
        }
    }

    private function translateDevice(string $name): string
    {
        $map = [
            'DESKTOP' => 'Desktop',
            'SMARTPHONE' => 'Mobile (Smartphone)',
            'TABLET' => 'Tablet',
            'CONNECTED_TV' => 'Smart TV / CTV',
            'FEATURE_PHONE' => 'Celular Básico',
            'SET_TOP_BOX' => 'Set-Top Box',
        ];
        $key = strtoupper(str_replace(' ', '_', trim($name)));

        return $map[$key] ?? ($name !== '' ? $name : 'Outros');
    }

    private function extractApiError(?array $json, string $rawBody, int $status): string
    {
        if (is_array($json)) {
            if (! empty($json['error']['message'])) {
                return "HTTP {$status}: " . $json['error']['message'];
            }
            if (! empty($json['error_description'])) {
                return "HTTP {$status}: " . $json['error_description'];
            }
            if (! empty($json['error']) && is_string($json['error'])) {
                return "HTTP {$status}: " . $json['error'];
            }
        }

        return "HTTP {$status}: " . mb_substr(trim(strip_tags($rawBody)), 0, 260);
    }
}
