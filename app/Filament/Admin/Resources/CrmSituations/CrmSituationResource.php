<?php

namespace App\Filament\Admin\Resources\CrmSituations;

use App\Filament\Admin\Resources\CrmSituations\Pages\ManageCrmSituations;
use App\Models\CrmSituation;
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

class CrmSituationResource extends Resource
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('module_crm') && $user->hasPermission('admin_crm');
    }
    protected static ?string $model = CrmSituation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $modelLabel = 'Situação do CRM';

    protected static ?string $pluralModelLabel = 'Situações do CRM';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nome da Situação')
                ->required()
                ->maxLength(150)
                ->unique(ignoreRecord: true)
                ->columnSpanFull(),
            Select::make('color')
                ->label('Cor da Etiqueta')
                ->options([
                    'gray' => 'Cinza (Neutro)',
                    'info' => 'Azul Claro (Prospecção / Info)',
                    'primary' => 'Azul (Agendamento)',
                    'warning' => 'Amarelo (Retorno / Análise)',
                    'success' => 'Verde (Negócio Fechado)',
                    'danger' => 'Vermelho (Sem Interesse / Cancelado)',
                ])
                ->default('gray')
                ->required(),
            TextInput::make('sort_order')
                ->label('Ordem')
                ->numeric()
                ->default(0),
            Toggle::make('requires_followup')
                ->label('Abrir agendamento de retorno (Dias / Data)')
                ->helperText('Exibe os campos de Dias e Data de Retorno quando selecionada.')
                ->default(false),
            Toggle::make('is_closed_deal')
                ->label('Abrir fechamento (Veículos / Valor / Período)')
                ->helperText('Exibe os checkboxes de Veículos, Valor, Data Início e Término.')
                ->default(false),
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
                    ->label('Situação')
                    ->badge()
                    ->color(fn (CrmSituation $record): string => $record->color ?: 'gray')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('requires_followup')
                    ->label('Abre Retorno')
                    ->boolean(),
                IconColumn::make('is_closed_deal')
                    ->label('Abre Fechamento')
                    ->boolean(),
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
            'index' => ManageCrmSituations::route('/'),
        ];
    }
}