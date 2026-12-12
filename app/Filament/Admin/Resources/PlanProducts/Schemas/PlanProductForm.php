<?php

namespace App\Filament\Admin\Resources\PlanProducts\Schemas;

use App\Models\CommercialFormat;
use App\Models\PlanProduct;
use App\Models\PlanProductItem;
use App\Models\PlanProductModifier;
use App\Models\Vehicle;
use Filament\Forms\Components\FileUpload;
use Illuminate\Http\UploadedFile;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PlanProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Produto de Planejamento')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('1. Produto & Grade')
                        ->icon('heroicon-o-sparkles')
                        ->columns(3)
                        ->schema([
                            Select::make('vehicle_id')
                                ->label('Veículo Principal')
                                ->relationship('vehicle', 'name')
                                ->searchable()
                                ->preload()
                                ->required(),
                            Select::make('category')
                                ->label('Tipo / Categoria')
                                ->options(PlanProduct::categoryOptions())
                                ->default('patrocinio')
                                ->required(),
                            Toggle::make('is_active')
                                ->label('Produto Ativo')
                                ->default(true)
                                ->inline(false),
                            TextInput::make('name')
                                ->label('Nome do Produto / Projeto / Programa')
                                ->placeholder('Ex: Patrocínio Hora Certa, Blitz Chute a Gol, Futebol Alegria do Povo')
                                ->required()
                                ->maxLength(255)
                                ->columnSpan(2),
                            TextInput::make('determination')
                                ->label('Determinação / Programa Pai')
                                ->placeholder('Ex: Dupla em Debate, Café com Futebol')
                                ->maxLength(255),
                            TextInput::make('frequency_schedule')
                                ->label('Frequência / Dias & Horário')
                                ->placeholder('Ex: Segunda a sexta, das 08h às 11h')
                                ->maxLength(255)
                                ->columnSpan(2),
                            TextInput::make('youtube_live_info')
                                ->label('Transmissão Live / Digital (Opcional)')
                                ->placeholder('Ex: 08h às 11h - Transmissão ao vivo no YouTube')
                                ->maxLength(255),
                            Textarea::make('hosts_cast')
                                ->label('Apresentadores / Elenco / Equipe (Opcional)')
                                ->rows(2)
                                ->placeholder('Ex: Apresentação de Luiz Carlos Reche, com participações de...')
                                ->columnSpanFull(),
                            Textarea::make('editorial_synopsis')
                                ->label('Apresentação Editorial do Produto / Quadro (Slide 3)')
                                ->rows(4)
                                ->placeholder('Descrição do programa, dinâmica da ação ou quadro para constar na proposta...')
                                ->columnSpanFull(),
                        ]),

                    Tab::make('2. Aproveitamento Comercial (Entregas)')
                        ->icon('heroicon-o-list-bullet')
                        ->columns(1)
                        ->schema([
                            Toggle::make('allow_partial_selection')
                                ->label('Permitir seleção parcial na proposta')
                                ->helperText('Quando ligado, o Planejamento pode incluir o pacote completo ou marcar apenas entregas específicas deste produto.')
                                ->default(true),
                            Repeater::make('items')
                                ->label('Entregas que compõem este Produto')
                                ->relationship('items')
                                ->orderColumn('sort_order')
                                ->defaultItems(1)
                                ->addActionLabel('+ Adicionar Entrega')
                                ->itemLabel(fn (array $state): ?string => trim(
                                    (($state['quantity'] ?? 0) > 0 ? ((int) $state['quantity'] . 'x ') : '')
                                    . ($state['title'] ?? 'Nova Entrega')
                                ))
                                ->columns(6)
                                ->schema([
                                    Select::make('channel')
                                        ->label('Canal / Frente')
                                        ->options(PlanProductItem::channelOptions())
                                        ->default('radio')
                                        ->required()
                                        ->columnSpan(2),
                                    Select::make('vehicle_id')
                                        ->label('Veículo da Entrega (Cross-Media)')
                                        ->placeholder('Mesmo do produto')
                                        ->options(fn (): array => Vehicle::orderBy('name')->pluck('name', 'id')->all())
                                        ->searchable()
                                        ->columnSpan(2),
                                    Select::make('commercial_format_id')
                                        ->label('Formato Comercial (PI)')
                                        ->placeholder('Opcional — p/ gerar PI')
                                        ->options(fn (): array => CommercialFormat::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                        ->searchable()
                                        ->columnSpan(2),
                                    TextInput::make('quantity')
                                        ->label('Qtd. (0 = xx)')
                                        ->numeric()
                                        ->default(22)
                                        ->minValue(0)
                                        ->required(),
                                    TextInput::make('unit_label')
                                        ->label('Unidade')
                                        ->default('inserções')
                                        ->maxLength(60),
                                    TextInput::make('title')
                                        ->label('Descrição da Entrega')
                                        ->placeholder('Ex: Citações de 5" na abertura, Comerciais de 30" gravados')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpan(4),
                                    TextInput::make('specifications')
                                        ->label('Horário / Detalhe Complementar')
                                        ->placeholder('Ex: segunda a sexta entre 07h e 19h')
                                        ->maxLength(255)
                                        ->columnSpan(3),
                                    TextInput::make('unit_value')
                                        ->label('Valor Unit. (Opcional)')
                                        ->numeric()
                                        ->prefix('R$')
                                        ->default(0)
                                        ->columnSpan(2),
                                    Toggle::make('is_optional')
                                        ->label('Item Opcional')
                                        ->default(false)
                                        ->inline(false),
                                ]),
                        ]),

                    Tab::make('3. Investimento, Cotas & Modificadores')
                        ->icon('heroicon-o-currency-dollar')
                        ->columns(3)
                        ->schema([
                            Select::make('pricing_mode')
                                ->label('Modelo de Investimento')
                                ->options(PlanProduct::pricingModeOptions())
                                ->default('monthly')
                                ->required(),
                            TextInput::make('base_table_price')
                                ->label('Investimento Tabela (R$)')
                                ->prefix('R$')
                                ->default(0)
                                ->required()
                                ->dehydrateStateUsing(function ($state): float {
                                    if (is_int($state) || is_float($state)) {
                                        return round((float) $state, 2);
                                    }
                                    $raw = trim((string) $state);
                                    if ($raw === '') {
                                        return 0.0;
                                    }
                                    $clean = preg_replace('/[^\d,\.-]/', '', $raw) ?? '0';
                                    if (str_contains($clean, ',') && str_contains($clean, '.')) {
                                        $clean = str_replace('.', '', $clean);
                                        $clean = str_replace(',', '.', $clean);
                                    } elseif (str_contains($clean, ',')) {
                                        $clean = str_replace(',', '.', $clean);
                                    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
                                        $clean = str_replace('.', '', $clean);
                                    }

                                    return round((float) $clean, 2);
                                }),
                            TextInput::make('net_talent_fee')
                                ->label('Cachê Líquido (Opcional)')
                                ->numeric()
                                ->prefix('R$')
                                ->placeholder('Ex: 463.00'),
                            TextInput::make('quotas_available')
                                ->label('Nº de Cotas Disponíveis (Opcional)')
                                ->numeric()
                                ->minValue(1)
                                ->placeholder('Ex: 2 ou 4'),
                            TextInput::make('quota_notes')
                                ->label('Detalhe de Cotas / Escolha de Programa')
                                ->placeholder('Ex: Cota A: 7h às 12h | Cota B: 12h às 22h — ou Cliente escolhe o programa')
                                ->maxLength(255)
                                ->columnSpan(2),
                            Repeater::make('modifiers')
                                ->label('Modificadores de Valor / Adicionais / Descontos')
                                ->relationship('modifiers')
                                ->orderColumn('sort_order')
                                ->defaultItems(0)
                                ->addActionLabel('+ Adicionar Modificador')
                                ->columns(4)
                                ->columnSpanFull()
                                ->schema([
                                    TextInput::make('label')
                                        ->label('Condição / Modificador')
                                        ->placeholder('Ex: Mais uma hora no local, Deslocamento > 40km de POA')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpan(2),
                                    Select::make('modifier_type')
                                        ->label('Tipo de Ajuste')
                                        ->options(PlanProductModifier::typeOptions())
                                        ->default('percent_add')
                                        ->required(),
                                    TextInput::make('value')
                                        ->label('Valor (% ou R$)')
                                        ->numeric()
                                        ->default(0)
                                        ->required(),
                                ]),
                            Textarea::make('default_observations')
                                ->label('Observações Comerciais & Regras de Negociação')
                                ->rows(5)
                                ->default("1. Valor com base na tabela de preços vigente;\n2. Pagamento: 10 DFQ;\n3. Valor negociado para cota de patrocínio não-exclusiva. Para exclusividade no segmento, consultar valores;\n4. Pedidos de cancelamento serão aceitos com no mínimo 30 dias de antecedência, sujeitos a multa de 20% sobre o saldo não veiculado;\n5. Validade da proposta: 15 dias.")
                                ->columnSpanFull(),
                        ]),

                    Tab::make('4. Visual & Mockups (.pptx)')
                        ->icon('heroicon-o-photo')
                        ->columns(2)
                        ->schema([
                            FileUpload::make('pptx_source_import')
                                ->label('Importar Slides de um Arquivo .PPTX (Opcional)')
                                ->helperText('Ao selecionar um .pptx, extrai textos e imagens dos slides para preencher a apresentação editorial e as fotos de referência.')
                                ->acceptedFileTypes([
                                    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                    'application/zip',
                                    '.pptx',
                                ])
                                ->storeFiles(false)
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                                    $file = is_array($state) ? reset($state) : $state;
                                    if (! $file instanceof UploadedFile) {
                                        return;
                                    }
                                    $vehId = $get('vehicle_id') ? (int) $get('vehicle_id') : null;
                                    $slides = app(\App\Services\Planning\PlanPptxImporterService::class)
                                        ->importFromUploadedFile($file, $vehId);
                                    if ($slides === []) {
                                        return;
                                    }

                                    $currentSynopsis = trim((string) ($get('editorial_synopsis') ?? ''));
                                    if ($currentSynopsis === '') {
                                        $chunks = [];
                                        foreach (array_slice($slides, 0, 5) as $sl) {
                                            $part = trim(implode("\n", array_filter([
                                                $sl['title'] ?? '',
                                                $sl['subtitle'] ?? '',
                                                $sl['body'] ?? '',
                                            ])));
                                            if ($part !== '') {
                                                $chunks[] = $part;
                                            }
                                        }
                                        if ($chunks !== []) {
                                            $set('editorial_synopsis', mb_substr(implode("\n\n", $chunks), 0, 2000));
                                        }
                                    }

                                    $existingRefs = is_array($get('reference_images')) ? $get('reference_images') : [];
                                    $extractedPhotos = [];
                                    foreach ($slides as $sl) {
                                        foreach ((array) ($sl['photos'] ?? []) as $ph) {
                                            if (is_string($ph) && $ph !== '' && ! in_array($ph, $extractedPhotos, true)) {
                                                $extractedPhotos[] = $ph;
                                            }
                                        }
                                    }
                                    if ($extractedPhotos !== []) {
                                        $set('reference_images', array_values(array_unique(array_merge($existingRefs, $extractedPhotos))));
                                    }
                                })
                                ->columnSpanFull(),
                            FileUpload::make('reference_images')
                                ->label('Fotos de Referência / Mockups de Aplicação (Gera slide visual quando preenchido)')
                                ->image()
                                ->multiple()
                                ->reorderable()
                                ->disk('public')
                                ->directory('planning/product-mockups')
                                ->visibility('public')
                                ->imagePreviewHeight('110')
                                ->columnSpanFull(),
                            FileUpload::make('pptx_bg_image_path')
                                ->label('Fundo Específico deste Projeto (Opcional — sobrescreve o fundo do Veículo)')
                                ->image()
                                ->disk('public')
                                ->directory('planning/product-backgrounds')
                                ->visibility('public')
                                ->imagePreviewHeight('90'),
                            Select::make('pptx_dark_theme')
                                ->label('Tema Visual Específico')
                                ->placeholder('Usar padrão do Veículo')
                                ->options([
                                    1 => 'Tema Escuro (Texto Branco)',
                                    0 => 'Tema Claro (Texto Escuro)',
                                ]),
                        ]),
                ]),
        ]);
    }
}