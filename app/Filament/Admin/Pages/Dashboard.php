<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Resources\ExecutiveTargets\ExecutiveTargetResource;
use App\Models\VehicleGroup;
use App\Services\DashboardReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard Comercial';

    protected string $view = 'filament.admin.pages.dashboard';

    public int $year;

    public int $month = 0;

    public string $groupName = '';

    public string $billingType = 'all';

    public function mount(): void
    {
        $this->year = (int) request()->query('year', now()->year);
        $this->month = (int) request()->query('month', 0);
        $this->groupName = (string) request()->query('group_name', '');
        $this->billingType = (string) request()->query('billing_type', 'all');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('targets')
                ->label('Metas Mensais')
                ->icon('heroicon-o-chart-bar')
                ->color('gray')
                ->url(fn (): string => ExecutiveTargetResource::getUrl('index')),
            Action::make('report')
                ->label('Relatório Financeiro')
                ->icon('heroicon-o-presentation-chart-line')
                ->color('primary')
                ->url(fn (): string => CommercialReportPage::getUrl([
                    'year' => $this->year,
                    'month' => $this->month > 0 ? $this->month : now()->month,
                ])),
        ];
    }

    public function selectMonth(int $m): void
    {
        $this->month = $this->month === $m ? 0 : $m;
    }

    public function getDashboardDataProperty(): array
    {
        return app(DashboardReportService::class)->build(
            $this->year,
            $this->month,
            $this->groupName,
            $this->billingType
        );
    }

    public function getFilterOptionsProperty(): array
    {
        return [
            'months' => [
                0 => 'Ano Completo (Acumulado)',
                1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
            ],
            'groups' => VehicleGroup::where('is_active', true)->orderBy('name')->pluck('name', 'name')->all(),
        ];
    }
}
