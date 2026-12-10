<x-filament-panels::page>
    <style>
        .gs-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
        .gs-card { background: rgba(148,163,184,0.08); border: 1px solid rgba(148,163,184,0.22); border-radius: 12px; padding: 14px 16px; }
        .gs-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; opacity: .7; }
        .gs-val { font-size: 20px; font-weight: 800; margin-top: 4px; }
        .gs-sub { font-size: 12px; opacity: .75; margin-top: 4px; word-break: break-word; }
        .gs-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }
        .gs-btn { border: none; border-radius: 8px; padding: 9px 14px; font-size: 13px; font-weight: 700; cursor: pointer; color: #fff; }
        .gs-btn:disabled { opacity: .45; cursor: not-allowed; }
        .gs-blue { background: #2563eb; }
        .gs-emerald { background: #059669; }
        .gs-amber { background: #d97706; }
        .gs-slate { background: #475569; }
        .gs-box { margin-top: 16px; background: rgba(148,163,184,0.06); border: 1px solid rgba(148,163,184,0.22); border-radius: 12px; padding: 14px 16px; }
        .gs-list { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; line-height: 1.55; margin-top: 8px; white-space: pre-wrap; }
        .gs-input { width: 100%; max-width: 520px; padding: 8px 12px; border-radius: 8px; border: 1px solid rgba(148,163,184,0.35); background: transparent; font-size: 13px; }
        .gs-pre { background: #0f172a; color: #e2e8f0; border-radius: 10px; padding: 12px 14px; font-size: 12px; overflow-x: auto; white-space: pre-wrap; margin-top: 8px; }
    </style>

    <div class="gs-grid">
        <div class="gs-card">
            <div class="gs-label">Branch / Repositório</div>
            <div class="gs-val">{{ $branch }}</div>
            <div class="gs-sub">{{ $remoteUrl }}</div>
        </div>
        <div class="gs-card">
            <div class="gs-label">Arquivos Modificados (Local)</div>
            <div class="gs-val" style="color: {{ count($changedFiles) ? '#d97706' : '#10b981' }};">
                {{ count($changedFiles) }}
            </div>
            <div class="gs-sub">{{ count($changedFiles) ? 'Aguardando commit' : 'Working tree limpo' }}</div>
        </div>
        <div class="gs-card">
            <div class="gs-label">Commits Pendentes de Push</div>
            <div class="gs-val" style="color: {{ count($aheadCommits) ? '#2563eb' : '#10b981' }};">
                {{ count($aheadCommits) }}
            </div>
            <div class="gs-sub">{{ count($aheadCommits) ? 'Prontos para enviar ao GitHub' : 'Tudo enviado' }}</div>
        </div>
        <div class="gs-card">
            <div class="gs-label">Atualizações no GitHub</div>
            <div class="gs-val" style="color: {{ count($behindCommits) ? '#059669' : '#64748b' }};">
                {{ count($behindCommits) }}
            </div>
            <div class="gs-sub">Último commit: {{ $lastCommit }}</div>
        </div>
    </div>

    <div class="gs-actions">
        <button type="button" class="gs-btn gs-slate" wire:click="checkRemote" wire:loading.attr="disabled">
            Verificar GitHub (Fetch)
        </button>

        <button type="button" class="gs-btn gs-blue" wire:click="pushOnly" wire:loading.attr="disabled" @disabled(count($aheadCommits) === 0)>
            Enviar Commits Pendentes ({{ count($aheadCommits) }})
        </button>

        <button type="button" class="gs-btn gs-emerald" wire:click="pullUpdates" wire:loading.attr="disabled">
            Puxar Atualizações (Pull + Migrate)
        </button>

        <button type="button" class="gs-btn gs-amber" wire:click="clearCaches" wire:loading.attr="disabled">
            Limpar Caches (Optimize)
        </button>
    </div>

    @if(count($changedFiles) > 0)
        <div class="gs-box">
            <div class="gs-label">Commit Rápido + Enviar para o GitHub</div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:10px;align-items:center;">
                <input type="text" class="gs-input" wire:model="commitMessage" placeholder="Mensagem do commit (ex.: Ajuste no PDF da PI)" />
                <button type="button" class="gs-btn gs-blue" wire:click="commitAndPush" wire:loading.attr="disabled">
                    Commitar e Enviar ({{ count($changedFiles) }})
                </button>
            </div>
            <div class="gs-list">{{ implode("\n", $changedFiles) }}</div>
        </div>
    @endif

    @if(count($aheadCommits) > 0)
        <div class="gs-box">
            <div class="gs-label">Commits Locais Aguardando Envio (Ahead)</div>
            <div class="gs-list">{{ implode("\n", $aheadCommits) }}</div>
        </div>
    @endif

    @if(count($behindCommits) > 0)
        <div class="gs-box">
            <div class="gs-label">Commits Novos no GitHub (Behind)</div>
            <div class="gs-list">{{ implode("\n", $behindCommits) }}</div>
        </div>
    @endif

    @if($commandOutput !== '')
        <div class="gs-box">
            <div class="gs-label">Saída do Último Comando</div>
            <pre class="gs-pre">{{ $commandOutput }}</pre>
        </div>
    @endif
</x-filament-panels::page>