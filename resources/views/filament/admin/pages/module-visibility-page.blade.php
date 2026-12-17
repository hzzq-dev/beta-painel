<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div style="margin-top: 24px; display: flex; align-items: center; justify-content: flex-start; gap: 12px;">
            <x-filament::button type="submit" icon="heroicon-o-check" size="lg">
                Salvar Visibilidade de Módulos e Menus
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
