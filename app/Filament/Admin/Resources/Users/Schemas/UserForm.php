<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Models\AccessProfile;
use App\Models\Company;
use App\Models\User;
use App\Models\UserDocument;
use App\Models\Vehicle;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Ficha do Usuário')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Dados Pessoais & Contato')
                            ->icon('heroicon-o-identification')
                            ->schema([
                                Section::make('Identificação')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('registration_number')
                                            ->label('Matrícula')
                                            ->placeholder('Ex: 40119, 60408')
                                            ->maxLength(30),
                                        TextInput::make('name')
                                            ->label('Nome Completo')
                                            ->required()
                                            ->maxLength(255),
                                        FileUpload::make('avatar_path')
                                            ->label('Foto')
                                            ->image()
                                            ->avatar()
                                            ->disk('public')
                                            ->directory('hr/avatars')
                                            ->visibility('public')
                                            ->maxSize(3072),
                                        TextInput::make('cpf')
                                            ->label('CPF')
                                            ->placeholder('000.000.000-00')
                                            ->maxLength(20),
                                        TextInput::make('rg')
                                            ->label('RG')
                                            ->maxLength(30),
                                        DatePicker::make('birth_date')
                                            ->label('Data de Nascimento')
                                            ->displayFormat('d/m/Y'),
                                    ]),

                                Section::make('Contato & Endereço')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('phone')
                                            ->label('Telefone / WhatsApp')
                                            ->placeholder('(51) 99999-9999')
                                            ->maxLength(30),
                                        TextInput::make('personal_email')
                                            ->label('E-mail Pessoal')
                                            ->email()
                                            ->maxLength(255)
                                            ->columnSpan(2),
                                        TextInput::make('address')
                                            ->label('Endereço Completo')
                                            ->maxLength(255)
                                            ->columnSpan(2),
                                        TextInput::make('city')
                                            ->label('Cidade')
                                            ->placeholder('Porto Alegre')
                                            ->maxLength(120),
                                        TextInput::make('state')
                                            ->label('UF')
                                            ->placeholder('RS')
                                            ->maxLength(2),
                                        TextInput::make('emergency_contact_name')
                                            ->label('Contato de Emergência (Nome)')
                                            ->maxLength(150),
                                        TextInput::make('emergency_contact_phone')
                                            ->label('Contato de Emergência (Telefone)')
                                            ->maxLength(30),
                                    ]),
                            ]),

                        Tab::make('Vínculo, Razão Social & Lotação')
                            ->icon('heroicon-o-building-office-2')
                            ->schema([
                                Section::make('Empresa, Veículo e Cargo')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('company_id')
                                            ->label('Empresa / Razão Social')
                                            ->relationship('company', 'legal_name')
                                            ->getOptionLabelFromRecordUsing(fn (Company $c): string => $c->display_name)
                                            ->searchable(['legal_name', 'trade_name', 'cnpj'])
                                            ->preload()
                                            ->placeholder('Selecione a razão social (Rádio, TV, Jornal, Internet...)')
                                            ->createOptionForm([
                                                TextInput::make('legal_name')
                                                    ->label('Razão Social')
                                                    ->required()
                                                    ->maxLength(255),
                                                TextInput::make('trade_name')
                                                    ->label('Nome Fantasia')
                                                    ->maxLength(255),
                                                TextInput::make('cnpj')
                                                    ->label('CNPJ')
                                                    ->placeholder('00.000.000/0000-00')
                                                    ->maxLength(30),
                                                Select::make('segment')
                                                    ->label('Segmento / Ramo')
                                                    ->options(Company::segmentOptions())
                                                    ->default('radio')
                                                    ->required(),
                                            ])
                                            ->helperText('Razão social onde o colaborador está registrado/contratado.'),
                                        Select::make('vehicle_id')
                                            ->label('Veículo / Emissora Principal')
                                            ->options(fn (): array => Vehicle::query()->orderBy('name')->pluck('name', 'id')->all())
                                            ->searchable()
                                            ->preload()
                                            ->placeholder('Opcional (ex: TV Pampa, Rádio Grenal, Jornal O Sul...)'),
                                        TextInput::make('job_title')
                                            ->label('Cargo / Função')
                                            ->placeholder('Ex: Executivo de Contas, Produtor, Editor, Operador de Áudio')
                                            ->maxLength(150),
                                        TextInput::make('department')
                                            ->label('Departamento / Setor')
                                            ->placeholder('Ex: Comercial, Jornalismo, Engenharia, Administrativo, RH')
                                            ->maxLength(120),
                                        Select::make('manager_id')
                                            ->label('Gestor Direto / Gerente Responsável')
                                            ->placeholder('Sem gestor vinculado')
                                            ->options(function (?User $record): array {
                                                return User::query()
                                                    ->when($record?->id, fn ($q, $id) => $q->where('id', '!=', $id))
                                                    ->orderBy('name')
                                                    ->pluck('name', 'id')
                                                    ->all();
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->helperText('Também é usado na hierarquia comercial e meta de equipe.'),
                                        Select::make('contract_type')
                                            ->label('Regime de Contratação')
                                            ->options(User::contractTypeOptions())
                                            ->default('clt')
                                            ->placeholder('Selecione o regime'),
                                    ]),

                                Section::make('Escala & Carga Horária (Quadro de Horários)')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('work_team')
                                            ->label('Equipe / Título da Escala')
                                            ->placeholder('Ex: COMERCIAL (NOVA ESCALA), PLANEJAMENTO, COMERCIAL TV (NOVA ESCALA)')
                                            ->datalist([
                                                'COMERCIAL (NOVA ESCALA)',
                                                'PLANEJAMENTO',
                                                'COMERCIAL TV (NOVA ESCALA)',
                                                'JORNALISMO',
                                                'PROGRAMAÇÃO / LOCUÇÃO',
                                                'ADMINISTRATIVO / RH',
                                            ])
                                            ->maxLength(150)
                                            ->columnSpan(2),
                                        TextInput::make('work_schedule_type')
                                            ->label('Escala')
                                            ->placeholder('Ex: 5X2, 6X1, 12X36')
                                            ->default('5X2')
                                            ->maxLength(30),
                                        TextInput::make('work_hours')
                                            ->label('Horários')
                                            ->placeholder('Ex: 08:30 - 12:00 - 13:06 - 18:00')
                                            ->maxLength(120)
                                            ->columnSpan(3),
                                        TextInput::make('daily_hours')
                                            ->label('Carga Horária Diária')
                                            ->placeholder('08:24')
                                            ->default('08:24')
                                            ->maxLength(15),
                                        TextInput::make('weekly_hours')
                                            ->label('Carga Horária Semanal')
                                            ->placeholder('42')
                                            ->default('42')
                                            ->maxLength(15),
                                        TextInput::make('monthly_hours')
                                            ->label('Carga Horária Mensal')
                                            ->placeholder('210')
                                            ->default('210')
                                            ->maxLength(15),
                                    ]),

                                Section::make('Admissão, Status Funcional & Observações')
                                    ->columns(3)
                                    ->schema([
                                        Select::make('employment_status')
                                            ->label('Status Funcional')
                                            ->options(User::employmentStatusOptions())
                                            ->default('active')
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                                if ($state === 'terminated') {
                                                    $set('is_active', false);
                                                }
                                            })
                                            ->required(),
                                        DatePicker::make('admission_date')
                                            ->label('Data de Admissão')
                                            ->displayFormat('d/m/Y'),
                                        DatePicker::make('termination_date')
                                            ->label('Data de Desligamento')
                                            ->displayFormat('d/m/Y')
                                            ->visible(fn (Get $get): bool => $get('employment_status') === 'terminated' || filled($get('termination_date'))),
                                        Textarea::make('hr_notes')
                                            ->label('Observações de RH / Histórico')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Acesso ao Sistema & Perfil')
                            ->icon('heroicon-o-key')
                            ->schema([
                                Section::make('Credenciais & Perfil')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('is_active')
                                            ->label('Acesso ao Sistema Ativo (Login liberado)')
                                            ->helperText('Desmarque para cadastrar colaboradores que não precisam fazer login no Portal ou Admin.')
                                            ->default(true)
                                            ->live()
                                            ->inline(false),
                                        Select::make('role')
                                            ->label('Perfil de Acesso')
                                            ->options(function (): array {
                                                $auth = auth()->user();
                                                $isSuper = $auth && method_exists($auth, 'isSuperAdmin') && $auth->isSuperAdmin();

                                                return AccessProfile::optionsForSelect($isSuper);
                                            })
                                            ->formatStateUsing(fn (?string $state): ?string => $state === 'admin' ? 'super_admin' : $state)
                                            ->default('executive')
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                                $prof = AccessProfile::findCachedBySlug($state);
                                                if ($prof) {
                                                    $perms = $prof['permissions'] ?? [];
                                                    $hasAnyAccess = ! empty($prof['is_super_admin'])
                                                        || count(array_filter($perms, fn ($v) => (bool) $v)) > 0;
                                                    $set('is_active', $hasAnyAccess);
                                                }
                                            })
                                            ->helperText('Os perfis e seus módulos são configurados pelo Super Admin em Administração → Perfis de Acesso.')
                                            ->required(),
                                        TextInput::make('email')
                                            ->label('E-mail Corporativo (Login)')
                                            ->email()
                                            ->required(fn (Get $get): bool => (bool) $get('is_active'))
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255)
                                            ->helperText('Obrigatório se o acesso ao sistema estiver ativo.'),
                                        TextInput::make('password')
                                            ->label('Senha')
                                            ->password()
                                            ->revealable()
                                            ->dehydrated(fn (?string $state): bool => filled($state))
                                            ->required(fn (string $operation, Get $get): bool => $operation === 'create' && (bool) $get('is_active'))
                                            ->helperText('Na edição (ou para colaborador sem acesso), deixe em branco.'),
                                    ]),

                                Section::make('O que este Perfil libera')
                                    ->description(fn (Get $get): string => AccessProfile::describeSlugPermissions((string) $get('role')))
                                    ->schema([
                                        Toggle::make('use_custom_permissions')
                                            ->label('Sobrescrever permissões individualmente para este usuário (Exceção)')
                                            ->helperText('Deixe desligado para seguir automaticamente tudo o que estiver configurado no Perfil de Acesso acima.')
                                            ->default(false)
                                            ->live()
                                            ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                                            ->afterStateUpdated(function (Get $get, Set $set, bool $state): void {
                                                if ($state && empty($get('custom_permissions'))) {
                                                    $prof = AccessProfile::findCachedBySlug((string) $get('role'));
                                                    if ($prof && is_array($prof['permissions'] ?? null)) {
                                                        $set('custom_permissions', $prof['permissions']);
                                                    }
                                                }
                                            })
                                            ->inline(false),
                                    ]),

                                Section::make('Permissões Individuais (Exceção — Somente Super Admin)')
                                    ->columns(3)
                                    ->visible(fn (Get $get): bool => (auth()->user()?->isSuperAdmin() ?? false) && (bool) $get('use_custom_permissions'))
                                    ->schema([
                                        Toggle::make('custom_permissions.portal_pi')->label('Portal: PI')->inline(false),
                                        Toggle::make('custom_permissions.portal_planning')->label('Portal: Planejamento')->inline(false),
                                        Toggle::make('custom_permissions.portal_allocations')->label('Portal: Gestão de Rateio')->inline(false),
                                        Toggle::make('custom_permissions.portal_crm')->label('Portal: CRM')->inline(false),
                                        Toggle::make('custom_permissions.portal_finance')->label('Portal: Meu Financeiro')->inline(false),
                                        Toggle::make('custom_permissions.admin_panel')->label('Admin: Acessar /admin')->inline(false),
                                        Toggle::make('custom_permissions.admin_commercial')->label('Admin: Comercial')->inline(false),
                                        Toggle::make('custom_permissions.admin_price_tables')->label('Admin: Tabelas de Preços')->inline(false),
                                        Toggle::make('custom_permissions.admin_planning')->label('Admin: Planejamento')->inline(false),
                                        Toggle::make('custom_permissions.admin_crm')->label('Admin: CRM')->inline(false),
                                        Toggle::make('custom_permissions.admin_cadastros')->label('Admin: Cadastros')->inline(false),
                                        Toggle::make('custom_permissions.admin_hr')->label('Admin: Gestão de Pessoas')->inline(false),
                                        Toggle::make('custom_permissions.admin_users')->label('Admin: Usuários')->inline(false),
                                        Toggle::make('custom_permissions.manager_scope')->label('Escopo: Gerência / Equipe')->inline(false),
                                    ]),

                                Section::make('Regra de Meta Comercial (Gerência)')
                                    ->visible(function (Get $get): bool {
                                        $prof = AccessProfile::findCachedBySlug((string) $get('role'));

                                        return (bool) ($prof && ($prof['is_super_admin'] || AccessProfile::arrayHasPermission($prof['permissions'] ?? [], 'manager_scope')));
                                    })
                                    ->schema([
                                        Toggle::make('require_team_goal')
                                            ->label('Só bate meta se toda a equipe bater (100%)')
                                            ->helperText('Se ativo, este gerente só atinge a meta quando 100% dos executivos vinculados (com meta no mês) baterem suas metas individuais.')
                                            ->inline(false),
                                    ]),
                            ]),

                        Tab::make('Documentos & Anexos')
                            ->icon('heroicon-o-paper-clip')
                            ->schema([
                                Repeater::make('documents')
                                    ->label('Anexos da Pasta do Colaborador')
                                    ->relationship('documents')
                                    ->addActionLabel('Adicionar Documento')
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => ($state['title'] ?? null) ?: 'Novo Documento')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('category')
                                            ->label('Tipo de Documento')
                                            ->options(UserDocument::categoryOptions())
                                            ->default('contrato')
                                            ->required(),
                                        TextInput::make('title')
                                            ->label('Título / Descrição')
                                            ->placeholder('Ex: Contrato CLT, ASO Admissional, CNH')
                                            ->required()
                                            ->maxLength(255),
                                        DatePicker::make('issue_date')
                                            ->label('Data de Emissão')
                                            ->displayFormat('d/m/Y'),
                                        DatePicker::make('expires_at')
                                            ->label('Validade (opcional)')
                                            ->displayFormat('d/m/Y'),
                                        FileUpload::make('file_path')
                                            ->label('Arquivo (PDF, Imagem ou DOCX)')
                                            ->disk('public')
                                            ->directory('hr/documents')
                                            ->visibility('public')
                                            ->maxSize(10240)
                                            ->openable()
                                            ->downloadable()
                                            ->required()
                                            ->columnSpanFull(),
                                        Textarea::make('notes')
                                            ->label('Observações')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
