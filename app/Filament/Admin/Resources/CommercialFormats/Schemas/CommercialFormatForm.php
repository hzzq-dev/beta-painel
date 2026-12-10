<?php

namespace App\Filament\Admin\Resources\CommercialFormats\Schemas;

use App\Models\VehicleGroup;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CommercialFormatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Aproveitamento Comercial')
                    ->columns(2)
                    ->schema([
                        Radio::make('scope_type')
                            ->label('Vínculo do Formato')
                            ->options([
                                'todos' => 'Todos os Veículos (Geral)',
                                'grupo' => 'Grupo / Vertical',
                                'veiculo' => 'Veículo Específico',
                            ])
                            ->default('veiculo')
                            ->inline()
                            ->live()
                            ->required()
                            ->columnSpanFull(),
                        Select::make('scope_group')
                            ->label('Grupo / Vertical')
                            ->options(fn (): array => VehicleGroup::activeOptions())
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nome do Grupo / Vertical')
                                    ->required()
                                    ->maxLength(60),
                            ])
                            ->createOptionUsing(function (array $data): string {
                                $name = trim((string) $data['name']);
                                $group = VehicleGroup::firstOrCreate(['name' => $name], ['is_active' => true]);
                                if (! $group->is_active) {
                                    $group->update(['is_active' => true]);
                                }

                                return $group->name;
                            })
                            ->suffixAction(
                                Action::make('delete_scope_group')
                                    ->label('Excluir grupo')
                                    ->tooltip('Excluir um Grupo / Vertical')
                                    ->icon('heroicon-o-trash')
                                    ->color('danger')
                                    ->modalHeading('Excluir Grupo / Vertical')
                                    ->modalDescription('Selecione o grupo que deseja remover do cadastro.')
                                    ->modalSubmitActionLabel('Excluir')
                                    ->schema(fn (Get $get): array => [
                                        Select::make('group_to_delete')
                                            ->label('Grupo / Vertical')
                                            ->options(fn (): array => VehicleGroup::orderBy('name')->pluck('name', 'name')->all())
                                            ->default($get('scope_group'))
                                            ->searchable()
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Get $get, Set $set): void {
                                        $name = (string) ($data['group_to_delete'] ?? '');
                                        if ($name === '') {
                                            return;
                                        }

                                        VehicleGroup::where('name', $name)->delete();

                                        if ($get('scope_group') === $name) {
                                            $set('scope_group', null);
                                        }

                                        Notification::make()
                                            ->title("Grupo \"{$name}\" excluído.")
                                            ->success()
                                            ->send();
                                    })
                            )
                            ->visible(fn (Get $get): bool => $get('scope_type') === 'grupo')
                            ->required(fn (Get $get): bool => $get('scope_type') === 'grupo'),
                        Select::make('vehicle_id')
                            ->label('Veículo Principal (Vínculo)')
                            ->relationship('vehicle', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('scope_type') === 'veiculo')
                            ->required(fn (Get $get): bool => $get('scope_type') === 'veiculo' && empty($get('vehicle_ids'))),
                        Select::make('vehicle_ids')
                            ->label('Veículos Adicionais / Compartilhados (Múltiplos)')
                            ->options(fn (): array => \App\Models\Vehicle::orderBy('name')->pluck('name', 'id')->all())
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('scope_type') === 'veiculo')
                            ->afterStateUpdated(function (Get $get, Set $set, ?array $state): void {
                                if (! $get('vehicle_id') && ! empty($state)) {
                                    $set('vehicle_id', (int) reset($state));
                                }
                            })
                            ->helperText('Opcional: marque um ou mais veículos para compartilhar este aproveitamento.'),
                        Select::make('unit_type')
                            ->label('Modelo de Cobrança')
                            ->options([
                                'insercao' => 'Por Inserção / Diária (Grade 1 a 31)',
                                'cpm' => 'CPM — Digital (Valor a cada 1.000 impressões)',
                                'pacote' => 'Valor Fechado / Pacote (Por Período)',
                            ])
                            ->default('insercao')
                            ->live()
                            ->required(),
                        TextInput::make('name')
                            ->label('Nome / Medida')
                            ->placeholder('Ex: Billboard 970x250, Retângulo Médio 300x250, 2col X 14cm')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('table_price')
                            ->label(fn (Get $get): string => match ($get('unit_type')) {
                                'cpm' => 'Valor do CPM (R$ por 1.000 impressões)',
                                'pacote' => 'Valor Fechado Padrão (R$)',
                                default => 'Valor Unitário Padrão (R$)',
                            })
                            ->numeric()
                            ->prefix('R$')
                            ->default(0)
                            ->required(),
                        TextInput::make('dimensions_or_duration')
                            ->label('Dimensão ou Duração (Opcional)')
                            ->placeholder('Ex: 970x250px, 300x250px, 30s')
                            ->maxLength(80),
                        TextInput::make('code')
                            ->label('Código Interno')
                            ->maxLength(40),
                        Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true)
                            ->inline(false),
                        Textarea::make('description')
                            ->label('Especificações Técnicas')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
