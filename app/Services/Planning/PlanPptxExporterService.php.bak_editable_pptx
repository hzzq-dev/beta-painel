<?php

namespace App\Services\Planning;

use App\Models\PlanFont;
use App\Models\PlanProposal;
use App\Models\Vehicle;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Shape\Drawing\File as DrawingFile;
use PhpOffice\PhpPresentation\Slide;
use PhpOffice\PhpPresentation\Style\Alignment;
use PhpOffice\PhpPresentation\Style\Border;
use PhpOffice\PhpPresentation\Style\Color;
use PhpOffice\PhpPresentation\Style\Fill;

class PlanPptxExporterService
{
    private string $fontHeading = 'Montserrat';
    private string $fontCondensed = 'Roboto Condensed';
    private string $fontBody = 'Avant Garde Md BT';

    /** @var array<int, string> */
    private array $tempFiles = [];

    public function exportBinary(PlanProposal $proposal, bool $includePrices = true): string
    {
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
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'plan_pptx_');
        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $writer->save($tmpFile);
        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        foreach ($this->tempFiles as $tf) {
            @unlink($tf);
        }
        $this->tempFiles = [];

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

    private function cleanHex(string $hex): string
    {
        $h = strtoupper(ltrim(trim($hex), '#'));
        if (strlen($h) === 3) {
            $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        return preg_match('/^[0-9A-F]{6}$/', $h) ? $h : '1F2937';
    }
}