<?php

namespace App\Filament\Admin\Resources\InvoicingTypes;

use App\Filament\Admin\Resources\InvoicingTypes\Pages\ManageInvoicingTypes;
use App\Models\InvoicingType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class InvoicingTypeResource extends Resource
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('admin_cadastros') && $user->hasPermission('admin_cadastros');
    }
    protected static ?string $model = InvoicingType::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?string $modelLabel = 'Tipo de Faturamento';

    protected static ?string $pluralModelLabel = 'Tipos de Faturamento';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nome do Tipo de Faturamento')
                ->placeholder('Ex: Normal, Contrato, Cortesia, Permuta')
                ->required()
                ->maxLength(120)
                ->unique(ignoreRecord: true)
                ->columnSpanFull(),
            Select::make('color')
                ->label('Cor da Etiqueta')
                ->options([
                    'primary' => 'Azul (Normal)',
                    'success' => 'Verde (Contrato)',
                    'gray' => 'Cinza (Cortesia)',
                    'warning' => 'Amarelo (Permuta)',
                    'info' => 'Azul Claro (Bonificação)',
                    'danger' => 'Vermelho (Compensação)',
                ])
                ->default('primary')
                ->required(),
            TextInput::make('sort_order')
                ->label('Ordem de Exibição')
                ->numeric()
                ->default(0),
            Toggle::make('counts_for_goal')
                ->label('Conta na Meta / Faturamento Real')
                ->helperText('Define se PIs deste tipo somam no atingimento de meta financeira.')
                ->default(true),
            Toggle::make('is_active')
                ->label('Ativo')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Tipo de Faturamento')
                    ->badge()
                    ->color(fn (InvoicingType $record): string => $record->color ?: 'gray')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('counts_for_goal')
                    ->label('Conta na Meta')
                    ->boolean(),
                TextColumn::make('insertion_orders_count')
                    ->label('Qtd. PIs')
                    ->counts('insertionOrders')
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageInvoicingTypes::route('/'),
        ];
    }
}