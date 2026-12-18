<?php

namespace App\Filament\Admin\Resources\Agencies\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AgencyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados da Agência')
                    ->columns(2)
                    ->schema([
                        TextInput::make('cnpj')
                            ->label('CNPJ')
                            ->mask('99.999.999/9999-99')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        TextInput::make('name')
                            ->label('Razão Social')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('trade_name')
                            ->label('Nome Fantasia')
                            ->maxLength(255),
                        TextInput::make('state_registration')
                            ->label('Inscrição Estadual')
                            ->maxLength(30),
                        TextInput::make('default_commission_percent')
                            ->label('Comissão Padrão (%)')
                            ->numeric()
                            ->suffix('%')
                            ->default(20)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Ativa')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Contato e Endereço')
                    ->columns(3)
                    ->schema([
                        TextInput::make('contact_name')
                            ->label('Mídia / Contato')
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Telefone')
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
