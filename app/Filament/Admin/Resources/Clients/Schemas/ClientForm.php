<?php

namespace App\Filament\Admin\Resources\Clients\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados do Anunciante')
                    ->columns(2)
                    ->schema([
                        Radio::make('person_type')
                            ->label('Tipo de Pessoa')
                            ->options([
                                'PJ' => 'Pessoa Jurídica (CNPJ)',
                                'PF' => 'Pessoa Física (CPF)',
                            ])
                            ->default('PJ')
                            ->inline()
                            ->live()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->label('Código na PI (#)')
                            ->numeric()
                            ->unique(ignoreRecord: true)
                            ->helperText('Deixe vazio para gerar automaticamente o próximo número.'),
                        TextInput::make('document')
                            ->label(fn (Get $get): string => $get('person_type') === 'PF' ? 'CPF' : 'CNPJ')
                            ->mask(fn (Get $get): string => $get('person_type') === 'PF' ? '999.999.999-99' : '99.999.999/9999-99')
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        TextInput::make('trade_name')
                            ->label(fn (Get $get): string => $get('person_type') === 'PF' ? 'Apelido / Nome Curto' : 'Nome da Empresa (Fantasia)')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => $get('person_type') !== 'PF'),
                        TextInput::make('name')
                            ->label(fn (Get $get): string => $get('person_type') === 'PF' ? 'Nome Completo' : 'Razão Social')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('birth_date')
                            ->label('Data de Nascimento')
                            ->visible(fn (Get $get): bool => $get('person_type') === 'PF'),
                        TextInput::make('state_registration')
                            ->label('Inscrição Estadual')
                            ->maxLength(30)
                            ->visible(fn (Get $get): bool => $get('person_type') !== 'PF'),
                        Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('E-mails e Endereço')
                    ->columns(3)
                    ->schema([
                        TextInput::make('email_nf')
                            ->label('E-mail Entrega NF/F')
                            ->maxLength(255),
                        TextInput::make('email_billing')
                            ->label('E-mail Cobrança')
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Telefone / WhatsApp')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('zip_code')
                            ->label('CEP')
                            ->mask('99999-999')
                            ->maxLength(15),
                        TextInput::make('address')
                            ->label('Endereço')
                            ->maxLength(255)
                            ->columnSpan(2),
                        TextInput::make('city')
                            ->label('Cidade')
                            ->maxLength(100)
                            ->columnSpan(2),
                        Select::make('state')
                            ->label('UF')
                            ->default('RS')
                            ->searchable()
                            ->options([
                                'AC' => 'AC', 'AL' => 'AL', 'AP' => 'AP', 'AM' => 'AM', 'BA' => 'BA',
                                'CE' => 'CE', 'DF' => 'DF', 'ES' => 'ES', 'GO' => 'GO', 'MA' => 'MA',
                                'MT' => 'MT', 'MS' => 'MS', 'MG' => 'MG', 'PA' => 'PA', 'PB' => 'PB',
                                'PR' => 'PR', 'PE' => 'PE', 'PI' => 'PI', 'RJ' => 'RJ', 'RN' => 'RN',
                                'RS' => 'RS', 'RO' => 'RO', 'RR' => 'RR', 'SC' => 'SC', 'SP' => 'SP',
                                'SE' => 'SE', 'TO' => 'TO',
                                'EXT' => 'EXT (Exterior)',
                            ]),
                        Textarea::make('notes')
                            ->label('Observações')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
