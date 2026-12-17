<?php

namespace App\Http\Controllers;

use App\Models\PlanProduct;
use App\Models\PlanProposal;
use App\Services\OnlyOfficeService;
use App\Services\Planning\PlanPptxExporterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OnlyOfficeController extends Controller
{
    public function editProposal(
        Request $request,
        PlanProposal $proposal,
        PlanPptxExporterService $exporter,
        OnlyOfficeService $onlyOffice
    ): View {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        if (! $onlyOffice->isConfigured()) {
            return view('portal.onlyoffice-editor', [
                'errorMessage' => 'ONLYOFFICE_URL não está configurado no .env.',
                'pageTitle' => 'Editor ONLYOFFICE',
                'badge' => 'Proposta',
                'backUrl' => route('portal.planning.index'),
            ]);
        }

        $forceSystem = $request->query('source') === 'system';
        $includePrices = $request->query('prices', '1') !== '0';

        $useRevised = (! $forceSystem)
            && $request->query('source') === 'revised'
            && $proposal->hasRevisedPptx();

        $isDraft = false;
        if ($useRevised) {
            $absPath = storage_path('app/public/' . ltrim((string) $proposal->revised_pptx_path, '/'));
            $filename = $proposal->revised_pptx_original_name ?: ($proposal->proposal_number . '-revisado.pptx');
        } else {
            $isDraft = true;
            $relDraft = "plan-proposals/onlyoffice/draft-proposal-{$proposal->id}.pptx";
            $absPath = storage_path('app/public/' . $relDraft);
            $this->ensureDirectory(dirname($absPath));

            $binary = $exporter->exportBinary($proposal, $includePrices);
            $this->atomicWrite($absPath, $binary);

            $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $proposal->proposal_number . '-' . $proposal->title);
            $filename = trim((string) $safeName, '-') . '.pptx';
        }

        $key = $onlyOffice->buildDocumentKey('proposal', (int) $proposal->id, $absPath) . '_' . substr(md5(microtime(true) . rand()), 0, 8);
        $downloadUrl = $this->makeSignedUrl('onlyoffice.download', 'proposal', (int) $proposal->id, 12, [
            'draft' => $isDraft ? '1' : '0',
        ]);
        $callbackUrl = $this->makeSignedUrl('onlyoffice.callback', 'proposal', (int) $proposal->id, 24);

        $config = $onlyOffice->buildEditorConfig($key, $filename, $downloadUrl, $callbackUrl, $user);

        return view('portal.onlyoffice-editor', [
            'serverUrl' => $onlyOffice->serverUrl(),
            'config' => $config,
            'pageTitle' => $proposal->proposal_number . ' — ' . $proposal->title,
            'badge' => $isDraft ? 'Proposta (base do sistema)' : 'Proposta (versão revisada)',
            'backUrl' => route('portal.planning.index'),
            'downloadPptxUrl' => route('portal.planning.pptx', ['proposal' => $proposal->id]),
            'resetSystemUrl' => route('portal.planning.onlyoffice.proposal', ['proposal' => $proposal->id, 'source' => 'system']),
            'needsUpload' => false,
            'errorMessage' => null,
        ]);
    }

    public function editProduct(
        Request $request,
        PlanProduct $planProduct,
        OnlyOfficeService $onlyOffice
    ): View {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        if (! $onlyOffice->isConfigured()) {
            return view('portal.onlyoffice-editor', [
                'errorMessage' => 'ONLYOFFICE_URL não está configurado no .env.',
                'pageTitle' => $planProduct->name,
                'badge' => 'Produto',
                'backUrl' => route('portal.planning.index'),
            ]);
        }

        $relPath = ltrim((string) $planProduct->pptx_template_path, '/');
        $absPath = $relPath !== '' ? storage_path('app/public/' . $relPath) : '';

        if ($absPath === '' || ! is_file($absPath)) {
            return view('portal.onlyoffice-editor', [
                'serverUrl' => $onlyOffice->serverUrl(),
                'config' => null,
                'pageTitle' => $planProduct->name,
                'badge' => 'Template do Produto',
                'backUrl' => route('portal.planning.index'),
                'needsUpload' => true,
                'uploadUrl' => route('portal.planning.onlyoffice.product.upload', ['planProduct' => $planProduct->id]),
                'errorMessage' => null,
            ]);
        }

        $filename = basename($absPath);
        $key = $onlyOffice->buildDocumentKey('product', (int) $planProduct->id, $absPath);
        $downloadUrl = $this->makeSignedUrl('onlyoffice.download', 'product', (int) $planProduct->id, 12);
        $callbackUrl = $this->makeSignedUrl('onlyoffice.callback', 'product', (int) $planProduct->id, 24);

        $config = $onlyOffice->buildEditorConfig($key, $filename, $downloadUrl, $callbackUrl, $user);

        return view('portal.onlyoffice-editor', [
            'serverUrl' => $onlyOffice->serverUrl(),
            'config' => $config,
            'pageTitle' => $planProduct->name,
            'badge' => 'Template do Produto',
            'backUrl' => route('portal.planning.index'),
            'needsUpload' => false,
            'uploadUrl' => route('portal.planning.onlyoffice.product.upload', ['planProduct' => $planProduct->id]),
            'errorMessage' => null,
        ]);
    }

    public function uploadProductPptx(Request $request, PlanProduct $planProduct): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPlanning(), 403);

        $request->validate([
            'pptx_file' => ['required', 'file', 'mimes:pptx,zip', 'max:51200'],
        ]);

        $file = $request->file('pptx_file');
        $safeSlug = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($planProduct->slug ?: 'produto-' . $planProduct->id));
        $relPath = 'plan-products/templates/' . trim((string) $safeSlug, '-') . '-' . $planProduct->id . '.pptx';
        $absPath = storage_path('app/public/' . $relPath);
        $this->ensureDirectory(dirname($absPath));

        $this->atomicWrite($absPath, (string) file_get_contents($file->getRealPath()));

        try { app(\App\Services\Planning\PptxPreviewExtractorService::class)->extractFromPublicPath($relPath, 'prod_' . $planProduct->id); } catch (\Throwable $e) {}
        $planProduct->forceFill([
            'pptx_template_path' => $relPath,
        ])->save();

        return redirect()->route('portal.planning.onlyoffice.product', ['planProduct' => $planProduct->id]);
    }

    public function download(Request $request, string $type, int $id, OnlyOfficeService $onlyOffice): BinaryFileResponse
    {
        if (! $this->hasValidUrlSignature($request, 'onlyoffice.download', $type, $id)) {
            Log::warning('ONLYOFFICE download: assinatura inválida', ['type' => $type, 'id' => $id]);
            abort(403, 'Assinatura inválida.');
        }

        $headerToken = $onlyOffice->extractHeaderToken($request);
        if ($onlyOffice->hasJwtSecret() && $headerToken !== null && $onlyOffice->decodeJwt($headerToken) === null) {
            Log::warning('ONLYOFFICE download: JWT header inválido', ['type' => $type, 'id' => $id]);
            abort(403, 'Token JWT inválido.');
        }

        if ($type === 'proposal') {
            $proposal = PlanProposal::findOrFail($id);
            if ($request->query('draft') === '1') {
                $absPath = storage_path("app/public/plan-proposals/onlyoffice/draft-proposal-{$proposal->id}.pptx");
            } else {
                abort_unless($proposal->hasRevisedPptx(), 404);
                $absPath = storage_path('app/public/' . ltrim((string) $proposal->revised_pptx_path, '/'));
            }
        } elseif ($type === 'product') {
            $product = PlanProduct::findOrFail($id);
            $rel = ltrim((string) $product->pptx_template_path, '/');
            abort_if($rel === '', 404);
            $absPath = storage_path('app/public/' . $rel);
        } else {
            abort(404);
        }

        abort_unless(is_file($absPath), 404);

        return response()->file($absPath, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function callback(Request $request, string $type, int $id, OnlyOfficeService $onlyOffice): JsonResponse
    {
        if (! $this->hasValidUrlSignature($request, 'onlyoffice.callback', $type, $id)) {
            Log::warning('ONLYOFFICE callback: assinatura de URL inválida', ['type' => $type, 'id' => $id]);
            return response()->json(['error' => 1], 403);
        }

        $rawBody = $request->json()->all();
        if (! is_array($rawBody) || $rawBody === []) {
            $decoded = json_decode((string) $request->getContent(), true);
            $rawBody = is_array($decoded) ? $decoded : [];
        }

        $verified = $onlyOffice->verifyCallbackJwt($request, $rawBody);
        if ($verified === null) {
            Log::warning('ONLYOFFICE callback: JWT inválido', ['type' => $type, 'id' => $id]);
            return response()->json(['error' => 1], 403);
        }

        $status = (int) ($verified['status'] ?? $rawBody['status'] ?? 0);
        $fileUrl = $verified['url'] ?? $rawBody['url'] ?? null;

        Log::info('ONLYOFFICE callback recebido', [
            'type' => $type,
            'id' => $id,
            'status' => $status,
            'has_url' => ! empty($fileUrl),
        ]);

        if (in_array($status, [2, 6], true) && is_string($fileUrl) && $fileUrl !== '') {
            try {
                $response = Http::timeout(90)->get($fileUrl);
                if (! $response->successful()) {
                    Log::error('ONLYOFFICE callback: falha ao baixar arquivo salvo', [
                        'http_status' => $response->status(),
                        'url' => $fileUrl,
                    ]);
                    return response()->json(['error' => 1]);
                }

                $binary = $response->body();
                if (strlen($binary) < 100 || substr($binary, 0, 2) !== 'PK') {
                    Log::error('ONLYOFFICE callback: arquivo baixado não é um PPTX válido', [
                        'bytes' => strlen($binary),
                    ]);
                    return response()->json(['error' => 1]);
                }

                if ($type === 'proposal') {
                    $proposal = PlanProposal::findOrFail($id);
                    $relPath = "plan-proposals/revised/proposta-{$proposal->id}.pptx";
                    $absPath = storage_path('app/public/' . $relPath);
                    $this->ensureDirectory(dirname($absPath));
                    $this->atomicWrite($absPath, $binary);

                    $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $proposal->proposal_number . '-' . $proposal->title);
                    $origName = $proposal->revised_pptx_original_name ?: (trim((string) $safeName, '-') . '-revisado.pptx');

                    $proposal->forceFill([
                        'revised_pptx_path' => $relPath,
                        'revised_pptx_original_name' => $origName,
                        'revised_pptx_uploaded_at' => now(),
                    ])->save();
                } elseif ($type === 'product') {
                    $product = PlanProduct::findOrFail($id);
                    $relPath = ltrim((string) $product->pptx_template_path, '/');
                    if ($relPath === '') {
                        $safeSlug = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($product->slug ?: 'produto-' . $product->id));
                        $relPath = 'plan-products/templates/' . trim((string) $safeSlug, '-') . '-' . $product->id . '.pptx';
                    }
                    $absPath = storage_path('app/public/' . $relPath);
                    $this->ensureDirectory(dirname($absPath));
                    $this->atomicWrite($absPath, $binary);

                    if ($product->pptx_template_path !== $relPath) {
                        $product->forceFill(['pptx_template_path' => $relPath])->save();
                    }
                } else {
                    return response()->json(['error' => 1], 404);
                }
            } catch (\Throwable $e) {
                Log::error('ONLYOFFICE callback: exceção ao salvar', [
                    'type' => $type,
                    'id' => $id,
                    'error' => $e->getMessage(),
                ]);
                return response()->json(['error' => 1]);
            }
        }

        return response()->json(['error' => 0]);
    }

    private function makeSignedUrl(string $routeName, string $type, int $id, int $ttlHours, array $extra = []): string
    {
        $exp = now()->addHours($ttlHours)->timestamp;
        $draft = (string) ($extra['draft'] ?? '0');
        $sig = $this->computeSignature($routeName, $type, $id, $draft, $exp);

        $url = route($routeName, array_merge($extra, [
            'type' => $type,
            'id' => $id,
            'exp' => $exp,
            'sig' => $sig,
        ]));

        if (str_starts_with((string) config('app.url'), 'https://')) {
            $url = (string) preg_replace('/^http:\/\//i', 'https://', $url);
        }

        return $url;
    }

    private function hasValidUrlSignature(Request $request, string $routeName, string $type, int $id): bool
    {
        $exp = (int) $request->query('exp', 0);
        $sig = (string) $request->query('sig', '');
        if ($exp < time() || $sig === '') {
            return false;
        }

        $draft = (string) $request->query('draft', '0');
        $expected = $this->computeSignature($routeName, $type, $id, $draft, $exp);

        return hash_equals($expected, $sig);
    }

    private function computeSignature(string $routeName, string $type, int $id, string $draft, int $exp): string
    {
        return hash_hmac(
            'sha256',
            "{$routeName}|{$type}|{$id}|{$draft}|{$exp}",
            (string) config('app.key')
        );
    }

    private function ensureDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    private function atomicWrite(string $absPath, string $binary): void
    {
        $tmp = $absPath . '.tmp.' . uniqid('', true);
        file_put_contents($tmp, $binary);
        rename($tmp, $absPath);
    }
}
