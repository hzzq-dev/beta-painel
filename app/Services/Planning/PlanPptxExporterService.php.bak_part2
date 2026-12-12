<?php

namespace App\Services\Planning;

use App\Models\PlanProductItem;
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
    public function exportBinary(PlanProposal $proposal, bool $includePrices = true): string
    {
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
        $props->setTitle($proposal->title ?: 'Proposta Comercial');
        $props->setSubject($proposal->campaign_name ?: 'Plano de Mídia');

        $primaryProduct = $proposal->products->first();
        $primaryVehicle = $primaryProduct?->vehicle;

        $darkTheme = $primaryProduct && $primaryProduct->catalogProduct?->pptx_dark_theme !== null
            ? (bool) $primaryProduct->catalogProduct->pptx_dark_theme
            : (bool) ($primaryVehicle?->pptx_dark_theme ?? false);

        $bgHex = $this->cleanHex($primaryVehicle?->pptx_bg_color ?: ($darkTheme ? '#18181B' : '#F3F4F6'));
        $accentHex = $this->cleanHex($primaryVehicle?->pptx_accent_color ?: '#D97706');
        $textHex = $this->cleanHex($primaryVehicle?->pptx_text_color ?: ($darkTheme ? '#F9FAFB' : '#1F2937'));
        $mutedHex = $darkTheme ? 'D1D5DB' : '4B5563';

        // -----------------------------------------------------------------
        // SLIDE 1: CAPA (usa o slide inicial padrao)
        // -----------------------------------------------------------------
        $cover = $ppt->getActiveSlide();
        $bgPath = $this->resolvePublicFile($primaryProduct?->catalogProduct?->pptx_bg_image_path ?: $primaryVehicle?->pptx_bg_image_path);
        $this->applySlideBackground($cover, $bgHex, $bgPath);
        $this->addTopAccentBar($cover, $accentHex);

        // Logos dos veiculos participantes no topo da capa
        $vehicles = $proposal->products
            ->map(fn ($p) => $p->vehicle)
            ->filter()
            ->unique('id')
            ->values();

        $logoX = 48;
        foreach ($vehicles->take(4) as $v) {
            $vLogo = $this->resolvePublicFile($v->logo_path);
            if ($vLogo) {
                $this->addImage($cover, $vLogo, $logoX, 34, 150, 56);
                $logoX += 168;
            } else {
                $this->addTextBox($cover, mb_strtoupper($v->sigla ?: $v->name), $logoX, 42, 160, 38, [
                    'size' => 15,
                    'bold' => true,
                    'color' => $accentHex,
                ]);
                $logoX += 170;
            }
        }

        // Imagem de capa se cadastrada no veiculo
        $coverImg = $this->resolvePublicFile($primaryVehicle?->pptx_cover_image_path);
        if ($coverImg) {
            $this->addImage($cover, $coverImg, 540, 110, 390, 370);
        }

        $clientLabel = $proposal->client?->trade_name ?: ($proposal->client?->name ?: ($proposal->client_name ?: 'PROPOSTA COMERCIAL'));
        $this->addTextBox($cover, mb_strtoupper($clientLabel), 48, 132, 480, 32, [
            'size' => 13,
            'bold' => true,
            'color' => $accentHex,
        ]);

        $this->addTextBox($cover, mb_strtoupper($proposal->title), 48, 168, 490, 150, [
            'size' => 30,
            'bold' => true,
            'color' => $textHex,
        ]);

        $subParts = array_filter([
            $proposal->campaign_name ? 'Campanha: ' . $proposal->campaign_name : null,
            $proposal->period_label ? 'Período: ' . $proposal->period_label : null,
            'Proposta ' . $proposal->proposal_number,
        ]);
        $this->addTextBox($cover, implode("\n", $subParts), 48, 336, 480, 90, [
            'size' => 13,
            'color' => $mutedHex,
        ]);

        $this->addTextBox($cover, 'REDE PAMPA DE COMUNICAÇÃO  •  ' . now()->format('Y'), 48, 488, 600, 26, [
            'size' => 10,
            'bold' => true,
            'color' => $mutedHex,
        ]);

        // -----------------------------------------------------------------
        // SLIDE 2: OBJETIVO / ESTRATEGIA (se preenchido)
        // -----------------------------------------------------------------
        if (filled($proposal->objective_briefing)) {
            $sBrief = $ppt->createSlide();
            $this->applySlideBackground($sBrief, $bgHex, $bgPath);
            $this->addTopAccentBar($sBrief, $accentHex);

            $this->addTextBox($sBrief, 'OBJETIVO & ESTRATÉGIA DE COMUNICAÇÃO', 48, 38, 760, 40, [
                'size' => 22,
                'bold' => true,
                'color' => $accentHex,
            ]);

            $this->addCardBox($sBrief, 48, 96, 864, 380, $darkTheme ? '27272A' : 'FFFFFF', $accentHex);
            $this->addTextBox($sBrief, (string) $proposal->objective_briefing, 72, 118, 816, 336, [
                'size' => 14,
                'color' => $textHex,
            ]);
        }

        // -----------------------------------------------------------------
        // SLIDES INSTITUCIONAIS POR VEICULO (Midia Kit)
        // -----------------------------------------------------------------
        $addedInstitutionalVehicles = [];
        foreach ($proposal->products as $pProd) {
            if (! $pProd->include_vehicle_institutional || ! $pProd->vehicle) {
                continue;
            }
            $v = $pProd->vehicle;
            if (isset($addedInstitutionalVehicles[$v->id])) {
                continue;
            }
            if (blank($v->institutional_text) && blank($v->audience_summary) && blank($v->social_metrics)) {
                continue;
            }
            $addedInstitutionalVehicles[$v->id] = true;

            $vDark = (bool) $v->pptx_dark_theme;
            $vBg = $this->cleanHex($v->pptx_bg_color ?: '#F3F4F6');
            $vAcc = $this->cleanHex($v->pptx_accent_color ?: $accentHex);
            $vTxt = $this->cleanHex($v->pptx_text_color ?: ($vDark ? '#F9FAFB' : '#1F2937'));
            $vBgImg = $this->resolvePublicFile($v->pptx_bg_image_path);

            $sInst = $ppt->createSlide();
            $this->applySlideBackground($sInst, $vBg, $vBgImg);
            $this->addTopAccentBar($sInst, $vAcc);

            $vLogo = $this->resolvePublicFile($v->logo_path);
            if ($vLogo) {
                $this->addImage($sInst, $vLogo, 770, 28, 145, 55);
            }

            $this->addTextBox($sInst, 'APRESENTAÇÃO  •  ' . mb_strtoupper($v->name), 48, 34, 700, 36, [
                'size' => 20,
                'bold' => true,
                'color' => $vAcc,
            ]);

            if (filled($v->institutional_headline)) {
                $this->addTextBox($sInst, (string) $v->institutional_headline, 48, 76, 700, 30, [
                    'size' => 14,
                    'bold' => true,
                    'color' => $vTxt,
                ]);
            }

            // Coluna esquerda: texto institucional + abrangencia
            $this->addCardBox($sInst, 48, 118, 430, 340, $vDark ? '27272A' : 'FFFFFF', $vAcc);
            $leftBody = trim((string) $v->institutional_text);
            if (filled($v->coverage_summary)) {
                $leftBody .= "\n\nABRANGÊNCIA:\n" . trim((string) $v->coverage_summary);
            }
            $this->addTextBox($sInst, $leftBody, 66, 134, 394, 308, [
                'size' => 12,
                'color' => $vTxt,
            ]);

            // Coluna direita: perfil do publico + redes sociais
            $this->addCardBox($sInst, 502, 118, 410, 340, $vDark ? '27272A' : 'FFFFFF', $vAcc);
            $rightBody = '';
            if (filled($v->audience_summary)) {
                $rightBody .= "PERFIL DE AUDIÊNCIA:\n" . trim((string) $v->audience_summary) . "\n\n";
            }
            if (filled($v->social_metrics)) {
                $rightBody .= "ALCANCE DIGITAL & REDES:\n" . trim((string) $v->social_metrics);
            }
            $this->addTextBox($sInst, trim($rightBody), 520, 134, 374, 308, [
                'size' => 12,
                'color' => $vTxt,
            ]);

            if (filled($v->audience_source)) {
                $this->addTextBox($sInst, (string) $v->audience_source, 48, 474, 864, 30, [
                    'size' => 9,
                    'color' => $vDark ? 'D1D5DB' : '6B7280',
                ]);
            }
        }

        // -----------------------------------------------------------------
        // SLIDES POR PRODUTO / PROJETO SELECIONADO
        // -----------------------------------------------------------------
        foreach ($proposal->products as $pProd) {
            $v = $pProd->vehicle;
            $catProd = $pProd->catalogProduct;

            $pDark = $catProd && $catProd->pptx_dark_theme !== null
                ? (bool) $catProd->pptx_dark_theme
                : (bool) ($v?->pptx_dark_theme ?? $darkTheme);

            $pBg = $this->cleanHex($v?->pptx_bg_color ?: $bgHex);
            $pAcc = $this->cleanHex($v?->pptx_accent_color ?: $accentHex);
            $pTxt = $this->cleanHex($v?->pptx_text_color ?: ($pDark ? '#F9FAFB' : '#1F2937'));
            $pBgImg = $this->resolvePublicFile($catProd?->pptx_bg_image_path ?: $v?->pptx_bg_image_path);

            // Slide A: Apresentacao editorial do produto (quando houver sinopse ou elenco)
            if (filled($pProd->editorial_synopsis) || filled($pProd->hosts_cast)) {
                $sProdIntro = $ppt->createSlide();
                $this->applySlideBackground($sProdIntro, $pBg, $pBgImg);
                $this->addTopAccentBar($sProdIntro, $pAcc);

                $vLogo = $this->resolvePublicFile($v?->logo_path);
                if ($vLogo) {
                    $this->addImage($sProdIntro, $vLogo, 770, 28, 145, 55);
                }

                $this->addTextBox($sProdIntro, mb_strtoupper($pProd->name), 48, 34, 700, 42, [
                    'size' => 22,
                    'bold' => true,
                    'color' => $pAcc,
                ]);

                $metaLine = implode('  |  ', array_filter([
                    $pProd->determination ? 'Programa: ' . $pProd->determination : null,
                    $pProd->frequency_schedule,
                    $pProd->selected_quota ? 'Cota: ' . $pProd->selected_quota : null,
                ]));
                if ($metaLine !== '') {
                    $this->addTextBox($sProdIntro, $metaLine, 48, 80, 700, 28, [
                        'size' => 12,
                        'bold' => true,
                        'color' => $pTxt,
                    ]);
                }

                $this->addCardBox($sProdIntro, 48, 120, 864, 355, $pDark ? '27272A' : 'FFFFFF', $pAcc);
                $introContent = trim((string) $pProd->editorial_synopsis);
                if (filled($pProd->hosts_cast)) {
                    $introContent .= "\n\nEQUIPE / APRESENTAÇÃO:\n" . trim((string) $pProd->hosts_cast);
                }
                $this->addTextBox($sProdIntro, $introContent, 70, 140, 820, 315, [
                    'size' => 13,
                    'color' => $pTxt,
                ]);
            }

            // Slide B: Aproveitamento Comercial & Entregas
            $sDeliv = $ppt->createSlide();
            $this->applySlideBackground($sDeliv, $pBg, $pBgImg);
            $this->addTopAccentBar($sDeliv, $pAcc);

            $vLogo = $this->resolvePublicFile($v?->logo_path);
            if ($vLogo) {
                $this->addImage($sDeliv, $vLogo, 770, 28, 145, 55);
            }

            $this->addTextBox($sDeliv, mb_strtoupper($pProd->name), 48, 32, 700, 38, [
                'size' => 20,
                'bold' => true,
                'color' => $pAcc,
            ]);

            $subDeliv = implode('  •  ', array_filter([
                $v?->name,
                $pProd->frequency_schedule,
                $pProd->selected_quota ? 'Cota: ' . $pProd->selected_quota : null,
            ]));
            $this->addTextBox($sDeliv, 'APROVEITAMENTO COMERCIAL' . ($subDeliv ? '  —  ' . $subDeliv : ''), 48, 72, 700, 26, [
                'size' => 11,
                'bold' => true,
                'color' => $pTxt,
            ]);

            // Lista de entregas selecionadas
            $selectedItems = $pProd->items->where('is_selected', true)->values();
            $lines = [];
            foreach ($selectedItems as $it) {
                $qtyVal = (float) $it->quantity;
                $qtyPrefix = $qtyVal > 0
                    ? str_pad((string) (int) $qtyVal, 2, '0', STR_PAD_LEFT) . ' '
                    : 'xx ';
                $vTag = ($it->vehicle && $it->vehicle_id !== $pProd->vehicle_id)
                    ? ' [' . $it->vehicle->name . ']'
                    : '';
                $spec = filled($it->specifications) ? ' (' . $it->specifications . ')' : '';
                $lines[] = '• ' . $qtyPrefix . $it->title . $spec . $vTag;
            }

            if ($lines === []) {
                $lines[] = '• Pacote conforme escopo comercial acordado.';
            }

            $leftW = $includePrices ? 550 : 864;
            $this->addCardBox($sDeliv, 48, 110, $leftW, 355, $pDark ? '27272A' : 'FFFFFF', $pAcc);
            $this->addTextBox($sDeliv, implode("\n", $lines), 66, 126, $leftW - 36, 324, [
                'size' => 12,
                'color' => $pTxt,
            ]);

            // Painel lateral de investimento (somente quando $includePrices = true)
            if ($includePrices) {
                $this->addCardBox($sDeliv, 616, 110, 296, 355, $pDark ? '27272A' : 'FFFFFF', $pAcc);

                $mult = max(0.01, (float) ($pProd->quantity_multiplier ?: 1));
                $baseVal = round(((float) $pProd->negotiated_price) * $mult, 2);
                $finalProdVal = $pProd->computedTotal();

                $investText = "INVESTIMENTO:\nR$ " . number_format($finalProdVal, 2, ',', '.');
                if ($mult != 1.0) {
                    $investText .= "\n(" . rtrim(rtrim(number_format($mult, 2, ',', '.'), '0'), ',') . 'x de R$ ' . number_format((float) $pProd->negotiated_price, 2, ',', '.') . ')';
                }

                if ((float) $pProd->net_talent_fee > 0) {
                    $investText .= "\n\nCACHÊ LÍQUIDO:\nR$ " . number_format((float) $pProd->net_talent_fee, 2, ',', '.');
                }

                $appliedMods = $pProd->modifiers->where('is_applied', true);
                if ($appliedMods->isNotEmpty()) {
                    $investText .= "\n\nAJUSTES APLICADOS:";
                    foreach ($appliedMods as $am) {
                        $sign = str_contains($am->modifier_type, 'discount') ? '-' : '+';
                        $fmt = str_contains($am->modifier_type, 'percent')
                            ? number_format((float) $am->value, 1, ',', '.') . '%'
                            : 'R$ ' . number_format((float) $am->value, 2, ',', '.');
                        $investText .= "\n• {$am->label}: {$sign}{$fmt}";
                    }
                }

                $this->addTextBox($sDeliv, $investText, 634, 128, 260, 320, [
                    'size' => 12,
                    'bold' => false,
                    'color' => $pTxt,
                ]);
            }

            // Slide C: Mockups / Fotos de referencia (quando cadastrado)
            $refImages = is_array($catProd?->reference_images) ? array_values(array_filter($catProd->reference_images)) : [];
            if ($refImages !== []) {
                $sMock = $ppt->createSlide();
                $this->applySlideBackground($sMock, $pBg, $pBgImg);
                $this->addTopAccentBar($sMock, $pAcc);

                $this->addTextBox($sMock, 'APLICAÇÃO VISUAL & REFERÊNCIAS  •  ' . mb_strtoupper($pProd->name), 48, 34, 864, 38, [
                    'size' => 18,
                    'bold' => true,
                    'color' => $pAcc,
                ]);

                $imgsToPlace = array_slice($refImages, 0, 3);
                $countImgs = count($imgsToPlace);
                $slotW = (int) floor((864 - (($countImgs - 1) * 18)) / $countImgs);
                $curX = 48;
                foreach ($imgsToPlace as $relImg) {
                    $absImg = $this->resolvePublicFile($relImg);
                    if ($absImg) {
                        $this->addImage($sMock, $absImg, $curX, 95, $slotW, 380);
                    }
                    $curX += $slotW + 18;
                }
            }
        }

        // -----------------------------------------------------------------
        // SLIDE CONSOLIDADO DE INVESTIMENTO (Multi-Veiculo, se $includePrices)
        // -----------------------------------------------------------------
        if ($includePrices && $proposal->products->count() > 0) {
            $sSummary = $ppt->createSlide();
            $this->applySlideBackground($sSummary, $bgHex, $bgPath);
            $this->addTopAccentBar($sSummary, $accentHex);

            $this->addTextBox($sSummary, 'RESUMO DE INVESTIMENTO DA PROPOSTA', 48, 34, 864, 40, [
                'size' => 22,
                'bold' => true,
                'color' => $accentHex,
            ]);

            $rowsCount = $proposal->products->count() + 2;
            $tableShape = $sSummary->createTableShape(4);
            $tableShape->setHeight(min(360, $rowsCount * 42));
            $tableShape->setWidth(864);
            $tableShape->setOffsetX(48);
            $tableShape->setOffsetY(96);

            $hdrRow = $tableShape->createRow();
            $hdrRow->setHeight(38);
            $headers = ['Veículo', 'Produto / Projeto', 'Qtd. / Período', 'Investimento'];
            $widths = [210, 364, 130, 160];
            foreach ($headers as $idx => $hText) {
                $cell = $hdrRow->nextCell();
                $cell->setWidth($widths[$idx]);
                $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF' . $accentHex));
                $cell->getActiveParagraph()->getAlignment()->setHorizontal($idx === 3 ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT);
                $run = $cell->createTextRun($hText);
                $run->getFont()->setBold(true)->setSize(12)->setColor(new Color('FFFFFFFF'));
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
                    $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($darkTheme ? 'FF27272A' : 'FFFFFFFF'));
                    $cell->getActiveParagraph()->getAlignment()->setHorizontal($idx === 3 ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT);
                    $run = $cell->createTextRun($vText);
                    $run->getFont()->setSize(11)->setColor(new Color('FF' . $textHex));
                }
            }

            // Linha Total Final
            $totRow = $tableShape->createRow();
            $totRow->setHeight(42);
            $discLabel = (float) $proposal->discount_percent > 0
                ? 'TOTAL LÍQUIDO (Desc. ' . number_format((float) $proposal->discount_percent, 1, ',', '.') . '%)'
                : 'INVESTIMENTO TOTAL';
            $totVals = ['', $discLabel, '', 'R$ ' . number_format((float) $proposal->net_total, 2, ',', '.')];
            foreach ($totVals as $idx => $tText) {
                $cell = $totRow->nextCell();
                $cell->setWidth($widths[$idx]);
                $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($darkTheme ? 'FF3F3F46' : 'FFE5E7EB'));
                $cell->getActiveParagraph()->getAlignment()->setHorizontal($idx === 3 ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT);
                $run = $cell->createTextRun($tText);
                $run->getFont()->setBold(true)->setSize(12)->setColor(new Color('FF' . $textHex));
            }
        }

        // -----------------------------------------------------------------
        // SLIDE DE OBSERVACOES & REGRAS COMERCIAIS
        // -----------------------------------------------------------------
        $obsBlocks = [];
        foreach ($proposal->products as $pProd) {
            if (filled($pProd->observations)) {
                $obsBlocks[] = mb_strtoupper($pProd->name) . ":\n" . trim((string) $pProd->observations);
            }
        }
        if (filled($proposal->general_observations)) {
            $obsBlocks[] = "CONDIÇÕES GERAIS:\n" . trim((string) $proposal->general_observations);
        }
        if ($obsBlocks !== []) {
            $sObs = $ppt->createSlide();
            $this->applySlideBackground($sObs, $bgHex, $bgPath);
            $this->addTopAccentBar($sObs, $accentHex);

            $this->addTextBox($sObs, 'OBSERVAÇÕES & CONDIÇÕES COMERCIAIS', 48, 34, 864, 38, [
                'size' => 20,
                'bold' => true,
                'color' => $accentHex,
            ]);

            $metaObs = implode('   |   ', array_filter([
                $proposal->payment_terms ? 'Pagamento: ' . $proposal->payment_terms : null,
                $proposal->valid_until ? 'Validade da proposta: ' . $proposal->valid_until->format('d/m/Y') : null,
            ]));
            if ($metaObs !== '') {
                $this->addTextBox($sObs, $metaObs, 48, 76, 864, 24, [
                    'size' => 11,
                    'bold' => true,
                    'color' => $textHex,
                ]);
            }

            $this->addCardBox($sObs, 48, 108, 864, 385, $darkTheme ? '27272A' : 'FFFFFF', $accentHex);
            $this->addTextBox($sObs, implode("\n\n", $obsBlocks), 66, 122, 828, 358, [
                'size' => 10,
                'color' => $textHex,
            ]);
        }

        // -----------------------------------------------------------------
        // SLIDE FINAL: ENCERRAMENTO INSTITUCIONAL REDE PAMPA
        // -----------------------------------------------------------------
        $sEnd = $ppt->createSlide();
        $this->applySlideBackground($sEnd, $bgHex, $bgPath);
        $this->addTopAccentBar($sEnd, $accentHex);

        $endLogoX = 48;
        foreach ($vehicles->take(3) as $v) {
            $vLogo = $this->resolvePublicFile($v->logo_path);
            if ($vLogo) {
                $this->addImage($sEnd, $vLogo, $endLogoX, 95, 175, 68);
                $endLogoX += 195;
            }
        }

        $sites = $vehicles->pluck('website_url')->filter()->unique()->values()->all();
        if ($sites !== []) {
            $this->addTextBox($sEnd, implode('   •   ', $sites), 48, 178, 864, 32, [
                'size' => 14,
                'bold' => true,
                'color' => $accentHex,
            ]);
        }

        $this->addTextBox($sEnd, "COMUNICAÇÃO QUE GERA RESULTADOS\nPARA O SEU NEGÓCIO.", 48, 250, 864, 90, [
            'size' => 26,
            'bold' => true,
            'color' => $textHex,
        ]);

        $contactLines = [
            'REDE PAMPA DE COMUNICAÇÃO',
            'Av. Ipiranga, 1500 — Porto Alegre/RS  •  (51) 3218.2588',
        ];
        if ($proposal->executive) {
            $contactLines[] = 'Atendimento Comercial: ' . $proposal->executive->name . ' (' . $proposal->executive->email . ')';
        }
        $this->addTextBox($sEnd, implode("\n", $contactLines), 48, 378, 864, 96, [
            'size' => 13,
            'color' => $mutedHex,
        ]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'plan_pptx_');
        $writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
        $writer->save($tmpFile);
        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    private function applySlideBackground(Slide $slide, string $hexColor, ?string $bgImagePath): void
    {
        if ($bgImagePath && is_file($bgImagePath)) {
            $img = new \PhpOffice\PhpPresentation\Slide\Background\Image();
            $img->setPath($bgImagePath);
            $slide->setBackground($img);

            return;
        }

        $bg = new \PhpOffice\PhpPresentation\Slide\Background\Color();
        $bg->setColor(new Color('FF' . $hexColor));
        $slide->setBackground($bg);
    }

    private function addTopAccentBar(Slide $slide, string $hexColor): void
    {
        $bar = $slide->createRichTextShape();
        $bar->setHeight(8);
        $bar->setWidth(960);
        $bar->setOffsetX(0);
        $bar->setOffsetY(0);
        $bar->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF' . $hexColor));
    }

    private function addCardBox(Slide $slide, int $x, int $y, int $w, int $h, string $fillHex, string $borderHex): void
    {
        $box = $slide->createRichTextShape();
        $box->setOffsetX($x);
        $box->setOffsetY($y);
        $box->setWidth($w);
        $box->setHeight($h);
        $box->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('FF' . $this->cleanHex($fillHex)));
        $box->getBorder()
            ->setLineStyle(Border::LINE_SINGLE)
            ->setLineWidth(1)
            ->setColor(new Color('FF' . $this->cleanHex($borderHex)));
    }

    private function addTextBox(Slide $slide, string $text, int $x, int $y, int $w, int $h, array $opts = []): void
    {
        $shape = $slide->createRichTextShape();
        $shape->setOffsetX($x);
        $shape->setOffsetY($y);
        $shape->setWidth($w);
        $shape->setHeight($h);
        $shape->setInsetLeft(4);
        $shape->setInsetRight(4);
        $shape->setInsetTop(4);
        $shape->setInsetBottom(4);

        $size = (int) ($opts['size'] ?? 12);
        $bold = (bool) ($opts['bold'] ?? false);
        $colorHex = $this->cleanHex((string) ($opts['color'] ?? '1F2937'));

        $lines = preg_split("/\r\n|\r|\n/", $text) ?: [''];
        foreach ($lines as $idx => $line) {
            $p = $idx === 0 ? $shape->getActiveParagraph() : $shape->createParagraph();
            $p->getAlignment()->setHorizontal($opts['align'] ?? Alignment::HORIZONTAL_LEFT);
            $run = $p->createTextRun($line === '' ? ' ' : $line);
            $run->getFont()
                ->setName('Calibri')
                ->setSize($size)
                ->setBold($bold)
                ->setColor(new Color('FF' . $colorHex));
        }
    }

    private function addImage(Slide $slide, string $absPath, int $x, int $y, int $maxW, int $maxH): void
    {
        if (! is_file($absPath)) {
            return;
        }
        $info = @getimagesize($absPath);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return;
        }
        $ratio = min($maxW / $info[0], $maxH / $info[1]);
        $w = max(10, (int) round($info[0] * $ratio));
        $h = max(10, (int) round($info[1] * $ratio));

        $shape = new DrawingFile();
        $shape->setName(basename($absPath));
        $shape->setPath($absPath);
        $shape->setWidth($w);
        $shape->setHeight($h);
        $shape->setOffsetX($x);
        $shape->setOffsetY($y);
        $slide->addShape($shape);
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