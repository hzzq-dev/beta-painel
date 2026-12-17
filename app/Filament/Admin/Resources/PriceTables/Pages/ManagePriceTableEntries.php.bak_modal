<?php

namespace App\Filament\Admin\Resources\PriceTables\Pages;

use App\Filament\Admin\Resources\PriceTables\PriceTableResource;
use App\Models\CommercialFormat;
use App\Models\PriceTableEntry;
use App\Models\Vehicle;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ManagePriceTableEntries extends ListRecords
{
    protected static string $resource = PriceTableResource::class;

    public int|string $record;

    public function mount(): void
    {
        $this->record = request()->route('record');
        parent::mount();
    }

    public function getTitle(): string
    {
        $table = $this->getPriceTable();

        return 'Itens da Tabela — ' . ($table?->title ?? '#' . $this->record);
    }

    protected function getPriceTable()
    {
        return PriceTableResource::getModel()::findOrFail($this->record);
    }

    protected function getHeaderActions(): array
    {
        $table = $this->getPriceTable();

        return [
            CreateAction::make()
                ->label('Novo Item da Tabela')
                ->schema(fn (Schema $schema) => $this->entryFormSchema($schema))
                ->mutateDataUsing(function (array $data): array {
                    $data['price_table_id'] = $this->record;

                    return $data;
                }),
            Action::make('pdf')
                ->label('Gerar PDF / Imprimir')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('admin.price-tables.pdf', ['priceTable' => $this->record]))
                ->openUrlInNewTab(),
            Action::make('backToTable')
                ->label('Editar Cabeçalho')
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => PriceTableResource::getUrl('edit', ['record' => $this->record])),
        ];
    }

    protected function getTableQuery(): Builder
    {
        return PriceTableEntry::query()
            ->where('price_table_id', $this->record)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    protected function entryFormSchema(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\Select::make('entry_type')
                ->label('Tipo')
                ->options(PriceTableEntry::entryTypeOptions())
                ->default('avulso')
                ->required(),
            Forms\Components\TextInput::make('name')
                ->label('Programa / Produto / Faixa')
                ->required()
                ->maxLength(255)
                ->columnSpan(2),
            Forms\Components\TextInput::make('format_label')
                ->label('Formato / Secundagem')
                ->maxLength(120)
                ->placeholder('Ex: 30", 60", 01 hora, Story'),
            Forms\Components\Select::make('vehicle_id')
                ->label('Veículo Específico')
                ->options(fn () => Vehicle::orderBy('name')->pluck('name', 'id')->toArray())
                ->searchable(),
            Forms\Components\Select::make('commercial_format_id')
                ->label('Formato Comercial')
                ->options(fn () => CommercialFormat::orderBy('name')->pluck('name', 'id')->toArray())
                ->searchable(),
            Forms\Components\TextInput::make('frequency_schedule')
                ->label('Frequência')
                ->maxLength(120)
                ->placeholder('Ex: seg/sex, seg/sáb, dom'),
            Forms\Components\TextInput::make('time_slot')
                ->label('Horário / Faixa')
                ->maxLength(120)
                ->placeholder('Ex: 06h às 19h, 08h às 11h'),
            Forms\Components\TextInput::make('quota_label')
                ->label('Cota')
                ->maxLength(80),
            Forms\Components\TextInput::make('daily_delivery')
                ->label('Aproveitamento Diário')
                ->maxLength(255),
            Forms\Components\TextInput::make('monthly_delivery')
                ->label('Aproveitamento Mensal')
                ->maxLength(255),
            Forms\Components\TextInput::make('base_price')
                ->label('Valor Tabela (R$)')
                ->numeric()
                ->prefix('R$')
                ->default(0)
                ->required(),
            Forms\Components\FileUpload::make('slide_template_path')
                ->label('Slide Pronto / Arte do Item (.pptx ou imagem)')
                ->disk('public')
                ->directory('planning/slides')
                ->columnSpan(2),
            Forms\Components\TextInput::make('observations')
                ->label('Observação / Regra')
                ->maxLength(500)
                ->columnSpan(2),
            Forms\Components\Toggle::make('is_active')
                ->label('Ativo')
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('entry_type')
                    ->label('Tipo')
                    ->formatStateUsing(fn ($state) => PriceTableEntry::entryTypeOptions()[$state] ?? $state)
                    ->badge(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Item / Programa / Faixa')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('format_label')
                    ->label('Formato')
                    ->searchable(),
                Tables\Columns\TextColumn::make('time_slot')
                    ->label('Horário')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('monthly_delivery')
                    ->label('Aproveitamento Mensal')
                    ->limit(45)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('base_price')
                    ->label('Valor (R$)')
                    ->money('BRL', locale: 'pt_BR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->schema(fn (Schema $schema) => $this->entryFormSchema($schema)),
                DeleteAction::make(),
            ]);
    }
}