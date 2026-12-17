<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>{{ $activeTool ? $activeTool->title . ' — ' : '' }}Planejamento — {{ \App\Models\ModuleSetting::getValue('portal_brand_name', 'Rede Pampa') }}</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: Inter, 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #f1f5f9;
      color: #0f172a;
    }
    .phub-shell {
      max-width: 1420px;
      margin: 22px auto 40px;
      padding: 0 20px;
    }
    .phub-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 22px 24px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .phub-header {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: flex-start;
      gap: 12px;
      margin-bottom: 18px;
      padding-bottom: 14px;
      border-bottom: 1px solid #f1f5f9;
    }
    .phub-title {
      margin: 0;
      font-size: 20px;
      font-weight: 800;
      color: #0f172a;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 9px;
    }
    .phub-subtitle {
      margin: 5px 0 0;
      font-size: 13.5px;
      color: #64748b;
    }
    .phub-badge {
      font-size: 11px;
      font-weight: 800;
      padding: 2px 9px;
      border-radius: 999px;
      background: #dbeafe;
      color: #1d4ed8;
      text-transform: uppercase;
    }
    .phub-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 15px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
      border: 1px solid transparent;
      cursor: pointer;
      white-space: nowrap;
    }
    .phub-btn-primary { background: #2563eb; color: #fff; }
    .phub-btn-primary:hover { background: #1d4ed8; }
    .phub-btn-dark { background: #0f172a; color: #fff; }
    .phub-btn-dark:hover { background: #1e293b; }
    .phub-btn-outline { background: #fff; border-color: #cbd5e1; color: #1e293b; }
    .phub-btn-outline:hover { background: #f8fafc; border-color: #94a3b8; }
    .phub-article {
      font-size: 14.5px;
      line-height: 1.65;
      color: #1e293b;
    }
    .phub-article h1, .phub-article h2, .phub-article h3 { color: #0f172a; margin-top: 1.1em; margin-bottom: .4em; }
    .phub-article p { margin: 0 0 .85em; }
    .phub-article a { color: #2563eb; font-weight: 600; }
    .phub-article img { max-width: 100%; height: auto; border-radius: 8px; }
    .phub-article table { width: 100%; border-collapse: collapse; margin: 12px 0; }
    .phub-article th, .phub-article td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
    .phub-article th { background: #f8fafc; }
    .phub-article blockquote { border-left: 3px solid #2563eb; margin: 12px 0; padding: 6px 14px; background: #f8fafc; color: #334155; }
    .phub-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(275px, 1fr));
      gap: 14px;
    }
    .phub-item {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 16px;
      background: #f8fafc;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 12px;
      transition: border-color .15s, box-shadow .15s;
    }
    .phub-item:hover {
      border-color: #93c5fd;
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
    }
    .phub-item h3 { margin: 0; font-size: 15px; font-weight: 800; color: #0f172a; }
    .phub-item p { margin: 6px 0 0; font-size: 13px; color: #475569; line-height: 1.45; }
    .phub-iframe {
      width: 100%;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      background: #fff;
    }
    .phub-empty {
      text-align: center;
      padding: 46px 20px;
    }
    .phub-empty h2 { margin: 0 0 8px; font-size: 20px; font-weight: 800; color: #0f172a; }
    .phub-empty p { margin: 0 auto 20px; max-width: 600px; font-size: 14px; color: #64748b; line-height: 1.55; }
    .phub-note {
      margin-top: 10px;
      font-size: 12px;
      color: #64748b;
    }
  </style>
  @include('portal.partials.pwa-head')
</head>
<body>
  @include('portal.partials.menu-v2-styles')
  <header class="portal-header-v2 no-print">
    @include('portal.partials.topbar-main', ['activeModule' => 'planning'])
  </header>
  @include('portal.partials.planning-subnav')

  <main class="phub-shell">
    @if($activeTool)
      @php
        $canManage = isset($user) && $user && method_exists($user, 'hasPermission') && $user->hasPermission('admin_planning');
        $bodyHtml = $activeTool->safeBodyHtml();
      @endphp
      <div class="phub-card">
        <div class="phub-header">
          <div>
            <h1 class="phub-title">
              {{ $activeTool->title }}
              @if(filled($activeTool->badge_text))
                <span class="phub-badge">{{ $activeTool->badge_text }}</span>
              @endif
            </h1>
            @if(filled($activeTool->subtitle))
              <p class="phub-subtitle">{{ $activeTool->subtitle }}</p>
            @endif
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            @if($activeTool->tool_type === 'file' && ($fUrl = \App\Models\PlanningTool::safeFileUrl($activeTool->file_path)))
              <a href="{{ $fUrl }}" target="_blank" rel="noopener noreferrer" class="phub-btn phub-btn-outline">Abrir em Nova Aba</a>
              <a href="{{ $fUrl }}" download class="phub-btn phub-btn-primary">Baixar Arquivo</a>
            @endif

            @if($activeTool->tool_type === 'embed' && ($eUrl = \App\Models\PlanningTool::safeUrl($activeTool->external_url)))
              <a href="{{ $eUrl }}" target="_blank" rel="noopener noreferrer" class="phub-btn phub-btn-outline">Abrir Externamente ↗</a>
            @endif

            @if($canManage)
              <a href="{{ url('/admin/planning-tools/' . $activeTool->id . '/edit') }}" class="phub-btn phub-btn-dark">Editar Opção</a>
            @endif
          </div>
        </div>

        @if($bodyHtml !== '')
          <div class="phub-article" @if($activeTool->tool_type !== 'page') style="margin-bottom:18px;" @endif>
            {!! $bodyHtml !!}
          </div>
        @endif

        @if($activeTool->tool_type === 'links_grid')
          @php $cards = $activeTool->normalizedCards(); @endphp
          @if(count($cards) > 0)
            <div class="phub-grid">
              @foreach($cards as $c)
                <div class="phub-item">
                  <div>
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                      <h3>{{ $c['title'] }}</h3>
                      @if($c['badge'] !== '')
                        <span class="phub-badge">{{ $c['badge'] }}</span>
                      @endif
                    </div>
                    @if($c['description'] !== '')
                      <p>{{ $c['description'] }}</p>
                    @endif
                  </div>
                  <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    @if($c['url'])
                      <a href="{{ $c['url'] }}" @if($c['new_tab']) target="_blank" rel="noopener noreferrer" @endif class="phub-btn phub-btn-primary">
                        {{ $c['button_label'] }} @if($c['new_tab']) ↗ @endif
                      </a>
                    @endif
                    @if($c['file_url'])
                      <a href="{{ $c['file_url'] }}" download class="phub-btn phub-btn-outline">Baixar Arquivo</a>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <p style="color:#64748b;font-size:13.5px;margin:0;">Nenhum card cadastrado ainda nesta opção.</p>
          @endif

        @elseif($activeTool->tool_type === 'file')
          @php
            $fUrl = \App\Models\PlanningTool::safeFileUrl($activeTool->file_path);
            $ext = $activeTool->fileExtension();
          @endphp
          @if($fUrl)
            @if($ext === 'pdf')
              <iframe src="{{ $fUrl }}" class="phub-iframe" style="height:780px;" title="{{ $activeTool->title }}"></iframe>
            @elseif(in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true))
              <div style="text-align:center;">
                <img src="{{ $fUrl }}" alt="{{ $activeTool->title }}" style="max-width:100%;max-height:760px;border-radius:10px;border:1px solid #e2e8f0;" />
              </div>
            @else
              <div style="padding:28px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:10px;text-align:center;">
                <p style="margin:0 0 12px;color:#334155;font-weight:700;">Arquivo pronto para download (.{{ strtoupper($ext ?: 'ARQ') }})</p>
                <a href="{{ $fUrl }}" download class="phub-btn phub-btn-primary">Baixar {{ $activeTool->title }}</a>
              </div>
            @endif
          @else
            <p style="color:#64748b;margin:0;">Nenhum arquivo anexado a esta opção.</p>
          @endif

        @elseif($activeTool->tool_type === 'embed')
          @php
            $eUrl = \App\Models\PlanningTool::safeUrl($activeTool->external_url);
            $h = max(350, min(1800, (int) ($activeTool->iframe_height ?: 760)));
          @endphp
          @if($eUrl)
            <iframe
              src="{{ $eUrl }}"
              class="phub-iframe"
              style="height:{{ $h }}px;"
              allowfullscreen
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
              title="{{ $activeTool->title }}"
            ></iframe>
            <div class="phub-note">Se o serviço externo bloquear a exibição embutida, use o botão <strong>Abrir Externamente ↗</strong> acima.</div>
          @else
            <p style="color:#64748b;margin:0;">Informe uma URL válida (http:// ou https://) na edição desta opção.</p>
          @endif
        @endif
      </div>
    @else
      {{-- Estado inicial quando o Gerador de Propostas está oculto e ainda não há opção interna --}}
      @php
        $canManage = isset($user) && $user && method_exists($user, 'hasPermission') && $user->hasPermission('admin_planning');
        $isSuper = isset($user) && $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
      @endphp
      <div class="phub-card phub-empty">
        <h2>Área de Planejamento</h2>
        <p>
          O <strong>Gerador de Propostas</strong> está oculto temporariamente (todos os dados permanecem preservados).
          @if($planningTools->isNotEmpty())
            Escolha uma das opções disponíveis abaixo ou na barra superior.
          @else
            Adicione novas opções — como mídia kits, biblioteca de links, páginas internas ou painéis incorporados — direto pelo painel administrativo.
          @endif
        </p>

        @if($planningTools->isNotEmpty())
          <div class="phub-grid" style="text-align:left;max-width:960px;margin:0 auto 22px;">
            @foreach($planningTools as $t)
              <div class="phub-item">
                <div>
                  <h3>{{ $t->title }}</h3>
                  @if(filled($t->subtitle))
                    <p>{{ $t->subtitle }}</p>
                  @endif
                </div>
                <a href="{{ $t->href() }}" @if($t->tool_type === 'link' && $t->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif class="phub-btn phub-btn-primary">
                  Abrir @if($t->tool_type === 'link') ↗ @endif
                </a>
              </div>
            @endforeach
          </div>
        @endif

        <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:10px;">
          @if(\App\Models\ModuleSetting::isEnabled('portal_planning_pricing', true))
            <a href="{{ route('portal.pricing.index') }}" class="phub-btn phub-btn-primary">Abrir Precificação (Excel)</a>
          @endif
          @if($showStudioBtn)
            <a href="{{ route('portal.planning.studio') }}" class="phub-btn phub-btn-dark">Abrir Estúdio Visual 16:9</a>
          @endif
          @if($canManage)
            <a href="{{ url('/admin/planning-tools/create') }}" class="phub-btn phub-btn-primary">+ Criar Nova Opção</a>
          @endif
          @if($isSuper)
            <a href="{{ url('/admin/module-visibility-page') }}" class="phub-btn phub-btn-outline">Configurar em Módulos &amp; Menus</a>
          @endif
        </div>
      </div>
    @endif
  </main>
</body>
</html>
