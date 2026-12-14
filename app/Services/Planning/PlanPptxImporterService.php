<?php

namespace App\Services\Planning;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class PlanPptxImporterService
{
    private const CANVAS_W = 1280.0;
    private const CANVAS_H = 720.0;

    private const NS_P = 'http://schemas.openxmlformats.org/presentationml/2006/main';
    private const NS_A = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /** @var array<string, string> */
    private array $themeColors = [];

    /** @var array<string, string> */
    private array $clrMap = [
        'bg1' => 'lt1',
        'tx1' => 'dk1',
        'bg2' => 'lt2',
        'tx2' => 'dk2',
        'accent1' => 'accent1',
        'accent2' => 'accent2',
        'accent3' => 'accent3',
        'accent4' => 'accent4',
        'accent5' => 'accent5',
        'accent6' => 'accent6',
        'hlink' => 'hlink',
        'folHlink' => 'folHlink',
    ];

    private string $majorFont = 'Montserrat';
    private string $minorFont = 'Montserrat';

    private float $slideCx = 12192000.0;
    private float $slideCy = 6858000.0;
    private float $emuPerPxX = 9525.0;
    private float $emuPerPxY = 9525.0;
    private float $fontScaleFactor = 1.3333333;

    /** @var array<string, array{path: string, width: int, height: int}> */
    private array $mediaCache = [];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function importFromUploadedFile(UploadedFile $file, ?int $vehicleId = null): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return [];
        }

        return $this->importFromPath($realPath, $vehicleId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function importFromPath(string $realPath, ?int $vehicleId = null): array
    {
        if (! is_file($realPath)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($realPath) !== true) {
            return [];
        }

        $this->mediaCache = [];
        $this->loadThemeAndMasterDefaults($zip);
        $slideEntries = $this->resolveOrderedSlideEntries($zip);

        $slides = [];
        $seq = 0;

        foreach ($slideEntries as $entry) {
            $xmlStr = $zip->getFromName($entry);
            if (! is_string($xmlStr) || $xmlStr === '') {
                continue;
            }

            $dom = $this->loadXml($xmlStr);
            if (! $dom) {
                continue;
            }

            $seq++;
            $xpath = $this->makeXpath($dom);
            $rels = $this->readRelationships($zip, $entry);

            [$bgColor, $bgImagePath] = $this->resolveSlideBackground($zip, $xpath, $entry, $rels);

            $objects = [];
            $textSnippets = [];
            $photos = [];
            if ($bgImagePath) {
                $photos[] = $bgImagePath;
            }

            $spTree = $xpath->query('/p:sld/p:cSld/p:spTree')->item(0);
            if ($spTree instanceof DOMElement) {
                $this->parseContainerChildren(
                    $zip,
                    $xpath,
                    $spTree,
                    $entry,
                    $rels,
                    null,
                    $objects,
                    $textSnippets,
                    $photos
                );
            }

            $notes = $this->extractSlideNotes($zip, $entry, $rels);

            if ($objects === [] && ! $bgImagePath && $bgColor === '#1e1b4b' && $notes === '') {
                continue;
            }

            $title = $textSnippets[0] ?? ('Lâmina ' . $seq);
            $subtitle = $textSnippets[1] ?? '';
            $bodyLines = array_slice($textSnippets, $subtitle !== '' ? 2 : 1);

            $slides[] = [
                'id' => 'imp-' . $seq . '-' . Str::random(5),
                'uid' => 'studio_imp_' . $seq . '_' . Str::random(6),
                'type' => 'custom',
                'vehicle_id' => $vehicleId,
                'product_id' => null,
                'layout' => 'canvas_16_9',
                'title' => Str::limit(trim($title), 110, '...'),
                'subtitle' => Str::limit(trim($subtitle), 140, '...'),
                'body' => implode("\n", $bodyLines),
                'notes' => $notes,
                'background_image' => $bgImagePath,
                'preview_image' => $bgImagePath ?? ($photos[0] ?? null),
                'photos' => array_values(array_unique(array_slice($photos, 0, 6))),
                'canvas_json' => [
                    'version' => '5.3.0',
                    'objects' => $objects,
                    'background' => $bgColor,
                ],
                'text_boxes' => [],
                'enabled' => true,
                'custom_edited' => true,
            ];
        }

        $zip->close();

        return $slides;
    }

    private function loadThemeAndMasterDefaults(ZipArchive $zip): void
    {
        $this->themeColors = [
            'dk1' => '#000000',
            'lt1' => '#ffffff',
            'dk2' => '#1f2937',
            'lt2' => '#f3f4f6',
            'accent1' => '#5b117a',
            'accent2' => '#ec1e79',
            'accent3' => '#f97316',
            'accent4' => '#0ea5e9',
            'accent5' => '#10b981',
            'accent6' => '#eab308',
            'hlink' => '#2563eb',
            'folHlink' => '#7c3aed',
        ];
        $this->majorFont = 'Montserrat';
        $this->minorFont = 'Montserrat';
        $this->slideCx = 12192000.0;
        $this->slideCy = 6858000.0;

        $presXml = $zip->getFromName('ppt/presentation.xml');
        if (is_string($presXml) && $presXml !== '') {
            $dom = $this->loadXml($presXml);
            if ($dom) {
                $xp = $this->makeXpath($dom);
                $sz = $xp->query('//p:sldSz')->item(0);
                if ($sz instanceof DOMElement) {
                    $cx = (float) $sz->getAttribute('cx');
                    $cy = (float) $sz->getAttribute('cy');
                    if ($cx > 0 && $cy > 0) {
                        $this->slideCx = $cx;
                        $this->slideCy = $cy;
                    }
                }
            }
        }

        $this->emuPerPxX = $this->slideCx / self::CANVAS_W;
        $this->emuPerPxY = $this->slideCy / self::CANVAS_H;

        $slideHeightPt = $this->slideCy / 12700.0;
        $this->fontScaleFactor = $slideHeightPt > 0 ? (self::CANVAS_H / $slideHeightPt) : (4.0 / 3.0);

        $themeXml = $zip->getFromName('ppt/theme/theme1.xml');
        if (is_string($themeXml) && $themeXml !== '') {
            $dom = $this->loadXml($themeXml);
            if ($dom) {
                $xp = $this->makeXpath($dom);
                foreach ($xp->query('//a:clrScheme/*') as $node) {
                    if (! ($node instanceof DOMElement)) {
                        continue;
                    }
                    $key = $node->localName;
                    $srgb = $xp->query('./a:srgbClr', $node)->item(0);
                    $sys = $xp->query('./a:sysClr', $node)->item(0);
                    if ($srgb instanceof DOMElement && $srgb->getAttribute('val') !== '') {
                        $this->themeColors[$key] = '#' . strtolower($srgb->getAttribute('val'));
                    } elseif ($sys instanceof DOMElement && $sys->getAttribute('lastClr') !== '') {
                        $this->themeColors[$key] = '#' . strtolower($sys->getAttribute('lastClr'));
                    }
                }
                $maj = $xp->query('//a:fontScheme/a:majorFont/a:latin')->item(0);
                if ($maj instanceof DOMElement && trim($maj->getAttribute('typeface')) !== '') {
                    $this->majorFont = $this->normalizeStudioFont($maj->getAttribute('typeface'));
                }
                $min = $xp->query('//a:fontScheme/a:minorFont/a:latin')->item(0);
                if ($min instanceof DOMElement && trim($min->getAttribute('typeface')) !== '') {
                    $this->minorFont = $this->normalizeStudioFont($min->getAttribute('typeface'));
                }
            }
        }

        $masterXml = $zip->getFromName('ppt/slideMasters/slideMaster1.xml');
        if (is_string($masterXml) && $masterXml !== '') {
            $dom = $this->loadXml($masterXml);
            if ($dom) {
                $xp = $this->makeXpath($dom);
                $cm = $xp->query('//p:clrMap')->item(0);
                if ($cm instanceof DOMElement) {
                    foreach (array_keys($this->clrMap) as $k) {
                        $val = $cm->getAttribute($k);
                        if ($val !== '') {
                            $this->clrMap[$k] = $val;
                        }
                    }
                }
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function resolveOrderedSlideEntries(ZipArchive $zip): array
    {
        $ordered = [];
        $presXml = $zip->getFromName('ppt/presentation.xml');
        if (is_string($presXml) && $presXml !== '') {
            $rels = $this->readRelationships($zip, 'ppt/presentation.xml');
            $dom = $this->loadXml($presXml);
            if ($dom) {
                $xp = $this->makeXpath($dom);
                foreach ($xp->query('//p:sldIdLst/p:sldId') as $node) {
                    if (! ($node instanceof DOMElement)) {
                        continue;
                    }
                    $rid = $node->getAttributeNS(self::NS_R, 'id') ?: $node->getAttribute('r:id');
                    if ($rid !== '' && isset($rels[$rid])) {
                        $target = $this->resolveZipTarget('ppt/presentation.xml', $rels[$rid]['target']);
                        if ($zip->locateName($target) !== false) {
                            $ordered[] = $target;
                        }
                    }
                }
            }
        }

        if ($ordered !== []) {
            return $ordered;
        }

        $fallback = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^ppt/slides/slide(\d+)\.xml$#i', $name, $m)) {
                $fallback[(int) $m[1]] = $name;
            }
        }
        ksort($fallback);

        return array_values($fallback);
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $slideRels
     * @return array{0: string, 1: ?string}
     */
    private function resolveSlideBackground(ZipArchive $zip, DOMXPath $slideXpath, string $slideEntry, array $slideRels): array
    {
                $hasOwnBg = $slideXpath->query('//p:cSld/p:bg/p:bgPr | //p:cSld/p:bg/p:bgRef')->length > 0;
                $hasOwnBg = $slideXpath->query('//p:cSld/p:bg/p:bgPr | //p:cSld/p:bg/p:bgRef')->length > 0;
        $res = $this->extractBackgroundFromXpath($zip, $slideXpath, $slideEntry, $slideRels);
        if ($hasOwnBg && $res !== null) {
            return $res;
        }
        if ($hasOwnBg && $res !== null) {
            return $res;
        }
        if ($res !== null) {
            return $res;
        }

        foreach ($slideRels as $rel) {
            if (str_ends_with($rel['type'], '/slideLayout')) {
                $layoutEntry = $this->resolveZipTarget($slideEntry, $rel['target']);
                $layoutXml = $zip->getFromName($layoutEntry);
                if (is_string($layoutXml) && $layoutXml !== '') {
                    $ldom = $this->loadXml($layoutXml);
                    if ($ldom) {
                        $lxp = $this->makeXpath($ldom);
                        $lrels = $this->readRelationships($zip, $layoutEntry);
                        $lres = $this->extractBackgroundFromXpath($zip, $lxp, $layoutEntry, $lrels);
                        if ($lres !== null) {
                            return $lres;
                        }
                        foreach ($lrels as $lrel) {
                            if (str_ends_with($lrel['type'], '/slideMaster')) {
                                $masterEntry = $this->resolveZipTarget($layoutEntry, $lrel['target']);
                                $masterXml = $zip->getFromName($masterEntry);
                                if (is_string($masterXml) && $masterXml !== '') {
                                    $mdom = $this->loadXml($masterXml);
                                    if ($mdom) {
                                        $mxp = $this->makeXpath($mdom);
                                        $mrels = $this->readRelationships($zip, $masterEntry);
                                        $mres = $this->extractBackgroundFromXpath($zip, $mxp, $masterEntry, $mrels);
                                        if ($mres !== null) {
                                            return $mres;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        return ['#ffffff', null];
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $rels
     * @return ?array{0: string, 1: ?string}
     */
    private function extractBackgroundFromXpath(ZipArchive $zip, DOMXPath $xpath, string $entry, array $rels): ?array
    {
        $bgPr = $xpath->query('//p:cSld/p:bg/p:bgPr')->item(0);
        if ($bgPr instanceof DOMElement) {
            $blip = $xpath->query('./a:blipFill/a:blip', $bgPr)->item(0);
            if ($blip instanceof DOMElement) {
                $rid = $blip->getAttributeNS(self::NS_R, 'embed') ?: $blip->getAttribute('r:embed');
                if ($rid !== '' && isset($rels[$rid])) {
                    $media = $this->extractMediaFile($zip, $this->resolveZipTarget($entry, $rels[$rid]['target']));
                    if ($media !== null) {
                        return ['#1e1b4b', $media['path']];
                    }
                }
            }

            $solid = $xpath->query('./a:solidFill', $bgPr)->item(0);
            if ($solid instanceof DOMElement) {
                [$hex] = $this->extractColorFromContainer($xpath, $solid);
                if ($hex !== null) {
                    return [$hex, null];
                }
            }

            $gs = $xpath->query('./a:gradFill/a:gsLst/a:gs', $bgPr)->item(0);
            if ($gs instanceof DOMElement) {
                [$hex] = $this->extractColorFromContainer($xpath, $gs);
                if ($hex !== null) {
                    return [$hex, null];
                }
            }
        }

        $bgRef = $xpath->query('//p:cSld/p:bg/p:bgRef')->item(0);
        $bgRefHex = null;
        if ($bgRef instanceof DOMElement) {
            [$bgRefHex] = $this->extractColorFromContainer($xpath, $bgRef);
        }

        // Em slideLayouts e slideMasters, muitas artes de fundo ficam como <p:pic> cobrindo o slide na spTree
        if (str_contains($entry, 'slideLayout') || str_contains($entry, 'slideMaster')) {
            foreach ($xpath->query('//p:cSld/p:spTree/p:pic') as $picNode) {
                if (! ($picNode instanceof DOMElement)) {
                    continue;
                }
                $xfrm = $xpath->query('./p:spPr/a:xfrm', $picNode)->item(0);
                if (! ($xfrm instanceof DOMElement)) {
                    continue;
                }
                $ext = $xpath->query('./a:ext', $xfrm)->item(0);
                if (! ($ext instanceof DOMElement)) {
                    continue;
                }
                $cx = (float) $ext->getAttribute('cx');
                $cy = (float) $ext->getAttribute('cy');
                if ($cx >= ($this->slideCx * 0.85) && $cy >= ($this->slideCy * 0.85)) {
                    $blip = $xpath->query('./p:blipFill/a:blip', $picNode)->item(0);
                    if ($blip instanceof DOMElement) {
                        $rid = $blip->getAttributeNS(self::NS_R, 'embed') ?: $blip->getAttribute('r:embed');
                        if ($rid !== '' && isset($rels[$rid])) {
                            $media = $this->extractMediaFile($zip, $this->resolveZipTarget($entry, $rels[$rid]['target']));
                            if ($media !== null) {
                                return [$bgRefHex ?? '#1e1b4b', $media['path']];
                            }
                        }
                    }
                }
            }
        }

        if ($bgRefHex !== null) {
            return [$bgRefHex, null];
        }

        return null;
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $rels
     * @param  ?array{offX: float, offY: float, sx: float, sy: float, chOffX: float, chOffY: float}  $grpCtx
     * @param  array<int, array<string, mixed>>  $objects
     * @param  array<int, string>  $textSnippets
     * @param  array<int, string>  $photos
     */
    private function parseContainerChildren(
        ZipArchive $zip,
        DOMXPath $xpath,
        DOMElement $container,
        string $slideEntry,
        array $rels,
        ?array $grpCtx,
        array &$objects,
        array &$textSnippets,
        array &$photos
    ): void {
        foreach ($container->childNodes as $child) {
            if (! ($child instanceof DOMElement)) {
                continue;
            }
            $tag = $child->localName;

            if ($tag === 'pic') {
                $obj = $this->parsePictureElement($zip, $xpath, $child, $slideEntry, $rels, $grpCtx, $photos);
                if ($obj !== null) {
                    $objects[] = $obj;
                }
            } elseif ($tag === 'sp' || $tag === 'cxnSp') {
                $parsed = $this->parseShapeElement($xpath, $child, $rels, $grpCtx, $textSnippets);
                foreach ($parsed as $pObj) {
                    $objects[] = $pObj;
                }
            } elseif ($tag === 'grpSp') {
                $childGrpCtx = $this->computeGroupTransform($xpath, $child, $grpCtx);
                $this->parseContainerChildren(
                    $zip,
                    $xpath,
                    $child,
                    $slideEntry,
                    $rels,
                    $childGrpCtx,
                    $objects,
                    $textSnippets,
                    $photos
                );
            } elseif ($tag === 'graphicFrame') {
                $tbl = $this->parseTableFrame($xpath, $child, $grpCtx, $textSnippets);
                if ($tbl !== null) {
                    $objects[] = $tbl;
                }
            }
        }
    }

    /**
     * @param  ?array{offX: float, offY: float, sx: float, sy: float, chOffX: float, chOffY: float}  $parentCtx
     * @return array{offX: float, offY: float, sx: float, sy: float, chOffX: float, chOffY: float}
     */
    private function computeGroupTransform(DOMXPath $xpath, DOMElement $grpEl, ?array $parentCtx): array
    {
        $xfrm = $xpath->query('./p:grpSpPr/a:xfrm', $grpEl)->item(0);
        if (! ($xfrm instanceof DOMElement)) {
            return $parentCtx ?? ['offX' => 0.0, 'offY' => 0.0, 'sx' => 1.0, 'sy' => 1.0, 'chOffX' => 0.0, 'chOffY' => 0.0];
        }

        $off = $xpath->query('./a:off', $xfrm)->item(0);
        $ext = $xpath->query('./a:ext', $xfrm)->item(0);
        $chOff = $xpath->query('./a:chOff', $xfrm)->item(0);
        $chExt = $xpath->query('./a:chExt', $xfrm)->item(0);

        $ox = ($off instanceof DOMElement) ? (float) $off->getAttribute('x') : 0.0;
        $oy = ($off instanceof DOMElement) ? (float) $off->getAttribute('y') : 0.0;
        $ex = ($ext instanceof DOMElement) ? (float) $ext->getAttribute('cx') : 0.0;
        $ey = ($ext instanceof DOMElement) ? (float) $ext->getAttribute('cy') : 0.0;

        $cox = ($chOff instanceof DOMElement) ? (float) $chOff->getAttribute('x') : $ox;
        $coy = ($chOff instanceof DOMElement) ? (float) $chOff->getAttribute('y') : $oy;
        $cex = ($chExt instanceof DOMElement) ? (float) $chExt->getAttribute('cx') : $ex;
        $cey = ($chExt instanceof DOMElement) ? (float) $chExt->getAttribute('cy') : $ey;

        if ($parentCtx !== null) {
            $ox = $parentCtx['offX'] + ($ox - $parentCtx['chOffX']) * $parentCtx['sx'];
            $oy = $parentCtx['offY'] + ($oy - $parentCtx['chOffY']) * $parentCtx['sy'];
            $ex *= $parentCtx['sx'];
            $ey *= $parentCtx['sy'];
        }

        $sx = ($cex > 0 && $ex > 0) ? ($ex / $cex) : 1.0;
        $sy = ($cey > 0 && $ey > 0) ? ($ey / $cey) : 1.0;

        return [
            'offX' => $ox,
            'offY' => $oy,
            'sx' => $sx,
            'sy' => $sy,
            'chOffX' => $cox,
            'chOffY' => $coy,
        ];
    }

    /**
     * @param  ?array{offX: float, offY: float, sx: float, sy: float, chOffX: float, chOffY: float}  $grpCtx
     * @return ?array{left: float, top: float, width: float, height: float, angle: float, flipX: bool, flipY: bool}
     */
    private function extractBox(DOMXPath $xpath, ?DOMElement $xfrm, ?array $grpCtx): ?array
    {
        if (! ($xfrm instanceof DOMElement)) {
            return null;
        }
        $off = $xpath->query('./a:off', $xfrm)->item(0);
        $ext = $xpath->query('./a:ext', $xfrm)->item(0);
        if (! ($off instanceof DOMElement) || ! ($ext instanceof DOMElement)) {
            return null;
        }

        $xEmu = (float) $off->getAttribute('x');
        $yEmu = (float) $off->getAttribute('y');
        $wEmu = (float) $ext->getAttribute('cx');
        $hEmu = (float) $ext->getAttribute('cy');

        if ($grpCtx !== null) {
            $xEmu = $grpCtx['offX'] + ($xEmu - $grpCtx['chOffX']) * $grpCtx['sx'];
            $yEmu = $grpCtx['offY'] + ($yEmu - $grpCtx['chOffY']) * $grpCtx['sy'];
            $wEmu *= $grpCtx['sx'];
            $hEmu *= $grpCtx['sy'];
        }

        $w = max(2.0, $wEmu / $this->emuPerPxX);
        $h = max(2.0, $hEmu / $this->emuPerPxY);
        $left = $xEmu / $this->emuPerPxX;
        $top = $yEmu / $this->emuPerPxY;

        $rotRaw = $xfrm->getAttribute('rot');
        $angle = $rotRaw !== '' ? fmod(((float) $rotRaw / 60000.0) + 360.0, 360.0) : 0.0;
        $flipX = in_array(strtolower($xfrm->getAttribute('flipH')), ['1', 'true'], true);
        $flipY = in_array(strtolower($xfrm->getAttribute('flipV')), ['1', 'true'], true);

        return [
            'left' => round($left, 2),
            'top' => round($top, 2),
            'width' => round($w, 2),
            'height' => round($h, 2),
            'angle' => round($angle, 2),
            'flipX' => $flipX,
            'flipY' => $flipY,
        ];
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $rels
     * @param  ?array{offX: float, offY: float, sx: float, sy: float, chOffX: float, chOffY: float}  $grpCtx
     * @param  array<int, string>  $photos
     * @return ?array<string, mixed>
     */
    private function parsePictureElement(
        ZipArchive $zip,
        DOMXPath $xpath,
        DOMElement $picEl,
        string $slideEntry,
        array $rels,
        ?array $grpCtx,
        array &$photos
    ): ?array {
        $xfrm = $xpath->query('./p:spPr/a:xfrm', $picEl)->item(0);
        $box = $this->extractBox($xpath, $xfrm instanceof DOMElement ? $xfrm : null, $grpCtx);
        if ($box === null) {
            return null;
        }

        $blip = $xpath->query('./p:blipFill/a:blip', $picEl)->item(0);
        if (! ($blip instanceof DOMElement)) {
            return null;
        }
        $rid = $blip->getAttributeNS(self::NS_R, 'embed') ?: $blip->getAttribute('r:embed');
        if ($rid === '' || ! isset($rels[$rid])) {
            return null;
        }

        $media = $this->extractMediaFile($zip, $this->resolveZipTarget($slideEntry, $rels[$rid]['target']));
        if ($media === null) {
            return null;
        }

        $photos[] = $media['path'];

        $natW = max(1, $media['width']);
        $natH = max(1, $media['height']);
        $cropX = 0.0;
        $cropY = 0.0;
        $effW = (float) $natW;
        $effH = (float) $natH;

        $srcRect = $xpath->query('./p:blipFill/a:srcRect', $picEl)->item(0);
        if ($srcRect instanceof DOMElement) {
            $cl = max(0.0, min(0.999, ((float) $srcRect->getAttribute('l')) / 100000.0));
            $cr = max(0.0, min(0.999, ((float) $srcRect->getAttribute('r')) / 100000.0));
            $ct = max(0.0, min(0.999, ((float) $srcRect->getAttribute('t')) / 100000.0));
            $cb = max(0.0, min(0.999, ((float) $srcRect->getAttribute('b')) / 100000.0));
            if (($cl + $cr) < 0.999 && ($ct + $cb) < 0.999) {
                $cropX = round($natW * $cl, 2);
                $cropY = round($natH * $ct, 2);
                $effW = max(1.0, round($natW * (1.0 - $cl - $cr), 2));
                $effH = max(1.0, round($natH * (1.0 - $ct - $cb), 2));
            }
        }

        $rawSx = $box['width'] / max(1.0, $effW);
        $rawSy = $box['height'] / max(1.0, $effH);
        $scaleX = round($rawSx, 5);
        $scaleY = round($rawSy, 5);

        $opacity = 1.0;
        $alphaEl = $xpath->query('./a:alphaModFix', $blip)->item(0);
        if ($alphaEl instanceof DOMElement && $alphaEl->getAttribute('amt') !== '') {
            $opacity = max(0.05, min(1.0, ((float) $alphaEl->getAttribute('amt')) / 100000.0));
        }

        $studioMask = null;
        $prstEl = $xpath->query('./p:spPr/a:prstGeom', $picEl)->item(0);
        if ($prstEl instanceof DOMElement) {
            $prst = $prstEl->getAttribute('prst');
            $studioMask = match ($prst) {
                'ellipse' => (abs($box['width'] - $box['height']) <= 6.0) ? 'circle' : 'oval',
                'roundRect' => 'rounded',
                'diamond' => 'diamond',
                'hexagon' => 'hexagon',
                'star5' => 'star',
                'triangle' => 'triangle',
                default => null,
            };
        }

        [$strokeColor, $strokeWidth] = $this->extractStroke($xpath, $xpath->query('./p:spPr/a:ln', $picEl)->item(0));
        $shadow = $this->extractShadow($xpath, $xpath->query('./p:spPr/a:effectLst', $picEl)->item(0));
        $link = $this->extractHyperlink($xpath, $picEl, $rels);

        $rotAngle = (float) ($box['angle'] ?? 0.0);
        $useCenterOrigin = abs($rotAngle) > 0.05;
        $boxW = $effW * abs($scaleX);
        $boxH = $effH * abs($scaleY);
        $objLeft = $useCenterOrigin ? round((float) $box['left'] + ($boxW / 2.0), 2) : $box['left'];
        $objTop = $useCenterOrigin ? round((float) $box['top'] + ($boxH / 2.0), 2) : $box['top'];

        $obj = [
            'type' => 'image',
            'version' => '5.3.0',
            'originX' => $useCenterOrigin ? 'center' : 'left',
            'originY' => $useCenterOrigin ? 'center' : 'top',
            'left' => $objLeft,
            'top' => $objTop,
            'width' => $effW,
            'height' => $effH,
            'cropX' => $cropX,
            'cropY' => $cropY,
            'scaleX' => $scaleX,
            'scaleY' => $scaleY,
            'angle' => $box['angle'],
            'flipX' => $box['flipX'],
            'flipY' => $box['flipY'],
            'opacity' => round($opacity, 3),
            'stroke' => $strokeColor,
            'strokeWidth' => $strokeWidth,
            'strokeUniform' => true,
            'shadow' => $shadow,
            'visible' => true,
            'selectable' => true,
            'evented' => true,
            'hasControls' => true,
            'src' => '/storage/' . ltrim($media['path'], '/'),
            'crossOrigin' => 'anonymous',
            'filters' => [],
        ];

        if ($studioMask !== null) {
            $obj['studioMask'] = $studioMask;
        }
        if ($link !== null) {
            $obj['studioLink'] = $link;
        }

        return $obj;
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $rels
     * @param  ?array{offX: float, offY: float, sx: float, sy: float, chOffX: float, chOffY: float}  $grpCtx
     * @param  array<int, string>  $textSnippets
     * @return array<int, array<string, mixed>>
     */
    private function parseShapeElement(
        DOMXPath $xpath,
        DOMElement $spEl,
        array $rels,
        ?array $grpCtx,
        array &$textSnippets
    ): array {
        $spPr = $xpath->query('./p:spPr', $spEl)->item(0);
        if (! ($spPr instanceof DOMElement)) {
            return [];
        }

        $xfrm = $xpath->query('./a:xfrm', $spPr)->item(0);
        $box = $this->extractBox($xpath, $xfrm instanceof DOMElement ? $xfrm : null, $grpCtx);
        if ($box === null) {
            return [];
        }

        $phEl = $xpath->query('./p:nvSpPr/p:nvPr/p:ph', $spEl)->item(0);
        $phType = ($phEl instanceof DOMElement) ? $phEl->getAttribute('type') : '';
        if (in_array($phType, ['sldNum', 'dt', 'ftr'], true)) {
            $rawCheck = trim($spEl->textContent);
            if ($rawCheck === '' || is_numeric($rawCheck)) {
                return [];
            }
        }

        $link = $this->extractHyperlink($xpath, $spEl, $rels);
        $shadow = $this->extractShadow($xpath, $xpath->query('./a:effectLst', $spPr)->item(0));

        $fillHex = null;
        $fillAlpha = 1.0;
        $noFill = $xpath->query('./a:noFill', $spPr)->item(0) !== null;
        if (! $noFill) {
            $solid = $xpath->query('./a:solidFill', $spPr)->item(0);
            if ($solid instanceof DOMElement) {
                [$fillHex, $fillAlpha] = $this->extractColorFromContainer($xpath, $solid);
            } else {
                $gs = $xpath->query('./a:gradFill/a:gsLst/a:gs', $spPr)->item(0);
                if ($gs instanceof DOMElement) {
                    [$fillHex, $fillAlpha] = $this->extractColorFromContainer($xpath, $gs);
                } else {
                    $isTxBox = in_array(strtolower((string) $xpath->evaluate('string(./p:nvSpPr/p:cNvSpPr/@txBox)', $spEl)), ['1', 'true'], true);
                    if (! $isTxBox) {
                        $fillRef = $xpath->query('./p:style/a:fillRef', $spEl)->item(0);
                        if ($fillRef instanceof DOMElement && (int) $fillRef->getAttribute('idx') > 0) {
                            [$fillHex, $fillAlpha] = $this->extractColorFromContainer($xpath, $fillRef);
                        }
                    }
                }
            }
        }

        [$strokeColor, $strokeWidth] = $this->extractStroke($xpath, $xpath->query('./a:ln', $spPr)->item(0));

        $out = [];
        $prstEl = $xpath->query('./a:prstGeom', $spPr)->item(0);
        $prst = ($prstEl instanceof DOMElement) ? $prstEl->getAttribute('prst') : 'rect';

        $isLine = $spEl->localName === 'cxnSp' || in_array($prst, ['line', 'straightConnector1'], true);
        $shpAngle = (float) ($box['angle'] ?? 0.0);
        $shpCenter = abs($shpAngle) > 0.05;
        if ($isLine && $strokeColor !== null) {
            $hLine = max(2.0, $strokeWidth > 0 ? $strokeWidth : 3.0);
            $wLine = max($box['width'], $hLine);
            $rectObj = [
                'type' => 'rect',
                'version' => '5.3.0',
                'originX' => $shpCenter ? 'center' : 'left',
                'originY' => $shpCenter ? 'center' : 'top',
                'left' => $shpCenter ? round((float) $box['left'] + ($wLine / 2.0), 2) : $box['left'],
                'top' => $shpCenter ? round((float) $box['top'] + ($hLine / 2.0), 2) : $box['top'],
                'width' => $wLine,
                'height' => $hLine,
                'scaleX' => 1,
                'scaleY' => 1,
                'angle' => $box['angle'],
                'flipX' => $box['flipX'],
                'flipY' => $box['flipY'],
                'fill' => $strokeColor,
                'stroke' => null,
                'strokeWidth' => 0,
                'opacity' => 1,
                'shadow' => $shadow,
                'visible' => true,
                'selectable' => true,
                'evented' => true,
                'hasControls' => true,
            ];
            if ($link !== null) {
                $rectObj['studioLink'] = $link;
            }
            $out[] = $rectObj;
            return $out;
        }

        if ($fillHex !== null || ($strokeColor !== null && $strokeWidth > 0)) {
            $shapeObj = $this->buildStudioShapeObject(
                $prst,
                $prstEl instanceof DOMElement ? $prstEl : null,
                $xpath,
                $box,
                $fillHex ?? 'transparent',
                $fillAlpha,
                $strokeColor,
                $strokeWidth,
                $shadow,
                $link
            );
            if ($shapeObj !== null) {
                $out[] = $shapeObj;
            }
        }

        $txBody = $xpath->query('./p:txBody', $spEl)->item(0);
        if ($txBody instanceof DOMElement) {
            $tbObj = $this->parseTextBody($xpath, $txBody, $box, $rels, $link, $out === [] ? $shadow : null, $textSnippets);
            if ($tbObj !== null) {
                $out[] = $tbObj;
            }
        }

        return $out;
    }

    /**
     * @param  array{left: float, top: float, width: float, height: float, angle: float, flipX: bool, flipY: bool}  $box
     * @param  ?array<string, mixed>  $shadow
     * @return ?array<string, mixed>
     */
    private function buildStudioShapeObject(
        string $prst,
        ?DOMElement $prstEl,
        DOMXPath $xpath,
        array $box,
        string $fill,
        float $opacity,
        ?string $stroke,
        float $strokeWidth,
        ?array $shadow,
        ?string $link
    ): ?array {
        $base = [
            'version' => '5.3.0',
            'originX' => 'left',
            'originY' => 'top',
            'left' => $box['left'],
            'top' => $box['top'],
            'width' => $box['width'],
            'height' => $box['height'],
            'scaleX' => 1,
            'scaleY' => 1,
            'angle' => $box['angle'],
            'flipX' => $box['flipX'],
            'flipY' => $box['flipY'],
            'fill' => $fill,
            'stroke' => $stroke,
            'strokeWidth' => $strokeWidth,
            'strokeUniform' => true,
            'opacity' => round(max(0.05, min(1.0, $opacity)), 3),
            'shadow' => $shadow,
            'visible' => true,
            'selectable' => true,
            'evented' => true,
            'hasControls' => true,
        ];
        if ($link !== null) {
            $base['studioLink'] = $link;
        }

        if ($prst === 'ellipse') {
            return array_merge($base, [
                'type' => 'ellipse',
                'rx' => round($box['width'] / 2.0, 2),
                'ry' => round($box['height'] / 2.0, 2),
                'studioShape' => 'ellipse',
            ]);
        }

        if ($prst === 'triangle' || $prst === 'rtTriangle') {
            return array_merge($base, [
                'type' => 'triangle',
                'studioShape' => 'triangle',
            ]);
        }

        $polyMap = [
            'diamond' => ['studioShape' => 'diamond', 'pts' => [[0.5, 0], [1, 0.5], [0.5, 1], [0, 0.5]]],
            'pentagon' => ['studioShape' => 'pentagon', 'pts' => [[0.5, 0], [1, 0.38], [0.81, 1], [0.19, 1], [0, 0.38]]],
            'hexagon' => ['studioShape' => 'hexagon', 'pts' => [[0.25, 0], [0.75, 0], [1, 0.5], [0.75, 1], [0.25, 1], [0, 0.5]]],
            'star5' => ['studioShape' => 'star', 'pts' => [[0.5, 0], [0.618, 0.363], [1, 0.363], [0.691, 0.588], [0.809, 0.951], [0.5, 0.727], [0.191, 0.951], [0.309, 0.588], [0, 0.363], [0.382, 0.363]]],
            'rightArrow' => ['studioShape' => 'arrowRight', 'pts' => [[0, 0.28], [0.62, 0.28], [0.62, 0], [1, 0.5], [0.62, 1], [0.62, 0.72], [0, 0.72]]],
            'leftArrow' => ['studioShape' => 'arrowLeft', 'pts' => [[1, 0.28], [0.38, 0.28], [0.38, 0], [0, 0.5], [0.38, 1], [0.38, 0.72], [1, 0.72]]],
            'upArrow' => ['studioShape' => 'arrowUp', 'pts' => [[0.28, 1], [0.28, 0.38], [0, 0.38], [0.5, 0], [1, 0.38], [0.72, 0.38], [0.72, 1]]],
            'downArrow' => ['studioShape' => 'arrowDown', 'pts' => [[0.28, 0], [0.28, 0.62], [0, 0.62], [0.5, 1], [1, 0.62], [0.72, 0.62], [0.72, 0]]],
            'wedgeRoundRectCallout' => ['studioShape' => 'callout', 'pts' => [[0, 0], [1, 0], [1, 0.76], [0.34, 0.76], [0.18, 1], [0.2, 0.76], [0, 0.76]]],
            'wedgeRectCallout' => ['studioShape' => 'callout', 'pts' => [[0, 0], [1, 0], [1, 0.76], [0.34, 0.76], [0.18, 1], [0.2, 0.76], [0, 0.76]]],
        ];

        if (isset($polyMap[$prst])) {
            $w = $box['width'];
            $h = $box['height'];
            $points = array_map(static fn (array $pt) => ['x' => round($pt[0] * $w, 2), 'y' => round($pt[1] * $h, 2)], $polyMap[$prst]['pts']);
            return array_merge($base, [
                'type' => 'polygon',
                'points' => $points,
                'studioShape' => $polyMap[$prst]['studioShape'],
            ]);
        }

        $rx = 0;
        if ($prst === 'roundRect') {
            $adj = 16667.0;
            if ($prstEl) {
                $gd = $xpath->query('./a:avLst/a:gd[@name="adj"]', $prstEl)->item(0);
                if ($gd instanceof DOMElement && preg_match('/val\s+(\d+)/', $gd->getAttribute('fmla'), $m)) {
                    $adj = (float) $m[1];
                }
            }
            $rx = (int) round(min($box['width'], $box['height']) * ($adj / 100000.0));
        }

        return array_merge($base, [
            'type' => 'rect',
            'rx' => $rx,
            'ry' => $rx,
            'studioShape' => $rx > 0 ? 'round' : 'rect',
        ]);
    }

    /**
     * @param  array{left: float, top: float, width: float, height: float, angle: float, flipX: bool, flipY: bool}  $box
     * @param  array<string, array{target: string, type: string}>  $rels
     * @param  ?array<string, mixed>  $shadow
     * @param  array<int, string>  $textSnippets
     * @return ?array<string, mixed>
     */
    private function parseTextBody(
        DOMXPath $xpath,
        DOMElement $txBody,
        array $box,
        array $rels,
        ?string $shapeLink,
        ?array $shadow,
        array &$textSnippets
    ): ?array {
        $bodyPr = $xpath->query('./a:bodyPr', $txBody)->item(0);
        $lIns = 0.0;
        $rIns = 0.0;
        $tIns = 0.0;
        $bIns = 0.0;
        $vAnchor = 't';

        if ($bodyPr instanceof DOMElement) {
            if ($bodyPr->hasAttribute('lIns')) {
                $lIns = ((float) $bodyPr->getAttribute('lIns')) / $this->emuPerPxX;
            }
            if ($bodyPr->hasAttribute('rIns')) {
                $rIns = ((float) $bodyPr->getAttribute('rIns')) / $this->emuPerPxX;
            }
            if ($bodyPr->hasAttribute('tIns')) {
                $tIns = ((float) $bodyPr->getAttribute('tIns')) / $this->emuPerPxY;
            }
            if ($bodyPr->hasAttribute('bIns')) {
                $bIns = ((float) $bodyPr->getAttribute('bIns')) / $this->emuPerPxY;
            }
            if ($bodyPr->hasAttribute('anchor')) {
                $vAnchor = $bodyPr->getAttribute('anchor');
            }
        }

        $pNodes = $xpath->query('./a:p', $txBody);
        if (! $pNodes || $pNodes->length === 0) {
            return null;
        }

        $lines = [];
        $lineStyles = [];
        $lineMaxFontSizes = [];
        $firstAlign = null;
        $firstLineHeight = null;
        $baseStyle = null;
        $hasAnyText = false;
        $autoNumCounters = [];

        foreach ($pNodes as $pNode) {
            if (! ($pNode instanceof DOMElement)) {
                continue;
            }

            $pPr = $xpath->query('./a:pPr', $pNode)->item(0);
            if ($pPr instanceof DOMElement) {
                if ($firstAlign === null && $pPr->hasAttribute('algn')) {
                    $firstAlign = match ($pPr->getAttribute('algn')) {
                        'ctr' => 'center',
                        'r' => 'right',
                        'just', 'justLow', 'dist' => 'justify',
                        default => 'left',
                    };
                }
                if ($firstLineHeight === null) {
                    $spcPct = $xpath->query('./a:lnSpc/a:spcPct', $pPr)->item(0);
                    if ($spcPct instanceof DOMElement && $spcPct->getAttribute('val') !== '') {
                        $lh = ((float) $spcPct->getAttribute('val')) / 100000.0;
                        if ($lh >= 0.8 && $lh <= 2.6) {
                            $firstLineHeight = round($lh, 2);
                        }
                    }
                }
            }

            $pDefRPr = ($pPr instanceof DOMElement) ? $xpath->query('./a:defRPr', $pPr)->item(0) : null;
            $bulletPrefix = '';
            $lvl = ($pPr instanceof DOMElement && $pPr->hasAttribute('lvl')) ? (int) $pPr->getAttribute('lvl') : 0;
            if ($pPr instanceof DOMElement) {
                $buNone = $xpath->query('./a:buNone', $pPr)->item(0);
                if ($buNone !== null) {
                    unset($autoNumCounters[$lvl]);
                } else {
                    $buChar = $xpath->query('./a:buChar', $pPr)->item(0);
                    $buAuto = $xpath->query('./a:buAutoNum', $pPr)->item(0);
                    if ($buChar instanceof DOMElement && $buChar->getAttribute('char') !== '') {
                        unset($autoNumCounters[$lvl]);
                        $bulletPrefix = $buChar->getAttribute('char') . ' ';
                    } elseif ($buAuto instanceof DOMElement) {
                        $startAt = max(1, (int) ($buAuto->getAttribute('startAt') ?: 1));
                        if (! isset($autoNumCounters[$lvl])) {
                            $autoNumCounters[$lvl] = $startAt;
                        } else {
                            $autoNumCounters[$lvl]++;
                        }
                        $numVal = $autoNumCounters[$lvl];
                        $numType = $buAuto->getAttribute('type');
                        $formattedNum = match ($numType) {
                            'alphaLcParenR' => chr(96 + (($numVal - 1) % 26) + 1) . ') ',
                            'alphaUcParenR' => chr(64 + (($numVal - 1) % 26) + 1) . ') ',
                            'alphaLcPeriod' => chr(96 + (($numVal - 1) % 26) + 1) . '. ',
                            'alphaUcPeriod' => chr(64 + (($numVal - 1) % 26) + 1) . '. ',
                            'arabicParenR' => $numVal . ') ',
                            default => $numVal . '. ',
                        };
                        $bulletPrefix = $formattedNum;
                    } else {
                        unset($autoNumCounters[$lvl]);
                    }
                }
            } else {
                unset($autoNumCounters[$lvl]);
            }

            $curLine = '';
            $curCharStyles = [];
            $curLineMaxFs = 0.0;
            $lineIdx = count($lines);

            $appendSegment = function (string $segText, array $rStyle) use (&$curLine, &$curCharStyles, &$curLineMaxFs, &$baseStyle, &$hasAnyText): void {
                if ($segText === '') {
                    return;
                }
                if (trim($segText) !== '') {
                    $hasAnyText = true;
                }
                if ($baseStyle === null) {
                    $baseStyle = $rStyle;
                }
                $segFs = (float) ($rStyle['fontSize'] ?? 0.0);
                if ($segFs > $curLineMaxFs) {
                    $curLineMaxFs = $segFs;
                }
                $chars = preg_split('//u', $segText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $pos = mb_strlen($curLine, 'UTF-8');
                foreach ($chars as $_ch) {
                    $diff = $this->diffCharStyle($rStyle, $baseStyle);
                    if ($diff !== []) {
                        $curCharStyles[(int) $pos] = $diff;
                    }
                    $pos++;
                }
                $curLine .= $segText;
            };

            $bulletAdded = false;
            foreach ($pNode->childNodes as $child) {
                if (! ($child instanceof DOMElement)) {
                    continue;
                }
                if ($child->localName === 'r' || $child->localName === 'fld') {
                    $tNode = $xpath->query('./a:t', $child)->item(0);
                    $txt = $tNode ? (string) $tNode->textContent : '';
                    if ($txt === '') {
                        continue;
                    }
                    $rPr = $xpath->query('./a:rPr', $child)->item(0);
                    $rStyle = $this->extractRunStyle(
                        $xpath,
                        $rPr instanceof DOMElement ? $rPr : null,
                        $pDefRPr instanceof DOMElement ? $pDefRPr : null,
                        $rels
                    );
                    if ($bulletPrefix !== '' && ! $bulletAdded) {
                        $appendSegment($bulletPrefix, $rStyle);
                        $bulletAdded = true;
                    }
                    $appendSegment($txt, $rStyle);
                } elseif ($child->localName === 'br') {
                    $lines[] = $curLine;
                    $lineMaxFontSizes[] = $curLineMaxFs;
                    if ($curCharStyles !== []) {
                        $lineStyles[$lineIdx] = $curCharStyles;
                    }
                    $curLine = '';
                    $curCharStyles = [];
                    $curLineMaxFs = 0.0;
                    $lineIdx = count($lines);
                }
            }

            $lines[] = $curLine;
            $lineMaxFontSizes[] = $curLineMaxFs;
            if ($curCharStyles !== []) {
                $lineStyles[$lineIdx] = $curCharStyles;
            }
        }

        if (! $hasAnyText) {
            return null;
        }

        while (count($lines) > 1 && trim((string) end($lines)) === '') {
            array_pop($lines);
            array_pop($lineMaxFontSizes);
            unset($lineStyles[count($lines)]);
        }

        $fullText = implode("\n", $lines);
        $cleanSnippet = trim(preg_replace('/\s+/', ' ', $fullText));
        if ($cleanSnippet !== '') {
            $textSnippets[] = $cleanSnippet;
        }

        $baseStyle = $baseStyle ?? [
            'fontFamily' => $this->minorFont,
            'fontSize' => 24,
            'fontWeight' => 'normal',
            'fontStyle' => 'normal',
            'underline' => false,
            'linethrough' => false,
            'charSpacing' => 0,
            'fill' => '#111827',
            'studioLink' => null,
        ];

        $tbW = max(36.0, round($box['width'] - $lIns - $rIns, 2));
        $tbLeft = round($box['left'] + $lIns, 2);
        $lineH = $firstLineHeight ?? 1.16;
        $lineCount = max(1, count($lines));
        $estTextH = 0.0;
        for ($li = 0; $li < $lineCount; $li++) {
            $liFs = (float) ($lineMaxFontSizes[$li] ?? 0.0);
            if ($liFs <= 0.0) {
                $liFs = (float) $baseStyle['fontSize'];
            }
            $estTextH += $liFs * $lineH;
        }
        $estTextH = max((float) $baseStyle['fontSize'] * $lineH, $estTextH);
        $innerH = max(16.0, $box['height'] - $tIns - $bIns);

        $tbTop = round($box['top'] + $tIns, 2);
        if ($lineCount <= 2) {
            if ($vAnchor === 'ctr' && $innerH > $estTextH) {
                $tbTop = round($box['top'] + $tIns + (($innerH - $estTextH) / 2.0), 2);
            } elseif ($vAnchor === 'b' && $innerH > $estTextH) {
                $tbTop = round($box['top'] + $tIns + ($innerH - $estTextH), 2);
            }
        }

        $tbH = round(max($estTextH, 24.0), 2);
        $tbAngle = (float) ($box['angle'] ?? 0.0);
        $tbCenter = abs($tbAngle) > 0.05;
        $tbFinalLeft = $tbLeft;
        $tbFinalTop = round($tbTop, 2);
        if ($tbCenter) {
            $boxCx = (float) $box['left'] + ((float) $box['width'] / 2.0);
            $boxCy = (float) $box['top'] + ((float) $box['height'] / 2.0);
            $relX = ($tbLeft + ($tbW / 2.0)) - $boxCx;
            $relY = ($tbTop + ($tbH / 2.0)) - $boxCy;
            $rad = deg2rad($tbAngle);
            $tbFinalLeft = round($boxCx + ($relX * cos($rad) - $relY * sin($rad)), 2);
            $tbFinalTop = round($boxCy + ($relX * sin($rad) + $relY * cos($rad)), 2);
        }

        $tb = [
            'type' => 'textbox',
            'version' => '5.3.0',
            'originX' => $tbCenter ? 'center' : 'left',
            'originY' => $tbCenter ? 'center' : 'top',
            'left' => $tbFinalLeft,
            'top' => $tbFinalTop,
            'width' => $tbW,
            'height' => $tbH,
            'scaleX' => 1,
            'scaleY' => 1,
            'angle' => $box['angle'],
            'flipX' => $box['flipX'],
            'flipY' => $box['flipY'],
            'text' => $fullText,
            'fontFamily' => $baseStyle['fontFamily'],
            'fontSize' => $baseStyle['fontSize'],
            'fontWeight' => $baseStyle['fontWeight'],
            'fontStyle' => $baseStyle['fontStyle'],
            'underline' => $baseStyle['underline'],
            'linethrough' => $baseStyle['linethrough'],
            'fill' => $baseStyle['fill'],
            'textAlign' => $firstAlign ?? 'left',
            'lineHeight' => $lineH,
            'charSpacing' => (int) ($baseStyle['charSpacing'] ?? 0),
            'styles' => $lineStyles === [] ? [] : $lineStyles,
            'opacity' => 1,
            'shadow' => $shadow,
            'splitByGrapheme' => false,
            'visible' => true,
            'selectable' => true,
            'evented' => true,
            'editable' => true,
            'hasControls' => true,
        ];

        $effectiveLink = $shapeLink ?? ($baseStyle['studioLink'] ?? null);
        if ($effectiveLink !== null) {
            $tb['studioLink'] = $effectiveLink;
        }

        return $tb;
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $rels
     * @return array<string, mixed>
     */
    private function extractRunStyle(DOMXPath $xpath, ?DOMElement $rPr, ?DOMElement $defRPr, array $rels): array
    {
        $fontFamily = $this->minorFont;
        $fontSizePt = 18.0;
        $bold = false;
        $italic = false;
        $underline = false;
        $strike = false;
        $fill = '#111827';
        $link = null;
        $spcHundredths = 0.0;

        foreach ([$defRPr, $rPr] as $node) {
            if (! ($node instanceof DOMElement)) {
                continue;
            }
            if ($node->hasAttribute('sz')) {
                $szVal = (float) $node->getAttribute('sz');
                if ($szVal > 0) {
                    $fontSizePt = $szVal / 100.0;
                }
            }
            if ($node->hasAttribute('spc')) {
                $spcHundredths = (float) $node->getAttribute('spc');
            }
            if ($node->hasAttribute('b')) {
                $bold = in_array(strtolower($node->getAttribute('b')), ['1', 'true'], true);
            }
            if ($node->hasAttribute('i')) {
                $italic = in_array(strtolower($node->getAttribute('i')), ['1', 'true'], true);
            }
            if ($node->hasAttribute('u')) {
                $u = strtolower($node->getAttribute('u'));
                $underline = $u !== '' && $u !== 'none';
            }
            if ($node->hasAttribute('strike')) {
                $st = strtolower($node->getAttribute('strike'));
                $strike = $st !== '' && $st !== 'nostrike';
            }

            $latin = $xpath->query('./a:latin', $node)->item(0);
            if ($latin instanceof DOMElement && trim($latin->getAttribute('typeface')) !== '') {
                $tf = trim($latin->getAttribute('typeface'));
                if ($tf === '+mj-lt') {
                    $fontFamily = $this->majorFont;
                } elseif ($tf === '+mn-lt') {
                    $fontFamily = $this->minorFont;
                } else {
                    $fontFamily = $this->normalizeStudioFont($tf);
                }
            }

            $solid = $xpath->query('./a:solidFill', $node)->item(0);
            if ($solid instanceof DOMElement) {
                [$hex] = $this->extractColorFromContainer($xpath, $solid);
                if ($hex !== null) {
                    $fill = $hex;
                }
            }

            $hlink = $xpath->query('./a:hlinkClick', $node)->item(0);
            if ($hlink instanceof DOMElement) {
                $rid = $hlink->getAttributeNS(self::NS_R, 'id') ?: $hlink->getAttribute('r:id');
                if ($rid !== '' && isset($rels[$rid]) && preg_match('#^(https?://|mailto:)#i', $rels[$rid]['target'])) {
                    $link = $rels[$rid]['target'];
                }
            }
        }

        $studioPx = max(10, min(140, (int) round($fontSizePt * $this->fontScaleFactor)));
        $charSpacing = 0;
        if (abs($spcHundredths) > 0.01 && $studioPx > 0) {
            $spcPx = ($spcHundredths / 100.0) * $this->fontScaleFactor;
            $charSpacing = (int) round(($spcPx / $studioPx) * 1000.0);
        }

        return [
            'fontFamily' => $fontFamily,
            'fontSize' => $studioPx,
            'fontWeight' => $bold ? 'bold' : 'normal',
            'fontStyle' => $italic ? 'italic' : 'normal',
            'underline' => $underline,
            'linethrough' => $strike,
            'charSpacing' => $charSpacing,
            'fill' => $fill,
            'studioLink' => $link,
        ];
    }

    /**
     * @param  array<string, mixed>  $run
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    private function diffCharStyle(array $run, array $base): array
    {
        $diff = [];
        foreach (['fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'underline', 'linethrough', 'charSpacing', 'fill', 'studioLink'] as $k) {
            if (($run[$k] ?? null) !== ($base[$k] ?? null) && ($run[$k] !== null)) {
                $diff[$k] = $run[$k];
            }
        }
        return $diff;
    }

    /**
     * @param  ?array{offX: float, offY: float, sx: float, sy: float, chOffX: float, chOffY: float}  $grpCtx
     * @param  array<int, string>  $textSnippets
     * @return ?array<string, mixed>
     */
    private function parseTableFrame(DOMXPath $xpath, DOMElement $frameEl, ?array $grpCtx, array &$textSnippets): ?array
    {
        $tbl = $xpath->query('.//a:tbl', $frameEl)->item(0);
        if (! ($tbl instanceof DOMElement)) {
            return null;
        }

        $xfrm = $xpath->query('./p:xfrm', $frameEl)->item(0);
        $box = $this->extractBox($xpath, $xfrm instanceof DOMElement ? $xfrm : null, $grpCtx);
        if ($box === null) {
            return null;
        }

        $trNodes = $xpath->query('./a:tr', $tbl);
        if (! $trNodes || $trNodes->length === 0) {
            return null;
        }

        $data = [];
        $rowHeights = [];
        $headerBg = '#5b117a';
        $headerColor = '#ffffff';
        $cellBg = '#ffffff';
        $zebraBg = '#f3f4f6';
        $textColor = '#1f2937';
        $borderColor = '#cbd5e1';
        $fontSize = 15;
        $fontFamily = $this->minorFont;
        $textAlign = 'left';

        $maxCols = 0;
        foreach ($trNodes as $rIdx => $tr) {
            if (! ($tr instanceof DOMElement)) {
                continue;
            }
            if ($rIdx >= 12) {
                break;
            }
            $hEmu = (float) $tr->getAttribute('h');
            $rowHeights[] = max(28, (int) round($hEmu > 0 ? ($hEmu / $this->emuPerPxY) : 44));

            $rowVals = [];
            $tcNodes = $xpath->query('./a:tc', $tr);
            $cIdx = 0;
            foreach ($tcNodes as $tc) {
                if (! ($tc instanceof DOMElement) || $cIdx >= 8) {
                    break;
                }
                $pLines = [];
                foreach ($xpath->query('.//a:p', $tc) as $p) {
                    $txt = trim($p->textContent);
                    if ($txt !== '') {
                        $pLines[] = $txt;
                    }
                }
                $rowVals[] = implode("\n", $pLines);

                $tcPr = $xpath->query('./a:tcPr', $tc)->item(0);
                if ($tcPr instanceof DOMElement) {
                    $solid = $xpath->query('./a:solidFill', $tcPr)->item(0);
                    if ($solid instanceof DOMElement) {
                        [$bgH] = $this->extractColorFromContainer($xpath, $solid);
                        if ($bgH !== null) {
                            if ($rIdx === 0 && $cIdx === 0) {
                                $headerBg = $bgH;
                            } elseif ($rIdx === 1 && $cIdx === 0) {
                                $cellBg = $bgH;
                            } elseif ($rIdx === 2 && $cIdx === 0) {
                                $zebraBg = $bgH;
                            }
                        }
                    }
                    if ($rIdx === 0 && $cIdx === 0) {
                        $ln = $xpath->query('./a:lnB', $tcPr)->item(0) ?? $xpath->query('./a:lnT', $tcPr)->item(0);
                        [$bCol] = $this->extractStroke($xpath, $ln);
                        if ($bCol !== null) {
                            $borderColor = $bCol;
                        }
                    }
                }

                $firstRPr = $xpath->query('.//a:rPr', $tc)->item(0);
                if ($firstRPr instanceof DOMElement) {
                    $rs = $this->extractRunStyle($xpath, $firstRPr, null, []);
                    if ($rIdx === 0 && $cIdx === 0) {
                        $headerColor = $rs['fill'];
                        $fontFamily = $rs['fontFamily'];
                        $fontSize = max(11, min(32, (int) $rs['fontSize']));
                    } elseif ($rIdx === 1 && $cIdx === 0) {
                        $textColor = $rs['fill'];
                    }
                }
                if ($rIdx === 1 && $cIdx === 0) {
                    $algn = (string) $xpath->evaluate('string(.//a:p[1]/a:pPr/@algn)', $tc);
                    if ($algn === 'ctr') {
                        $textAlign = 'center';
                    } elseif ($algn === 'r') {
                        $textAlign = 'right';
                    }
                }
                $cIdx++;
            }

            if ($cIdx > $maxCols) {
                $maxCols = $cIdx;
            }
            $data[] = $rowVals;
        }

        if ($maxCols === 0 || $data === []) {
            return null;
        }

        foreach ($data as &$rowVals) {
            while (count($rowVals) < $maxCols) {
                $rowVals[] = '';
            }
        }
        unset($rowVals);

        if (trim((string) ($data[0][0] ?? '')) !== '') {
            $textSnippets[] = 'Tabela: ' . $data[0][0];
        }

        $rows = count($data);
        $totalH = array_sum($rowHeights) ?: max(80, (int) round($box['height']));
        $tblW = max(220, min(1200, (int) round($box['width'])));

        return [
            'type' => 'group',
            'version' => '5.3.0',
            'originX' => 'left',
            'originY' => 'top',
            'left' => $box['left'],
            'top' => $box['top'],
            'width' => $tblW,
            'height' => $totalH,
            'scaleX' => 1,
            'scaleY' => 1,
            'angle' => 0,
            'opacity' => 1,
            'visible' => true,
            'selectable' => true,
            'evented' => true,
            'hasControls' => true,
            'studioTable' => [
                'rows' => $rows,
                'cols' => $maxCols,
                'width' => $tblW,
                'height' => $totalH,
                'rowHeight' => max(28, (int) round($totalH / $rows)),
                'rowHeights' => $rowHeights,
                'headerBg' => $headerBg,
                'headerColor' => $headerColor,
                'cellBg' => $cellBg,
                'zebraBg' => $zebraBg,
                'textColor' => $textColor,
                'borderColor' => $borderColor,
                'borderWidth' => 1,
                'fontSize' => $fontSize,
                'fontFamily' => $fontFamily,
                'textAlign' => $textAlign,
                'hasHeader' => true,
                'data' => $data,
            ],
            'objects' => [],
        ];
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $slideRels
     */
    private function extractSlideNotes(ZipArchive $zip, string $slideEntry, array $slideRels): string
    {
        foreach ($slideRels as $rel) {
            if (str_ends_with($rel['type'], '/notesSlide')) {
                $noteEntry = $this->resolveZipTarget($slideEntry, $rel['target']);
                $noteXml = $zip->getFromName($noteEntry);
                if (! is_string($noteXml) || $noteXml === '') {
                    continue;
                }
                $dom = $this->loadXml($noteXml);
                if (! $dom) {
                    continue;
                }
                $xp = $this->makeXpath($dom);
                $lines = [];
                foreach ($xp->query('//p:sp') as $sp) {
                    if (! ($sp instanceof DOMElement)) {
                        continue;
                    }
                    $ph = $xp->query('./p:nvSpPr/p:nvPr/p:ph', $sp)->item(0);
                    $phType = ($ph instanceof DOMElement) ? $ph->getAttribute('type') : '';
                    if ($phType === 'sldNum' || $phType === 'sldImg') {
                        continue;
                    }
                    foreach ($xp->query('./p:txBody/a:p', $sp) as $p) {
                        $txt = trim($p->textContent);
                        if ($txt !== '') {
                            $lines[] = $txt;
                        }
                    }
                }
                return trim(implode("\n", $lines));
            }
        }
        return '';
    }

    /**
     * @return ?array{path: string, width: int, height: int}
     */
    private function extractMediaFile(ZipArchive $zip, string $zipPath): ?array
    {
        $zipPath = ltrim(str_replace('\\', '/', $zipPath), '/');
        if (isset($this->mediaCache[$zipPath])) {
            return $this->mediaCache[$zipPath];
        }

        $bytes = $zip->getFromName($zipPath);
        if (! is_string($bytes) || strlen($bytes) < 16) {
            return null;
        }

        $ext = strtolower(pathinfo($zipPath, PATHINFO_EXTENSION));
        $allowed = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

        if (! in_array($ext, $allowed, true)) {
            if (class_exists(\Imagick::class)) {
                try {
                    $im = new \Imagick();
                    $im->readImageBlob($bytes);
                    $im->setImageFormat('png');
                    $bytes = $im->getImageBlob();
                    $ext = 'png';
                    $im->clear();
                    $im->destroy();
                } catch (\Throwable) {
                    return null;
                }
            } else {
                return null;
            }
        }

        $info = @getimagesizefromstring($bytes);
        $w = is_array($info) ? max(1, (int) $info[0]) : 800;
        $h = is_array($info) ? max(1, (int) $info[1]) : 450;

        $diskPath = 'planning/imported-slides/' . date('Y/m/') . Str::random(14) . '.' . $ext;
        Storage::disk('public')->put($diskPath, $bytes);

        return $this->mediaCache[$zipPath] = [
            'path' => $diskPath,
            'width' => $w,
            'height' => $h,
        ];
    }

    /**
     * @return array{0: ?string, 1: float}
     */
    private function extractColorFromContainer(DOMXPath $xpath, DOMElement $container): array
    {
        $clrNode = null;
        $baseHex = null;

        $srgb = $xpath->query('./a:srgbClr', $container)->item(0);
        if ($srgb instanceof DOMElement && $srgb->getAttribute('val') !== '') {
            $clrNode = $srgb;
            $baseHex = '#' . strtolower($srgb->getAttribute('val'));
        } else {
            $scheme = $xpath->query('./a:schemeClr', $container)->item(0);
            if ($scheme instanceof DOMElement && $scheme->getAttribute('val') !== '') {
                $clrNode = $scheme;
                $rawKey = $scheme->getAttribute('val');
                $mapped = $this->clrMap[$rawKey] ?? $rawKey;
                $baseHex = $this->themeColors[$mapped] ?? ($this->themeColors[$rawKey] ?? '#1f2937');
            } else {
                $prst = $xpath->query('./a:prstClr', $container)->item(0);
                if ($prst instanceof DOMElement) {
                    $clrNode = $prst;
                    $baseHex = match (strtolower($prst->getAttribute('val'))) {
                        'white' => '#ffffff',
                        'black' => '#000000',
                        'red' => '#ef4444',
                        'blue' => '#2563eb',
                        'green' => '#16a34a',
                        'yellow' => '#eab308',
                        'orange' => '#f97316',
                        'purple' => '#7c3aed',
                        'gray', 'grey' => '#6b7280',
                        default => '#1f2937',
                    };
                }
            }
        }

        if ($baseHex === null || ! ($clrNode instanceof DOMElement)) {
            return [null, 1.0];
        }

        $alpha = 1.0;
        $alphaEl = $xpath->query('./a:alpha', $clrNode)->item(0);
        if ($alphaEl instanceof DOMElement && $alphaEl->getAttribute('val') !== '') {
            $alpha = max(0.0, min(1.0, ((float) $alphaEl->getAttribute('val')) / 100000.0));
        }

        $r = hexdec(substr($baseHex, 1, 2));
        $g = hexdec(substr($baseHex, 3, 2));
        $b = hexdec(substr($baseHex, 5, 2));

        $tintEl = $xpath->query('./a:tint', $clrNode)->item(0);
        if ($tintEl instanceof DOMElement && $tintEl->getAttribute('val') !== '') {
            $t = ((float) $tintEl->getAttribute('val')) / 100000.0;
            $r = (int) round($r * $t + 255 * (1 - $t));
            $g = (int) round($g * $t + 255 * (1 - $t));
            $b = (int) round($b * $t + 255 * (1 - $t));
        }

        $shadeEl = $xpath->query('./a:shade', $clrNode)->item(0);
        if ($shadeEl instanceof DOMElement && $shadeEl->getAttribute('val') !== '') {
            $s = ((float) $shadeEl->getAttribute('val')) / 100000.0;
            $r = (int) round($r * $s);
            $g = (int) round($g * $s);
            $b = (int) round($b * $s);
        }

        $lumModEl = $xpath->query('./a:lumMod', $clrNode)->item(0);
        $lumOffEl = $xpath->query('./a:lumOff', $clrNode)->item(0);
        if ($lumModEl instanceof DOMElement || $lumOffEl instanceof DOMElement) {
            $mod = ($lumModEl instanceof DOMElement && $lumModEl->getAttribute('val') !== '')
                ? ((float) $lumModEl->getAttribute('val')) / 100000.0
                : 1.0;
            $off = ($lumOffEl instanceof DOMElement && $lumOffEl->getAttribute('val') !== '')
                ? ((float) $lumOffEl->getAttribute('val')) / 100000.0
                : 0.0;
            $r = (int) max(0, min(255, round($r * $mod + 255 * $off)));
            $g = (int) max(0, min(255, round($g * $mod + 255 * $off)));
            $b = (int) max(0, min(255, round($b * $mod + 255 * $off)));
        }

        return [sprintf('#%02x%02x%02x', $r, $g, $b), $alpha];
    }

    /**
     * @return array{0: ?string, 1: float}
     */
    private function extractStroke(DOMXPath $xpath, mixed $lnNode): array
    {
        if (! ($lnNode instanceof DOMElement)) {
            return [null, 0.0];
        }
        if ($xpath->query('./a:noFill', $lnNode)->item(0) !== null) {
            return [null, 0.0];
        }
        $solid = $xpath->query('./a:solidFill', $lnNode)->item(0);
        if (! ($solid instanceof DOMElement)) {
            return [null, 0.0];
        }
        [$hex] = $this->extractColorFromContainer($xpath, $solid);
        if ($hex === null) {
            return [null, 0.0];
        }
        $wEmu = (float) $lnNode->getAttribute('w');
        $px = $wEmu > 0 ? max(1.0, round($wEmu / $this->emuPerPxX, 1)) : 1.0;

        return [$hex, $px];
    }

    /**
     * @return ?array<string, mixed>
     */
    private function extractShadow(DOMXPath $xpath, mixed $effectLst): ?array
    {
        if (! ($effectLst instanceof DOMElement)) {
            return null;
        }
        $shdw = $xpath->query('./a:outerShdw', $effectLst)->item(0);
        if (! ($shdw instanceof DOMElement)) {
            return null;
        }
        [$hex, $alpha] = $this->extractColorFromContainer($xpath, $shdw);
        $hex = $hex ?? '#000000';
        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));
        $a = round(max(0.1, min(1.0, $alpha)), 2);

        $blur = round(((float) $shdw->getAttribute('blurRad')) / $this->emuPerPxX, 1);
        $dist = ((float) $shdw->getAttribute('dist')) / $this->emuPerPxX;
        $dirRad = deg2rad(((float) $shdw->getAttribute('dir')) / 60000.0);

        return [
            'color' => "rgba($r,$g,$b,$a)",
            'blur' => max(2.0, $blur),
            'offsetX' => round($dist * cos($dirRad), 1),
            'offsetY' => round($dist * sin($dirRad), 1),
        ];
    }

    /**
     * @param  array<string, array{target: string, type: string}>  $rels
     */
    private function extractHyperlink(DOMXPath $xpath, DOMElement $el, array $rels): ?string
    {
        $hlink = $xpath->query('.//p:cNvPr/a:hlinkClick', $el)->item(0);
        if ($hlink instanceof DOMElement) {
            $rid = $hlink->getAttributeNS(self::NS_R, 'id') ?: $hlink->getAttribute('r:id');
            if ($rid !== '' && isset($rels[$rid]) && preg_match('#^(https?://|mailto:)#i', $rels[$rid]['target'])) {
                return $rels[$rid]['target'];
            }
        }
        return null;
    }

    /**
     * @return array<string, array{target: string, type: string}>
     */
    private function readRelationships(ZipArchive $zip, string $entry): array
    {
        $dir = dirname($entry);
        $base = basename($entry);
        $relsEntry = ($dir === '.' ? '' : $dir . '/') . '_rels/' . $base . '.rels';
        $xml = $zip->getFromName($relsEntry);
        if (! is_string($xml) || $xml === '') {
            return [];
        }

        $dom = $this->loadXml($xml);
        if (! $dom) {
            return [];
        }

        $out = [];
        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            $id = (string) $rel->getAttribute('Id');
            $target = (string) $rel->getAttribute('Target');
            $type = (string) $rel->getAttribute('Type');
            if ($id !== '' && $target !== '') {
                $out[$id] = ['target' => $target, 'type' => $type];
            }
        }
        return $out;
    }

    private function resolveZipTarget(string $baseEntry, string $target): string
    {
        $target = str_replace('\\', '/', $target);
        if (str_starts_with($target, '/')) {
            return ltrim($target, '/');
        }
        $baseDir = dirname($baseEntry);
        $parts = explode('/', ($baseDir === '.' ? '' : $baseDir . '/') . $target);
        $resolved = [];
        foreach ($parts as $p) {
            if ($p === '' || $p === '.') {
                continue;
            }
            if ($p === '..') {
                array_pop($resolved);
            } else {
                $resolved[] = $p;
            }
        }
        return implode('/', $resolved);
    }

    private function normalizeStudioFont(string $font): string
    {
        $clean = preg_replace('/["\',<>;\x00-\x1F\x7F]+/u', '', $font) ?? '';
        $clean = trim(preg_replace('/\s+/u', ' ', $clean) ?? '');
        if ($clean === '') {
            return 'Montserrat';
        }
        if (mb_strlen($clean) > 60) {
            $clean = trim(mb_substr($clean, 0, 60));
        }

        $lower = strtolower($clean);
        return match (true) {
            str_contains($lower, 'calibri') => 'Calibri, Carlito, sans-serif',
            str_contains($lower, 'arial') || str_contains($lower, 'helvetica') => 'Arial, Arimo, sans-serif',
            str_contains($lower, 'times') => '"Times New Roman", Tinos, serif',
            str_contains($lower, 'montserrat') => 'Montserrat',
            str_contains($lower, 'roboto condensed') => 'Roboto Condensed',
            str_contains($lower, 'poppins') => 'Poppins',
            preg_match('/\binter\b/', $lower) === 1 => 'Inter',
            str_contains($lower, 'roboto') => 'Roboto',
            str_contains($lower, 'open sans') => 'Open Sans',
            preg_match('/\blato\b/', $lower) === 1 => 'Lato',
            str_contains($lower, 'oswald') => 'Oswald',
            str_contains($lower, 'playfair') => 'Playfair Display',
            str_contains($lower, 'carlito') => 'Carlito',
            str_contains($lower, 'arimo') => 'Arimo',
            str_contains($lower, 'tinos') => 'Tinos',
            str_contains($lower, 'georgia') => 'Georgia',
            default => '"' . $clean . '", Arial, sans-serif',
        };
    }

    private function loadXml(string $xmlStr): ?DOMDocument
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlStr);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $loaded ? $dom : null;
    }

    private function makeXpath(DOMDocument $dom): DOMXPath
    {
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('p', self::NS_P);
        $xp->registerNamespace('a', self::NS_A);
        $xp->registerNamespace('r', self::NS_R);

        return $xp;
    }
}
