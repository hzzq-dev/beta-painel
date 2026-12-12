<?php

namespace App\Services\Planning;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class PlanPptxImporterService
{
    /**
     * Extrai slides (título, subtítulo, corpo e imagens) de um arquivo .pptx.
     *
     * @return array<int, array<string, mixed>>
     */
    public function importFromUploadedFile(UploadedFile $file, ?int $vehicleId = null): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($realPath) !== true) {
            return [];
        }

        $slideFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^ppt/slides/slide(\d+)\.xml$#i', $name, $m)) {
                $slideFiles[(int) $m[1]] = $name;
            }
        }
        ksort($slideFiles);

        $importedImages = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (is_string($entry) && preg_match('#^ppt/media/(.+)$#i', $entry, $m)) {
                $ext = strtolower(pathinfo($m[1], PATHINFO_EXTENSION));
                if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
                    continue;
                }
                $bytes = $zip->getFromIndex($i);
                if ($bytes !== false && strlen($bytes) > 0) {
                    $diskPath = 'planning/imported-slides/' . date('Y/m/') . Str::random(14) . '.' . $ext;
                    Storage::disk('public')->put($diskPath, $bytes);
                    $importedImages[basename($entry)] = $diskPath;
                }
            }
        }

        $slides = [];
        $seq = 0;

        foreach ($slideFiles as $slideNum => $slideEntry) {
            $xmlStr = $zip->getFromName($slideEntry);
            if (! is_string($xmlStr) || $xmlStr === '') {
                continue;
            }

            $paragraphs = $this->extractParagraphs($xmlStr);
            $slidePhotos = $this->extractSlideImages($zip, $slideNum, $importedImages);

            if ($paragraphs === [] && $slidePhotos === []) {
                continue;
            }

            $seq++;
            $title = $paragraphs[0] ?? ('Lâmina ' . $seq);
            $subtitle = $paragraphs[1] ?? '';
            $bodyLines = array_slice($paragraphs, $subtitle !== '' ? 2 : 1);
            $body = implode("\n", $bodyLines);

            $slides[] = [
                'id' => 'imp-' . $slideNum . '-' . Str::random(5),
                'type' => 'custom',
                'vehicle_id' => $vehicleId,
                'product_id' => null,
                'title' => Str::limit($title, 110, '...'),
                'subtitle' => Str::limit($subtitle, 140, '...'),
                'body' => $body,
                'photos' => array_slice($slidePhotos, 0, 4),
                'source_slide_image' => $slidePhotos[0] ?? null,
                'enabled' => true,
                'custom_edited' => true,
            ];
        }

        $zip->close();

        return $slides;
    }

    /**
     * @return array<int, string>
     */
    private function extractParagraphs(string $xmlStr): array
    {
        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlStr);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $lines = [];
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');

        foreach ($xpath->query('//a:p') as $pNode) {
            $parts = [];
            foreach ($xpath->query('.//a:t', $pNode) as $tNode) {
                $txt = trim((string) $tNode->textContent);
                if ($txt !== '') {
                    $parts[] = $txt;
                }
            }
            $line = trim(preg_replace('/\s+/', ' ', implode(' ', $parts)));
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * @param array<string, string> $importedImages
     * @return array<int, string>
     */
    private function extractSlideImages(ZipArchive $zip, int $slideNum, array $importedImages): array
    {
        $relsEntry = "ppt/slides/_rels/slide{$slideNum}.xml.rels";
        $relsXml = $zip->getFromName($relsEntry);
        if (! is_string($relsXml) || $relsXml === '') {
            return [];
        }

        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($relsXml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $found = [];
        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            $target = (string) $rel->getAttribute('Target');
            if ($target === '') {
                continue;
            }
            $base = basename(str_replace('\\', '/', $target));
            if (isset($importedImages[$base]) && ! in_array($importedImages[$base], $found, true)) {
                $found[] = $importedImages[$base];
            }
        }

        return $found;
    }
}