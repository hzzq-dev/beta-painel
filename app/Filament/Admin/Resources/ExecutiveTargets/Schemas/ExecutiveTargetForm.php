<?php

namespace App\Filament\Admin\Resources\ExecutiveTargets\Schemas;

use App\Models\ExecutiveTarget;
use App\Models\VehicleGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class ExecutiveTargetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Meta Mensal do Executivo')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Executivo')
                            ->relationship('executive', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('group_name')
                            ->label('Grupo / Vertical (Opcional)')
                            ->options(fn (): array => VehicleGroup::activeOptions())
                            ->placeholder('Todos os grupos (Meta Geral do Mês)')
                            ->searchable()
                            ->unique(
                                table: ExecutiveTarget::class,
                                column: 'group_name',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, callable $get) => $rule
                                    ->where('user_id', $get('user_id'))
                                    ->where('reference_month', $get('reference_month'))
                                    ->where('reference_year', $get('reference_year')),
                            ),
                        Select::make('reference_month')
                            ->label('Mês')
                            ->options([
                                1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                                5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                                9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
                            ])
                            ->default((int) now()->month)
                            ->required(),
                        TextInput::make('reference_year')
                            ->label('Ano')
                            ->numeric()
                            ->minValue(2020)
                            ->maxValue(2099)
                            ->default((int) now()->year)
                            ->required(),
                        TextInput::make('target_amount')
                            ->label('Valor da Meta (R$)')
                            ->numeric()
                            ->prefix('R$')
                            ->minValue(0)
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Observações')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
