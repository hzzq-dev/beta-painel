<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class PlanVisualStudio extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'Estúdio Visual 16:9';

    protected static ?string $title = 'Estúdio Visual de Lâminas (16:9)';

    protected static ?string $navigationGroup = 'Planejamento';

    protected static ?string $slug = 'estudio-visual-16-9';

    protected static string $view = 'filament.pages.plan-visual-studio';

    public function mount(): void
    {
        $this->redirect('/planejamento/estudio', navigate: false);
    }
}