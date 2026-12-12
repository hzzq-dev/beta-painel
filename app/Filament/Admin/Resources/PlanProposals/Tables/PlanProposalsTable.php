<?php

namespace App\Filament\Admin\Resources\PlanProposals\Tables;

use App\Models\PlanProposal;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PlanProposalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['executive', 'creator', 'client', 'products.vehicle']))
            ->columns([
                TextColumn::make('proposal_number')
                    ->label('Proposta')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PlanProposal $r): string => $r->title . ($r->campaign_name ? " • {$r->campaign_name}" : '')),

                TextColumn::make('client_name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->description(fn (PlanProposal $r): ?string => $r->agency_name ? "Agência: {$r->agency_name}" : null),

                TextColumn::make('executive.name')
                    ->label('Executivo')
                    ->sortable()
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('vehicles_summary')
                    ->label('Emissoras / Itens')
                    ->state(function (PlanProposal $r): string {
                        $veiculos = $r->products
                            ->map(fn ($p) => $p->vehicle?->sigla ?: $p->vehicle?->name)
                            ->filter()
                            ->unique()
                            ->implode(', ');
                        $qtd = $r->products->count();
                        return ($veiculos ?: '—') . " ({$qtd} " . ($qtd === 1 ? 'item' : 'itens') . ')';
                    })
                    ->wrap(),

                TextColumn::make('net_total')
                    ->label('Valor Líquido')
                    ->money('BRL')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('planning_review_status')
                    ->label('Fluxo Planejamento')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => PlanProposal::planningReviewStatusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'pending_review' => 'warning',
                        'approved_by_planning' => 'success',
                        'returned_to_executive' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('pptx_badge')
                    ->label('PPTX')
                    ->badge()
                    ->state(function (PlanProposal $r): string {
                        if ($r->hasRevisedPptx()) {
                            return 'Revisado (Upload)';
                        }
                        if ($r->pptx_downloaded_count > 0) {
                            return "Baixado ({$r->pptx_downloaded_count}x)";
                        }
                        return 'Gerado';
                    })
                    ->color(fn (PlanProposal $r): string => $r->hasRevisedPptx() ? 'info' : ($r->pptx_downloaded_count > 0 ? 'success' : 'gray')),

                TextColumn::make('updated_at')
                    ->label('Atualizada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('executive_id')
                    ->label('Executivo')
                    ->relationship('executive', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('review')
                    ->label('Revisar / PPTX')
                    ->icon('heroicon-o-check-badge')
                    ->color('warning')
                    ->modalHeading(fn (PlanProposal $r): string => "Revisão da Proposta {$r->proposal_number}")
                    ->modalWidth('xl')
                    ->fillForm(fn (PlanProposal $r): array => [
                        'planning_review_status' => $r->planning_review_status === 'pending_review'
                            ? 'approved_by_planning'
                            : $r->planning_review_status,
                        'planning_feedback_notes' => $r->planning_feedback_notes,
                        'revised_pptx_path' => $r->revised_pptx_path,
                    ])
                    ->schema([
                        Placeholder::make('exec_notes_view')
                            ->label('Recado / Solicitação do Executivo')
                            ->content(fn (PlanProposal $r): string => $r->executive_request_notes ?: 'Nenhum recado informado pelo executivo.'),
                        Select::make('planning_review_status')
                            ->label('Decisão do Planejamento')
                            ->options([
                                'approved_by_planning' => 'Aprovar e Liberar para o Executivo',
                                'returned_to_executive' => 'Devolver com Observações (Pedir Ajuste)',
                                'pending_review' => 'Manter em Esperando Aprovação',
                            ])
                            ->required(),
                        Textarea::make('planning_feedback_notes')
                            ->label('Observações / Orientações para o Executivo')
                            ->rows(3)
                            ->placeholder('Ex: Ajustei o layout no PowerPoint e subi o arquivo final abaixo.'),
                        FileUpload::make('revised_pptx_path')
                            ->label('Subir PPTX Editado (opcional — substitui o arquivo baixado pelo executivo)')
                            ->disk('public')
                            ->directory('planning/revised-pptx')
                            ->preserveFilenames()
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                'application/vnd.ms-powerpoint',
                                '.pptx',
                            ])
                            ->downloadable(),
                    ])
                    ->action(function (PlanProposal $record, array $data): void {
                        $update = [
                            'planning_review_status' => $data['planning_review_status'],
                            'planning_feedback_notes' => $data['planning_feedback_notes'] ?? null,
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                        ];

                        if (! empty($data['revised_pptx_path'])) {
                            $update['revised_pptx_path'] = $data['revised_pptx_path'];
                            $update['revised_pptx_original_name'] = basename((string) $data['revised_pptx_path']);
                            $update['revised_pptx_uploaded_at'] = now();
                        }

                        $record->update($update);

                        Notification::make()
                            ->title("Proposta {$record->proposal_number} atualizada!")
                            ->success()
                            ->send();
                    }),

                Action::make('open_builder')
                    ->label('Montador')
                    ->icon('heroicon-o-presentation-chart-bar')
                    ->color('gray')
                    ->url(fn (PlanProposal $r): string => route('portal.planning.index', ['proposta' => $r->id]))
                    ->openUrlInNewTab(),

                Action::make('download_pptx')
                    ->label(fn (PlanProposal $r): string => $r->hasRevisedPptx() ? 'PPTX Final' : 'Baixar PPTX')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (PlanProposal $r): string => route('portal.planning.pptx', ['proposal' => $r->id]))
                    ->openUrlInNewTab(),

                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ]);
    }
}