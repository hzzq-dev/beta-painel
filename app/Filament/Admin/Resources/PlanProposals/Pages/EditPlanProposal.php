<?php

namespace App\Filament\Admin\Resources\PlanProposals\Pages;

use App\Filament\Admin\Resources\PlanProposals\PlanProposalResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanProposal extends EditRecord
{
    protected static string $resource = PlanProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_builder')
                ->label('Abrir no Montador')
                ->icon('heroicon-o-presentation-chart-bar')
                ->color('warning')
                ->url(fn () => route('portal.planning.index', ['proposta' => $this->record->id]))
                ->openUrlInNewTab(),
            Action::make('download_system_pptx')
                ->label('Baixar PPTX do Sistema')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(fn () => route('portal.planning.pptx', ['proposal' => $this->record->id, 'source' => 'system']))
                ->openUrlInNewTab(),
            DeleteAction::make()->label('Excluir'),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (in_array($data['planning_review_status'] ?? null, ['approved_by_planning', 'returned_to_executive'], true)) {
            $data['reviewed_by'] = auth()->id();
            $data['reviewed_at'] = now();
        }
        if (! empty($data['revised_pptx_path']) && $data['revised_pptx_path'] !== $this->record->revised_pptx_path) {
            $data['revised_pptx_original_name'] = basename((string) $data['revised_pptx_path']);
            $data['revised_pptx_uploaded_at'] = now();
        }

        return $data;
    }
}