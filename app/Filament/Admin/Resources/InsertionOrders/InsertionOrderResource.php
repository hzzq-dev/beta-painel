<?php

namespace App\Filament\Admin\Resources\InsertionOrders;

use App\Filament\Admin\Resources\InsertionOrders\Pages\CreateInsertionOrder;
use App\Filament\Admin\Resources\InsertionOrders\Pages\EditInsertionOrder;
use App\Filament\Admin\Resources\InsertionOrders\Pages\ListInsertionOrders;
use App\Filament\Admin\Resources\InsertionOrders\Schemas\InsertionOrderForm;
use App\Filament\Admin\Resources\InsertionOrders\Tables\InsertionOrdersTable;
use App\Models\InsertionOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class InsertionOrderResource extends Resource
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('admin_commercial') && $user->hasPermission('admin_commercial');
    }
    protected static ?string $model = InsertionOrder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?string $modelLabel = 'Pedido de Inserção (PI)';

    protected static ?string $pluralModelLabel = 'Pedidos de Inserção (PI)';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return InsertionOrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InsertionOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInsertionOrders::route('/'),
            'create' => CreateInsertionOrder::route('/create'),
            'edit' => EditInsertionOrder::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
