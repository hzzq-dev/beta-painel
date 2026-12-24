<?php

namespace App\Filament\Admin\Resources\PlanPautaStatuses;

use App\Filament\Admin\Resources\PlanPautaStatuses\Pages\CreatePlanPautaStatus;
use App\Filament\Admin\Resources\PlanPautaStatuses\Pages\EditPlanPautaStatus;
use App\Filament\Admin\Resources\PlanPautaStatuses\Pages\ListPlanPautaStatuses;
use App\Models\PlanPautaStatus;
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

class PlanPautaStatusResource extends Resource
{
    protected static ?string $model = PlanPautaStatus::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static string|UnitEnum|null $navigationGroup = 'Planejamento';

    protected static ?string $modelLabel = 'Status da Pauta';

    protected static ?string $pluralModelLabel = 'Status da Pauta';

    protected static ?string $navigationLabel = 'Status da Pauta';

    protected static ?string $slug = 'plan-pauta-statuses';

    protected static ?int $navigationSort = 43;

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
            Section::make('Status da Pauta')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nome do Status')
                        ->placeholder('Ex.: Em andamento, Ajuste, Finalizado')
                        ->required()
                        ->maxLength(80),
                    ColorPicker::make('color')->label('Cor do Status')->default('#eab308')->required(),
                    TextInput::make('sort_order')
                        ->label('Ordem de Exibição')
                        ->numeric()
                        ->default(0),
                    Toggle::make('is_done')
                        ->label('Marca demanda como concluída')
                        ->default(false),
                    Toggle::make('is_active')
                        ->label('Ativo')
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
                    ->label('Status')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                IconColumn::make('is_done')
                    ->label('Concluído')
                    ->boolean(),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Pautas')
                    ->badge(),
                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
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
            'index' => ListPlanPautaStatuses::route('/'),
            'create' => CreatePlanPautaStatus::route('/create'),
            'edit' => EditPlanPautaStatus::route('/{record}/edit'),
        ];
    }
}
