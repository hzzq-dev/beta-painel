<?php

namespace App\Filament\Admin\Resources\Vehicles\Schemas;

use App\Models\VehicleGroup;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class VehicleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação do Veículo')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome do Veículo')
                            ->required()
                            ->maxLength(255)
                            ->live(debounce: 300)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                                $set('slug', Str::slug($state ?? ''));
                                if ($operation === 'create') {
                                    $set('sigla', strtoupper($state ?? ''));
                                }
                            }),
                        TextInput::make('sigla')
                            ->label('Logo Texto (Sigla)')
                            ->placeholder('Ex: O SUL, RÁDIO PAMPA')
                            ->required()
                            ->maxLength(60),
                        TextInput::make('slug')
                            ->label('Identificador (Slug)')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Gerado automaticamente a partir do nome do veículo.'),
                        Select::make('group_name')
                            ->label('Grupo / Vertical')
                            ->options(fn (): array => VehicleGroup::activeOptions())
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nome do Grupo / Vertical')
                                    ->placeholder('Ex: Jornal, Digital, Rádio, TV, Eventos')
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
                                Action::make('delete_group')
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
                                            ->default($get('group_name'))
                                            ->searchable()
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Get $get, Set $set): void {
                                        $name = (string) ($data['group_to_delete'] ?? '');
                                        if ($name === '') {
                                            return;
                                        }

                                        VehicleGroup::where('name', $name)->delete();

                                        if ($get('group_name') === $name) {
                                            $set('group_name', null);
                                        }

                                        Notification::make()
                                            ->title("Grupo \"{$name}\" excluído.")
                                            ->success()
                                            ->send();
                                    })
                            )
                            ->required(),
                        Select::make('media_type')
                            ->label('Tipo de Mídia')
                            ->options([
                                'jornal' => 'Jornal',
                                'digital' => 'Portal / Digital',
                                'radio' => 'Rádio',
                                'tv' => 'TV',
                                'grupo' => 'Grupo / Combo',
                            ])
                            ->default('jornal')
                            ->required(),
                        CheckboxList::make('media_channels')
                            ->label('Frentes / Mídias Atendidas pelo Veículo')
                            ->helperText('Marque uma ou mais frentes (ex: Rádio + Digital, TV + Digital) para identificar aproveitamento digital na mesma marca.')
                            ->options(function (): array {
                                $opts = [
                                    'Rádio' => 'Rádio',
                                    'TV' => 'TV',
                                    'Jornal' => 'Jornal',
                                    'Digital' => 'Digital (Site / Lives / Redes)',
                                ];
                                foreach (VehicleGroup::orderBy('name')->pluck('name') as $g) {
                                    $opts[$g] = $g;
                                }

                                return $opts;
                            })
                            ->columns(2)
                            ->columnSpanFull(),
                        Select::make('logo_mode')
                            ->label('Exibição da Logo na PI')
                            ->options([
                                'imagem' => 'Só Imagem',
                                'imagem_texto' => 'Imagem + Texto',
                                'texto' => 'Só Texto',
                            ])
                            ->default('imagem')
                            ->required(),
                        FileUpload::make('logo_path')
                            ->label('Imagem da Logo (PNG, JPG, SVG, WebP)')
                            ->image()
                            ->disk('public')
                            ->directory('vehicles/logos')
                            ->visibility('public')
                            ->imagePreviewHeight('80')
                            ->columnSpanFull(),
                        Select::make('target_basis')
                            ->label('Base de Cálculo da Meta')
                            ->options([
                                'net' => 'Valor Líquido (após desconto/agência)',
                                'gross' => 'Valor Bruto (antes de desconto/agência)',
                            ])
                            ->default('net')
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true),
                    ]),
                Section::make('Empresa, Endereço e Contato')
                    ->columns(3)
                    ->schema([
                        TextInput::make('company_name')
                            ->label('Empresa / Grupo')
                            ->default('Rede Pampa de Comunicação')
                            ->maxLength(255)
                            ->columnSpan(2),
                        TextInput::make('cnpj')
                            ->label('CNPJ')
                            ->mask('99.999.999/9999-99')
                            ->maxLength(20),
                        TextInput::make('address')
                            ->label('Endereço')
                            ->maxLength(255)
                            ->columnSpan(2),
                        TextInput::make('zip_code')
                            ->label('CEP')
                            ->mask('99999-999')
                            ->maxLength(15),
                        TextInput::make('city')
                            ->label('Cidade')
                            ->default('Porto Alegre')
                            ->maxLength(100),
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
                            ]),
                        TextInput::make('phone')
                            ->label('Telefone')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label('E-mail Comercial')
                            ->email()
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
