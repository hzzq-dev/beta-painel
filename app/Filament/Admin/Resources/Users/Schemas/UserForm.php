<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados de Acesso')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome Completo')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('E-mail Corporativo')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('role')
                            ->label('Perfil Principal')
                            ->options(function (): array {
                                $auth = auth()->user();
                                if ($auth && method_exists($auth, 'isSuperAdmin') && $auth->isSuperAdmin()) {
                                    return [
                                        'super_admin' => 'Super Admin (Acesso Total — Comercial, Planejamento e Sistema)',
                                        'commercial_admin' => 'Admin Comercial (/admin Comercial + Visão Executivo/Equipe)',
                                        'planning_admin' => 'Admin Planejamento (/admin Planejamento + Visão Planejamento)',
                                        'manager' => 'Gerência Comercial (Portal Comercial + Equipe)',
                                        'executive' => 'Executivo de Contas (Portal PI, CRM e Financeiro)',
                                        'planner' => 'Analista de Planejamento (Portal Planejamento)',
                                    ];
                                }

                                if ($auth && method_exists($auth, 'isPlanningAdmin') && $auth->isPlanningAdmin()) {
                                    return [
                                        'planning_admin' => 'Admin Planejamento (/admin Planejamento + Visão Planejamento)',
                                        'planner' => 'Analista de Planejamento (Portal Planejamento)',
                                    ];
                                }

                                return [
                                    'commercial_admin' => 'Admin Comercial (/admin Comercial + Visão Executivo/Equipe)',
                                    'manager' => 'Gerência Comercial (Portal Comercial + Equipe)',
                                    'executive' => 'Executivo de Contas (Portal PI, CRM e Financeiro)',
                                ];
                            })
                            ->default('executive')
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if (in_array($state, ['super_admin', 'admin'], true)) {
                                    $set('can_access_commercial', true);
                                    $set('can_access_planning', true);
                                    $set('can_access_crm', true);
                                    $set('can_access_finance', true);
                                    $set('require_team_goal', false);
                                } elseif ($state === 'commercial_admin') {
                                    $set('can_access_commercial', true);
                                    $set('can_access_planning', false);
                                    $set('can_access_crm', true);
                                    $set('can_access_finance', true);
                                    $set('require_team_goal', false);
                                } elseif ($state === 'planning_admin' || $state === 'planner') {
                                    $set('can_access_commercial', false);
                                    $set('can_access_planning', true);
                                    $set('can_access_crm', false);
                                    $set('can_access_finance', false);
                                    $set('require_team_goal', false);
                                } elseif ($state === 'manager') {
                                    $set('can_access_commercial', true);
                                    $set('can_access_planning', false);
                                    $set('can_access_crm', true);
                                    $set('can_access_finance', true);
                                    $set('require_team_goal', true);
                                } else {
                                    $set('can_access_commercial', true);
                                    $set('can_access_planning', false);
                                    $set('can_access_crm', true);
                                    $set('can_access_finance', true);
                                    $set('require_team_goal', false);
                                }
                            })
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Acesso Ativo')
                            ->default(true)
                            ->inline(false),
                        TextInput::make('password')
                            ->label('Senha')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Na edição, deixe em branco para manter a senha atual.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Permissões por Módulo (Portal)')
                    ->description('Permite liberar acesso combinado (ex.: usuário que opera tanto Comercial quanto Planejamento).')
                    ->columns(4)
                    ->schema([
                        Toggle::make('can_access_commercial')
                            ->label('Gestão Comercial (PIs)')
                            ->default(true)
                            ->disabled(fn (): bool => ! (auth()->user()?->canAccessCommercial() ?? false))
                            ->inline(false),
                        Toggle::make('can_access_planning')
                            ->label('Planejamento & Propostas')
                            ->default(false)
                            ->disabled(fn (): bool => ! (auth()->user()?->canAccessPlanning() ?? false))
                            ->inline(false),
                        Toggle::make('can_access_crm')
                            ->label('CRM Comercial')
                            ->default(true)
                            ->disabled(fn (): bool => ! (auth()->user()?->canAccessCommercial() ?? false))
                            ->inline(false),
                        Toggle::make('can_access_finance')
                            ->label('Meu Financeiro')
                            ->default(true)
                            ->disabled(fn (): bool => ! (auth()->user()?->canAccessCommercial() ?? false))
                            ->inline(false),
                    ]),

                Section::make('Hierarquia & Meta de Equipe')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => in_array((string) $get('role'), ['executive', 'manager', 'commercial_admin', 'super_admin', 'admin'], true))
                    ->schema([
                        Select::make('manager_id')
                            ->label('Gerente Responsável')
                            ->placeholder('Sem gerente vinculado')
                            ->options(function (?User $record): array {
                                return User::query()
                                    ->where('is_active', true)
                                    ->whereIn('role', ['manager', 'commercial_admin', 'super_admin', 'admin'])
                                    ->when($record?->id, fn ($q, $id) => $q->where('id', '!=', $id))
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->searchable()
                            ->preload()
                            ->helperText('Selecione o gerente deste executivo para vincular à meta de equipe.'),
                        Toggle::make('require_team_goal')
                            ->label('Só bate meta se toda a equipe bater (100%)')
                            ->helperText('Se ativo, este gerente só atinge a meta quando 100% dos executivos vinculados (com meta no mês) baterem suas metas individuais.')
                            ->inline(false)
                            ->visible(fn (Get $get): bool => in_array((string) $get('role'), ['manager', 'commercial_admin', 'super_admin', 'admin'], true)),
                    ]),
            ]);
    }
}