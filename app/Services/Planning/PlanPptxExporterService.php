<?php

namespace App\Services\Planning;

use App\Models\PlanFont;
use App\Models\PlanProposal;
use App\Models\Vehicle;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Shape\Drawing\File as DrawingFile;
use PhpOffice\PhpPresentation\Shape\Hyperlink;
use PhpOffice\PhpPresentation\Slide;
use PhpOffice\PhpPresentation\Style\Alignment;
use PhpOffice\PhpPresentation\Style\Border;
use PhpOffice\PhpPresentation\Style\Color;
use PhpOffice\PhpPresentation\Style\Fill;
use PhpOffice\PhpPresentation\Style\Shadow;

class PlanPptxExporterService
{
    private string $fontHeading = 'Montserrat';
    private string $fontCondensed = 'Roboto Condensed';
    private string $fontBody = 'Avant Garde Md BT';

    /** @var array<int, string> */
    private array $tempFiles = [];

    /** @var array<string, array{origName: string, prst: string, adj?: int, srcRect?: array<string, int>}> */
    private array $pendingImageMasks = [];

    /** @var array<string, array{origName: string, prst: string, adj?: int}> */
    private array $pendingShapePatches = [];

    private ?PlanProposal $activeProposal = null;
    private bool $activeIncludePrices = true;
    private ?Vehicle $activeSlideVehicle = null;

    public function exportBinary(PlanProposal $proposal, bool $includePrices = true): string
    {
        $this->pendingImageMasks = [];
        $this->pendingShapePatches = [];
        $this->activeProposal = $proposal;
        $this->activeIncludePrices = $includePrices;
        $this->activeSlideVehicle = null;
        $this->fontHeading = PlanFont::familyForRole('heading', 'Montserrat');
        $this->fontCondensed = PlanFont::familyForRole('condensed', 'Roboto Condensed');
        $this->fontBody = PlanFont::familyForRole('body', 'Avant Garde Md BT');
        $proposal->loadMissing([
            'client',
            'agency',
            'executive',
            'products.vehicle',
            'products.catalogProduct',
            'products.items.vehicle',
            'products.modifiers',
        ]);

        $ppt = new PhpPresentation();
        $ppt->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9, true);

        $props = $ppt->getDocumentProperties();
        $props->setCreator('Rede Pampa — Planejamento Comercial');
        $props->setTitle($proposal->cover_title ?: ($proposal->title ?: 'Proposta Comercial'));
        $props->setSubject($proposal->campaign_name ?: 'Plano de Mídia');

        $vehiclesMap = Vehicle::all()->keyBy('id');
        $primaryProduct = $proposal->products->first();
        $primaryVehicle = $primaryProduct?->vehicle;

        $singleProduct = $proposal->products->count() === 1;
        $templateRel = ltrim((string) ($primaryProduct?->catalogProduct?->pptx_template_path ?? ''), '/');
        if ($singleProduct && $templateRel !== '') {
            $templateAbs = storage_path('app/public/' . $templateRel);
            if (is_file($templateAbs) && is_readable($templateAbs)) {
                $raw = @file_get_contents($templateAbs);
                if (is_string($raw) && $raw !== '') {
                    return $raw;
                }
            }
        }

        $slidesConfig = is_array($proposal->custom_slides) && $proposal->custom_slides !== []
            ? $proposal->custom_slides
            : $this->buildDefaultSlidesConfig($proposal);

        $activeSlides = array_values(array_filter(
            $slidesConfig,
            fn ($s) => is_array($s) && (($s['enabled'] ?? true) !== false)
        ));

        if ($activeSlides === []) {
            $activeSlides = $this->buildDefaultSlidesConfig($proposal);
        }

        // Garante que todos os itens em $proposal->products (inclusive repetições do mesmo plano) tenham slide
        $coveredIndices = [];
        foreach ($activeSlides as $sCfg) {
            if (is_array($sCfg) && (string) ($sCfg['type'] ?? '') === 'product_deliverables' && array_key_exists('product_index', $sCfg) && $sCfg['product_index'] !== null && $sCfg['product_index'] !== '') {
                $coveredIndices[(int) $sCfg['product_index']] = true;
            }
        }

        $missingProductSlides = [];
        foreach ($proposal->products->values() as $idx => $pProd) {
            if (! isset($coveredIndices[$idx])) {
                $missingProductSlides[] = [
                    'uid' => "prod_{$idx}_auto_" . uniqid(),
                    'type' => 'product_deliverables',
                    'enabled' => true,
                    'vehicle_id' => $pProd->vehicle_id ?: $primaryVehicle?->id,
                    'product_index' => $idx,
                    'title' => $pProd->name,
                    'photos' => [],
                ];
            }
        }

        if ($missingProductSlides !== []) {
            $insertAt = null;
            foreach ($activeSlides as $i => $sCfg) {
                $t = (string) ($sCfg['type'] ?? '');
                if (in_array($t, ['summary', 'observations', 'closing'], true)) {
                    $insertAt = $i;
                    break;
                }
            }
            if ($insertAt !== null) {
                array_splice($activeSlides, $insertAt, 0, $missingProductSlides);
            } else {
                array_push($activeSlides, ...$missingProductSlides);
            }
        }

        if ($includePrices && $proposal->products->isNotEmpty()) {
            $hasSummary = false;
            foreach ($activeSlides as $sCfg) {
                if ((string) ($sCfg['type'] ?? '') === 'summary') {
                    $hasSummary = true;
                    break;
                }
            }
            if (! $hasSummary) {
                $summarySlide = [
                    'uid' => 'summary_auto',
                    'type' => 'summary',
                    'enabled' => true,
                    'vehicle_id' => $primaryVehicle?->id,
                    'title' => 'INVESTIMENTO CONSOLIDADO',
                ];
                $closingIdx = null;
                foreach ($activeSlides as $idx => $sCfg) {
                    if ((string) ($sCfg['type'] ?? '') === 'closing') {
                        $closingIdx = $idx;
                        break;
                    }
                }
                if ($closingIdx !== null) {
                    array_splice($activeSlides, $closingIdx, 0, [$summarySlide]);
                } else {
                    $activeSlides[] = $summarySlide;
                }
            }
        }

        $slideCreated = 0;
        foreach ($activeSlides as $cfg) {
            $type = (string) ($cfg['type'] ?? 'custom');
            if ($type === 'summary' && ! $includePrices) {
                continue;
            }

            $slide = $slideCreated === 0 ? $ppt->getActiveSlide() : $ppt->createSlide();
            $slideCreated++;

            $v = (! empty($cfg['vehicle_id']) && isset($vehiclesMap[(int) $cfg['vehicle_id']]))
                ? $vehiclesMap[(int) $cfg['vehicle_id']]
                : $primaryVehicle;

            $this->activeSlideVehicle = $v;

            match ($type) {
                'cover' => $this->renderCoverSlide($slide, $proposal, $v, $cfg),
                'briefing' => $this->renderTextCardSlide($slide, $v, $cfg),
                'institutional' => $this->renderInstitutionalSlide($slide, $v, $cfg),
                'product_deliverables' => $this->renderProductSlide($slide, $proposal, $v, $cfg, $includePrices),
                'product_photos' => $this->renderGallerySlide($slide, $v, $cfg),
                'summary' => $this->renderSummarySlide($slide, $proposal, $v, $cfg),
                'observations' => $this->renderObservationsSlide($slide, $proposal, $v, $cfg),
                'closing' => $this->renderClosingSlide($slide, $proposal, $v, $cfg),
                default => $this->renderCustomSlide($slide, $v, $cfg),
            };

            $this->applySlidePresenterNotes($slide, $cfg);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'plan_pptx_');
        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $writer->save($tmpFile);
        if ($this->pendingImageMasks !== [] || $this->pendingShapePatches !== []) {
            $this->applyPendingImageMasksToPptx($tmpFile);
            $this->pendingImageMasks = [];
            $this->pendingShapePatches = [];
        }
        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        foreach ($this->tempFiles as $tf) {
            @unlink($tf);
        }
        $this->tempFiles = [];
        $this->activeProposal = null;
        $this->activeSlideVehicle = null;

        return $binary;
    }

    private function buildDefaultSlidesConfig(PlanProposal $proposal): array
    {
        $slides = [];
        $primaryVehId = $proposal->products->first()?->vehicle_id;

        $slides[] = [
            'uid' => 'cover',
            'type' => 'cover',
            'enabled' => true,
            'vehicle_id' => $primaryVehId,
            'title' => $proposal->cover_title ?: ($proposal->title ?: 'PROPOSTA COMERCIAL'),
            'subtitle' => $proposal->cover_subtitle ?: implode(' • ', array_filter([$proposal->campaign_name, $proposal->period_label])),
            'photos' => $proposal->client_logo_path ? [$proposal->client_logo_path] : [],
        ];

        if (filled($proposal->objective_briefing)) {
            $slides[] = [
                'uid' => 'briefing',
                'type' => 'briefing',
                'enabled' => true,
                'vehicle_id' => $primaryVehId,
                'title' => 'OBJETIVO & ESTRATÉGIA',
                'subtitle' => $proposal->campaign_name ?: $proposal->title,
                'body' => (string) $proposal->objective_briefing,
            ];
        }

        $seenV = [];
        foreach ($proposal->products as $pProd) {
            $v = $pProd->vehicle;
            if (! $v || isset($seenV[$v->id]) || ! $pProd->include_vehicle_institutional) {
                continue;
            }
            $seenV[$v->id] = true;
            if (filled($v->institutional_text) || filled($v->audience_summary) || filled($v->social_metrics)) {
                $slides[] = [
                    'uid' => 'inst_v_' . $v->id,
                    'type' => 'institutional',
                    'enabled' => true,
                    'vehicle_id' => $v->id,
                    'title' => 'APRESENTAÇÃO • ' . $v->name,
                    'subtitle' => $v->institutional_headline ?: 'Audiência e Perfil do Público',
                ];
            }
        }

        foreach ($proposal->products->values() as $idx => $pProd) {
            $refImgs = [];
            $slides[] = [
                'uid' => "prod_{$idx}_main",
                'type' => 'product_deliverables',
                'enabled' => true,
                'vehicle_id' => $pProd->vehicle_id ?: $primaryVehId,
                'product_index' => $idx,
                'title' => $pProd->name,
                'photos' => array_slice($refImgs, 0, 1),
            ];
            if (count($refImgs) > 1) {
                $slides[] = [
                    'uid' => "prod_{$idx}_photos",
                    'type' => 'product_photos',
                    'enabled' => true,
                    'vehicle_id' => $pProd->vehicle_id ?: $primaryVehId,
                    'product_index' => $idx,
                    'title' => 'FOTOS & REFERÊNCIAS • ' . $pProd->name,
                    'photos' => array_slice($refImgs, 0, 4),
                ];
            }
        }

        if ($proposal->products->count() > 0) {
            $slides[] = [
                'uid' => 'summary',
                'type' => 'summary',
                'enabled' => true,
                'vehicle_id' => $primaryVehId,
                'title' => 'INVESTIMENTO CONSOLIDADO',
            ];
        }

        $slides[] = [
            'uid' => 'observations',
            'type' => 'observations',
            'enabled' => true,
            'vehicle_id' => $primaryVehId,
            'title' => 'OBSERVAÇÕES & CONDIÇÕES COMERCIAIS',
        ];

        $slides[] = [
            'uid' => 'closing',
            'type' => 'closing',
            'enabled' => true,
            'vehicle_id' => $primaryVehId,
            'title' => "COMUNICAÇÃO QUE GERA RESULTADOS\nPARA O SEU NEGÓCIO.",
        ];

        return $slides;
    }

    private function palette(?Vehicle $v, bool $forceDark = false): array
    {
        $dark = $forceDark || (bool) ($v?->pptx_dark_theme ?? false);
        $bg = $this->cleanHex($v?->pptx_bg_color ?: ($dark ? '#5B117A' : '#F3F4F6'));
        $accent = $this->cleanHex($v?->pptx_accent_color ?: '#EC1E79');
        $text = $this->cleanHex($v?->pptx_text_color ?: ($dark ? '#FFFFFF' : '#1F2937'));
        $muted = $dark ? 'E5E7EB' : '4B5563';
        $cardFill = $dark ? '27272A' : 'FFFFFF';

        return compact('dark', 'bg', 'accent', 'text', 'muted', 'cardFill');
    }

    private function renderCoverSlide(Slide $slide, PlanProposal $proposal, ?Vehicle $v, array $cfg): void
    {
        $pal = $this->palette($v, true);
        $coverMode = (string) ($proposal->cover_mode ?? ($cfg['cover_mode'] ?? 'standard_client_logo'));
        $customCoverBg = trim((string) ($proposal->cover_bg_color ?? ($cfg['cover_bg_color'] ?? '')));
        if ($coverMode === 'custom_cover' && $customCoverBg !== '') {
            $pal['bg'] = $this->cleanHex($customCoverBg);
        }
        $bgImg = $this->resolvePublicFile($v?->pptx_cover_image_path ?: $v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        // Logos dos veículos participantes
        $vehicles = $proposal->products->map(fn ($p) => $p->vehicle)->filter()->unique('id')->values();
        if ($vehicles->isEmpty() && $v) {
            $vehicles = collect([$v]);
        }

        $logoX = 52;
        foreach ($vehicles->take(4) as $veh) {
            $vLogo = $this->resolvePublicFile($veh->logo_path);
            if ($vLogo) {
                $this->addImage($slide, $vLogo, $logoX, 34, 155, 60);
                $logoX += 172;
            } else {
                $this->addTextBox($slide, mb_strtoupper($veh->sigla ?: $veh->name), $logoX, 42, 165, 36, [
                    'font' => $this->fontHeading, 'size' => 15, 'bold' => true, 'color' => 'FFFFFF',
                ]);
                $logoX += 172;
            }
        }

        // Logo do cliente no canto superior direito (com card branco limpo para leitura)
        $clientLogoRel = $proposal->client_logo_path
            ?: ($cfg['photos'][0] ?? null)
            ?: $proposal->client?->logo_path;
        $clientLogoAbs = $this->resolvePublicFile($clientLogoRel);
        if ($clientLogoAbs) {
            $this->addCardBox($slide, 730, 28, 182, 76, 'FFFFFF', $pal['accent']);
            $this->addImageCentered($slide, $clientLogoAbs, 740, 34, 162, 64);
        }

        // Faixa de destaque estilo 104 FM para o título principal
        $coverTitle = mb_strtoupper(trim((string) ($cfg['title'] ?? $proposal->cover_title ?: $proposal->title ?: 'PROPOSTA COMERCIAL')));
        $clientName = $proposal->client?->trade_name ?: ($proposal->client?->name ?: ($proposal->client_name ?: ''));
        if ($clientName !== '') {
            $this->addTextBox($slide, 'PROPOSTA EXCLUSIVA PARA ' . mb_strtoupper($clientName), 52, 146, 856, 28, [
                'font' => $this->fontCondensed, 'size' => 13, 'bold' => true, 'color' => 'FDE047',
            ]);
        }

        $this->addSolidBox($slide, 52, 184, 856, 108, $pal['accent']);
        $this->addTextBox($slide, $coverTitle, 72, 196, 816, 86, [
            'font' => $this->fontHeading, 'size' => mb_strlen($coverTitle) > 42 ? 22 : 28, 'bold' => true, 'color' => 'FFFFFF',
        ]);

        $subtitle = trim((string) ($cfg['subtitle'] ?? $proposal->cover_subtitle ?? ''));
        if ($subtitle === '') {
            $subtitle = implode('  •  ', array_filter([
                $proposal->campaign_name ? 'Campanha: ' . $proposal->campaign_name : null,
                $proposal->period_label ? 'Período: ' . $proposal->period_label : null,
            ]));
        }
        if ($subtitle !== '') {
            $this->addTextBox($slide, $subtitle, 52, 310, 856, 62, [
                'font' => $this->fontBody, 'size' => 16, 'color' => 'FFFFFF',
            ]);
        }

        $metaFooter = implode('   •   ', array_filter([
            'REDE PAMPA DE COMUNICAÇÃO',
            $proposal->proposal_number,
            now()->format('m/Y'),
        ]));
        $this->addTextBox($slide, $metaFooter, 52, 486, 856, 26, [
            'font' => $this->fontCondensed, 'size' => 11, 'bold' => true, 'color' => 'E5E7EB',
        ]);
    }

    private function renderInstitutionalSlide(Slide $slide, ?Vehicle $v, array $cfg): void
    {
        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        // Ribbon de cabeçalho estilo 104
        $this->addSolidBox($slide, 0, 26, 360, 44, $pal['accent']);
        $this->addTextBox($slide, 'APRESENTAÇÃO', 36, 32, 310, 34, [
            'font' => $this->fontHeading, 'size' => 20, 'bold' => true, 'color' => 'FFFFFF',
        ]);

        $vLogo = $this->resolvePublicFile($v?->logo_path);
        if ($vLogo) {
            $this->addImage($slide, $vLogo, 380, 22, 130, 52);
        }

        $headline = trim((string) ($cfg['subtitle'] ?? $v?->institutional_headline ?? ''));
        if ($headline !== '') {
            $this->addTextBox($slide, $headline, 530, 32, 385, 34, [
                'font' => $this->fontHeading, 'size' => 14, 'bold' => true, 'color' => $pal['accent'], 'align' => Alignment::HORIZONTAL_RIGHT,
            ]);
        }

        $customEdited = ! empty($cfg['custom_edited']) && filled($cfg['body'] ?? null);
        $leftText = $customEdited
            ? (string) $cfg['body']
            : trim((string) ($v?->institutional_text ?: ($cfg['body'] ?? '')));

        if (! $customEdited && filled($v?->coverage_summary)) {
            $leftText .= "\n\nABRANGÊNCIA:\n" . trim((string) $v->coverage_summary);
        }

        $this->addCardBox($slide, 42, 92, 442, 382, $pal['cardFill'], $pal['accent']);
        $this->addTextBox($slide, $leftText ?: 'Emissora do Grupo Rede Pampa.', 60, 108, 406, 350, [
            'font' => $this->fontBody, 'size' => 11.5, 'color' => $pal['text'],
        ]);

        // Coluna direita: Audiência + Redes + Foto se houver
        $this->addCardBox($slide, 504, 92, 414, 382, $pal['cardFill'], $pal['accent']);
        $rightBody = '';
        if (filled($v?->audience_summary)) {
            $rightBody .= "AUDIÊNCIA E PERFIL DO PÚBLICO\n" . trim((string) $v->audience_summary) . "\n\n";
        }
        if (filled($v?->social_metrics)) {
            $rightBody .= "PRESENÇA DIGITAL & REDES\n" . trim((string) $v->social_metrics);
        }

        $photos = array_values(array_filter((array) ($cfg['photos'] ?? [])));
        if ($photos !== [] && ($absPhoto = $this->resolvePublicFile($photos[0]))) {
            $this->addTextBox($slide, trim($rightBody), 522, 106, 378, 175, [
                'font' => $this->fontBody, 'size' => 11, 'color' => $pal['text'],
            ]);
            $this->addImageCentered($slide, $absPhoto, 522, 288, 378, 174);
        } else {
            $this->addTextBox($slide, trim($rightBody) ?: 'Consulte dados de audiência atualizados com o Planejamento.', 522, 108, 378, 350, [
                'font' => $this->fontBody, 'size' => 11.5, 'color' => $pal['text'],
            ]);
        }

        if (filled($v?->audience_source)) {
            $this->addTextBox($slide, (string) $v->audience_source, 42, 484, 876, 34, [
                'font' => $this->fontCondensed, 'size' => 9, 'color' => $pal['muted'],
            ]);
        }
    }

    private function renderProductSlide(Slide $slide, PlanProposal $proposal, ?Vehicle $v, array $cfg, bool $includePrices): void
    {
        $pIdx = isset($cfg['product_index']) ? (int) $cfg['product_index'] : null;
        $pProd = $pIdx !== null ? $proposal->products->values()->get($pIdx) : null;

        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        $vLogo = $this->resolvePublicFile($v?->logo_path);
        if ($vLogo) {
            $this->addImage($slide, $vLogo, 42, 22, 115, 48);
        }

        $titleX = $vLogo ? 170 : 42;
        $title = mb_strtoupper(trim((string) ($cfg['title'] ?? $pProd?->name ?? 'PRODUTO')));
        $this->addTextBox($slide, $title, $titleX, 24, 916 - $titleX, 34, [
            'font' => $this->fontHeading, 'size' => 19, 'bold' => true, 'color' => $pal['accent'],
        ]);

        $subtitle = trim((string) ($cfg['subtitle'] ?? ''));
        if ($subtitle === '' && $pProd) {
            $subtitle = implode('  •  ', array_filter([
                $v?->name,
                $pProd->frequency_schedule,
                $pProd->selected_quota ? 'Cota: ' . $pProd->selected_quota : null,
            ]));
        }
        if ($subtitle !== '') {
            $this->addTextBox($slide, $subtitle, $titleX, 56, 916 - $titleX, 24, [
                'font' => $this->fontCondensed, 'size' => 11.5, 'bold' => true, 'color' => $pal['muted'],
            ]);
        }

        // Conteúdo principal do produto
        $bodyText = trim((string) ($cfg['body'] ?? ''));
        if ($bodyText === '' && $pProd) {
            $blocks = [];
            if (filled($pProd->editorial_synopsis)) {
                $blocks[] = trim((string) $pProd->editorial_synopsis);
            }
            if (filled($pProd->frequency_schedule)) {
                $blocks[] = 'Frequência / Horário: ' . trim((string) $pProd->frequency_schedule);
            }
            $lines = [];
            foreach ($pProd->items->where('is_selected', true) as $it) {
                $qty = (float) $it->quantity > 0 ? str_pad((string) (int) $it->quantity, 2, '0', STR_PAD_LEFT) . ' ' : '';
                $spec = filled($it->specifications) ? " ({$it->specifications})" : '';
                $lines[] = '• ' . $qty . $it->title . $spec;
            }
            if ($lines !== []) {
                $blocks[] = "Aproveitamento de mídia:\n" . implode("\n", $lines);
            }
            $bodyText = implode("\n\n", $blocks);
        }

        $photos = array_values(array_filter((array) ($cfg['photos'] ?? [])));
        $firstPhoto = $photos !== [] ? $this->resolvePublicFile($photos[0]) : null;
        $showPriceHere = $includePrices && (bool) $proposal->show_prices_on_product_slides && $pProd;

        $hasRightCol = $firstPhoto !== null || $showPriceHere;
        $leftW = $hasRightCol ? 540 : 876;

        $this->addCardBox($slide, 42, 92, $leftW, 405, $pal['cardFill'], $pal['accent']);
        $this->addTextBox($slide, $bodyText ?: 'Conforme escopo comercial acordado.', 60, 108, $leftW - 36, 372, [
            'font' => $this->fontBody, 'size' => 11.5, 'color' => $pal['text'],
        ]);

        if ($hasRightCol) {
            $rightX = 600;
            $rightW = 318;
            if ($firstPhoto && $showPriceHere) {
                $this->addCardBox($slide, $rightX, 92, $rightW, 250, $pal['cardFill'], $pal['accent']);
                $this->addImageCentered($slide, $firstPhoto, $rightX + 8, 100, $rightW - 16, 234);

                $this->addSolidBox($slide, $rightX, 356, $rightW, 141, $pal['accent']);
                $this->addTextBox($slide, "INVESTIMENTO DO ITEM\nR$ " . number_format($pProd->computedTotal(), 2, ',', '.'), $rightX + 16, 378, $rightW - 32, 96, [
                    'font' => $this->fontHeading, 'size' => 18, 'bold' => true, 'color' => 'FFFFFF', 'align' => Alignment::HORIZONTAL_CENTER,
                ]);
            } elseif ($firstPhoto) {
                $this->addCardBox($slide, $rightX, 92, $rightW, 405, $pal['cardFill'], $pal['accent']);
                $this->addImageCentered($slide, $firstPhoto, $rightX + 10, 102, $rightW - 20, 385);
            } elseif ($showPriceHere) {
                $this->addCardBox($slide, $rightX, 92, $rightW, 405, $pal['cardFill'], $pal['accent']);
                $valTxt = "INVESTIMENTO:\nR$ " . number_format($pProd->computedTotal(), 2, ',', '.');
                if ((float) $pProd->quantity_multiplier != 1.0) {
                    $valTxt .= "\n(" . rtrim(rtrim(number_format((float) $pProd->quantity_multiplier, 2, ',', '.'), '0'), ',') . 'x de R$ ' . number_format((float) $pProd->negotiated_price, 2, ',', '.') . ')';
                }
                $this->addTextBox($slide, $valTxt, $rightX + 18, 130, $rightW - 36, 320, [
                    'font' => $this->fontHeading, 'size' => 17, 'bold' => true, 'color' => $pal['accent'],
                ]);
            }
        }
    }

    private function renderGallerySlide(Slide $slide, ?Vehicle $v, array $cfg): void
    {
        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        $this->addTextBox($slide, mb_strtoupper((string) ($cfg['title'] ?? 'FOTOS & REFERÊNCIAS')), 42, 28, 720, 36, [
            'font' => $this->fontHeading, 'size' => 19, 'bold' => true, 'color' => $pal['accent'],
        ]);
        if (filled($cfg['subtitle'] ?? null)) {
            $this->addTextBox($slide, (string) $cfg['subtitle'], 42, 62, 720, 24, [
                'font' => $this->fontCondensed, 'size' => 11.5, 'color' => $pal['muted'],
            ]);
        }

        $vLogo = $this->resolvePublicFile($v?->logo_path);
        if ($vLogo) {
            $this->addImage($slide, $vLogo, 780, 22, 136, 52);
        }

        $photos = array_values(array_filter(array_map(
            fn ($p) => $this->resolvePublicFile($p),
            array_slice((array) ($cfg['photos'] ?? []), 0, 4)
        )));

        $count = count($photos);
        if ($count === 0) {
            $this->addCardBox($slide, 42, 98, 876, 395, $pal['cardFill'], $pal['accent']);
            $this->addTextBox($slide, (string) ($cfg['body'] ?? 'Adicione fotos nesta lâmina pelo Montador.'), 64, 120, 832, 350, [
                'font' => $this->fontBody, 'size' => 13, 'color' => $pal['text'],
            ]);
            return;
        }

        if ($count <= 3) {
            $gap = 16;
            $slotW = (int) floor((876 - (($count - 1) * $gap)) / $count);
            $x = 42;
            foreach ($photos as $abs) {
                $this->addCardBox($slide, $x, 96, $slotW, 398, 'FFFFFF', $pal['accent']);
                $this->addImageCentered($slide, $abs, $x + 8, 104, $slotW - 16, 382);
                $x += $slotW + $gap;
            }
        } else {
            $coords = [[42, 96], [488, 96], [42, 302], [488, 302]];
            foreach ($photos as $i => $abs) {
                [$cx, $cy] = $coords[$i];
                $this->addCardBox($slide, $cx, $cy, 430, 194, 'FFFFFF', $pal['accent']);
                $this->addImageCentered($slide, $abs, $cx + 6, $cy + 6, 418, 182);
            }
        }
    }

    private function renderSummarySlide(Slide $slide, PlanProposal $proposal, ?Vehicle $v, array $cfg): void
    {
        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        $this->addSolidBox($slide, 0, 26, 460, 44, $pal['accent']);
        $this->addTextBox($slide, mb_strtoupper((string) ($cfg['title'] ?? 'INVESTIMENTO CONSOLIDADO')), 36, 32, 415, 34, [
            'font' => $this->fontHeading, 'size' => 18, 'bold' => true, 'color' => 'FFFFFF',
        ]);

        $vLogo = $this->resolvePublicFile($v?->logo_path);
        if ($vLogo) {
            $this->addImage($slide, $vLogo, 780, 22, 136, 52);
        }

        $tableShape = $slide->createTableShape(4);
        $tableShape->setHeight(min(340, ($proposal->products->count() + 2) * 42));
        $tableShape->setWidth(876);
        $tableShape->setOffsetX(42);
        $tableShape->setOffsetY(96);

        $headers = ['VEÍCULO', 'PRODUTO / FORMATO', 'QTD. / PERÍODO', 'INVESTIMENTO'];
        $widths = [190, 396, 125, 165];

        $hdrRow = $tableShape->createRow();
        $hdrRow->setHeight(38);
        foreach ($headers as $idx => $hText) {
            $cell = $hdrRow->nextCell();
            $cell->setWidth($widths[$idx]);
            $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF' . $pal['accent']));
            $cell->getActiveParagraph()->getAlignment()->setHorizontal($idx === 3 ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT);
            $run = $cell->createTextRun($hText);
            $run->getFont()->setName($this->fontCondensed)->setBold(true)->setSize(12)->setColor(new Color('FFFFFFFF'));
        }

        foreach ($proposal->products as $pProd) {
            $row = $tableShape->createRow();
            $row->setHeight(36);
            $vals = [
                $pProd->vehicle?->name ?: '—',
                $pProd->name . ($pProd->selected_quota ? ' (' . $pProd->selected_quota . ')' : ''),
                rtrim(rtrim(number_format((float) $pProd->quantity_multiplier, 2, ',', '.'), '0'), ',') . 'x',
                'R$ ' . number_format($pProd->computedTotal(), 2, ',', '.'),
            ];
            foreach ($vals as $idx => $vText) {
                $cell = $row->nextCell();
                $cell->setWidth($widths[$idx]);
                $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF' . $pal['cardFill']));
                $cell->getActiveParagraph()->getAlignment()->setHorizontal($idx === 3 ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT);
                $run = $cell->createTextRun($vText);
                $run->getFont()->setName($idx === 3 ? $this->fontHeading : $this->fontBody)->setBold($idx === 3)->setSize(11)->setColor(new Color('FF' . $pal['text']));
            }
        }

        $totRow = $tableShape->createRow();
        $totRow->setHeight(44);
        $discLabel = (float) $proposal->discount_percent > 0
            ? 'INVESTIMENTO TOTAL LÍQUIDO (Desc. ' . number_format((float) $proposal->discount_percent, 1, ',', '.') . '%)'
            : 'INVESTIMENTO TOTAL';
        $totVals = ['', $discLabel, '', 'R$ ' . number_format((float) $proposal->net_total, 2, ',', '.')];
        foreach ($totVals as $idx => $tText) {
            $cell = $totRow->nextCell();
            $cell->setWidth($widths[$idx]);
            $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF0F172A'));
            $cell->getActiveParagraph()->getAlignment()->setHorizontal($idx === 3 ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT);
            $run = $cell->createTextRun($tText);
            $run->getFont()->setName($this->fontHeading)->setBold(true)->setSize(13)->setColor(new Color('FFFFFFFF'));
        }

        $cond = implode('   |   ', array_filter([
            $proposal->payment_terms ? 'Pagamento: ' . $proposal->payment_terms : null,
            $proposal->valid_until ? 'Validade: ' . $proposal->valid_until->format('d/m/Y') : null,
            $proposal->period_label ? 'Período: ' . $proposal->period_label : null,
        ]));
        if ($cond !== '') {
            $this->addTextBox($slide, $cond, 42, 470, 876, 30, [
                'font' => $this->fontCondensed, 'size' => 11, 'bold' => true, 'color' => $pal['muted'],
            ]);
        }
    }

    private function renderObservationsSlide(Slide $slide, PlanProposal $proposal, ?Vehicle $v, array $cfg): void
    {
        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        $this->addTextBox($slide, mb_strtoupper((string) ($cfg['title'] ?? 'OBSERVAÇÕES & CONDIÇÕES COMERCIAIS')), 42, 28, 740, 36, [
            'font' => $this->fontHeading, 'size' => 19, 'bold' => true, 'color' => $pal['accent'],
        ]);

        $body = trim((string) ($cfg['body'] ?? ''));
        if ($body === '') {
            $obsBlocks = [];
            foreach ($proposal->products as $pProd) {
                if (filled($pProd->observations)) {
                    $obsBlocks[] = mb_strtoupper($pProd->name) . ":\n" . trim((string) $pProd->observations);
                }
            }
            if (filled($proposal->general_observations)) {
                $obsBlocks[] = "CONDIÇÕES GERAIS:\n" . trim((string) $proposal->general_observations);
            }
            $body = implode("\n\n", $obsBlocks);
        }

        $meta = implode('   |   ', array_filter([
            $proposal->payment_terms ? 'Pagamento: ' . $proposal->payment_terms : null,
            $proposal->valid_until ? 'Validade da proposta: ' . $proposal->valid_until->format('d/m/Y') : null,
        ]));
        if ($meta !== '') {
            $this->addTextBox($slide, $meta, 42, 66, 876, 24, [
                'font' => $this->fontCondensed, 'size' => 11, 'bold' => true, 'color' => $pal['text'],
            ]);
        }

        $this->addCardBox($slide, 42, 98, 876, 400, $pal['cardFill'], $pal['accent']);
        $this->addTextBox($slide, $body ?: 'Valores e condições sujeitos à disponibilidade de espaço comercial.', 60, 114, 840, 368, [
            'font' => $this->fontBody, 'size' => 10.5, 'color' => $pal['text'],
        ]);
    }

    private function renderTextCardSlide(Slide $slide, ?Vehicle $v, array $cfg): void
    {
        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        $this->addTextBox($slide, mb_strtoupper((string) ($cfg['title'] ?? 'INFORMAÇÕES')), 42, 28, 740, 38, [
            'font' => $this->fontHeading, 'size' => 20, 'bold' => true, 'color' => $pal['accent'],
        ]);
        if (filled($cfg['subtitle'] ?? null)) {
            $this->addTextBox($slide, (string) $cfg['subtitle'], 42, 66, 740, 24, [
                'font' => $this->fontCondensed, 'size' => 11.5, 'bold' => true, 'color' => $pal['muted'],
            ]);
        }

        $vLogo = $this->resolvePublicFile($v?->logo_path);
        if ($vLogo) {
            $this->addImage($slide, $vLogo, 780, 22, 136, 52);
        }

        $this->addCardBox($slide, 42, 98, 876, 398, $pal['cardFill'], $pal['accent']);
        $this->addTextBox($slide, (string) ($cfg['body'] ?? ''), 64, 118, 832, 358, [
            'font' => $this->fontBody, 'size' => 13, 'color' => $pal['text'],
        ]);
    }

    private function renderCustomSlide(Slide $slide, ?Vehicle $v, array $cfg): void
    {
        $layout = (string) ($cfg['layout'] ?? 'text_photo');
        $photos = array_values(array_filter((array) ($cfg['photos'] ?? [])));

        $isFullStudio = (($cfg['type'] ?? '') === 'studio_slide')
            || in_array($layout, ['canvas_16_9', 'full_image'], true);
        if ($isFullStudio) {
            if ($this->renderStudioEditableSlide($slide, $cfg)) {
                return;
            }
            $studioImg = $cfg['preview_image'] ?? ($photos[0] ?? ($cfg['background_image'] ?? null));
            $absStudio = $this->resolvePublicFile($studioImg);
            if ($absStudio) {
                $this->applySlideBackground($slide, '000000', null);
                $this->addImage($slide, $absStudio, 0, 0, 960, 540);
                return;
            }
        }

        if ($layout === 'gallery') {
            $this->renderGallerySlide($slide, $v, $cfg);
            return;
        }
        if ($layout === 'text' || ($layout === 'text_photo' && $photos === [])) {
            $this->renderTextCardSlide($slide, $v, $cfg);
            return;
        }

        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        $vLogo = $this->resolvePublicFile($v?->logo_path);
        if ($vLogo) {
            $this->addImage($slide, $vLogo, 780, 22, 136, 52);
        }

        if ($layout === 'highlight') {
            $this->addSolidBox($slide, 60, 110, 840, 320, $pal['accent']);
            $this->addTextBox($slide, mb_strtoupper((string) ($cfg['title'] ?? '')), 90, 145, 780, 64, [
                'font' => $this->fontHeading, 'size' => 24, 'bold' => true, 'color' => 'FFFFFF', 'align' => Alignment::HORIZONTAL_CENTER,
            ]);
            $this->addTextBox($slide, (string) ($cfg['body'] ?? ''), 90, 220, 780, 180, [
                'font' => $this->fontBody, 'size' => 15, 'color' => 'FFFFFF', 'align' => Alignment::HORIZONTAL_CENTER,
            ]);
            return;
        }

        // text_photo
        $this->addTextBox($slide, mb_strtoupper((string) ($cfg['title'] ?? '')), 42, 28, 720, 36, [
            'font' => $this->fontHeading, 'size' => 19, 'bold' => true, 'color' => $pal['accent'],
        ]);
        if (filled($cfg['subtitle'] ?? null)) {
            $this->addTextBox($slide, (string) $cfg['subtitle'], 42, 64, 720, 24, [
                'font' => $this->fontCondensed, 'size' => 11.5, 'color' => $pal['muted'],
            ]);
        }

        $this->addCardBox($slide, 42, 98, 490, 396, $pal['cardFill'], $pal['accent']);
        $this->addTextBox($slide, (string) ($cfg['body'] ?? ''), 60, 114, 454, 364, [
            'font' => $this->fontBody, 'size' => 12.5, 'color' => $pal['text'],
        ]);

        $absPhoto = $this->resolvePublicFile($photos[0] ?? null);
        if ($absPhoto) {
            $this->addCardBox($slide, 550, 98, 368, 396, 'FFFFFF', $pal['accent']);
            $this->addImageCentered($slide, $absPhoto, 560, 108, 348, 376);
        }
    }

    private function renderClosingSlide(Slide $slide, PlanProposal $proposal, ?Vehicle $v, array $cfg): void
    {
        $pal = $this->palette($v, false);
        $bgImg = $this->resolvePublicFile($v?->pptx_bg_image_path);
        $this->applySlideBackground($slide, $pal['bg'], $bgImg);
        $this->addTopAccentBar($slide, $pal['accent']);

        $vehicles = $proposal->products->map(fn ($p) => $p->vehicle)->filter()->unique('id')->values();
        if ($vehicles->isEmpty() && $v) {
            $vehicles = collect([$v]);
        }

        $logoX = 60;
        foreach ($vehicles->take(3) as $veh) {
            $vLogo = $this->resolvePublicFile($veh->logo_path);
            if ($vLogo) {
                $this->addImage($slide, $vLogo, $logoX, 90, 170, 68);
                $logoX += 190;
            }
        }

        $this->addTextBox($slide, (string) ($cfg['title'] ?? "COMUNICAÇÃO QUE GERA RESULTADOS\nPARA O SEU NEGÓCIO."), 60, 200, 840, 96, [
            'font' => $this->fontHeading, 'size' => 25, 'bold' => true, 'color' => $pal['accent'],
        ]);

        $sites = $vehicles->pluck('website_url')->filter()->unique()->values()->all();
        if ($sites !== []) {
            $this->addTextBox($slide, implode('   •   ', $sites), 60, 310, 840, 30, [
                'font' => $this->fontCondensed, 'size' => 14, 'bold' => true, 'color' => $pal['text'],
            ]);
        }

        $contact = [
            'REDE PAMPA DE COMUNICAÇÃO',
            (string) ($cfg['body'] ?? 'Av. Ipiranga, 1500 — Porto Alegre/RS  •  (51) 3218.2588'),
        ];
        if ($proposal->executive) {
            $contact[] = 'Atendimento Comercial: ' . $proposal->executive->name . ' (' . $proposal->executive->email . ')';
        }
        $this->addTextBox($slide, implode("\n", $contact), 60, 368, 840, 96, [
            'font' => $this->fontBody, 'size' => 12.5, 'color' => $pal['muted'],
        ]);
    }

    private function applySlideBackground(Slide $slide, string $hexColor, ?string $bgImagePath): void
    {
        if ($bgImagePath && is_file($bgImagePath)) {
            $safe = $this->ensurePptxSafeImage($bgImagePath);
            if ($safe) {
                $img = new \PhpOffice\PhpPresentation\Slide\Background\Image();
                $img->setPath($safe);
                $slide->setBackground($img);
                return;
            }
        }

        $bg = new \PhpOffice\PhpPresentation\Slide\Background\Color();
        $bg->setColor(new Color('FF' . $hexColor));
        $slide->setBackground($bg);
    }

    private function addTopAccentBar(Slide $slide, string $hexColor): void
    {
        $this->addSolidBox($slide, 0, 0, 960, 8, $hexColor);
    }

    private function addSolidBox(Slide $slide, int $x, int $y, int $w, int $h, string $fillHex): void
    {
        $box = $slide->createRichTextShape();
        $box->setOffsetX($x)->setOffsetY($y)->setWidth($w)->setHeight($h);
        $box->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF' . $this->cleanHex($fillHex)));
    }

    private function addCardBox(Slide $slide, int $x, int $y, int $w, int $h, string $fillHex, string $borderHex): void
    {
        $box = $slide->createRichTextShape();
        $box->setOffsetX($x)->setOffsetY($y)->setWidth($w)->setHeight($h);
        $box->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF' . $this->cleanHex($fillHex)));
        $box->getBorder()
            ->setLineStyle(Border::LINE_SINGLE)
            ->setLineWidth(1)
            ->setColor(new Color('FF' . $this->cleanHex($borderHex)));
    }

    private function addTextBox(Slide $slide, string $text, int $x, int $y, int $w, int $h, array $opts = []): void
    {
        $shape = $slide->createRichTextShape();
        $shape->setOffsetX($x)->setOffsetY($y)->setWidth($w)->setHeight($h);
        $shape->setInsetLeft(4)->setInsetRight(4)->setInsetTop(4)->setInsetBottom(4);

        $fontName = (string) ($opts['font'] ?? $this->fontBody);
        $size = (int) round((float) ($opts['size'] ?? 12));
        $bold = (bool) ($opts['bold'] ?? false);
        $colorHex = $this->cleanHex((string) ($opts['color'] ?? '1F2937'));

        $lines = preg_split("/\r\n|\r|\n/", $text) ?: [''];
        foreach ($lines as $idx => $line) {
            $p = $idx === 0 ? $shape->getActiveParagraph() : $shape->createParagraph();
            $p->getAlignment()->setHorizontal($opts['align'] ?? Alignment::HORIZONTAL_LEFT);
            $run = $p->createTextRun($line === '' ? ' ' : $line);
            $run->getFont()
                ->setName($fontName)
                ->setSize($size)
                ->setBold($bold)
                ->setColor(new Color('FF' . $colorHex));
        }
    }

    private function addImage(Slide $slide, string $absPath, int $x, int $y, int $maxW, int $maxH): void
    {
        $safe = $this->ensurePptxSafeImage($absPath);
        if (! $safe) {
            return;
        }
        $info = @getimagesize($safe);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return;
        }
        $ratio = min($maxW / $info[0], $maxH / $info[1]);
        $w = max(10, (int) round($info[0] * $ratio));
        $h = max(10, (int) round($info[1] * $ratio));

        $shape = new DrawingFile();
        $shape->setName(basename($safe));
        $shape->setPath($safe);
        $shape->setWidth($w)->setHeight($h)->setOffsetX($x)->setOffsetY($y);
        $slide->addShape($shape);
    }

    private function addImageCentered(Slide $slide, string $absPath, int $x, int $y, int $maxW, int $maxH): void
    {
        $safe = $this->ensurePptxSafeImage($absPath);
        if (! $safe) {
            return;
        }
        $info = @getimagesize($safe);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return;
        }
        $ratio = min($maxW / $info[0], $maxH / $info[1]);
        $w = max(10, (int) round($info[0] * $ratio));
        $h = max(10, (int) round($info[1] * $ratio));
        $ox = $x + (int) floor(($maxW - $w) / 2);
        $oy = $y + (int) floor(($maxH - $h) / 2);

        $shape = new DrawingFile();
        $shape->setName(basename($safe));
        $shape->setPath($safe);
        $shape->setWidth($w)->setHeight($h)->setOffsetX($ox)->setOffsetY($oy);
        $slide->addShape($shape);
    }

    private function ensurePptxSafeImage(string $absPath): ?string
    {
        if (! is_file($absPath)) {
            return null;
        }
        $info = @getimagesize($absPath);
        if (! $info) {
            return null;
        }
        $mime = $info['mime'] ?? '';
        if ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $im = @imagecreatefromwebp($absPath);
            if ($im) {
                $tmp = tempnam(sys_get_temp_dir(), 'ppt_img_') . '.png';
                imagepng($im, $tmp);
                imagedestroy($im);
                $this->tempFiles[] = $tmp;
                return $tmp;
            }
        }
        return $absPath;
    }

    private function resolvePublicFile(?string $relPath): ?string
    {
        if (blank($relPath)) {
            return null;
        }
        $clean = ltrim((string) $relPath, '/');
        foreach ([
            storage_path('app/public/' . $clean),
            public_path('storage/' . $clean),
            public_path($clean),
        ] as $cand) {
            if (is_file($cand)) {
                return $cand;
            }
        }
        return null;
    }

    private function renderStudioEditableSlide(Slide $slide, array $cfg): bool
    {
        $canvasJson = $cfg['canvas_json'] ?? null;
        if (is_string($canvasJson) && trim($canvasJson) !== '') {
            $decoded = json_decode($canvasJson, true);
            $canvasJson = is_array($decoded) ? $decoded : null;
        }

        $objects = (is_array($canvasJson) && isset($canvasJson['objects']) && is_array($canvasJson['objects']))
            ? $canvasJson['objects']
            : [];
        $bgPath = $this->resolveStudioImagePath($cfg['background_image'] ?? null);

        // Só usa o modo editável quando há camadas do Estúdio ou fundo próprio definido
        if ($objects === [] && ! $bgPath) {
            return false;
        }

        // 1. Plano de fundo do slide (imagem com recorte 16:9 ou cor sólida)
        $bgHex = '1E1B4B';
        if (is_array($canvasJson) && ! empty($canvasJson['background']) && is_string($canvasJson['background'])) {
            $bgArgb = $this->cssColorToArgb($canvasJson['background'], 1.0);
            if ($bgArgb) {
                $bgHex = substr($bgArgb, 2, 6);
            }
        }

        if ($bgPath) {
            $bgReady = $this->cropCoverTo16x9($bgPath);
            $this->applySlideBackground($slide, $bgHex, $bgReady);
        } else {
            $this->applySlideBackground($slide, $bgHex, null);
        }

        // 2. Renderiza cada objeto do Fabric.js em ordem exata de camadas (1280x720 -> 960x540 = 0.75)
        $scale = 0.75;
        foreach ($objects as $obj) {
            if (! is_array($obj)) {
                continue;
            }
            $this->renderStudioObject($slide, $obj, $scale, 0);
        }

        return true;
    }

    private function renderStudioObject(Slide $slide, array $obj, float $scale, int $depth = 0): void
    {
        if (! empty($obj['excludeFromExport']) || (array_key_exists('visible', $obj) && $obj['visible'] === false)) {
            return;
        }

        $type = strtolower((string) ($obj['type'] ?? ''));
        if (! empty($obj['studioTable']) && is_array($obj['studioTable'])) {
            $this->renderStudioTableObject($slide, $obj, $scale);
        } elseif ($type === 'group' && $depth < 8) {
            $this->renderStudioGroupObject($slide, $obj, $scale, $depth + 1);
        } elseif ($type === 'image') {
            $this->renderStudioImageObject($slide, $obj, $scale);
        } elseif (in_array($type, ['rect', 'ellipse', 'circle', 'triangle', 'polygon'], true)) {
            $this->renderStudioRectObject($slide, $obj, $scale);
        } elseif (in_array($type, ['textbox', 'i-text', 'text'], true)) {
            $this->renderStudioTextObject($slide, $obj, $scale);
        }
    }

    private function renderStudioGroupObject(Slide $slide, array $group, float $scale, int $depth): void
    {
        $children = is_array($group['objects'] ?? null) ? $group['objects'] : [];
        if ($children === []) {
            return;
        }

        $gScaleX = abs((float) ($group['scaleX'] ?? 1.0));
        $gScaleY = abs((float) ($group['scaleY'] ?? 1.0));
        $gFlipX = ! empty($group['flipX']);
        $gFlipY = ! empty($group['flipY']);
        $gAngle = (float) ($group['angle'] ?? 0.0);
        $gOpacity = isset($group['opacity']) ? max(0.0, min(1.0, (float) $group['opacity'])) : 1.0;

        $gW = max(1.0, (float) ($group['width'] ?? 0) * $gScaleX);
        $gH = max(1.0, (float) ($group['height'] ?? 0) * $gScaleY);
        $gLeft = (float) ($group['left'] ?? 0);
        $gTop = (float) ($group['top'] ?? 0);
        $gOrigX = strtolower((string) ($group['originX'] ?? 'left'));
        $gOrigY = strtolower((string) ($group['originY'] ?? 'top'));

        $rad = deg2rad($gAngle);
        $cos = cos($rad);
        $sin = sin($rad);

        // Deslocamento do ponto de origem do grupo até o centro do grupo no espaço local
        $offX = $gOrigX === 'center' ? 0.0 : ($gOrigX === 'right' ? -$gW / 2.0 : $gW / 2.0);
        $offY = $gOrigY === 'center' ? 0.0 : ($gOrigY === 'bottom' ? -$gH / 2.0 : $gH / 2.0);

        $gCx = $gLeft + ($offX * $cos - $offY * $sin);
        $gCy = $gTop + ($offX * $sin + $offY * $cos);

        $sxSigned = $gFlipX ? -$gScaleX : $gScaleX;
        $sySigned = $gFlipY ? -$gScaleY : $gScaleY;

        foreach ($children as $child) {
            if (! is_array($child)) {
                continue;
            }
            [$cL, $cT, $cW, $cH] = $this->studioObjectBox($child);
            $localCx = $cL + $cW / 2.0;
            $localCy = $cT + $cH / 2.0;

            $vx = $localCx * $sxSigned;
            $vy = $localCy * $sySigned;

            $worldCx = $gCx + ($vx * $cos - $vy * $sin);
            $worldCy = $gCy + ($vx * $sin + $vy * $cos);

            $resolved = $child;
            $resolved['originX'] = 'center';
            $resolved['originY'] = 'center';
            $resolved['left'] = $worldCx;
            $resolved['top'] = $worldCy;
            $resolved['scaleX'] = abs((float) ($child['scaleX'] ?? 1.0)) * $gScaleX;
            $resolved['scaleY'] = abs((float) ($child['scaleY'] ?? 1.0)) * $gScaleY;
            $cFlipX = ! empty($child['flipX']);
            $cFlipY = ! empty($child['flipY']);
            $cAngle = (float) ($child['angle'] ?? 0.0);
            $childAngleSigned = ($gFlipX !== $gFlipY) ? -$cAngle : $cAngle;
            $resolved['angle'] = fmod($childAngleSigned + $gAngle + 360.0, 360.0);
            $resolved['opacity'] = (isset($child['opacity']) ? (float) $child['opacity'] : 1.0) * $gOpacity;
            $resolved['flipX'] = ($cFlipX !== $gFlipX);
            $resolved['flipY'] = ($cFlipY !== $gFlipY);
            if (empty($resolved['studioLink']) && ! empty($group['studioLink'])) {
                $resolved['studioLink'] = $group['studioLink'];
            }

            $this->renderStudioObject($slide, $resolved, $scale, $depth);
        }
    }

    private function renderStudioTableObject(Slide $slide, array $obj, float $scale): void
    {
        $tbl = $obj['studioTable'] ?? null;
        if (! is_array($tbl)) {
            return;
        }

        $data = is_array($tbl['data'] ?? null) ? $tbl['data'] : [];
        $rows = max(1, (int) ($tbl['rows'] ?? count($data)));
        $cols = max(1, (int) ($tbl['cols'] ?? (is_array($data[0] ?? null) ? count($data[0]) : 1)));

        $sx = abs((float) ($obj['scaleX'] ?? 1.0));
        $sy = abs((float) ($obj['scaleY'] ?? 1.0));
        $rawW = max(60.0, (float) ($obj['width'] ?? ($tbl['width'] ?? 760)) * $sx);
        $rawH = max(40.0, (float) ($obj['height'] ?? ($tbl['height'] ?? ($rows * 48))) * $sy);
        $rawLeft = (float) ($obj['left'] ?? 80);
        $rawTop = (float) ($obj['top'] ?? 140);

        if (($obj['originX'] ?? 'left') === 'center') {
            $rawLeft -= $rawW / 2;
        }
        if (($obj['originY'] ?? 'top') === 'center') {
            $rawTop -= $rawH / 2;
        }

        $x = (int) round($rawLeft * $scale);
        $y = (int) round($rawTop * $scale);
        $w = max(60, (int) round($rawW * $scale));
        $h = max(36, (int) round($rawH * $scale));

        $opacity = isset($obj['opacity']) ? max(0.0, min(1.0, (float) $obj['opacity'])) : 1.0;
        $hasHeader = array_key_exists('hasHeader', $tbl) ? (bool) $tbl['hasHeader'] : true;

        $headerBgArgb = $this->cssColorToArgb((string) ($tbl['headerBg'] ?? '#5B117A'), $opacity) ?: 'FF5B117A';
        $headerTxtArgb = $this->cssColorToArgb((string) ($tbl['headerColor'] ?? '#FFFFFF'), $opacity) ?: 'FFFFFFFF';
        $cellBgArgb = $this->cssColorToArgb((string) ($tbl['cellBg'] ?? '#FFFFFF'), $opacity) ?: 'FFFFFFFF';
        $zebraBgArgb = $this->cssColorToArgb((string) ($tbl['zebraBg'] ?? '#F3F4F6'), $opacity) ?: 'FFF3F4F6';
        $textArgb = $this->cssColorToArgb((string) ($tbl['textColor'] ?? '#1F2937'), $opacity) ?: 'FF1F2937';
        $borderArgb = $this->cssColorToArgb((string) ($tbl['borderColor'] ?? '#CBD5E1'), $opacity) ?: 'FFCBD5E1';
        $borderWidth = max(0, (int) round((float) ($tbl['borderWidth'] ?? 1)));

        $fontFamily = $this->normalizeStudioFontFamily((string) ($tbl['fontFamily'] ?? 'Montserrat'));
        $fontSizePt = max(8, (int) round(((float) ($tbl['fontSize'] ?? 16)) * $scale));

        $hAlign = match (strtolower((string) ($tbl['textAlign'] ?? 'left'))) {
            'center' => Alignment::HORIZONTAL_CENTER,
            'right' => Alignment::HORIZONTAL_RIGHT,
            'justify' => Alignment::HORIZONTAL_JUSTIFY,
            default => Alignment::HORIZONTAL_LEFT,
        };

        $tableShape = $slide->createTableShape($cols);
        $tableShape->setWidth($w);
        $tableShape->setHeight($h);
        $tableShape->setOffsetX($x);
        $tableShape->setOffsetY($y);

        $colW = max(24, (int) floor($w / $cols));
        $rowHeights = is_array($tbl['rowHeights'] ?? null) ? $tbl['rowHeights'] : [];
        $defaultRowH = max(22, (int) round($h / $rows));

        for ($r = 0; $r < $rows; $r++) {
            $row = $tableShape->createRow();
            $rh = isset($rowHeights[$r]) ? max(20, (int) round(((float) $rowHeights[$r]) * $sy * $scale)) : $defaultRowH;
            $row->setHeight($rh);

            $isHeader = $hasHeader && $r === 0;
            $bgArgb = $isHeader ? $headerBgArgb : (($r % 2 === 0) ? $zebraBgArgb : $cellBgArgb);
            $fgArgb = $isHeader ? $headerTxtArgb : $textArgb;

            for ($c = 0; $c < $cols; $c++) {
                $cell = $row->nextCell();
                $cell->setWidth($c === $cols - 1 ? max(24, $w - ($colW * ($cols - 1))) : $colW);
                $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($bgArgb));

                $borders = $cell->getBorders();
                foreach ([$borders->getTop(), $borders->getBottom(), $borders->getLeft(), $borders->getRight()] as $side) {
                    if ($borderWidth > 0) {
                        $side->setLineStyle(Border::LINE_SINGLE)
                            ->setLineWidth($borderWidth)
                            ->setColor(new Color($borderArgb));
                    } else {
                        $side->setLineStyle(Border::LINE_NONE);
                    }
                }

                $rawCell = $this->resolveStudioVariables((string) ($data[$r][$c] ?? ''));
                $lines = preg_split("/\r\n|\r|\n/", $rawCell) ?: [''];

                foreach ($lines as $li => $lineText) {
                    $p = $li === 0 ? $cell->getActiveParagraph() : $cell->createParagraph();
                    $p->getAlignment()
                        ->setHorizontal($hAlign)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                    $run = $p->createTextRun($lineText);
                    $run->getFont()
                        ->setName($fontFamily)
                        ->setBold($isHeader)
                        ->setSize($fontSizePt)
                        ->setColor(new Color($fgArgb));
                }
            }
        }
    }

    private function studioObjectBox(array $obj): array
    {
        $sx = (float) ($obj['scaleX'] ?? 1);
        $sy = (float) ($obj['scaleY'] ?? 1);
        $w = max(1.0, (float) ($obj['width'] ?? 0) * abs($sx));
        $h = max(1.0, (float) ($obj['height'] ?? 0) * abs($sy));
        $left = (float) ($obj['left'] ?? 0);
        $top = (float) ($obj['top'] ?? 0);

        $originX = strtolower((string) ($obj['originX'] ?? 'left'));
        $originY = strtolower((string) ($obj['originY'] ?? 'top'));
        $angle = (float) ($obj['angle'] ?? 0.0);

        // Vetor do ponto de origem do Fabric.js até o centro geométrico da caixa
        $dx = $originX === 'center' ? 0.0 : ($originX === 'right' ? -$w / 2.0 : $w / 2.0);
        $dy = $originY === 'center' ? 0.0 : ($originY === 'bottom' ? -$h / 2.0 : $h / 2.0);

        if (abs($angle) > 0.05 && ($dx !== 0.0 || $dy !== 0.0)) {
            $rad = deg2rad($angle);
            $cos = cos($rad);
            $sin = sin($rad);
            $cx = $left + ($dx * $cos - $dy * $sin);
            $cy = $top + ($dx * $sin + $dy * $cos);
        } else {
            $cx = $left + $dx;
            $cy = $top + $dy;
        }

        return [$cx - ($w / 2.0), $cy - ($h / 2.0), $w, $h];
    }

    private function renderStudioImageObject(Slide $slide, array $obj, float $scale): void
    {
        $absPath = $this->resolveStudioImagePath($obj['src'] ?? null);
        if (! $absPath) {
            return;
        }
        $safe = $this->ensurePptxSafeImage($absPath);
        if (! $safe) {
            return;
        }

        [$left, $top, $w, $h] = $this->studioObjectBox($obj);
        $px = (int) round($left * $scale);
        $py = (int) round($top * $scale);
        $pw = max(4, (int) round($w * $scale));
        $ph = max(4, (int) round($h * $scale));

        $opacity = isset($obj['opacity']) ? max(0.0, min(1.0, (float) $obj['opacity'])) : 1.0;
        $maskKey = strtolower(trim((string) ($obj['studioMask'] ?? 'none')));
        $maskSpec = $this->resolveStudioImageMaskSpec($maskKey, $pw, $ph, $px, $py);

        $imgPatch = $maskSpec ?? [];
        if ($opacity < 0.995) {
            $imgPatch['opacity'] = $opacity;
        }
        if (! empty($obj['flipX'])) {
            $imgPatch['flipH'] = true;
        }
        if (! empty($obj['flipY'])) {
            $imgPatch['flipV'] = true;
        }
        $cropX = isset($obj['cropX']) && is_numeric($obj['cropX']) ? (float) $obj['cropX'] : 0.0;
        $cropY = isset($obj['cropY']) && is_numeric($obj['cropY']) ? (float) $obj['cropY'] : 0.0;
        if ($cropX > 0.0) {
            $imgPatch['cropX'] = $cropX;
        }
        if ($cropY > 0.0) {
            $imgPatch['cropY'] = $cropY;
        }
        $natW = isset($obj['width']) && is_numeric($obj['width']) ? (float) $obj['width'] : 0.0;
        $natH = isset($obj['height']) && is_numeric($obj['height']) ? (float) $obj['height'] : 0.0;
        if ($natW > 0.0) {
            $imgPatch['objWidth'] = $natW;
        }
        if ($natH > 0.0) {
            $imgPatch['objHeight'] = $natH;
        }
        if (empty($imgPatch['srcRect']) && ($cropX > 0.0 || $cropY > 0.0 || ($natW > 0.0 && $natH > 0.0))) {
            $imgInfo = @getimagesize($safe);
            $imgW = is_array($imgInfo) && ! empty($imgInfo[0]) ? (float) $imgInfo[0] : 0.0;
            $imgH = is_array($imgInfo) && ! empty($imgInfo[1]) ? (float) $imgInfo[1] : 0.0;
            if ($imgW > 0.0 && $imgH > 0.0) {
                $visW = $natW > 0.0 ? min($imgW - $cropX, $natW) : ($imgW - $cropX);
                $visH = $natH > 0.0 ? min($imgH - $cropY, $natH) : ($imgH - $cropY);
                $visW = max(1.0, $visW);
                $visH = max(1.0, $visH);
                $l = (int) round(max(0.0, min(99000.0, ($cropX / $imgW) * 100000.0)));
                $t = (int) round(max(0.0, min(99000.0, ($cropY / $imgH) * 100000.0)));
                $r = (int) round(max(0.0, min(99000.0, (($imgW - ($cropX + $visW)) / $imgW) * 100000.0)));
                $b = (int) round(max(0.0, min(99000.0, (($imgH - ($cropY + $visH)) / $imgH) * 100000.0)));
                if (($l + $t + $r + $b) > 0 && ($l + $r) < 99000 && ($t + $b) < 99000) {
                    $imgPatch['srcRect'] = ['l' => $l, 't' => $t, 'r' => $r, 'b' => $b];
                }
            }
        }

        $shape = new DrawingFile();
        $origShapeName = basename($safe);
        if ($imgPatch !== []) {
            $markerName = '__STUDIO_MASK_' . (count($this->pendingImageMasks) + 1) . '__';
            $shape->setName($markerName);
            $imgPatch['origName'] = $origShapeName;
            $this->pendingImageMasks[$markerName] = $imgPatch;
        } else {
            $shape->setName($origShapeName);
        }
        $shape->setPath($safe);
        if (method_exists($shape, 'setResizeProportional')) {
            $shape->setResizeProportional(false);
        }
        $shape->setWidth($pw)->setHeight($ph)->setOffsetX($px)->setOffsetY($py);

        $strokeW = (float) ($obj['strokeWidth'] ?? 0);
        $strokeArgb = $this->cssColorToArgb(is_string($obj['stroke'] ?? null) ? $obj['stroke'] : null, $opacity);
        if ($strokeW > 0 && $strokeArgb) {
            $shape->getBorder()
                ->setLineStyle(Border::LINE_SINGLE)
                ->setLineWidth(max(1, (int) round($strokeW * $scale)))
                ->setColor(new Color($strokeArgb));
        }

        $this->applyStudioShadow($shape, $obj, $scale, $opacity);

        $angle = (float) ($obj['angle'] ?? 0);
        if (abs($angle) > 0.1 && method_exists($shape, 'setRotation')) {
            $shape->setRotation((int) round($angle));
        }

        $imgLink = $this->normalizeStudioUrl(is_string($obj['studioLink'] ?? null) ? $obj['studioLink'] : null);
        if ($imgLink && method_exists($shape, 'setHyperlink')) {
            $hl = new Hyperlink();
            $hl->setUrl($imgLink)->setTooltip($imgLink);
            $shape->setHyperlink($hl);
        }

        $slide->addShape($shape);
    }

    /**
     * @return array{prst: string, adj?: int, srcRect?: array<string, int>}|null
     */
    private function resolveStudioImageMaskSpec(string $maskKey, int &$pw, int &$ph, int &$px, int &$py): ?array
    {
        if ($maskKey === '' || $maskKey === 'none') {
            return null;
        }

        if ($maskKey === 'circle') {
            $origW = max(1, $pw);
            $origH = max(1, $ph);
            $side = min($origW, $origH);
            $px += (int) round(($origW - $side) / 2);
            $py += (int) round(($origH - $side) / 2);
            $srcRect = [];
            if ($origW > $origH) {
                $crop = (int) round((($origW - $origH) / (2 * $origW)) * 100000);
                if ($crop > 0) {
                    $srcRect = ['l' => $crop, 'r' => $crop];
                }
            } elseif ($origH > $origW) {
                $crop = (int) round((($origH - $origW) / (2 * $origH)) * 100000);
                if ($crop > 0) {
                    $srcRect = ['t' => $crop, 'b' => $crop];
                }
            }
            $pw = $side;
            $ph = $side;
            $spec = ['prst' => 'ellipse'];
            if ($srcRect !== []) {
                $spec['srcRect'] = $srcRect;
            }
            return $spec;
        }

        return match ($maskKey) {
            'rounded' => ['prst' => 'roundRect', 'adj' => 14000],
            'pill' => ['prst' => 'roundRect', 'adj' => 50000],
            'oval' => ['prst' => 'ellipse'],
            'triangle' => ['prst' => 'triangle'],
            'diamond' => ['prst' => 'diamond'],
            'hexagon' => ['prst' => 'hexagon'],
            'star' => ['prst' => 'star5'],
            'parallelogram' => ['prst' => 'parallelogram'],
            default => null,
        };
    }

    private function applyPendingImageMasksToPptx(string $pptxFile): void
    {
        if (! class_exists(\ZipArchive::class) || ! class_exists(\DOMDocument::class)) {
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($pptxFile) !== true) {
            return;
        }

        $nsP = 'http://schemas.openxmlformats.org/presentationml/2006/main';
        $nsA = 'http://schemas.openxmlformats.org/drawingml/2006/main';

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! is_string($name) || ! preg_match('#^ppt/slides/slide\d+\.xml$#', $name)) {
                continue;
            }

            $xml = $zip->getFromIndex($i);
            if (! is_string($xml) || (strpos($xml, '__STUDIO_MASK_') === false && strpos($xml, '__STUDIO_SHAPE_') === false)) {
                continue;
            }

            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = true;
            $dom->formatOutput = false;
            if (! @$dom->loadXML($xml)) {
                continue;
            }

            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('p', $nsP);
            $xpath->registerNamespace('a', $nsA);

            $changed = false;
            $pics = $xpath->query('//p:pic');
            if ($pics instanceof \DOMNodeList) {
                foreach ($pics as $pic) {
                    if (! $pic instanceof \DOMElement) {
                        continue;
                    }
                    $cNvPr = $xpath->query('./p:nvPicPr/p:cNvPr', $pic)?->item(0);
                    if (! $cNvPr instanceof \DOMElement) {
                        continue;
                    }
                    $marker = $cNvPr->getAttribute('name');
                    if (! isset($this->pendingImageMasks[$marker])) {
                        continue;
                    }

                    $meta = $this->pendingImageMasks[$marker];
                    $cNvPr->setAttribute('name', $meta['origName']);

                    // 1. Trocar geometria <a:prstGeom prst="..."> (quando houver máscara)
                    $prstGeom = ! empty($meta['prst']) ? $xpath->query('./p:spPr/a:prstGeom', $pic)?->item(0) : null;
                    if ($prstGeom instanceof \DOMElement) {
                        $prstGeom->setAttribute('prst', $meta['prst']);
                        if (isset($meta['adj'])) {
                            $avLst = $xpath->query('./a:avLst', $prstGeom)?->item(0);
                            if (! $avLst instanceof \DOMElement) {
                                $avLst = $dom->createElementNS($nsA, 'a:avLst');
                                $prstGeom->appendChild($avLst);
                            }
                            while ($avLst->firstChild) {
                                $avLst->removeChild($avLst->firstChild);
                            }
                            $gd = $dom->createElementNS($nsA, 'a:gd');
                            $gd->setAttribute('name', 'adj');
                            $gd->setAttribute('fmla', 'val ' . (int) $meta['adj']);
                            $avLst->appendChild($gd);
                        }
                    }

                    // 2. Recorte não-destrutivo <a:srcRect> (para Círculo perfeito sem deformar)
                    if (! empty($meta['srcRect']) && is_array($meta['srcRect'])) {
                        $blipFill = $xpath->query('./p:blipFill', $pic)?->item(0);
                        if ($blipFill instanceof \DOMElement) {
                            $existingSrcRect = $xpath->query('./a:srcRect', $blipFill)?->item(0);
                            if ($existingSrcRect instanceof \DOMNode) {
                                $blipFill->removeChild($existingSrcRect);
                            }
                            $srcRectEl = $dom->createElementNS($nsA, 'a:srcRect');
                            foreach (['l', 't', 'r', 'b'] as $edge) {
                                if (isset($meta['srcRect'][$edge]) && $meta['srcRect'][$edge] > 0) {
                                    $srcRectEl->setAttribute($edge, (string) (int) $meta['srcRect'][$edge]);
                                }
                            }
                            $stretchEl = $xpath->query('./a:stretch', $blipFill)?->item(0);
                            if ($stretchEl instanceof \DOMNode) {
                                $blipFill->insertBefore($srcRectEl, $stretchEl);
                            } else {
                                $blipFill->appendChild($srcRectEl);
                            }
                        }
                    }

                                        // 3. Opacidade não-destrutiva na imagem (<a:alphaModFix amt="..."/>)
                    if (isset($meta['opacity']) && (float) $meta['opacity'] < 0.995) {
                        $blip = $xpath->query('./p:blipFill/a:blip', $pic)?->item(0);
                        if ($blip instanceof \DOMElement) {
                            $amt = (int) round(max(0.0, min(1.0, (float) $meta['opacity'])) * 100000);
                            $alphaEl = $dom->createElementNS($nsA, 'a:alphaModFix');
                            $alphaEl->setAttribute('amt', (string) $amt);
                            $extLst = $xpath->query('./a:extLst', $blip)?->item(0);
                            if ($extLst instanceof \DOMNode) {
                                $blip->insertBefore($alphaEl, $extLst);
                            } else {
                                $blip->appendChild($alphaEl);
                            }
                        }
                    }

                    // 4. Espelhamento horizontal/vertical (<a:xfrm flipH="1" flipV="1">)
                    if (! empty($meta['flipH']) || ! empty($meta['flipV'])) {
                        $xfrm = $xpath->query('./p:spPr/a:xfrm', $pic)?->item(0);
                        if ($xfrm instanceof \DOMElement) {
                            if (! empty($meta['flipH'])) {
                                $xfrm->setAttribute('flipH', '1');
                            }
                            if (! empty($meta['flipV'])) {
                                $xfrm->setAttribute('flipV', '1');
                            }
                        }
                    }

$changed = true;
                }
            }

            if ($this->pendingShapePatches !== []) {
                $sps = $xpath->query('//p:sp');
                if ($sps instanceof \DOMNodeList) {
                    foreach ($sps as $sp) {
                        if (! $sp instanceof \DOMElement) {
                            continue;
                        }
                        $cNvPr = $xpath->query('./p:nvSpPr/p:cNvPr', $sp)?->item(0);
                        if (! $cNvPr instanceof \DOMElement) {
                            continue;
                        }
                        $marker = $cNvPr->getAttribute('name');
                        if (! isset($this->pendingShapePatches[$marker])) {
                            continue;
                        }

                        $meta = $this->pendingShapePatches[$marker];
                        $cNvPr->setAttribute('name', $meta['origName']);

                        $cNvSpPr = $xpath->query('./p:nvSpPr/p:cNvSpPr', $sp)?->item(0);
                        if ($cNvSpPr instanceof \DOMElement && $cNvSpPr->hasAttribute('txBox')) {
                            $cNvSpPr->removeAttribute('txBox');
                        }

                        if (! empty($meta['flipH']) || ! empty($meta['flipV'])) {
                            $xfrm = $xpath->query('./p:spPr/a:xfrm', $sp)?->item(0);
                            if ($xfrm instanceof \DOMElement) {
                                if (! empty($meta['flipH'])) {
                                    $xfrm->setAttribute('flipH', '1');
                                }
                                if (! empty($meta['flipV'])) {
                                    $xfrm->setAttribute('flipV', '1');
                                }
                            }
                        }

                        $prstGeom = ! empty($meta['prst']) ? $xpath->query('./p:spPr/a:prstGeom', $sp)?->item(0) : null;
                        if ($prstGeom instanceof \DOMElement) {
                            $prstGeom->setAttribute('prst', $meta['prst']);
                            if (isset($meta['adj'])) {
                                $avLst = $xpath->query('./a:avLst', $prstGeom)?->item(0);
                                if (! $avLst instanceof \DOMElement) {
                                    $avLst = $dom->createElementNS($nsA, 'a:avLst');
                                    $prstGeom->appendChild($avLst);
                                }
                                while ($avLst->firstChild) {
                                    $avLst->removeChild($avLst->firstChild);
                                }
                                $gd = $dom->createElementNS($nsA, 'a:gd');
                                $gd->setAttribute('name', 'adj');
                                $gd->setAttribute('fmla', 'val ' . (int) $meta['adj']);
                                $avLst->appendChild($gd);
                            }
                        }
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                $savedXml = $dom->saveXML();
                if (is_string($savedXml) && $savedXml !== '') {
                    $zip->addFromString($name, $savedXml);
                }
            }
        }

        $zip->close();
    }

    private function resolveStudioShapeGeom(array $obj, float $w, float $h): ?array
    {
        $type = strtolower((string) ($obj['type'] ?? 'rect'));
        $kind = strtolower(trim((string) ($obj['studioShape'] ?? '')));

        if ($type === 'ellipse' || $type === 'circle' || $kind === 'circle') {
            return ['prst' => 'ellipse', 'origName' => 'Círculo'];
        }
        if ($type === 'triangle' || $kind === 'triangle') {
            return ['prst' => 'triangle', 'origName' => 'Triângulo'];
        }
        if ($kind === 'diamond') {
            return ['prst' => 'diamond', 'origName' => 'Losango'];
        }
        if ($kind === 'hexagon') {
            return ['prst' => 'hexagon', 'origName' => 'Hexágono'];
        }
        if ($kind === 'star') {
            return ['prst' => 'star5', 'origName' => 'Estrela'];
        }
        if ($kind === 'arrowright') {
            return ['prst' => 'rightArrow', 'origName' => 'Seta Direita'];
        }
        if ($kind === 'arrowleft') {
            return ['prst' => 'leftArrow', 'origName' => 'Seta Esquerda'];
        }
        if ($kind === 'parallelogram') {
            return ['prst' => 'parallelogram', 'origName' => 'Paralelogramo'];
        }
        if ($kind === 'pill') {
            return ['prst' => 'roundRect', 'adj' => 50000, 'origName' => 'Pílula'];
        }

        $rx = (float) ($obj['rx'] ?? 0);
        if ($rx > 0.5) {
            $sx = abs((float) ($obj['scaleX'] ?? 1));
            $sy = abs((float) ($obj['scaleY'] ?? 1));
            $effR = $rx * min($sx > 0 ? $sx : 1.0, $sy > 0 ? $sy : 1.0);
            $minSide = max(1.0, min($w, $h));
            $adj = min(50000, max(1000, (int) round(($effR / $minSide) * 100000)));
            return ['prst' => 'roundRect', 'adj' => $adj, 'origName' => 'Retângulo Arredondado'];
        }

        return null;
    }

    private function applyStudioShadow(object $shape, array $obj, float $scale, float $objOpacity = 1.0): void
    {
        $sh = $obj['shadow'] ?? null;
        if (! is_array($sh) || ! method_exists($shape, 'getShadow')) {
            return;
        }

        $colorRaw = is_string($sh['color'] ?? null) ? $sh['color'] : 'rgba(0,0,0,0.45)';
        $argb = $this->cssColorToArgb($colorRaw, $objOpacity);
        if (! $argb) {
            return;
        }

        $alphaByte = hexdec(substr($argb, 0, 2));
        $alphaPct = max(1, min(100, (int) round(($alphaByte / 255) * 100)));
        $rgbHex = substr($argb, 2, 6);

        $blur = max(0, (int) round(((float) ($sh['blur'] ?? 8)) * $scale));
        $ox = ((float) ($sh['offsetX'] ?? 0)) * $scale;
        $oy = ((float) ($sh['offsetY'] ?? 0)) * $scale;
        $dist = (int) round(hypot($ox, $oy));
        $dir = (int) round(fmod(rad2deg(atan2($oy, $ox)) + 360.0, 360.0));

        $shadow = $shape->getShadow();
        $shadow->setVisible(true)
            ->setType(Shadow::TYPE_SHADOW_OUTER)
            ->setBlurRadius($blur)
            ->setDistance($dist)
            ->setDirection($dir)
            ->setAlignment(Shadow::SHADOW_CENTER)
            ->setColor(new Color('FF' . $rgbHex))
            ->setAlpha($alphaPct);
    }

    private function renderStudioRectObject(Slide $slide, array $obj, float $scale): void
    {
        [$left, $top, $w, $h] = $this->studioObjectBox($obj);
        $opacity = isset($obj['opacity']) ? max(0.0, min(1.0, (float) $obj['opacity'])) : 1.0;

        $shape = $slide->createRichTextShape();
        $shape->setOffsetX((int) round($left * $scale))
            ->setOffsetY((int) round($top * $scale))
            ->setWidth(max(2, (int) round($w * $scale)))
            ->setHeight(max(2, (int) round($h * $scale)));

        $geom = $this->resolveStudioShapeGeom($obj, $w, $h);
        $hasFlip = ! empty($obj['flipX']) || ! empty($obj['flipY']);
        if ($geom !== null || $hasFlip) {
            $patch = $geom ?? ['origName' => 'Forma'];
            if (! empty($obj['flipX'])) {
                $patch['flipH'] = true;
            }
            if (! empty($obj['flipY'])) {
                $patch['flipV'] = true;
            }
            $marker = '__STUDIO_SHAPE_' . (count($this->pendingShapePatches) + 1) . '__';
            $shape->setName($marker);
            $this->pendingShapePatches[$marker] = $patch;
        }

        $fillArgb = $this->cssColorToArgb(is_string($obj['fill'] ?? null) ? $obj['fill'] : null, $opacity);
        if ($fillArgb) {
            $shape->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($fillArgb));
        } else {
            $shape->getFill()->setFillType(Fill::FILL_NONE);
        }

        $strokeW = (float) ($obj['strokeWidth'] ?? 0);
        $strokeArgb = $this->cssColorToArgb(is_string($obj['stroke'] ?? null) ? $obj['stroke'] : null, $opacity);
        if ($strokeW > 0 && $strokeArgb) {
            $shape->getBorder()
                ->setLineStyle(Border::LINE_SINGLE)
                ->setLineWidth(max(1, (int) round($strokeW * $scale)))
                ->setColor(new Color($strokeArgb));
        }

        $this->applyStudioShadow($shape, $obj, $scale, $opacity);

        $angle = (float) ($obj['angle'] ?? 0);
        if (abs($angle) > 0.1 && method_exists($shape, 'setRotation')) {
            $shape->setRotation((int) round($angle));
        }

        $rectLink = $this->normalizeStudioUrl(is_string($obj['studioLink'] ?? null) ? $obj['studioLink'] : null);
        if ($rectLink && method_exists($shape, 'setHyperlink')) {
            $hl = new Hyperlink();
            $hl->setUrl($rectLink)->setTooltip($rectLink);
            $shape->setHyperlink($hl);
        }
    }

    private function renderStudioTextObject(Slide $slide, array $obj, float $scale): void
    {
        $text = (string) ($obj['text'] ?? '');
        if ($text === '') {
            return;
        }

        [$left, $top, $w, $h] = $this->studioObjectBox($obj);
        $type = strtolower((string) ($obj['type'] ?? 'textbox'));
        $opacity = isset($obj['opacity']) ? (float) $obj['opacity'] : 1.0;

        // Pequena folga para diferenças mínimas de métrica entre Chrome e PowerPoint
        $extraW = $type === 'textbox' ? 6 : 16;
        $px = (int) round($left * $scale);
        $py = (int) round($top * $scale);
        $pw = max(24, (int) round($w * $scale) + $extraW);
        $ph = max(20, (int) round($h * $scale) + 14);

        $shape = $slide->createRichTextShape();
        $shape->setOffsetX($px)->setOffsetY($py)->setWidth($pw)->setHeight($ph);
        $shape->setInsetLeft(0)->setInsetRight(0)->setInsetTop(0)->setInsetBottom(0);
        if (method_exists($shape, 'setAutoFit')) {
            $autoFit = defined('\PhpOffice\PhpPresentation\Shape\RichText::AUTOFIT_DEFAULT')
                ? \PhpOffice\PhpPresentation\Shape\RichText::AUTOFIT_DEFAULT
                : 'noAutofit';
            $shape->setAutoFit($autoFit);
        }

        $bgColorRaw = $obj['backgroundColor'] ?? ($obj['textBackgroundColor'] ?? null);
        $bgArgb = $this->cssColorToArgb(is_string($bgColorRaw) ? $bgColorRaw : null, $opacity);
        if ($bgArgb) {
            $shape->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($bgArgb));
        } else {
            $shape->getFill()->setFillType(Fill::FILL_NONE);
        }

        $baseFont = $this->normalizeStudioFontFamily((string) ($obj['fontFamily'] ?? 'Montserrat'));
        $sy = abs((float) ($obj['scaleY'] ?? 1));
        $baseSizePt = max(6, (int) round(((float) ($obj['fontSize'] ?? 24)) * $sy * 0.5625));
        $baseBold = $this->isBoldWeight($obj['fontWeight'] ?? 'normal');
        $baseItalic = in_array(strtolower((string) ($obj['fontStyle'] ?? 'normal')), ['italic', 'oblique'], true);
        $baseUnderline = ! empty($obj['underline']);
        $baseStrike = ! empty($obj['linethrough']);
        $baseColor = $this->cssColorToArgb(is_string($obj['fill'] ?? null) ? $obj['fill'] : '#FFFFFF', $opacity) ?? 'FFFFFFFF';
        $baseLink = $this->normalizeStudioUrl(is_string($obj['studioLink'] ?? null) ? $obj['studioLink'] : null);

        $alignMap = [
            'center' => Alignment::HORIZONTAL_CENTER,
            'right' => Alignment::HORIZONTAL_RIGHT,
            'justify' => Alignment::HORIZONTAL_JUSTIFY,
            'justify-left' => Alignment::HORIZONTAL_JUSTIFY,
            'justify-center' => Alignment::HORIZONTAL_JUSTIFY,
            'justify-right' => Alignment::HORIZONTAL_JUSTIFY,
        ];
        $hAlign = $alignMap[strtolower((string) ($obj['textAlign'] ?? 'left'))] ?? Alignment::HORIZONTAL_LEFT;
        $lineHeight = (float) ($obj['lineHeight'] ?? 1.16);
        $styles = (isset($obj['styles']) && is_array($obj['styles'])) ? $obj['styles'] : [];
        [$text, $styles] = $this->interpolateStudioTextWithStyles($text, $styles);

        $lines = preg_split("/\r\n|\r|\n/", $text) ?: [''];
        foreach ($lines as $lineIdx => $line) {
            $p = $lineIdx === 0 ? $shape->getActiveParagraph() : $shape->createParagraph();
            $p->getAlignment()->setHorizontal($hAlign)->setVertical(Alignment::VERTICAL_TOP);
            if ($lineHeight > 0.5 && abs($lineHeight - 1.16) > 0.08 && method_exists($p, 'setLineSpacing')) {
                $p->setLineSpacing((int) round($lineHeight * 100));
            }

            $lineStyles = $styles[$lineIdx] ?? ($styles[(string) $lineIdx] ?? null);
            if ($line === '' || ! is_array($lineStyles) || $lineStyles === []) {
                $run = $p->createTextRun($line === '' ? ' ' : $line);
                $f = $run->getFont();
                $f->setName($baseFont)
                    ->setSize($baseSizePt)
                    ->setBold($baseBold)
                    ->setItalic($baseItalic)
                    ->setColor(new Color($baseColor));
                if ($baseUnderline && method_exists($f, 'setUnderline')) {
                    $f->setUnderline(\PhpOffice\PhpPresentation\Style\Font::UNDERLINE_SINGLE);
                }
                if ($baseStrike && method_exists($f, 'setStrikethrough')) {
                    $f->setStrikethrough(true);
                }
                if ($baseLink && method_exists($run, 'setHyperlink')) {
                    $hl = new Hyperlink();
                    $hl->setUrl($baseLink)->setTooltip($baseLink);
                    $run->setHyperlink($hl);
                }
                continue;
            }

            $chars = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $segments = [];
            foreach ($chars as $cIdx => $ch) {
                $cs = $lineStyles[$cIdx] ?? ($lineStyles[(string) $cIdx] ?? []);
                if (! is_array($cs)) {
                    $cs = [];
                }
                $segStyle = [
                    'font' => isset($cs['fontFamily']) ? $this->normalizeStudioFontFamily((string) $cs['fontFamily']) : $baseFont,
                    'size' => isset($cs['fontSize']) ? max(6, (int) round(((float) $cs['fontSize']) * $sy * 0.5625)) : $baseSizePt,
                    'bold' => array_key_exists('fontWeight', $cs) ? $this->isBoldWeight($cs['fontWeight']) : $baseBold,
                    'italic' => array_key_exists('fontStyle', $cs) ? in_array(strtolower((string) $cs['fontStyle']), ['italic', 'oblique'], true) : $baseItalic,
                    'underline' => array_key_exists('underline', $cs) ? (bool) $cs['underline'] : $baseUnderline,
                    'strike' => array_key_exists('linethrough', $cs) ? (bool) $cs['linethrough'] : $baseStrike,
                    'color' => isset($cs['fill']) && is_string($cs['fill'])
                        ? ($this->cssColorToArgb($cs['fill'], $opacity) ?? $baseColor)
                        : $baseColor,
                    'link' => array_key_exists('studioLink', $cs)
                        ? $this->normalizeStudioUrl(is_string($cs['studioLink']) ? $cs['studioLink'] : null)
                        : $baseLink,
                ];
                $sig = json_encode($segStyle);
                $lastIdx = count($segments) - 1;
                if ($lastIdx >= 0 && $segments[$lastIdx]['sig'] === $sig) {
                    $segments[$lastIdx]['text'] .= $ch;
                } else {
                    $segments[] = ['sig' => $sig, 'style' => $segStyle, 'text' => $ch];
                }
            }

            foreach ($segments as $seg) {
                $st = $seg['style'];
                $run = $p->createTextRun($seg['text']);
                $f = $run->getFont();
                $f->setName($st['font'])
                    ->setSize($st['size'])
                    ->setBold($st['bold'])
                    ->setItalic($st['italic'])
                    ->setColor(new Color($st['color']));
                if ($st['underline'] && method_exists($f, 'setUnderline')) {
                    $f->setUnderline(\PhpOffice\PhpPresentation\Style\Font::UNDERLINE_SINGLE);
                }
                if ($st['strike'] && method_exists($f, 'setStrikethrough')) {
                    $f->setStrikethrough(true);
                }
                if (! empty($st['link']) && method_exists($run, 'setHyperlink')) {
                    $hl = new Hyperlink();
                    $hl->setUrl($st['link'])->setTooltip($st['link']);
                    $run->setHyperlink($hl);
                }
            }
        }

        $this->applyStudioShadow($shape, $obj, $scale, $opacity);

        $angle = (float) ($obj['angle'] ?? 0);
        if (abs($angle) > 0.1 && method_exists($shape, 'setRotation')) {
            $shape->setRotation((int) round($angle));
        }
    }

    /**
     * @return array<string, string>
     */
    private function studioVariableMap(): array
    {
        $p = $this->activeProposal;
        if (! $p) {
            return [];
        }

        $client = trim((string) ($p->client_name ?: ($p->client?->name ?? '')));
        $agency = trim((string) ($p->agency_name ?: ($p->agency?->name ?? '')));
        $executive = trim((string) ($p->executive?->name ?? ''));
        $campaign = trim((string) ($p->campaign_name ?: ($p->cover_title ?: ($p->title ?? ''))));
        $period = trim((string) ($p->period_label ?? ''));
        if ($period === '' && ($p->start_date || $p->end_date)) {
            $s = $p->start_date ? \Carbon\Carbon::parse($p->start_date)->format('d/m/Y') : '';
            $e = $p->end_date ? \Carbon\Carbon::parse($p->end_date)->format('d/m/Y') : '';
            $period = trim($s . ($s && $e ? ' a ' : '') . $e);
        }
        $validUntil = $p->valid_until ? \Carbon\Carbon::parse($p->valid_until)->format('d/m/Y') : '';
        $proposalNum = trim((string) ($p->proposal_number ?? ''));
        $vehicle = trim((string) ($this->activeSlideVehicle?->name ?? ''));
        $netVal = (float) ($p->net_total ?? 0);
        $totalFormatted = $this->activeIncludePrices
            ? ('R$ ' . number_format($netVal, 2, ',', '.'))
            : 'Sob consulta';

        return [
            'cliente' => $client,
            'anunciante' => $client,
            'agencia' => $agency,
            'executivo' => $executive,
            'campanha' => $campaign,
            'periodo' => $period,
            'validade' => $validUntil,
            'proposta' => $proposalNum,
            'veiculo' => $vehicle,
            'valor_total' => $totalFormatted,
        ];
    }

    private function resolveStudioVariables(string $text): string
    {
        if (strpos($text, '{{') === false) {
            return $text;
        }
        $map = $this->studioVariableMap();
        if ($map === []) {
            return $text;
        }
        return (string) preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/u', static function (array $m) use ($map): string {
            $key = strtolower($m[1]);
            return array_key_exists($key, $map) ? $map[$key] : $m[0];
        }, $text);
    }

    /**
     * Substitui {{variaveis}} mantendo a formatação caractere-a-caractere de Fabric.js (obj.styles).
     *
     * @param  array<int|string, mixed>  $styles
     * @return array{0: string, 1: array<int, array<int, array<string, mixed>>>}
     */
    private function interpolateStudioTextWithStyles(string $text, array $styles): array
    {
        if (strpos($text, '{{') === false) {
            return [$text, $styles];
        }
        $map = $this->studioVariableMap();
        if ($map === []) {
            return [$text, $styles];
        }

        $lines = preg_split("/\r\n|\r|\n/", $text) ?: [''];
        $outLines = [];
        $outStyles = [];

        foreach ($lines as $li => $line) {
            $lineStyles = $styles[$li] ?? ($styles[(string) $li] ?? null);
            $hasStyles = is_array($lineStyles) && $lineStyles !== [];

            if (strpos($line, '{{') === false) {
                $outLines[] = $line;
                if ($hasStyles) {
                    $outStyles[$li] = $lineStyles;
                }
                continue;
            }

            if (! $hasStyles) {
                $outLines[] = $this->resolveStudioVariables($line);
                continue;
            }

            $chars = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $newLine = '';
            $newLineStyles = [];
            $outCharIdx = 0;

            preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/u', $line, $matches, PREG_OFFSET_CAPTURE);
            $cursorChar = 0;

            foreach ($matches[0] as $mIdx => $fullMatch) {
                $tokenStr = $fullMatch[0];
                $byteOff = $fullMatch[1];
                $startChar = mb_strlen(substr($line, 0, $byteOff), 'UTF-8');
                $tokenLen = mb_strlen($tokenStr, 'UTF-8');
                $key = strtolower($matches[1][$mIdx][0]);

                // Copia caracteres anteriores preservando seus estilos
                for ($c = $cursorChar; $c < $startChar; $c++) {
                    $newLine .= $chars[$c] ?? '';
                    $cs = $lineStyles[$c] ?? ($lineStyles[(string) $c] ?? null);
                    if (is_array($cs) && $cs !== []) {
                        $newLineStyles[$outCharIdx] = $cs;
                    }
                    $outCharIdx++;
                }

                // Substitui tag herdando o estilo do primeiro caractere da tag
                $replacement = array_key_exists($key, $map) ? $map[$key] : $tokenStr;
                $tokenStyle = $lineStyles[$startChar] ?? ($lineStyles[(string) $startChar] ?? null);
                $repChars = preg_split('//u', $replacement, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($repChars as $rc) {
                    $newLine .= $rc;
                    if (is_array($tokenStyle) && $tokenStyle !== []) {
                        $newLineStyles[$outCharIdx] = $tokenStyle;
                    }
                    $outCharIdx++;
                }

                $cursorChar = $startChar + $tokenLen;
            }

            // Copia restante da linha
            $totalChars = count($chars);
            for ($c = $cursorChar; $c < $totalChars; $c++) {
                $newLine .= $chars[$c] ?? '';
                $cs = $lineStyles[$c] ?? ($lineStyles[(string) $c] ?? null);
                if (is_array($cs) && $cs !== []) {
                    $newLineStyles[$outCharIdx] = $cs;
                }
                $outCharIdx++;
            }

            $outLines[] = $newLine;
            if ($newLineStyles !== []) {
                $outStyles[$li] = $newLineStyles;
            }
        }

        return [implode("\n", $outLines), $outStyles];
    }

    private function applySlidePresenterNotes(Slide $slide, array $cfg): void
    {
        $rawNotes = is_string($cfg['notes'] ?? null) ? trim($cfg['notes']) : '';
        if ($rawNotes === '' || ! method_exists($slide, 'getNote')) {
            return;
        }
        $resolved = trim($this->resolveStudioVariables($rawNotes));
        if ($resolved === '') {
            return;
        }
        $note = $slide->getNote();
        if (method_exists($note, 'createRichTextShape')) {
            $shape = $note->createRichTextShape();
            $lines = preg_split("/\r\n|\r|\n/", $resolved) ?: [$resolved];
            foreach ($lines as $i => $line) {
                $p = $i === 0 ? $shape->getActiveParagraph() : $shape->createParagraph();
                $p->createTextRun($line === '' ? ' ' : $line);
            }
        }
    }

    private function normalizeStudioUrl(?string $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }
        $url = trim($raw);
        if ($url === '') {
            return null;
        }
        if (preg_match('/^(javascript|data|vbscript):/i', $url)) {
            return null;
        }
        if (preg_match('/^(https?:|mailto:|tel:)/i', $url)) {
            return $url;
        }
        if (preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $url)) {
            return 'mailto:' . $url;
        }
        return 'https://' . ltrim($url, '/');
    }

    private function normalizeStudioFontFamily(string $raw): string
    {
        $first = trim(explode(',', $raw)[0] ?? 'Montserrat');
        $first = trim($first, " \t\n\r\0\x0B\"'");
        return $first !== '' ? $first : 'Montserrat';
    }

    private function isBoldWeight(mixed $weight): bool
    {
        if (is_numeric($weight)) {
            return (int) $weight >= 600;
        }
        $w = strtolower(trim((string) $weight));
        return in_array($w, ['bold', 'bolder', 'semibold', 'extrabold'], true);
    }

    private function resolveStudioImagePath(?string $src): ?string
    {
        if (blank($src)) {
            return null;
        }
        $src = trim((string) $src);

        // Suporte a imagens embutidas em base64 (data URL)
        if (preg_match('#^data:image/([a-zA-Z0-9+.-]+);base64,(.+)$#s', $src, $m)) {
            $bin = base64_decode($m[2], true);
            if ($bin === false) {
                return null;
            }
            $ext = strtolower($m[1]);
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            if (! in_array($ext, ['png', 'jpg', 'gif', 'webp'], true)) {
                $ext = 'png';
            }
            $tmp = tempnam(sys_get_temp_dir(), 'ppt_b64_') . '.' . $ext;
            file_put_contents($tmp, $bin);
            $this->tempFiles[] = $tmp;
            return $tmp;
        }

        // Extrai caminho relativo se vier como URL completa (ex.: https://.../storage/planning/...)
        if (preg_match('#^https?://#i', $src)) {
            $urlPath = (string) (parse_url($src, PHP_URL_PATH) ?: '');
            $src = rawurldecode($urlPath);
        }

        $clean = ltrim($src, '/');
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, 8);
        }

        return $this->resolvePublicFile($clean) ?? $this->resolvePublicFile($src);
    }

    private function cropCoverTo16x9(string $absPath): string
    {
        $safe = $this->ensurePptxSafeImage($absPath);
        if (! $safe || ! function_exists('imagecreatetruecolor')) {
            return $absPath;
        }
        $info = @getimagesize($safe);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return $safe;
        }

        $srcW = (int) $info[0];
        $srcH = (int) $info[1];
        $ratio = $srcW / $srcH;
        $targetRatio = 16.0 / 9.0;

        // Se já está em 16:9 (tolerância de 3%), usa o arquivo original sem reencodar
        if (abs($ratio - $targetRatio) / $targetRatio < 0.03) {
            return $safe;
        }

        $mime = $info['mime'] ?? '';
        $srcIm = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($safe),
            'image/png' => @imagecreatefrompng($safe),
            'image/gif' => @imagecreatefromgif($safe),
            default => false,
        };
        if (! $srcIm) {
            return $safe;
        }

        if ($ratio > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
            $cropX = (int) floor(($srcW - $cropW) / 2);
            $cropY = 0;
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
            $cropX = 0;
            $cropY = (int) floor(($srcH - $cropH) / 2);
        }

        $dstW = min(1920, max(1280, $cropW));
        $dstH = (int) round($dstW * 9 / 16);
        $dstIm = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($dstIm, false);
        imagesavealpha($dstIm, true);
        imagecopyresampled($dstIm, $srcIm, 0, 0, $cropX, $cropY, $dstW, $dstH, $cropW, $cropH);

        $tmp = tempnam(sys_get_temp_dir(), 'ppt_bg_') . '.jpg';
        imagejpeg($dstIm, $tmp, 92);
        imagedestroy($srcIm);
        imagedestroy($dstIm);
        $this->tempFiles[] = $tmp;
        return $tmp;
    }

    private function cssColorToArgb(?string $color, float $objOpacity = 1.0): ?string
    {
        if ($color === null) {
            return null;
        }
        $c = strtolower(trim($color));
        if ($c === '' || $c === 'transparent' || $c === 'none') {
            return null;
        }
        $named = ['white' => '#ffffff', 'black' => '#000000'];
        if (isset($named[$c])) {
            $c = $named[$c];
        }

        $alpha = max(0.0, min(1.0, $objOpacity));
        $hex = null;

        if (preg_match('/^#([0-9a-f]{3})$/i', $c, $m)) {
            $hex = $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
        } elseif (preg_match('/^#([0-9a-f]{6})$/i', $c, $m)) {
            $hex = $m[1];
        } elseif (preg_match('/^#([0-9a-f]{8})$/i', $c, $m)) {
            $hex = substr($m[1], 0, 6);
            $alpha *= hexdec(substr($m[1], 6, 2)) / 255.0;
        } elseif (preg_match('/^rgba?\(\s*([0-9.]+)\s*,\s*([0-9.]+)\s*,\s*([0-9.]+)(?:\s*,\s*([0-9.]+))?\s*\)$/i', $c, $m)) {
            $r = max(0, min(255, (int) round((float) $m[1])));
            $g = max(0, min(255, (int) round((float) $m[2])));
            $b = max(0, min(255, (int) round((float) $m[3])));
            $hex = sprintf('%02X%02X%02X', $r, $g, $b);
            if (isset($m[4]) && $m[4] !== '') {
                $alpha *= max(0.0, min(1.0, (float) $m[4]));
            }
        }

        if (! $hex) {
            return null;
        }
        $aByte = (int) round(max(0.0, min(1.0, $alpha)) * 255);
        if ($aByte <= 0) {
            return null;
        }

        return sprintf('%02X%s', $aByte, strtoupper($hex));
    }
    private function cleanHex(string $hex): string
    {
        $h = strtoupper(ltrim(trim($hex), '#'));
        if (strlen($h) === 3) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        return preg_match('/^[0-9A-F]{6}$/', $h) ? $h : '1F2937';
    }
}