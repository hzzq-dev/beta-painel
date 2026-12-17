<?php

namespace App\Filament\Admin\Resources\PriceTables\Pages;

use App\Filament\Admin\Resources\PriceTables\PriceTableResource;
use App\Models\CommercialFormat;
use App\Models\PriceTable;
use App\Models\PriceTableEntry;
use App\Models\Vehicle;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ManagePriceTableEntries extends ManageRelatedRecords
{
    protected static string $resource = PriceTableResource::class;

    protected static string $relationship = 'entries';

    public function getTitle(): string
    {
        /** @var PriceTable $table */
        $table = $this->getOwnerRecord();

        return 'Itens da Tabela — ' . ($table->title ?: '#' . $table->getKey());
    }

    public function getBreadcrumb(): string
    {
        return 'Itens da Tabela';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label('Gerar PDF / Imprimir')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('admin.price-tables.pdf', ['priceTable' => $this->getOwnerRecord()]))
                ->openUrlInNewTab(),
            Action::make('backToTable')
                ->label('Editar Cabeçalho')
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => PriceTableResource::getUrl('edit', ['record' => $this->getOwnerRecord()])),
        ];
    }

    public function form(Schema $schema): Schema
    {
        /** @var PriceTable $owner */
        $owner = $this->getOwnerRecord();

        return $schema
            ->columns(3)
            ->components([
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
                    ->default($owner->vehicle_id)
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
                Forms\Components\TextInput::make('sort_order')
                    ->label('Ordem')
                    ->numeric()
                    ->default(fn () => (int) $owner->entries()->max('sort_order') + 1),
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
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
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
            ->headerActions([
                CreateAction::make()
                    ->label('Novo Item da Tabela')
                    ->icon('heroicon-o-plus')
                    ->modalHeading('Novo Item da Tabela de Preços')
                    ->modalWidth('4xl')
                    ->mutateDataUsing(function (array $data): array {
                        /** @var PriceTable $owner */
                        $owner = $this->getOwnerRecord();
                        if (empty($data['vehicle_id']) && $owner->vehicle_id) {
                            $data['vehicle_id'] = $owner->vehicle_id;
                        }

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('4xl'),
                DeleteAction::make(),
            ]);
    }
}
