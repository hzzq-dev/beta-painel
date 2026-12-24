<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 20px;">
        @if ($hasSavedCredentials)
            <div wire:key="gam-saved-credentials" style="border-radius: 12px; border: 1px solid #a7f3d0; background: #ecfdf5; padding: 14px 18px; color: #065f46; font-size: 14px; line-height: 1.5;">
                <div style="font-weight: 600;">Credencial Service Account configurada (criptografada no banco)</div>
                <div style="margin-top: 4px; font-size: 12.5px; opacity: 0.92;">
                    Conta de serviço: <span style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 600;">{{ $savedServiceEmail }}</span>
                    @if ($savedNetworkName)
                        &nbsp;&bull;&nbsp; Rede validada: <strong>{{ $savedNetworkName }}</strong>
                    @endif
                </div>
            </div>
        @endif

        @if ($testFeedback !== '')
            @php
                $isOk = $testStatus === 'ok';
                $alertStyle = $isOk
                    ? 'border-radius: 12px; border: 1px solid #6ee7b7; background: #ecfdf5; padding: 14px 18px; color: #065f46; font-size: 14px; line-height: 1.5;'
                    : 'border-radius: 12px; border: 1px solid #fda4af; background: #fff1f2; padding: 14px 18px; color: #9f1239; font-size: 14px; line-height: 1.5;';
            @endphp
            <div wire:key="gam-test-feedback-{{ $testStatus }}" style="{{ $alertStyle }}">
                <div style="font-weight: 600;">{{ $isOk ? 'Último teste: OK' : 'Último teste: Erro' }}</div>
                <div style="margin-top: 4px; font-size: 13px;">{{ $testFeedback }}</div>
            </div>
        @endif

        <form wire:submit="save">
            {{ $this->form }}

            <div style="margin-top: 20px; display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
                <x-filament::button type="submit" icon="heroicon-o-check">
                    Salvar Configurações
                </x-filament::button>

                <x-filament::button type="button" color="gray" icon="heroicon-o-signal" wire:click="testConnection" wire:loading.attr="disabled">
                    Testar Conexão com Ad Manager
                </x-filament::button>
            </div>
        </form>

        <x-filament::section wire:key="gam-checklist-section">
            <x-slot name="heading">
                Checklist rápido para liberar a API no Google
            </x-slot>

            <ol style="margin: 0; padding-left: 20px; list-style: decimal; display: flex; flex-direction: column; gap: 6px; font-size: 13px; line-height: 1.6;">
                <li>No <strong>Google Cloud Console</strong>, ative a biblioteca <strong>Google Ad Manager API</strong> (REST v1).</li>
                <li>Crie uma <strong>Conta de Serviço (Service Account)</strong>, gere uma chave no formato <strong>JSON</strong> e cole o conteúdo no campo acima.</li>
                <li>No <strong>Google Ad Manager</strong>, acesse <em>Administrador → Configurações globais → Acesso à API</em> e habilite o acesso à API.</li>
                <li>Ainda no GAM, vá em <em>Administrador → Acesso e autorização → Usuários / Contas de serviço</em> e adicione o e-mail da Service Account com perfil de <strong>Somente leitura / Relatórios (ou Administrador)</strong>.</li>
                <li>Salve acima e clique em <strong>Testar Conexão com Ad Manager</strong>.</li>
            </ol>
        </x-filament::section>
    </div>
</x-filament-panels::page>
