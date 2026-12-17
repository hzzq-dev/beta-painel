<?php

namespace App\Filament\Admin\Resources\PlanProducts;

use App\Filament\Admin\Resources\PlanProducts\Pages\CreatePlanProduct;
use App\Filament\Admin\Resources\PlanProducts\Pages\EditPlanProduct;
use App\Filament\Admin\Resources\PlanProducts\Pages\ListPlanProducts;
use App\Filament\Admin\Resources\PlanProducts\Schemas\PlanProductForm;
use App\Filament\Admin\Resources\PlanProducts\Tables\PlanProductsTable;
use App\Models\PlanProduct;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PlanProductResource extends Resource
{
    protected static ?string $model = PlanProduct::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|UnitEnum|null $navigationGroup = 'Planejamento';

    protected static ?string $modelLabel = 'Produto / Projeto';

    protected static ?string $pluralModelLabel = 'Produtos & Aproveitamentos';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('module_planning') && \App\Models\ModuleSetting::isEnabled('admin_planning_products') && $user->hasPermission('admin_planning');
    }

    public static function form(Schema $schema): Schema
    {
        return PlanProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanProductsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanProducts::route('/'),
            'create' => CreatePlanProduct::route('/create'),
            'edit' => EditPlanProduct::route('/{record}/edit'),
        ];
    }
}