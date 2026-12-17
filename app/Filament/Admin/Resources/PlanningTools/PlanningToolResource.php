<?php

namespace App\Filament\Admin\Resources\PlanningTools;

use App\Filament\Admin\Resources\PlanningTools\Pages\CreatePlanningTool;
use App\Filament\Admin\Resources\PlanningTools\Pages\EditPlanningTool;
use App\Filament\Admin\Resources\PlanningTools\Pages\ListPlanningTools;
use App\Models\AccessProfile;
use App\Models\ModuleSetting;
use App\Models\PlanningTool;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class PlanningToolResource extends Resource
{
    protected static ?string $model = PlanningTool::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-plus';

    protected static string|UnitEnum|null $navigationGroup = 'Planejamento';

    protected static ?string $modelLabel = 'Opção de Planejamento';

    protected static ?string $pluralModelLabel = 'Opções / Ferramentas';

    protected static ?string $navigationLabel = 'Opções / Ferramentas';

    protected static ?string $slug = 'planning-tools';

    protected static ?int $navigationSort = 40;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return ModuleSetting::isEnabled('module_planning') && $user->hasPermission('admin_planning');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação & Exibição em /planejamento')
                    ->description('Cada opção ativa aparece como um botão na sub-barra do módulo Planejamento no Portal.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Nome do Botão / Opção')
                            ->placeholder('Ex: Mídia Kits, Briefing, Calendário Comercial, Projetos Especiais')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, Set $set, ?string $state): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state, '-'));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Endereço / Slug')
                            ->placeholder('midia-kits')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(80)
                            ->helperText('Usado na URL: /planejamento?opcao=seu-slug'),
                        TextInput::make('subtitle')
                            ->label('Descrição Curta (opcional)')
                            ->placeholder('Resumo exibido no topo da página ou no card.')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('tool_type')
                            ->label('Tipo de Opção')
                            ->options(PlanningTool::toolTypeOptions())
                            ->default('links_grid')
                            ->live()
                            ->required(),
                        TextInput::make('badge_text')
                            ->label('Etiqueta no Botão (opcional)')
                            ->placeholder('Ex: Novo, 2026, PDF')
                            ->maxLength(40),
                        TextInput::make('sort_order')
                            ->label('Ordem na Barra')
                            ->numeric()
                            ->minValue(1)
                            ->default(10),
                        Select::make('allowed_roles')
                            ->label('Perfis com Acesso (opcional)')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->options(fn (): array => collect(AccessProfile::allCached())
                                ->mapWithKeys(fn (array $p, string $slug) => [$slug => $p['name']])
                                ->all())
                            ->helperText('Deixe vazio para liberar a todos os usuários que acessam o Planejamento.'),
                        Toggle::make('is_active')
                            ->label('Ativa (Exibir no Portal)')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('is_default')
                            ->label('Abrir esta opção por padrão ao entrar em /planejamento')
                            ->helperText('Ignorado para tipo Link Externo.')
                            ->default(false)
                            ->inline(false),
                    ]),

                Section::make('Destino / Link')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => in_array((string) $get('tool_type'), ['link', 'embed'], true))
                    ->schema([
                        TextInput::make('external_url')
                            ->label(fn (Get $get): string => $get('tool_type') === 'embed'
                                ? 'URL Incorporável (Power BI, Looker, Google Forms, Canva, Slides...)'
                                : 'URL de Destino (https://...)')
                            ->url()
                            ->placeholder('https://...')
                            ->required(fn (Get $get): bool => in_array((string) $get('tool_type'), ['link', 'embed'], true))
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        Toggle::make('open_in_new_tab')
                            ->label('Abrir em nova aba')
                            ->default(true)
                            ->visible(fn (Get $get): bool => $get('tool_type') === 'link')
                            ->inline(false),
                        TextInput::make('iframe_height')
                            ->label('Altura do Painel (px)')
                            ->numeric()
                            ->minValue(350)
                            ->maxValue(1800)
                            ->default(760)
                            ->visible(fn (Get $get): bool => $get('tool_type') === 'embed'),
                    ]),

                Section::make('Arquivo / Mídia Kit')
                    ->visible(fn (Get $get): bool => $get('tool_type') === 'file')
                    ->schema([
                        FileUpload::make('file_path')
                            ->label('Arquivo (PDF, PPTX, Excel, Imagem ou ZIP — até 50 MB)')
                            ->disk('public')
                            ->directory('planning-tools')
                            ->visibility('public')
                            ->maxSize(51200)
                            ->openable()
                            ->downloadable()
                            ->required(fn (Get $get): bool => $get('tool_type') === 'file')
                            ->columnSpanFull(),
                    ]),

                Section::make('Conteúdo da Página / Introdução')
                    ->visible(fn (Get $get): bool => in_array((string) $get('tool_type'), ['page', 'links_grid', 'file', 'embed'], true))
                    ->schema([
                        RichEditor::make('body')
                            ->label(fn (Get $get): string => $get('tool_type') === 'page'
                                ? 'Conteúdo da Página'
                                : 'Texto de Introdução / Observações (opcional)')
                            ->columnSpanFull(),
                    ]),

                Section::make('Cards / Itens da Biblioteca')
                    ->description('Adicione quantos links, formulários ou arquivos quiser para aparecerem em grade dentro desta opção.')
                    ->visible(fn (Get $get): bool => $get('tool_type') === 'links_grid')
                    ->schema([
                        Repeater::make('cards')
                            ->label('Itens')
                            ->addActionLabel('Adicionar Card / Item')
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => ($state['title'] ?? null) ?: 'Novo Item')
                            ->columns(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Título do Card')
                                    ->required()
                                    ->maxLength(120),
                                TextInput::make('badge')
                                    ->label('Etiqueta (opcional)')
                                    ->placeholder('Ex: TV, Rádio, PDF, Formulário')
                                    ->maxLength(40),
                                TextInput::make('description')
                                    ->label('Descrição curta (opcional)')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('url')
                                    ->label('Link Externo (opcional)')
                                    ->placeholder('https://...')
                                    ->maxLength(1000),
                                TextInput::make('button_label')
                                    ->label('Texto do Botão')
                                    ->placeholder('Abrir')
                                    ->default('Abrir')
                                    ->maxLength(40),
                                FileUpload::make('file_path')
                                    ->label('Arquivo para Download (opcional)')
                                    ->disk('public')
                                    ->directory('planning-tools/cards')
                                    ->visibility('public')
                                    ->maxSize(51200)
                                    ->openable()
                                    ->downloadable()
                                    ->columnSpanFull(),
                                Toggle::make('new_tab')
                                    ->label('Abrir link em nova aba')
                                    ->default(true)
                                    ->inline(false),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Opção')
                    ->description(fn (PlanningTool $record): ?string => $record->subtitle ?: "/planejamento?opcao={$record->slug}")
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tool_type')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'links_grid' => 'primary',
                        'page' => 'info',
                        'file' => 'success',
                        'embed' => 'warning',
                        'link' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'links_grid' => 'Cards / Biblioteca',
                        'page' => 'Página Interna',
                        'file' => 'Arquivo',
                        'embed' => 'Incorporado',
                        'link' => 'Link Externo',
                        default => $state,
                    }),
                IconColumn::make('is_default')
                    ->label('Padrão')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('tool_type')
                    ->label('Tipo')
                    ->options(PlanningTool::toolTypeOptions()),
            ])
            ->recordActions([
                Action::make('open_portal')
                    ->label('Abrir')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (PlanningTool $record): string => $record->href(), shouldOpenInNewTab: true),
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningTools::route('/'),
            'create' => CreatePlanningTool::route('/create'),
            'edit' => EditPlanningTool::route('/{record}/edit'),
        ];
    }
}
