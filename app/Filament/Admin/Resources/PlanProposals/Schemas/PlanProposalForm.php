<?php

namespace App\Filament\Admin\Resources\PlanProposals\Schemas;

use App\Models\PlanProposal;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanProposalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Revisão do Planejamento & Arquivo Final')
                ->description('Aprove, devolva com observações ou suba o PPTX retocado no PowerPoint para ficar disponível ao executivo.')
                ->columns(2)
                ->schema([
                    Select::make('planning_review_status')
                        ->label('Status no Planejamento')
                        ->options(PlanProposal::planningReviewStatusOptions())
                        ->required(),
                    Select::make('status')
                        ->label('Status Comercial')
                        ->options(PlanProposal::statusOptions())
                        ->required(),
                    Textarea::make('executive_request_notes')
                        ->label('Recado / Briefing do Executivo')
                        ->rows(3)
                        ->disabled()
                        ->columnSpanFull(),
                    Textarea::make('planning_feedback_notes')
                        ->label('Observações / Retorno do Planejamento')
                        ->rows(3)
                        ->placeholder('Ex: Ajustei o título da capa, troquei a foto da Blitz e alinhei os valores consolidados...')
                        ->columnSpanFull(),
                    FileUpload::make('revised_pptx_path')
                        ->label('Subir PPTX Revisado (substitui o download do executivo)')
                        ->disk('public')
                        ->directory('planning/revised-pptx')
                        ->preserveFilenames()
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'application/vnd.ms-powerpoint',
                            '.pptx',
                        ])
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),
                ]),

            Section::make('Dados da Proposta & Capa')
                ->columns(2)
                ->schema([
                    TextInput::make('proposal_number')->label('Nº Proposta')->disabled(),
                    TextInput::make('client_name')->label('Cliente'),
                    TextInput::make('title')->label('Título Interno')->required(),
                    TextInput::make('campaign_name')->label('Campanha'),
                    TextInput::make('cover_title')->label('Título na Capa do PPTX'),
                    TextInput::make('cover_subtitle')->label('Subtítulo na Capa do PPTX'),
                    FileUpload::make('client_logo_path')
                        ->label('Logo do Cliente (Capa)')
                        ->disk('public')
                        ->directory('planning/client-logos')
                        ->image()
                        ->columnSpanFull(),
                    Toggle::make('show_prices_on_product_slides')
                        ->label('Exibir valores nas lâminas individuais (além do quadro consolidado final)'),
                ]),
        ]);
    }
}