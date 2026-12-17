<?php

namespace App\Filament\Admin\Resources\AccessProfiles;

use App\Filament\Admin\Resources\AccessProfiles\Pages\CreateAccessProfile;
use App\Filament\Admin\Resources\AccessProfiles\Pages\EditAccessProfile;
use App\Filament\Admin\Resources\AccessProfiles\Pages\ListAccessProfiles;
use App\Models\AccessProfile;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class AccessProfileResource extends Resource
{
    protected static ?string $model = AccessProfile::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $modelLabel = 'Perfil de Acesso';

    protected static ?string $pluralModelLabel = 'Perfis de Acesso';

    protected static ?string $navigationLabel = 'Perfis de Acesso';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação do Perfil')
                    ->description('Somente o Super Admin pode criar, editar ou excluir perfis e escolher quais módulos cada perfil acessa.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome do Perfil')
                            ->placeholder('Ex: Diretoria Rádio, Financeiro, RH Filial, Executivo Digital')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, Set $set, ?string $state): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state, '_'));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Código Interno (slug)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(60)
                            ->disabled(fn (?AccessProfile $record): bool => $record !== null)
                            ->dehydrated()
                            ->helperText('Gerado automaticamente na criação; mantido fixo depois para preservar vínculos dos usuários.'),
                        TextInput::make('description')
                            ->label('Descrição Resumida')
                            ->placeholder('Explica em uma linha para quem serve este perfil.')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('badge_color')
                            ->label('Cor da Etiqueta')
                            ->options(AccessProfile::badgeColorOptions())
                            ->default('info')
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('Ordem na Lista')
                            ->numeric()
                            ->default(10)
                            ->minValue(1),
                        Toggle::make('is_active')
                            ->label('Perfil Ativo')
                            ->default(true)
                            ->disabled(fn (?AccessProfile $record): bool => (bool) ($record?->is_system))
                            ->inline(false),
                        Toggle::make('is_super_admin')
                            ->label('Super Admin (Acesso Total Irrestrito)')
                            ->helperText('Libera todas as telas do sistema, inclusive Perfis de Acesso, Módulos & Logo e Configurações de E-mail.')
                            ->default(false)
                            ->live()
                            ->disabled(fn (?AccessProfile $record): bool => (bool) ($record?->is_system))
                            ->inline(false),
                    ]),

                Section::make('1. Módulos do Portal (Barra Superior)')
                    ->description('Selecione quais telas do Portal ficam visíveis e acessíveis para quem tiver este perfil.')
                    ->columns(3)
                    ->visible(fn (Get $get): bool => ! (bool) $get('is_super_admin'))
                    ->schema([
                        Toggle::make('permissions.portal_pi')
                            ->label('PI (Inclusão / Criação)')
                            ->helperText('Editor de PI, histórico e PDF.')
                            ->inline(false),
                        Toggle::make('permissions.portal_planning')
                            ->label('Planejamento & Propostas')
                            ->helperText('Módulo /planejamento e geração de PPTX.')
                            ->inline(false),
                        Toggle::make('permissions.portal_allocations')
                            ->label('Gestão de Rateio')
                            ->helperText('Módulo /rateios, Excel e Memorando.')
                            ->inline(false),
                        Toggle::make('permissions.portal_crm')
                            ->label('CRM Comercial')
                            ->helperText('Módulo /crm (diário, retornos e relatórios).')
                            ->inline(false),
                        Toggle::make('permissions.portal_finance')
                            ->label('Meu Financeiro')
                            ->helperText('Aba financeira / comissões no Portal.')
                            ->inline(false),
                    ]),

                Section::make('2. Painel Administrativo (/admin)')
                    ->description('Ative o acesso ao /admin e marque exatamente quais grupos/telas este perfil poderá gerenciar.')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => ! (bool) $get('is_super_admin'))
                    ->schema([
                        Toggle::make('permissions.admin_panel')
                            ->label('Pode acessar o Painel Admin (/admin)')
                            ->helperText('Chave principal para exibir o botão Admin e liberar login no /admin.')
                            ->live()
                            ->inline(false)
                            ->columnSpanFull(),
                        Toggle::make('permissions.admin_commercial')
                            ->label('Comercial (PIs, Metas e Relatório Comercial)')
                            ->visible(fn (Get $get): bool => (bool) $get('permissions.admin_panel'))
                            ->inline(false),
                        Toggle::make('permissions.admin_price_tables')
                            ->label('Tabelas de Preços')
                            ->visible(fn (Get $get): bool => (bool) $get('permissions.admin_panel'))
                            ->inline(false),
                        Toggle::make('permissions.admin_planning')
                            ->label('Planejamento Admin (Propostas, Produtos e Fontes PPTX)')
                            ->visible(fn (Get $get): bool => (bool) $get('permissions.admin_panel'))
                            ->inline(false),
                        Toggle::make('permissions.admin_crm')
                            ->label('CRM Admin (Atividades, Worklogs e Auxiliares)')
                            ->visible(fn (Get $get): bool => (bool) $get('permissions.admin_panel'))
                            ->inline(false),
                        Toggle::make('permissions.admin_cadastros')
                            ->label('Cadastros (Clientes, Agências, Veículos, Formatos e Faturamento)')
                            ->visible(fn (Get $get): bool => (bool) $get('permissions.admin_panel'))
                            ->inline(false),
                        Toggle::make('permissions.admin_hr')
                            ->label('Gestão de Pessoas (Empresas/Razões Sociais e Férias/Ausências)')
                            ->visible(fn (Get $get): bool => (bool) $get('permissions.admin_panel'))
                            ->inline(false),
                        Toggle::make('permissions.admin_users')
                            ->label('Usuários (Visualizar e Gerenciar Cadastros/Fichas)')
                            ->visible(fn (Get $get): bool => (bool) $get('permissions.admin_panel'))
                            ->inline(false),
                    ]),

                Section::make('3. Escopo de Dados & Equipe')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => ! (bool) $get('is_super_admin'))
                    ->schema([
                        Toggle::make('permissions.manager_scope')
                            ->label('Visão de Gerência / Equipe')
                            ->helperText('Permite visualizar PIs, relatórios e registros de outros executivos/equipe em vez de apenas os próprios.')
                            ->inline(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Perfil')
                    ->badge()
                    ->color(fn (AccessProfile $record): string => $record->badge_color ?: 'info')
                    ->description(fn (AccessProfile $record): ?string => $record->description ?: null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('modules_summary')
                    ->label('Partes do Sistema Liberadas')
                    ->state(fn (AccessProfile $record): string => implode(' • ', $record->enabledShortLabels()))
                    ->wrap(),
                TextColumn::make('users_count')
                    ->label('Usuários')
                    ->state(function (AccessProfile $record): int {
                        if ($record->slug === 'super_admin') {
                            return \App\Models\User::whereIn('role', ['super_admin', 'admin'])->count();
                        }

                        return \App\Models\User::where('role', $record->slug)->count();
                    })
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make()->label('Configurar'),
                DeleteAction::make()
                    ->label('Excluir')
                    ->visible(fn (AccessProfile $record): bool => ! $record->is_system && $record->slug !== 'super_admin'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccessProfiles::route('/'),
            'create' => CreateAccessProfile::route('/create'),
            'edit' => EditAccessProfile::route('/{record}/edit'),
        ];
    }
}
