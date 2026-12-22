<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Resources\ExecutiveTargets\ExecutiveTargetResource;
use App\Models\InvoicingType;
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

    public int|string|null $year = null;

    public int|string|null $month = 0;

    public string $groupName = '';

    public string $billingType = 'all';

    public string $invoicingType = 'all';

    public function mount(): void
    {
        $this->year = (int) request()->query('year', now()->year);
        $this->month = (int) request()->query('month', 0);
        $this->groupName = (string) request()->query('group_name', '');
        $this->billingType = (string) request()->query('billing_type', 'all');
        $this->invoicingType = (string) request()->query('invoicing_type', 'all');
    }


    public function resolvedYear(): int
    {
        $y = is_numeric($this->year) ? (int) $this->year : 0;

        return ($y >= 2000 && $y <= 2100) ? $y : (int) now()->year;
    }

    public function resolvedMonth(): int
    {
        $m = is_numeric($this->month) ? (int) $this->month : 0;

        return ($m >= 0 && $m <= 12) ? $m : 0;
    }

    public function getCanSeeCommercialProperty(): bool
    {
        $u = auth()->user();

        return $u && method_exists($u, 'canAccessCommercial') && $u->canAccessCommercial();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('planning_products')
                ->label('Produtos & Aproveitamentos')
                ->icon('heroicon-o-sparkles')
                ->color('warning')
                ->visible(fn (): bool => (bool) (auth()->user()?->canAccessPlanning() ?? false))
                ->url(fn (): string => \App\Filament\Admin\Resources\PlanProducts\PlanProductResource::getUrl('index')),
            Action::make('targets')
                ->visible(fn (): bool => $this->canSeeCommercial)
                ->label('Metas Mensais')
                ->icon('heroicon-o-chart-bar')
                ->color('gray')
                ->url(fn (): string => ExecutiveTargetResource::getUrl('index')),
            Action::make('report')
                ->visible(fn (): bool => $this->canSeeCommercial)
                ->label('Relatório Financeiro')
                ->icon('heroicon-o-presentation-chart-line')
                ->color('primary')
                ->url(fn (): string => CommercialReportPage::getUrl([
                    'year' => $this->resolvedYear(),
                    'month' => $this->resolvedMonth() > 0 ? $this->resolvedMonth() : now()->month,
                    'invoicing_type' => $this->invoicingType,
                ])),
        ];
    }

    public function selectMonth(int $m): void
    {
        $this->month = $this->resolvedMonth() === $m ? 0 : $m;
    }

    public function getDashboardDataProperty(): array
    {
        return app(DashboardReportService::class)->build(
            $this->resolvedYear(),
            $this->resolvedMonth(),
            $this->groupName,
            $this->billingType,
            $this->invoicingType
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
            'invoicing_types' => InvoicingType::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }
}