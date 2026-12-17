<?php

namespace App\Filament\Admin\Pages;

use App\Models\ModuleSetting;
use App\Services\HrReportService;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class HrReportsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Gestão de Pessoas';

    protected static ?string $navigationLabel = 'Relatórios RH';

    protected static ?string $title = 'Relatórios de Gestão de Pessoas';

    protected static ?string $slug = 'relatorios-rh';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.admin.pages.hr-reports';

    public string $activeTab = 'schedules';

    public ?string $companyId = '';

    public ?string $unitCode = '';

    public ?string $team = '';

    public string $search = '';

    public bool $onlyOpen = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return ModuleSetting::isEnabled('admin_hr', true) && $user->hasPermission('admin_hr');
    }

    public function getFilters(): array
    {
        return [
            'company_id' => $this->companyId ?: null,
            'unit_code' => $this->unitCode ?: null,
            'team' => $this->team ?: null,
            'search' => trim($this->search) !== '' ? trim($this->search) : null,
            'only_open' => $this->onlyOpen,
        ];
    }

    public function getQueryStringSuffix(): string
    {
        $params = array_filter([
            'company_id' => $this->companyId ?: null,
            'unit_code' => $this->unitCode ?: null,
            'team' => $this->team ?: null,
            'search' => trim($this->search) !== '' ? trim($this->search) : null,
            'only_open' => $this->onlyOpen ? '1' : null,
        ], fn ($v) => $v !== null && $v !== '');

        return $params !== [] ? ('?' . http_build_query($params)) : '';
    }

    public function clearFilters(): void
    {
        $this->companyId = '';
        $this->unitCode = '';
        $this->team = '';
        $this->search = '';
        $this->onlyOpen = false;
    }

    protected function getViewData(): array
    {
        $service = app(HrReportService::class);
        $filters = $this->getFilters();

        return [
            'options' => $service->filterOptions(),
            'schedulesReport' => $service->buildSchedulesReport($filters),
            'vacationsReport' => $service->buildVacationsReport($filters),
            'qs' => $this->getQueryStringSuffix(),
        ];
    }
}
