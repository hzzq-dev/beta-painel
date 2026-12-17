@php
    $record = $getRecord();
    $slides = ($record && is_array($record->ready_slides)) ? array_values($record->ready_slides) : [];

    $ooTemplateRel = ($record && filled($record->pptx_template_path))
        ? ltrim((string) $record->pptx_template_path, '/')
        : '';
    $ooTemplateExists = $ooTemplateRel !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($ooTemplateRel);
    $ooTemplateUrl = $ooTemplateExists ? \Illuminate\Support\Facades\Storage::disk('public')->url($ooTemplateRel) : null;
    $ooTemplateSizeKb = $ooTemplateExists ? round(\Illuminate\Support\Facades\Storage::disk('public')->size($ooTemplateRel) / 1024, 1) : null;
    $ooTemplateUpdatedAt = $ooTemplateExists
        ? date('d/m/Y H:i', \Illuminate\Support\Facades\Storage::disk('public')->lastModified($ooTemplateRel))
        : null;

    $preparedSlides = [];
    foreach ($slides as $idx => $slide) {
        $rawImg = $slide['preview_image'] ?? $slide['background_image'] ?? ($slide['photos'][0] ?? null);
        $imgUrl = null;
        if (is_string($rawImg) && $rawImg !== '') {
            if (
                str_starts_with($rawImg, 'http://')
                || str_starts_with($rawImg, 'https://')
                || str_starts_with($rawImg, 'data:image/')
            ) {
                $imgUrl = $rawImg;
            } else {
                $imgUrl = \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim($rawImg, '/'));
            }
        }

        $preparedSlides[] = [
            'index' => $idx,
            'label' => 'Lâmina ' . ($idx + 1),
            'title' => (string) ($slide['title'] ?? ('Lâmina ' . ($idx + 1))),
            'subtitle' => (string) ($slide['subtitle'] ?? ''),
            'body' => \Illuminate\Support\Str::limit(strip_tags((string) ($slide['body'] ?? '')), 180),
            'imgUrl' => $imgUrl,
        ];
    }

    if (empty($preparedSlides) && $ooTemplateExists && $record) {
        $preparedSlides = app(\App\Services\Planning\PptxPreviewExtractorService::class)
            ->extractFromPublicPath($ooTemplateRel, 'prod_' . $record->id);
    }
@endphp

<div style="margin-top: 12px; width: 100%;">
    @if ($ooTemplateExists)
        <div style="border: 1px solid #d1d5db; border-radius: 10px; background: #f9fafb; padding: 14px; max-width: 760px; margin-bottom: 12px;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div>
                    <div style="font-size: 13px; font-weight: 600; color: #111827;">
                        Template PPTX salvo via ONLYOFFICE
                        <span style="margin-left: 6px; padding: 2px 8px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: 11px;">.PPTX</span>
                    </div>
                    <div style="font-size: 12px; color: #4b5563; margin-top: 4px;">
                        Arquivo: <strong>{{ basename($ooTemplateRel) }}</strong>
                        @if ($ooTemplateSizeKb !== null)
                            · {{ $ooTemplateSizeKb }} KB
                        @endif
                        @if ($ooTemplateUpdatedAt)
                            · Atualizado em {{ $ooTemplateUpdatedAt }}
                        @endif
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    @if ($ooTemplateUrl)
                        <a href="{{ $ooTemplateUrl }}" download style="padding: 6px 12px; border-radius: 6px; background: #111827; color: #ffffff; font-size: 12px; font-weight: 500; text-decoration: none;">
                            Baixar PPTX
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if (empty($preparedSlides))
        <div style="border: 1px dashed #9ca3af; border-radius: 8px; padding: 14px; font-size: 13px; color: #6b7280;">
            @if ($ooTemplateExists)
                Nenhuma lâmina no formato do Estúdio (<code>ready_slides</code>) guardada; a exportação/edição do produto utilizará o <strong>Template PPTX do ONLYOFFICE</strong> acima.
            @else
                Nenhuma lâmina guardada no Estúdio para este produto ainda. Clique em <strong>Abrir no Estúdio</strong> para montar e guardar.
            @endif
        </div>
    @else
        <div
            id="studio-ppt-viewer-{{ $record->id }}"
            data-slides='@json($preparedSlides)'
            tabindex="0"
            style="border: 1px solid #d1d5db; border-radius: 10px; background: #f9fafb; padding: 14px; max-width: 760px;"
        >
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px; flex-wrap: wrap;">
                <div style="font-size: 13px; font-weight: 600; color: #111827;">
                    Plano montado no Estúdio
                    <span data-ppt-counter style="margin-left: 6px; padding: 2px 8px; border-radius: 999px; background: #e5e7eb; color: #111827; font-size: 12px;">
                        1 / {{ count($preparedSlides) }}
                    </span>
                </div>

                <div style="display: flex; align-items: center; gap: 8px;">
                    <button
                        type="button"
                        data-ppt-prev
                        style="padding: 5px 10px; font-size: 12px; font-weight: 500; border-radius: 6px; border: 1px solid #9ca3af; background: #ffffff; color: #111827; cursor: pointer;"
                    >
                        &larr; Anterior
                    </button>
                    <button
                        type="button"
                        data-ppt-next
                        style="padding: 5px 10px; font-size: 12px; font-weight: 500; border-radius: 6px; border: 1px solid #9ca3af; background: #ffffff; color: #111827; cursor: pointer;"
                    >
                        Próximo &rarr;
                    </button>
                </div>
            </div>

            <div style="width: 100%; max-width: 720px; height: 340px; border-radius: 8px; overflow: hidden; border: 1px solid #1f2937; background: #090d16; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px auto;">
                <img
                    data-ppt-stage-img
                    src="{{ $preparedSlides[0]['imgUrl'] ?? '' }}"
                    alt="{{ $preparedSlides[0]['title'] }}"
                    style="width: 100%; height: 100%; object-fit: contain; display: {{ $preparedSlides[0]['imgUrl'] ? 'block' : 'none' }};"
                />
                <div
                    data-ppt-stage-empty
                    style="padding: 20px; text-align: center; color: #f3f4f6; display: {{ $preparedSlides[0]['imgUrl'] ? 'none' : 'block' }};"
                >
                    <div data-ppt-stage-title style="font-size: 16px; font-weight: 700;">{{ $preparedSlides[0]['title'] }}</div>
                    <div data-ppt-stage-subtitle style="font-size: 13px; color: #9ca3af; margin-top: 4px;">{{ $preparedSlides[0]['subtitle'] }}</div>
                </div>
            </div>

            <div style="max-width: 720px; margin: 0 auto 10px auto; font-size: 12px; color: #374151; display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                <div>
                    <strong data-ppt-caption-label>{{ $preparedSlides[0]['label'] }}</strong>
                    <span>&mdash;</span>
                    <span data-ppt-caption-title>{{ $preparedSlides[0]['title'] }}</span>
                    <span data-ppt-caption-subtitle style="color: #6b7280;">{{ $preparedSlides[0]['subtitle'] ? ' • ' . $preparedSlides[0]['subtitle'] : '' }}</span>
                </div>
                <div data-ppt-caption-body style="color: #6b7280;">{{ $preparedSlides[0]['body'] }}</div>
            </div>

            <div style="max-width: 720px; margin: 0 auto; display: flex; flex-direction: row; align-items: flex-start; gap: 8px; overflow-x: auto; padding-bottom: 4px;">
                @foreach ($preparedSlides as $pSlide)
                    <button
                        type="button"
                        data-ppt-thumb="{{ $pSlide['index'] }}"
                        style="flex: 0 0 112px; width: 112px; padding: 4px; border-radius: 6px; border: 2px solid {{ $pSlide['index'] === 0 ? '#d97706' : '#d1d5db' }}; background: #ffffff; cursor: pointer; text-align: left;"
                    >
                        <div style="width: 100%; height: 62px; border-radius: 4px; overflow: hidden; background: #111827; display: flex; align-items: center; justify-content: center;">
                            @if ($pSlide['imgUrl'])
                                <img src="{{ $pSlide['imgUrl'] }}" alt="{{ $pSlide['title'] }}" style="width: 100%; height: 100%; object-fit: cover; display: block;" />
                            @else
                                <span style="font-size: 10px; color: #d1d5db; padding: 4px; text-align: center;">{{ $pSlide['title'] }}</span>
                            @endif
                        </div>
                        <div style="margin-top: 4px; font-size: 10px; font-weight: 600; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $pSlide['label'] }}
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        <script>
            (function () {
                const root = document.getElementById('studio-ppt-viewer-{{ $record->id }}');
                if (!root || root.dataset.pptBound === '1') return;
                root.dataset.pptBound = '1';

                let slides = [];
                try {
                    slides = JSON.parse(root.dataset.slides || '[]');
                } catch (e) {
                    slides = [];
                }
                if (!slides.length) return;

                let current = 0;

                const counterEl = root.querySelector('[data-ppt-counter]');
                const prevBtn = root.querySelector('[data-ppt-prev]');
                const nextBtn = root.querySelector('[data-ppt-next]');
                const stageImg = root.querySelector('[data-ppt-stage-img]');
                const stageEmpty = root.querySelector('[data-ppt-stage-empty]');
                const stageTitle = root.querySelector('[data-ppt-stage-title]');
                const stageSubtitle = root.querySelector('[data-ppt-stage-subtitle]');
                const capLabel = root.querySelector('[data-ppt-caption-label]');
                const capTitle = root.querySelector('[data-ppt-caption-title]');
                const capSubtitle = root.querySelector('[data-ppt-caption-subtitle]');
                const capBody = root.querySelector('[data-ppt-caption-body]');
                const thumbs = Array.from(root.querySelectorAll('[data-ppt-thumb]'));

                function render(index) {
                    current = ((index % slides.length) + slides.length) % slides.length;
                    const s = slides[current];

                    if (counterEl) counterEl.textContent = `${current + 1} / ${slides.length}`;
                    if (stageTitle) stageTitle.textContent = s.title || '';
                    if (stageSubtitle) stageSubtitle.textContent = s.subtitle || '';
                    if (capLabel) capLabel.textContent = s.label || '';
                    if (capTitle) capTitle.textContent = s.title || '';
                    if (capSubtitle) capSubtitle.textContent = s.subtitle ? ` • ${s.subtitle}` : '';
                    if (capBody) capBody.textContent = s.body || '';

                    if (s.imgUrl) {
                        if (stageImg) {
                            stageImg.src = s.imgUrl;
                            stageImg.alt = s.title || s.label;
                            stageImg.style.display = 'block';
                        }
                        if (stageEmpty) stageEmpty.style.display = 'none';
                    } else {
                        if (stageImg) {
                            stageImg.removeAttribute('src');
                            stageImg.style.display = 'none';
                        }
                        if (stageEmpty) stageEmpty.style.display = 'block';
                    }

                    thumbs.forEach((btn, idx) => {
                        btn.style.borderColor = idx === current ? '#d97706' : '#d1d5db';
                    });
                }

                if (prevBtn) prevBtn.addEventListener('click', () => render(current - 1));
                if (nextBtn) nextBtn.addEventListener('click', () => render(current + 1));

                thumbs.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const idx = parseInt(btn.getAttribute('data-ppt-thumb') || '0', 10);
                        render(Number.isNaN(idx) ? 0 : idx);
                    });
                });

                render(0);
            })();
        </script>
    @endif
</div>
