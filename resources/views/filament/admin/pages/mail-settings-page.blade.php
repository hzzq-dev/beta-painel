<x-filament-panels::page>
    @if ($testStatus === 'success')
        <x-filament::section>
            <div style="display:flex; align-items:center; gap:10px; font-size:13px; font-weight:600; color:#059669;">
                <x-filament::badge color="success">Teste OK</x-filament::badge>
                <span>{{ $testFeedback }}</span>
            </div>
        </x-filament::section>
    @elseif ($testStatus === 'error')
        <x-filament::section>
            <div style="display:flex; align-items:center; gap:10px; font-size:13px; font-weight:600; color:#dc2626; word-break:break-word;">
                <x-filament::badge color="danger">Erro SMTP</x-filament::badge>
                <span>{{ $testFeedback }}</span>
            </div>
        </x-filament::section>
    @endif

    <form wire:submit="save" style="display:flex; flex-direction:column; gap:1.5rem;">
        {{ $this->form }}

        <div style="display:flex; justify-content:flex-end;">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Salvar Configurações
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
