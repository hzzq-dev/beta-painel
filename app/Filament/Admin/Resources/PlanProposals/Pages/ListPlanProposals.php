<?php

namespace App\Filament\Admin\Resources\PlanProposals\Pages;

use App\Filament\Admin\Resources\PlanProposals\PlanProposalResource;
use App\Models\PlanProposal;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPlanProposals extends ListRecords
{
    protected static string $resource = PlanProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_portal_planning')
                ->label('Abrir Montador de Propostas')
                ->icon('heroicon-o-presentation-chart-bar')
                ->color('primary')
                ->url(fn () => route('portal.planning.index'))
                ->openUrlInNewTab(),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending_review';
    }

    public function getTabs(): array
    {
        $pendingCount = PlanProposal::where('planning_review_status', 'pending_review')->count();
        $directCount = PlanProposal::where('planning_review_status', 'direct')->count();
        $reviewedCount = PlanProposal::whereIn('planning_review_status', ['approved_by_planning', 'returned_to_executive'])->count();

        return [
            'pending_review' => Tab::make('Esperando Aprovação')
                ->icon('heroicon-o-clock')
                ->badge($pendingCount > 0 ? $pendingCount : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('planning_review_status', 'pending_review')),

            'direct' => Tab::make('Feitas Direto (Sem Planejamento)')
                ->icon('heroicon-o-bolt')
                ->badge($directCount > 0 ? $directCount : null)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('planning_review_status', 'direct')),

            'reviewed' => Tab::make('Aprovadas / Devolvidas')
                ->icon('heroicon-o-check-circle')
                ->badge($reviewedCount > 0 ? $reviewedCount : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('planning_review_status', ['approved_by_planning', 'returned_to_executive'])),

            'all' => Tab::make('Todas')
                ->icon('heroicon-o-squares-2x2'),
        ];
    }
}