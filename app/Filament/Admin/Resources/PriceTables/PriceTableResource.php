<?php

namespace App\Filament\Admin\Resources\PriceTables;

use App\Filament\Admin\Resources\PriceTables\Pages\CreatePriceTable;
use App\Filament\Admin\Resources\PriceTables\Pages\EditPriceTable;
use App\Filament\Admin\Resources\PriceTables\Pages\ListPriceTables;
use App\Filament\Admin\Resources\PriceTables\Pages\ManagePriceTableEntries;
use App\Filament\Admin\Resources\PriceTables\Schemas\PriceTableForm;
use App\Filament\Admin\Resources\PriceTables\Tables\PriceTablesTable;
use App\Models\PriceTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PriceTableResource extends Resource
{
    protected static ?string $model = PriceTable::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';

    protected static string|UnitEnum|null $navigationGroup = 'Planejamento';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return \App\Models\ModuleSetting::isEnabled('module_planning')
            ? 'Planejamento'
            : 'Comercial';
    }

    protected static ?string $modelLabel = 'Tabela de Preços';

    protected static ?string $pluralModelLabel = 'Tabelas de Preços';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('admin_price_tables') && $user->hasPermission('admin_price_tables');
    }

    public static function form(Schema $schema): Schema
    {
        return PriceTableForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PriceTablesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPriceTables::route('/'),
            'create' => CreatePriceTable::route('/create'),
            'edit' => EditPriceTable::route('/{record}/edit'),
            'entries' => ManagePriceTableEntries::route('/{record}/entries'),
        ];
    }
}