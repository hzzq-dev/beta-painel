<?php

namespace App\Services\Planning;

use App\Services\OnlyOfficeService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class PptxPreviewExtractorService
{
    /**
     * Gera pré-visualizações das lâminas de um .pptx no disk public.
     * Tenta converter via ONLYOFFICE ConvertService -> PDF -> PNG (gs), com fallback limpo sem véu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function extractFromPublicPath(string $relPath, string|int $cacheKey): array
    {
        $relPath = ltrim($relPath, '/');
        $disk = Storage::disk('public');
        if ($relPath === '' || ! $disk->exists($relPath)) {
            return [];
        }

        $absPath = $disk->path($relPath);
        $previewDirRel = 'plan-products/previews/' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $cacheKey);
        if ($disk->exists($previewDirRel)) {
            $disk->deleteDirectory($previewDirRel);
        }
        $disk->makeDirectory($previewDirRel);

        $version = @filemtime($absPath) ?: time();
        $slideTextsByIndex = $this->extractTextsPerSlide($absPath);

        // 1. Tenta renderização fiel via ONLYOFFICE ConvertService + Ghostscript (gs)
        $renderedUrls = $this->tryRenderViaOnlyOfficeAndGs($relPath, $absPath, $disk->path($previewDirRel), $previewDirRel, $version);
        if (! empty($renderedUrls)) {
            $slidesOut = [];
            foreach ($renderedUrls as $idx => $imgUrl) {
                $texts = $slideTextsByIndex[$idx] ?? [];
                $title = $texts[0] ?? ('Lâmina ' . ($idx + 1));
                $body = count($texts) > 1 ? implode(' • ', array_slice($texts, 1, 6)) : '';
                $slidesOut[] = [
                    'index' => $idx,
                    'label' => 'Lâmina ' . ($idx + 1),
                    'title' => \Illuminate\Support\Str::limit($title, 90),
                    'subtitle' => 'Prévia do PPTX',
                    'body' => \Illuminate\Support\Str::limit($body, 220),
                    'imgUrl' => $imgUrl,
                ];
            }

            return $slidesOut;
        }

        // 2. Fallback: extrai imagens e textos das lâminas sem véu esbranquiçado sobre a arte
        $zip = new ZipArchive();
        if ($zip->open($absPath) !== true) {
            return [];
        }

        $slideEntries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^ppt/slides/slide(\d+)\.xml$#', $name, $m)) {
                $slideEntries[(int) $m[1]] = $name;
            }
        }
        ksort($slideEntries);

        $slidesOut = [];
        $displayIdx = 0;

        foreach ($slideEntries as $slideNum => $slideXmlPath) {
            $texts = $slideTextsByIndex[$displayIdx] ?? [];
            $title = $texts[0] ?? ('Lâmina ' . ($displayIdx + 1));
            $body = count($texts) > 1 ? implode(' • ', array_slice($texts, 1, 8)) : '';

            $slideImages = [];
            $relsPath = "ppt/slides/_rels/slide{$slideNum}.xml.rels";
            $relsContent = $zip->getFromName($relsPath);
            if ($relsContent !== false) {
                foreach ($this->findImageTargets($relsContent) as $mediaTarget) {
                    $mediaZipPath = $this->normalizeZipTarget($mediaTarget);
                    $mediaBytes = $zip->getFromName($mediaZipPath);
                    if ($mediaBytes !== false && strlen($mediaBytes) > 0) {
                        $slideImages[] = $mediaBytes;
                    }
                }
            }

            $composedRel = "{$previewDirRel}/slide_{$displayIdx}_preview.png";
            $composedAbs = $disk->path($composedRel);
            $this->renderSlideCompositePng($composedAbs, $displayIdx + 1, $texts, $slideImages);

            $imgUrl = $disk->exists($composedRel)
                ? ($disk->url($composedRel) . '?v=' . $version)
                : null;

            $slidesOut[] = [
                'index' => $displayIdx,
                'label' => 'Lâmina ' . ($displayIdx + 1),
                'title' => \Illuminate\Support\Str::limit($title, 90),
                'subtitle' => 'Prévia do PPTX',
                'body' => \Illuminate\Support\Str::limit($body, 220),
                'imgUrl' => $imgUrl,
            ];
            $displayIdx++;
        }

        $zip->close();

        return $slidesOut;
    }

    /**
     * @return array<int, string> URLs públicas das imagens geradas por slide
     */
    private function tryRenderViaOnlyOfficeAndGs(
        string $relPath,
        string $absPptxPath,
        string $previewDirAbs,
        string $previewDirRel,
        int $version
    ): array {
        $gsBin = is_executable('/usr/bin/gs') ? '/usr/bin/gs' : trim((string) @shell_exec('command -v gs 2>/dev/null'));
        if ($gsBin === '') {
            return [];
        }

        /** @var OnlyOfficeService $oo */
        $oo = app(OnlyOfficeService::class);
        if (! $oo->isConfigured()) {
            return [];
        }

        $publicUrl = Storage::disk('public')->url($relPath);
        $key = substr(hash('sha256', $relPath . '|' . @filesize($absPptxPath) . '|' . $version), 0, 20);

        $payload = [
            'async' => false,
            'filetype' => 'pptx',
            'key' => $key,
            'outputtype' => 'pdf',
            'title' => basename($relPath, '.pptx') . '.pdf',
            'url' => $publicUrl,
        ];

        if ($oo->hasJwtSecret()) {
            $payload['token'] = $oo->encodeJwt($payload);
        }

        $convertEndpoint = rtrim($oo->serverUrl(), '/') . '/ConvertService.ashx';

        try {
            $resp = Http::timeout(45)->acceptJson()->post($convertEndpoint, $payload);
            if (! $resp->successful()) {
                return [];
            }

            $data = $resp->json();
            if (! is_array($data)) {
                return [];
            }

            $pdfUrl = $data['fileUrl'] ?? ($data['url'] ?? null);
            if (! is_string($pdfUrl) || $pdfUrl === '') {
                return [];
            }

            $pdfResp = Http::timeout(45)->get($pdfUrl);
            if (! $pdfResp->successful()) {
                return [];
            }

            $pdfBytes = $pdfResp->body();
            if (strlen($pdfBytes) < 100 || ! str_starts_with($pdfBytes, '%PDF')) {
                return [];
            }

            $tmpPdf = tempnam(sys_get_temp_dir(), 'oo_prev_');
            if ($tmpPdf === false) {
                return [];
            }
            $tmpPdfFile = $tmpPdf . '.pdf';
            @rename($tmpPdf, $tmpPdfFile);
            file_put_contents($tmpPdfFile, $pdfBytes);

            $outPattern = rtrim($previewDirAbs, '/') . '/page_%d.png';
            $cmd = escapeshellarg($gsBin)
                . ' -dBATCH -dNOPAUSE -sDEVICE=png16m -r150 -dTextAlphaBits=4 -dGraphicsAlphaBits=4'
                . ' -sOutputFile=' . escapeshellarg($outPattern)
                . ' ' . escapeshellarg($tmpPdfFile) . ' 2>&1';
            @exec($cmd, $outLines, $exitCode);
            @unlink($tmpPdfFile);

            if ($exitCode !== 0) {
                return [];
            }

            $pages = glob(rtrim($previewDirAbs, '/') . '/page_*.png') ?: [];
            natsort($pages);
            $urls = [];
            $idx = 0;
            foreach ($pages as $pFile) {
                $finalRel = "{$previewDirRel}/slide_{$idx}_preview.png";
                $finalAbs = Storage::disk('public')->path($finalRel);
                @rename($pFile, $finalAbs);
                if (is_file($finalAbs)) {
                    $urls[] = Storage::disk('public')->url($finalRel) . '?v=' . $version;
                    $idx++;
                }
            }

            return $urls;
        } catch (\Throwable $e) {
            Log::debug('PptxPreviewExtractorService: conversão ONLYOFFICE/GS indisponível, usando fallback', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function extractTextsPerSlide(string $absPptxPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($absPptxPath) !== true) {
            return [];
        }

        $slideEntries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^ppt/slides/slide(\d+)\.xml$#', $name, $m)) {
                $slideEntries[(int) $m[1]] = $name;
            }
        }
        ksort($slideEntries);

        $result = [];
        $idx = 0;
        foreach ($slideEntries as $slideXmlPath) {
            $xmlContent = $zip->getFromName($slideXmlPath);
            $result[$idx] = is_string($xmlContent) ? $this->extractSlideTexts($xmlContent) : [];
            $idx++;
        }
        $zip->close();

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private function extractSlideTexts(string $xmlContent): array
    {
        $sx = @simplexml_load_string($xmlContent);
        if (! $sx) {
            return [];
        }
        $sx->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $paragraphs = $sx->xpath('//a:p') ?: [];
        $lines = [];

        foreach ($paragraphs as $p) {
            $p->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $runs = $p->xpath('.//a:t') ?: [];
            $line = '';
            foreach ($runs as $tNode) {
                $line .= (string) $tNode;
            }
            $line = trim((string) preg_replace('/\s+/', ' ', $line));
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return array_values(array_unique($lines));
    }

    /**
     * @return array<int, string>
     */
    private function findImageTargets(string $relsContent): array
    {
        $sx = @simplexml_load_string($relsContent);
        if (! $sx) {
            return [];
        }
        $targets = [];
        foreach ($sx->Relationship as $rel) {
            $type = (string) ($rel['Type'] ?? '');
            $target = (string) ($rel['Target'] ?? '');
            if ($target !== '' && str_contains(strtolower($type), '/image')) {
                $targets[] = $target;
            }
        }

        return $targets;
    }

    private function normalizeZipTarget(string $target): string
    {
        $target = ltrim($target, '/');
        if (str_starts_with($target, '../')) {
            $target = 'ppt/' . substr($target, 3);
        } elseif (! str_starts_with($target, 'ppt/')) {
            $target = 'ppt/slides/' . $target;
        }

        $parts = [];
        foreach (explode('/', $target) as $seg) {
            if ($seg === '' || $seg === '.') {
                continue;
            }
            if ($seg === '..') {
                array_pop($parts);
            } else {
                $parts[] = $seg;
            }
        }

        return implode('/', $parts);
    }

    /**
     * @param array<int, string> $texts
     * @param array<int, string> $imageBlobs
     */
    private function renderSlideCompositePng(string $outAbs, int $slideNumber, array $texts, array $imageBlobs): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            if (! empty($imageBlobs)) {
                file_put_contents($outAbs, $imageBlobs[0]);
            }
            return;
        }

        $w = 1280;
        $h = 720;
        $canvas = imagecreatetruecolor($w, $h);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        $bgColor = imagecolorallocate($canvas, 245, 246, 250);
        imagefill($canvas, 0, 0, $bgColor);

        $bestBg = null;
        $bestArea = 0;
        $otherImgs = [];

        foreach ($imageBlobs as $blob) {
            $im = @imagecreatefromstring($blob);
            if (! $im) {
                continue;
            }
            $iw = imagesx($im);
            $ih = imagesy($im);
            $area = $iw * $ih;
            if ($area > $bestArea && $iw >= 600 && $ih >= 300) {
                if ($bestBg) {
                    $otherImgs[] = $bestBg;
                }
                $bestBg = $im;
                $bestArea = $area;
            } else {
                $otherImgs[] = $im;
            }
        }

        if ($bestBg) {
            $bw = imagesx($bestBg);
            $bh = imagesy($bestBg);
            $scale = max($w / max(1, $bw), $h / max(1, $bh));
            $dw = max(1, (int) round($bw * $scale));
            $dh = max(1, (int) round($bh * $scale));
            $dx = (int) round(($w - $dw) / 2);
            $dy = (int) round(($h - $dh) / 2);
            imagecopyresampled($canvas, $bestBg, $dx, $dy, 0, 0, $dw, $dh, $bw, $bh);
            imagedestroy($bestBg);
        }

        foreach ($otherImgs as $extra) {
            if (is_resource($extra) || $extra instanceof \GdImage) {
                @imagedestroy($extra);
            }
        }

        if (! $bestBg) {
            $mutedText = imagecolorallocate($canvas, 55, 65, 81);
            $title = ! empty($texts) ? $this->asciiSafe(mb_substr($texts[0], 0, 80)) : "Lamina {$slideNumber}";
            imagestring($canvas, 5, 64, 150, $title, $mutedText);
        }

        imagepng($canvas, $outAbs);
        imagedestroy($canvas);
    }

    private function asciiSafe(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        return is_string($converted) ? $converted : preg_replace('/[^\x20-\x7E]/', '', $text);
    }
}
