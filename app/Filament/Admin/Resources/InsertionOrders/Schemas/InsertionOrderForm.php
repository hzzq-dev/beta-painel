<?php

namespace App\Filament\Admin\Resources\InsertionOrders\Schemas;

use App\Models\Agency;
use App\Models\InvoicingType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class InsertionOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Pedido de Inserção')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Identificação & Período')
                            ->icon('heroicon-o-document-text')
                            ->columns(3)
                            ->schema([
                                Radio::make('origin')
                                    ->label('Origem da PI')
                                    ->options([
                                        'internal' => 'Gerada no Sistema',
                                        'external' => 'PI Recebida de Agência (Externa)',
                                    ])
                                    ->default('internal')
                                    ->inline()
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        if ($state === 'external') {
                                            $set('manual_number', true);$set('billing_type', 'agency');
                                            if ((float) ($get('discount_percent') ?? 0) == 0.0) {$set('discount_percent', 20);
                                            }
                                            self::recalculateFields($get,$set);
                                        }
                                    })
                                    ->required()
                                    ->columnSpanFull(),
                                TextInput::make('pi_number')
                                    ->label(fn (Get $get): string =>$get('origin') === 'external' ? 'Número da PI da Agência' : 'Número da PI')
                                    ->placeholder(fn (Get $get): string =>$get('origin') === 'external' ? 'Ex: PI-AG-4582' : '')
                                    ->helperText(fn (Get $get): ?string =>$get('origin') === 'external' ? 'Use o número informado pela agência. Se repetir entre agências, adicione uma sigla.' : null)
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(30),
                                TextInput::make('sequential_number')
                                    ->label('Sequencial Interno')
                                    ->numeric()
                                    ->minValue(0)
                                    ->visible(fn (Get $get): bool =>$get('origin') !== 'external'),
                                Select::make('status')
                                    ->label('Status da PI')
                                    ->options([
                                        'draft' => 'Rascunho',
                                        'pending' => 'Aguardando Aprovação',
                                        'approved' => 'Aprovada',
                                        'invoiced' => 'Faturada',
                                        'cancelled' => 'Cancelada',
                                    ])
                                    ->default('pending')
                                    ->required(),
                                Select::make('invoicing_type_id')
                                    ->label('Tipo de Faturamento')
                                    ->options(fn (): array => InvoicingType::activeOptions())
                                    ->default(fn (): ?int => InvoicingType::defaultId())
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Select::make('vehicle_id')
                                    ->label('Veículo / Grupo')
                                    ->relationship('vehicle', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Select::make('executive_id')
                                    ->label('Executivo Responsável')
                                    ->relationship('executive', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Toggle::make('manual_number')
                                    ->label('Numeração Manual')
                                    ->inline(false)
                                    ->visible(fn (Get $get): bool =>$get('origin') !== 'external'),
                                TextInput::make('campaign_name')
                                    ->label('Campanha')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(2),
                                TextInput::make('product_name')
                                    ->label('Produto')
                                    ->maxLength(255),
                                Select::make('reference_month')
                                    ->label('Mês de Competência')
                                    ->options([
                                        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                                        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                                        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
                                    ])
                                    ->default((int) now()->month)
                                    ->required(),
                                TextInput::make('reference_year')
                                    ->label('Ano de Competência')
                                    ->numeric()
                                    ->minValue(2020)
                                    ->maxValue(2099)
                                    ->default((int) now()->year)
                                    ->required(),
                                DatePicker::make('issue_date')
                                    ->label('Data de Emissão')
                                    ->default(now()->toDateString())
                                    ->displayFormat('d/m/Y')
                                    ->required(),
                                DatePicker::make('start_date')
                                    ->label('Início da Veiculação')
                                    ->displayFormat('d/m/Y'),
                                DatePicker::make('end_date')
                                    ->label('Término da Veiculação')
                                    ->displayFormat('d/m/Y'),
                                FileUpload::make('external_document_path')
                                    ->label('Anexo da PI Recebida (PDF ou Imagem)')
                                    ->disk('public')
                                    ->directory('insertion-orders/external')
                                    ->visibility('public')
                                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                    ->openable()
                                    ->downloadable()
                                    ->visible(fn (Get $get): bool =>$get('origin') === 'external')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Cliente & Agência')
                            ->icon('heroicon-o-building-office-2')
                            ->columns(2)
                            ->schema([
                                Radio::make('billing_type')
                                    ->label('Modalidade de Faturamento')
                                    ->options([
                                        'direct' => 'Anunciante Direto',
                                        'agency' => 'Via Agência (CENP)',
                                    ])
                                    ->default('direct')
                                    ->inline()
                                    ->live()
                                    ->afterStateUpdated(fn (Get $get, Set$set) => self::recalculateFields($get,$set))
                                    ->required()
                                    ->columnSpanFull(),
                                Select::make('client_id')
                                    ->label('Cliente / Anunciante')
                                    ->relationship('client', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Select::make('agency_id')
                                    ->label('Agência de Publicidade')
                                    ->relationship('agency', 'name')
                                    ->getOptionLabelFromRecordUsing(fn (Agency $record): string => $record->display_name)
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set,$state): void {
                                        if ($get('billing_type') === 'agency' && filled($state)) {
                                            $pct = (float) (Agency::whereKey($state)->value('default_commission_percent') ?? 20);
                                            $set('discount_percent',$pct);
                                            self::recalculateFields($get,$set);
                                        }
                                    })
                                    ->visible(fn (Get $get): bool =>$get('billing_type') === 'agency')
                                    ->required(fn (Get $get): bool =>$get('billing_type') === 'agency'),
                                TextInput::make('media_seller')
                                    ->label('Mídia / Vendedor')
                                    ->maxLength(255),
                                TextInput::make('client_contact')
                                    ->label('Contato no Cliente / Agência')
                                    ->maxLength(255),
                            ]),

                        Tab::make('Financeiro')
                            ->icon('heroicon-o-currency-dollar')
                            ->columns(2)
                            ->schema([
                                TextInput::make('payment_terms')
                                    ->label('Prazo / Condição de Pagamento')
                                    ->placeholder('Ex: 10DFQ / Boleto 30 dias')
                                    ->maxLength(120),
                                DatePicker::make('due_date')
                                    ->label('Data de Vencimento')
                                    ->displayFormat('d/m/Y'),
                                TextInput::make('gross_total')
                                    ->label('Total Bruto')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Get $get, Set$set) => self::recalculateFields($get,$set))
                                    ->required(),
                                TextInput::make('discount_percent')
                                    ->label('Desconto Padrão / Comissão (%)')
                                    ->numeric()
                                    ->suffix('%')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Get $get, Set$set) => self::recalculateFields($get,$set))
                                    ->required(),
                                TextInput::make('agency_commission_percent')
                                    ->label('Comissão de Agência (%)')
                                    ->numeric()
                                    ->suffix('%')
                                    ->default(0)
                                    ->visible(fn (Get $get): bool =>$get('billing_type') === 'agency'),
                                TextInput::make('agency_commission_value')
                                    ->label('Valor da Comissão de Agência')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->default(0)
                                    ->visible(fn (Get $get): bool =>$get('billing_type') === 'agency'),
                                TextInput::make('net_total')
                                    ->label('Total Líquido a Faturar')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->default(0)
                                    ->required()
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Material & Observações')
                            ->icon('heroicon-o-clipboard-document-list')
                            ->columns(1)
                            ->schema([
                                Textarea::make('material_notes')
                                    ->label('Especificações / Entrega de Material')
                                    ->rows(3),
                                Textarea::make('notes')
                                    ->label('Observações Comerciais / Faturamento')
                                    ->rows(4),
                            ]),
                    ]),
            ]);
    }

    private static function recalculateFields(Get $get, Set$set): void
    {
        $gross = (float) ($get('gross_total') ?? 0);
        $discountPct = (float) ($get('discount_percent') ?? 0);
        $discountVal = round($gross * ($discountPct / 100), 2);$net = round($gross -$discountVal, 2);

        if ($get('billing_type') === 'agency') {
            $set('agency_commission_percent',$discountPct);
            $set('agency_commission_value',$discountVal);
        } else {
            $set('agency_commission_percent', 0);$set('agency_commission_value', 0);
        }

        $set('net_total',$net);
    }
}
