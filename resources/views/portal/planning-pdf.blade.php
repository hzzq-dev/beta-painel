<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title>{{ $proposal->proposal_number }} — {{ $proposal->title }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Roboto+Condensed:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    @page { size: landscape; margin: 0; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    body {
      margin: 0; padding: 20px; background: #0f172a;
      font-family: 'Montserrat', sans-serif; color: #1f2937;
    }
    .toolbar {
      max-width: 1120px; margin: 0 auto 18px; display: flex; justify-content: space-between; align-items: center;
      background: #1e293b; color: #fff; padding: 12px 16px; border-radius: 10px; gap: 10px; flex-wrap: wrap;
    }
    .btn-print {
      background: #d97706; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px;
      font-weight: 800; font-size: 13px; cursor: pointer;
    }
    .slide-sheet {
      width: 1120px; height: 630px; margin: 0 auto 22px; position: relative; overflow: hidden;
      border-radius: 10px; box-shadow: 0 18px 40px rgba(0,0,0,.35); padding: 34px 44px;
      display: flex; flex-direction: column; justify-content: space-between;
      page-break-after: always; break-after: page;
    }
    .slide-sheet:last-child { page-break-after: auto; break-after: auto; margin-bottom: 0; }
    .top-bar { position: absolute; top: 0; left: 0; right: 0; height: 8px; }
    .slide-h1 { font-family: 'Montserrat', sans-serif; font-weight: 800; margin: 0; text-transform: uppercase; }
    .slide-sub { font-family: 'Roboto Condensed', sans-serif; font-weight: 700; margin-top: 6px; }
    .slide-body { font-family: 'Montserrat', sans-serif; font-size: 14px; line-height: 1.5; white-space: pre-line; }
    .card-box {
      border-radius: 10px; padding: 18px 22px; border: 1.5px solid rgba(148,163,184,.35);
      background: rgba(255,255,255,.94); color: #1f2937;
    }
    .cols-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; flex: 1; margin-top: 16px; }
    table.sum-tbl { width: 100%; border-collapse: collapse; background: #fff; color: #1f2937; border-radius: 8px; overflow: hidden; }
    table.sum-tbl th, table.sum-tbl td { padding: 10px 14px; border-bottom: 1px solid #e2e8f0; font-size: 13px; text-align: left; }
    table.sum-tbl th { color: #fff; font-family: 'Roboto Condensed', sans-serif; font-size: 13px; text-transform: uppercase; }
    @media print {
      body { background: #fff; padding: 0; }
      .no-print { display: none !important; }
      .slide-sheet { width: 100vw; height: 100vh; margin: 0; border-radius: 0; box-shadow: none; }
    }
  </style>
</head>
<body>
  <div class="toolbar no-print">
    <div>
      <strong>{{ $proposal->proposal_number }}</strong> — {{ $proposal->title }}
      <span style="opacity:.75;font-size:12px;">({{ $includePrices ? 'Com Valores' : 'Sem Valores' }})</span>
    </div>
    <button type="button" class="btn-print" onclick="window.print()">Salvar / Imprimir em PDF</button>
  </div>

  @php
    $firstV = $vehicles->get($proposal->products->first()?->vehicle_id) ?? $vehicles->first();
    $slidesToRender = $activeSlides !== [] ? $activeSlides : [[
      'type' => 'cover',
      'vehicle_id' => $firstV?->id,
      'title' => $proposal->cover_title ?: $proposal->title,
      'subtitle' => $proposal->cover_subtitle ?: $proposal->campaign_name,
      'body' => $proposal->client_name,
      'photos' => $proposal->client_logo_path ? [$proposal->client_logo_path] : [],
    ]];
  @endphp

  @foreach ($slidesToRender as $s)
    @php
      $type = $s['type'] ?? 'custom';
      if ($type === 'summary' && ! $includePrices) continue;
      $v = (! empty($s['vehicle_id']) && $vehicles->has((int) $s['vehicle_id'])) ? $vehicles->get((int) $s['vehicle_id']) : $firstV;
      $isCover = $type === 'cover';
      $customBg = ($isCover && ($proposal->cover_mode ?? '') === 'custom_cover' && filled($proposal->cover_bg_color))
        ? $proposal->cover_bg_color
        : null;
      $bg = $customBg ?: ($isCover ? ($v?->pptx_bg_color ?: '#5B117A') : (($v?->pptx_dark_theme ?? false) ? ($v?->pptx_bg_color ?: '#18181B') : '#F3F4F6'));
      $accent = $v?->pptx_accent_color ?: '#EC1E79';
      $dark = $isCover || (bool) ($v?->pptx_dark_theme ?? false);
      $txt = $dark ? '#FFFFFF' : '#1F2937';
      $photos = array_values(array_filter((array) ($s['photos'] ?? [])));
      $studioPreview = $s['preview_image'] ?? ($photos[0] ?? ($s['background_image'] ?? null));
      $isStudioFull = ($type === 'studio_slide' || in_array((string) ($s['layout'] ?? ''), ['canvas_16_9', 'full_image'], true)) && filled($studioPreview);
    @endphp

    @if ($isStudioFull)
      <section class="slide-sheet" style="padding:0;overflow:hidden;background:#000000;">
        <img src="{{ asset('storage/' . ltrim($studioPreview, '/')) }}" alt="{{ $s['title'] ?? '' }}" style="width:100%;height:100%;object-fit:cover;display:block;" />
      </section>
      @continue
    @endif

    <section class="slide-sheet" style="background:{{ $bg }};color:{{ $txt }};">
      <div class="top-bar" style="background:{{ $accent }};"></div>

      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div style="font-family:'Roboto Condensed',sans-serif;font-size:12px;font-weight:700;opacity:.85;text-transform:uppercase;">
          {{ $v?->name ?? 'Rede Pampa' }} {{ $proposal->proposal_number ? '• ' . $proposal->proposal_number : '' }}
        </div>
        @if ($isCover && filled($proposal->client_logo_path))
          <div style="background:#fff;padding:6px 12px;border-radius:8px;">
            <img src="{{ asset('storage/' . ltrim($proposal->client_logo_path, '/')) }}" alt="Logo Cliente" style="max-height:44px;max-width:150px;object-fit:contain;display:block;" />
          </div>
        @elseif (filled($v?->logo_path))
          <img src="{{ asset('storage/' . ltrim($v->logo_path, '/')) }}" alt="{{ $v->name }}" style="max-height:42px;max-width:140px;object-fit:contain;" />
        @endif
      </div>

      @if ($isCover)
        <div style="margin:auto 0;">
          @if (filled($proposal->client_name))
            <div style="font-family:'Roboto Condensed',sans-serif;font-size:15px;font-weight:700;color:#fde047;margin-bottom:8px;text-transform:uppercase;">
              Proposta exclusiva para {{ $proposal->client_name }}
            </div>
          @endif
          <div style="background:{{ $accent }};color:#fff;padding:18px 24px;border-radius:8px;">
            <h1 class="slide-h1" style="font-size:30px;color:#fff;">{{ $s['title'] ?? $proposal->title }}</h1>
          </div>
          @if (filled($s['subtitle'] ?? ''))
            <div class="slide-sub" style="font-size:17px;margin-top:12px;">{{ $s['subtitle'] }}</div>
          @endif
        </div>
        <div style="font-family:'Roboto Condensed',sans-serif;font-size:12px;opacity:.85;">
          Rede Pampa de Comunicação • {{ $proposal->period_label ?: now()->format('m/Y') }}
        </div>
      @elseif ($type === 'summary' && $includePrices)
        <div style="flex:1;margin-top:12px;">
          <h2 class="slide-h1" style="font-size:22px;color:{{ $accent }};margin-bottom:14px;">{{ $s['title'] ?? 'Investimento Consolidado' }}</h2>
          <table class="sum-tbl">
            <thead>
              <tr>
                <th style="background:{{ $accent }};">Veículo</th>
                <th style="background:{{ $accent }};">Produto / Plano</th>
                <th style="background:{{ $accent }};">Qtd.</th>
                <th style="background:{{ $accent }};text-align:right;">Investimento</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($proposal->products as $pProd)
                <tr>
                  <td>{{ $pProd->vehicle?->name ?? '—' }}</td>
                  <td>{{ $pProd->name }}</td>
                  <td>{{ $pProd->quantity_multiplier }}x</td>
                  <td style="text-align:right;font-weight:700;">R$ {{ number_format($pProd->computedTotal(), 2, ',', '.') }}</td>
                </tr>
              @endforeach
              <tr style="background:#0f172a;color:#fff;font-weight:800;">
                <td colspan="3" style="color:#fff;">Investimento Líquido Final</td>
                <td style="text-align:right;color:#fbbf24;">R$ {{ number_format((float) $proposal->net_total, 2, ',', '.') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      @else
        <div style="flex:1;display:flex;flex-direction:column;margin-top:10px;">
          <h2 class="slide-h1" style="font-size:22px;color:{{ $accent }};">{{ $s['title'] ?? '' }}</h2>
          @if (filled($s['subtitle'] ?? ''))
            <div class="slide-sub" style="font-size:13px;opacity:.85;margin-bottom:10px;">{{ $s['subtitle'] }}</div>
          @endif

@php
            $canvasBg = $s['background_image'] ?? ($s['source_slide_image'] ?? null);
            $textBoxes = is_array($s['text_boxes'] ?? null) ? $s['text_boxes'] : [];
          @endphp
          @if (filled($canvasBg) && $textBoxes !== [])
            <div style="position:relative;flex:1;margin-top:8px;border-radius:8px;overflow:hidden;background:#111827;">
              <img src="{{ asset('storage/' . ltrim($canvasBg, '/')) }}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;" />
              @foreach ($textBoxes as $tb)
                @php
                  $tx = max(0, min(95, (float) ($tb['x'] ?? 8)));
                  $ty = max(0, min(92, (float) ($tb['y'] ?? 12)));
                  $tSize = max(10, min(64, (int) ($tb['fontSize'] ?? 20)));
                  $tColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($tb['color'] ?? '')) ? $tb['color'] : '#FFFFFF';
                  $tAlign = in_array($tb['align'] ?? 'left', ['left', 'center', 'right'], true) ? $tb['align'] : 'left';
                @endphp
                <div style="position:absolute;left:{{ $tx }}%;top:{{ $ty }}%;font-size:{{ $tSize }}px;color:{{ $tColor }};text-align:{{ $tAlign }};font-weight:700;line-height:1.25;white-space:pre-line;text-shadow:0 1px 4px rgba(0,0,0,.55);max-width:85%;">
                  {{ $tb['text'] ?? '' }}
                </div>
              @endforeach
            </div>
          @elseif (filled($canvasBg) && (trim((string) ($s['body'] ?? '')) === '' || ! ($s['custom_edited'] ?? false)))
            <div style="flex:1;display:flex;align-items:center;justify-content:center;margin-top:8px;overflow:hidden;border-radius:8px;">
              <img src="{{ asset('storage/' . ltrim($canvasBg, '/')) }}" alt="" style="max-width:100%;max-height:430px;object-fit:contain;border-radius:6px;" />
            </div>
          @elseif ($photos !== [])
            <div class="cols-2">
              <div class="card-box slide-body">{{ $s['body'] ?? '' }}</div>
              <div class="card-box" style="display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap;">
                @foreach (array_slice($photos, 0, 2) as $ph)
                  <img src="{{ asset('storage/' . ltrim($ph, '/')) }}" alt="" style="max-width:100%;max-height:320px;object-fit:contain;border-radius:6px;" />
                @endforeach
              </div>
            </div>
          @else
            <div class="card-box slide-body" style="flex:1;margin-top:8px;">{{ $s['body'] ?? '' }}</div>
          @endif
        </div>
      @endif

      <div style="font-family:'Roboto Condensed',sans-serif;font-size:11px;opacity:.75;">
        Av. Ipiranga, 1500 — Porto Alegre/RS • Pagamento: {{ $proposal->payment_terms ?: '10 DFQ' }}
      </div>
    </section>
  @endforeach
</body>
</html>