<?php

namespace App\Filament\Admin\Resources\PlanProposals;

use App\Filament\Admin\Resources\PlanProposals\Pages\EditPlanProposal;
use App\Filament\Admin\Resources\PlanProposals\Pages\ListPlanProposals;
use App\Filament\Admin\Resources\PlanProposals\Schemas\PlanProposalForm;
use App\Filament\Admin\Resources\PlanProposals\Tables\PlanProposalsTable;
use App\Models\PlanProposal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PlanProposalResource extends Resource
{
    protected static ?string $model = PlanProposal::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Planejamento';

    protected static ?string $modelLabel = 'Proposta Comercial';

    protected static ?string $pluralModelLabel = 'Propostas & Aprovações';

    protected static ?int $navigationSort = 0;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('module_planning') && \App\Models\ModuleSetting::isEnabled('admin_planning_proposals') && $user->hasPermission('admin_planning');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = PlanProposal::where('planning_review_status', 'pending_review')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return PlanProposalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanProposalsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanProposals::route('/'),
            'edit' => EditPlanProposal::route('/{record}/edit'),
        ];
    }
}