<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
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
                            ->label('Perfil de Acesso')
                            ->options([
                                'executive' => 'Executivo de Contas (somente Portal PI)',
                                'manager' => 'Gerência Comercial (Portal + Admin)',
                                'admin' => 'Administrador (Acesso Total)',
                            ])
                            ->default('executive')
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
            ]);
    }
}
