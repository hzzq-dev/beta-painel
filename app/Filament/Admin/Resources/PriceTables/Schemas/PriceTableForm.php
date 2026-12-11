<?php

namespace App\Filament\Admin\Resources\PriceTables\Schemas;

use App\Models\Vehicle;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PriceTableForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificação & Vigência da Tabela')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('vehicle_id')
                        ->label('Veículo / Emissora')
                        ->options(fn () => Vehicle::orderBy('name')->pluck('name', 'id')->toArray())
                        ->searchable(),
                    Forms\Components\TextInput::make('title')
                        ->label('Título da Tabela')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),
                    Forms\Components\TextInput::make('region_label')
                        ->label('Praça / Rede / Região')
                        ->maxLength(120),
                    Forms\Components\DatePicker::make('valid_from')
                        ->label('Vigência Início'),
                    Forms\Components\DatePicker::make('valid_until')
                        ->label('Vigência Fim'),
                    Forms\Components\TextInput::make('payment_terms')
                        ->label('Condições de Pagamento')
                        ->maxLength(255),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Tabela Ativa')
                        ->default(true)
                        ->columnSpan(2),
                    Forms\Components\Textarea::make('general_conditions')
                        ->label('Condições Gerais & Observações da Tabela')
                        ->rows(4)
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('notes')
                        ->label('Notas Internas / Observações Específicas')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}