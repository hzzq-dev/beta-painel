<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? 'Editor ONLYOFFICE' }}</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; width: 100%; height: 100%; overflow: hidden; font-family: system-ui, -apple-system, sans-serif; background: #111827; color: #f9fafb; }
        .oo-topbar { height: 48px; padding: 0 16px; background: #111827; border-bottom: 1px solid #1f2937; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .oo-left, .oo-right { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .oo-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer; border: 1px solid #374151; background: #1f2937; color: #f9fafb; white-space: nowrap; }
        .oo-btn:hover { background: #374151; }
        .oo-btn-primary { background: #2563eb; border-color: #2563eb; }
        .oo-btn-primary:hover { background: #1d4ed8; }
        .oo-badge { font-size: 11px; padding: 3px 8px; border-radius: 999px; background: #312e81; color: #e0e7ff; white-space: nowrap; }
        .oo-title { font-size: 14px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .oo-status { font-size: 12px; color: #9ca3af; white-space: nowrap; }
        .oo-stage { width: 100%; height: calc(100vh - 48px); background: #f3f4f6; position: relative; }
        #onlyoffice-editor { width: 100%; height: 100%; }
        .oo-card-wrap { height: 100%; display: flex; align-items: center; justify-content: center; padding: 24px; background: #0f172a; }
        .oo-card { width: 100%; max-width: 480px; background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 24px; color: #f8fafc; }
        .oo-card h2 { margin: 0 0 8px; font-size: 18px; }
        .oo-card p { margin: 0 0 16px; font-size: 14px; color: #cbd5e1; line-height: 1.5; }
        .oo-input { width: 100%; padding: 10px; border-radius: 8px; border: 1px dashed #475569; background: #0f172a; color: #e2e8f0; margin-bottom: 14px; }
    </style>
  @include('portal.partials.pwa-head')
</head>
<body>
    <header class="oo-topbar">
        <div class="oo-left">
            @php
    $resolvedBackUrl = $backUrl ?? url('/planejamento');
    $backProposalId = $proposal->id ?? request('proposal_id') ?? null;
    if ($backProposalId && !str_contains($resolvedBackUrl, 'proposal_id=')) {
        $resolvedBackUrl .= (str_contains($resolvedBackUrl, '?') ? '&' : '?') . 'proposal_id=' . urlencode((string) $backProposalId);
    }
@endphp
<a href="{{ $resolvedBackUrl }}" class="oo-btn">&larr; Voltar</a>
            <span class="oo-badge">{{ $badge ?? 'ONLYOFFICE' }}</span>
            <span class="oo-title" title="{{ $pageTitle ?? '' }}">{{ $pageTitle ?? '' }}</span>
        </div>
        <div class="oo-right">
            <span id="ooStatus" class="oo-status">
                @if(!empty($errorMessage))
                    Erro de configuração
                @elseif(!empty($needsUpload))
                    Aguardando arquivo .pptx
                @else
                    Carregando editor...
                @endif
            </span>
            @if(!empty($downloadPptxUrl))
                <a href="{{ $downloadPptxUrl }}" class="oo-btn oo-btn-primary">Baixar PPTX</a>
            @endif
            @if(!empty($resetSystemUrl))
                <a href="{{ $resetSystemUrl }}" class="oo-btn" onclick="return confirm('Gerar uma nova cópia limpa a partir dos dados do sistema?');">Recomeçar do sistema</a>
            @endif
        </div>
    </header>

    <main class="oo-stage">
        @if(!empty($errorMessage))
            <div class="oo-card-wrap">
                <div class="oo-card">
                    <h2>Não foi possível abrir o editor</h2>
                    <p>{{ $errorMessage }}</p>
                    <a href="{{ $backUrl }}" class="oo-btn">Voltar ao Planejamento</a>
                </div>
            </div>
        @elseif(!empty($needsUpload))
            <div class="oo-card-wrap">
                <div class="oo-card">
                    <h2>Enviar apresentação-base (.pptx)</h2>
                    <p>Este produto ainda não tem um arquivo <strong>.pptx</strong> vinculado. Envie o arquivo original abaixo para abrir e editar diretamente no ONLYOFFICE.</p>
                    <form method="POST" action="{{ $uploadUrl }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="pptx_file" accept=".pptx" required class="oo-input">
                        @error('pptx_file')
                            <p style="color:#fca5a5;">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="oo-btn oo-btn-primary">Enviar e abrir no ONLYOFFICE</button>
                    </form>
                </div>
            </div>
        @else
            <div id="onlyoffice-editor"></div>
        @endif
    </main>

    @if(empty($errorMessage) && empty($needsUpload) && !empty($config))
        <script src="{{ $serverUrl }}/web-apps/apps/api/documents/api.js"></script>
        <script>
            (function () {
                const statusEl = document.getElementById('ooStatus');
                if (typeof window.DocsAPI === 'undefined') {
                    statusEl.textContent = 'Servidor ONLYOFFICE indisponível';
                    document.getElementById('onlyoffice-editor').innerHTML =
                        '<div class="oo-card-wrap"><div class="oo-card">' +
                        '<h2>Servidor ONLYOFFICE fora do ar</h2>' +
                        '<p>Não foi possível carregar o script do editor em <strong>{{ $serverUrl }}</strong>. Verifique se o servidor ZimaOS e o túnel Cloudflare estão ativos.</p>' +
                        '</div></div>';
                    return;
                }

                const config = @json($config);
                config.events = {
                    onDocumentReady: function () {
                        statusEl.textContent = 'Pronto — use Ctrl+S para salvar no sistema';
                    },
                    onDocumentStateChange: function (event) {
                        statusEl.textContent = event.data
                            ? 'Alterações pendentes (Ctrl+S para salvar)'
                            : 'Todas as alterações sincronizadas';
                    },
                    onError: function (event) {
                        console.error('ONLYOFFICE error:', event);
                        statusEl.textContent = 'Erro no editor (código ' + (event?.data?.errorCode ?? '?') + ')';
                    }
                };

                window.ooEditor = new DocsAPI.DocEditor('onlyoffice-editor', config);
            })();
        </script>
    @endif
</body>
</html>
