<?php

namespace App\Filament\Admin\Pages;

use App\Models\ModuleSetting;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class ModuleVisibilityPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Módulos, Menus & Logo';

    protected static ?string $title = 'Módulos, Menus e Identidade Visual';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.admin.pages.module-visibility-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(ModuleSetting::allFormState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identidade Visual & Logo da Rede Pampa')
                    ->description('O logo enviado aqui aparece automaticamente no cabeçalho unificado de todos os módulos do Portal e no Painel Admin.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('portal_logo_path')
                            ->label('Logo da Rede Pampa (PNG, SVG, WebP ou JPG)')
                            ->disk('public')
                            ->directory('branding')
                            ->visibility('public')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                            ->maxSize(4096)
                            ->imagePreviewHeight('70')
                            ->openable()
                            ->downloadable()
                            ->helperText('Recomendado: PNG ou SVG horizontal com fundo transparente (altura aproximada 80px a 160px).')
                            ->columnSpanFull(),
                        TextInput::make('portal_brand_name')
                            ->label('Nome da Marca (fallback se não houver logo)')
                            ->maxLength(80)
                            ->placeholder('Rede Pampa'),
                        TextInput::make('portal_brand_subtitle')
                            ->label('Subtítulo (fallback se não houver logo)')
                            ->maxLength(80)
                            ->placeholder('Portal Comercial'),
                        Toggle::make('show_logo_in_admin')
                            ->label('Exibir o logo também no Painel Admin (/admin)')
                            ->helperText('Substitui o texto da marca no topo da barra lateral do Admin pela imagem enviada.')
                            ->inline(false)
                            ->columnSpanFull(),
                    ]),

                Section::make('Aplicativo Instalável (PWA — PC / Celular)')
                    ->description('Personaliza o ícone, o nome e a tela inicial do aplicativo instalado nos computadores. Ao salvar, os ícones e o manifest.json são atualizados automaticamente.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('pwa_icon_path')
                            ->label('Ícone do Aplicativo (opcional — formato quadrado)')
                            ->disk('public')
                            ->directory('branding')
                            ->visibility('public')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                            ->maxSize(4096)
                            ->imagePreviewHeight('70')
                            ->openable()
                            ->downloadable()
                            ->helperText('Recomendado: PNG quadrado 512x512px. Se deixar vazio, usa automaticamente o Logo Principal acima.')
                            ->columnSpanFull(),
                        TextInput::make('pwa_app_name')
                            ->label('Nome Completo do Aplicativo')
                            ->maxLength(90)
                            ->placeholder('Ex: Rede Pampa — Portal Comercial')
                            ->helperText('Vazio = usa Nome da Marca + Subtítulo.'),
                        TextInput::make('pwa_short_name')
                            ->label('Nome Curto (abaixo do ícone no PC)')
                            ->maxLength(32)
                            ->placeholder('Ex: Rede Pampa')
                            ->helperText('Vazio = usa Nome da Marca.'),
                        \Filament\Forms\Components\Select::make('pwa_start_url')
                            ->label('Tela Inicial ao Abrir o App')
                            ->options([
                                '/' => 'Tela Inicial (PI / Portal)',
                                '/planejamento' => 'Planejamento',
                                '/planejamento/precificacao' => 'Planejamento → Precificação (Excel)',
                                '/rateios' => 'Gestão de Rateio',
                                '/crm' => 'CRM',
                                '/opec' => 'OPEC — Gerador de Editais',
                            ])
                            ->default('/'),
                        \Filament\Forms\Components\Select::make('pwa_icon_bg_color')
                            ->label('Cor de Fundo do Ícone')
                            ->options([
                                'auto' => 'Automático (detecta conforme o logo)',
                                '#0f172a' => 'Azul Marinho Escuro (#0f172a)',
                                '#ffffff' => 'Branco (#ffffff)',
                                '#000000' => 'Preto (#000000)',
                                '#1d4ed8' => 'Azul (#1d4ed8)',
                            ])
                            ->default('auto'),
                        TextInput::make('pwa_theme_color')
                            ->label('Cor da Barra Superior da Janela (Hex)')
                            ->maxLength(7)
                            ->placeholder('#0f172a')
                            ->default('#0f172a'),
                    ]),

                Section::make('Módulos Principais do Portal')
                    ->description('Controla os botões da barra superior unificada do Portal e o acesso aos respectivos módulos.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('module_pi')
                            ->label('PI (Inclusão / Criação)')
                            ->helperText('Exibe o menu de PI na barra superior do Portal.')
                            ->inline(false),
                        Toggle::make('module_planning')
                            ->label('Planejamento')
                            ->helperText('Exibe o módulo Planejamento (/planejamento) e seus submenus no Admin (exceto Tabelas de Preços, que tem chave própria).')
                            ->inline(false),
                        Toggle::make('portal_planning_proposal_generator')
                            ->label('Planejamento → Gerador de Propostas')
                            ->helperText('Exibe ou oculta a tela de criação/edição e lista de propostas em /planejamento (sem apagar dados salvos).')
                            ->inline(false),
                        Toggle::make('portal_planning_studio')
                            ->label('Planejamento → Estúdio Visual 16:9')
                            ->helperText('Exibe ou oculta o atalho para o Estúdio Visual 16:9 na barra do Planejamento.')
                            ->inline(false),
                        Toggle::make('portal_planning_pricing')
                            ->label('Planejamento → Precificação (Excel com Fórmulas)')
                            ->helperText('Exibe ou oculta a ferramenta de montagem de planos e exportação .xlsx com fórmulas em /planejamento/precificacao.')
                            ->inline(false),
                        Toggle::make('portal_planning_annual')
                            ->label('Planejamento → Planejamento Anual (YoY)')
                            ->helperText('Exibe o relatório comparativo ano a ano (Meta × Faturado, gráficos, tags e observações) no módulo Planejamento.')
                            ->inline(false),
                        Toggle::make('module_allocations')
                            ->label('Gestão de Rateio')
                            ->helperText('Exibe o módulo Gestão de Rateio (/rateios), planilhas Excel, Memorando e Relatório de Conferência.')
                            ->inline(false),
                        Toggle::make('module_crm')
                            ->label('CRM')
                            ->helperText('Exibe o módulo CRM (/crm) no Portal e todo o grupo CRM no painel Admin.')
                            ->inline(false),
                        Toggle::make('module_opec')
                            ->label('OPEC (Operações Comerciais)')
                            ->helperText('Exibe o menu OPEC na barra superior do Portal e libera acesso às ferramentas operacionais.')
                            ->inline(false),
                        Toggle::make('portal_opec_editais')
                            ->label('OPEC → Gerador de Editais')
                            ->helperText('Exibe ou oculta o Gerador de Editais (Jornal O Sul) dentro do módulo OPEC.')
                            ->inline(false),
                        Toggle::make('portal_opec_gam')
                            ->label('OPEC → Relatórios Ad Manager')
                            ->helperText('Exibe ou oculta o gerador de relatórios de entrega e checking do Google Ad Manager dentro do módulo OPEC.')
                            ->inline(false),
                        Toggle::make('module_finance')
                            ->label('Meu Financeiro')
                            ->helperText('Exibe o atalho Meu Financeiro na barra superior do Portal.')
                            ->inline(false),
                        Toggle::make('block_hidden_module_routes')
                            ->label('Bloquear acesso direto pela URL')
                            ->helperText('Quando ativo, redireciona automaticamente quem tentar abrir diretamente a URL de um módulo oculto.')
                            ->inline(false),
                    ]),

                Section::make('Menus do Painel Administrativo (Sidebar)')
                    ->description('Controle fino dos grupos e telas do /admin. A área "Administração" permanece sempre visível para evitar bloqueio.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('admin_price_tables')
                            ->label('Tabelas de Preços (Independente)')
                            ->helperText('Mantém Tabelas de Preços visível no Admin mesmo quando o módulo Planejamento estiver oculto.')
                            ->inline(false),
                        Toggle::make('admin_planning_proposals')
                            ->label('Planejamento → Propostas & Apresentações')
                            ->helperText('Exibe o menu de Propostas no Admin (requer o módulo Planejamento ligado).')
                            ->inline(false),
                        Toggle::make('admin_planning_products')
                            ->label('Planejamento → Produtos & Aproveitamentos')
                            ->helperText('Exibe o menu de Produtos & Aproveitamentos no Admin (requer o módulo Planejamento ligado).')
                            ->inline(false),
                        Toggle::make('admin_planning_fonts')
                            ->label('Planejamento → Fontes do PPTX')
                            ->helperText('Exibe o menu de Fontes do PPTX no Admin (requer o módulo Planejamento ligado).')
                            ->inline(false),
                        Toggle::make('admin_commercial')
                            ->label('Grupo Comercial (Admin)')
                            ->helperText('Controla PIs, Metas de Executivos e Relatório Comercial no painel Admin.')
                            ->inline(false),
                        Toggle::make('admin_hr')
                            ->label('Grupo Gestão de Pessoas (Admin)')
                            ->helperText('Exibe Empresas/Razões Sociais e Férias, Folgas & Ausências, agrupando Usuários em Gestão de Pessoas.')
                            ->inline(false),
                        Toggle::make('admin_cadastros')
                            ->label('Grupo Cadastros (Admin)')
                            ->helperText('Controla Clientes, Agências, Veículos, Formatos Comerciais e Tipos de Faturamento.')
                            ->inline(false),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        ModuleSetting::setStates($state, auth()->id());
        try { \App\Services\PwaAssetBuilder::rebuild(); } catch (\Throwable) {}

        Notification::make()
            ->title('Configurações de logo, módulos e menus salvas com sucesso.')
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }
}
