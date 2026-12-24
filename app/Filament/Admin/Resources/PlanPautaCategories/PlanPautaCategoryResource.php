<?php

namespace App\Filament\Admin\Resources\PlanPautaCategories;

use App\Filament\Admin\Resources\PlanPautaCategories\Pages\CreatePlanPautaCategory;
use App\Filament\Admin\Resources\PlanPautaCategories\Pages\EditPlanPautaCategory;
use App\Filament\Admin\Resources\PlanPautaCategories\Pages\ListPlanPautaCategories;
use App\Models\PlanPautaCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PlanPautaCategoryResource extends Resource
{
    protected static ?string $model = PlanPautaCategory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|UnitEnum|null $navigationGroup = 'Planejamento';

    protected static ?string $modelLabel = 'Categoria da Pauta';

    protected static ?string $pluralModelLabel = 'Categorias da Pauta';

    protected static ?string $navigationLabel = 'Categorias da Pauta';

    protected static ?string $slug = 'plan-pauta-categories';

    protected static ?int $navigationSort = 42;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'hasPermission') && ($user->hasPermission('admin_planejamento') || $user->hasPermission('admin_planning'))) {
            return true;
        }

        return method_exists($user, 'isAdminOrManager') ? $user->isAdminOrManager() : false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Categoria / Atividade da Pauta')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nome da Categoria')
                        ->placeholder('Ex.: Projeto, Plano, Pesquisa, Pós-Venda')
                        ->required()
                        ->maxLength(120),
                    ColorPicker::make('color')->label('Cor da Etiqueta')->default('#2563eb')->required(),
                    TextInput::make('sort_order')
                        ->label('Ordem de Exibição')
                        ->numeric()
                        ->default(0),
                    Toggle::make('is_active')
                        ->label('Ativa')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ColorColumn::make('color')->label('Cor')->copyable(),
                TextColumn::make('name')
                    ->label('Categoria')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Pautas')
                    ->badge(),
                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanPautaCategories::route('/'),
            'create' => CreatePlanPautaCategory::route('/create'),
            'edit' => EditPlanPautaCategory::route('/{record}/edit'),
        ];
    }
}
