<?php

namespace App\Filament\Admin\Resources\ExecutiveTargets;

use App\Filament\Admin\Resources\ExecutiveTargets\Pages\CreateExecutiveTarget;
use App\Filament\Admin\Resources\ExecutiveTargets\Pages\EditExecutiveTarget;
use App\Filament\Admin\Resources\ExecutiveTargets\Pages\ListExecutiveTargets;
use App\Filament\Admin\Resources\ExecutiveTargets\Schemas\ExecutiveTargetForm;
use App\Filament\Admin\Resources\ExecutiveTargets\Tables\ExecutiveTargetsTable;
use App\Models\ExecutiveTarget;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class ExecutiveTargetResource extends Resource
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('admin_commercial') && $user->hasPermission('admin_commercial');
    }
    protected static ?string $model = ExecutiveTarget::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?string $modelLabel = 'Meta Mensal';

    protected static ?string $pluralModelLabel = 'Metas Mensais';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return ExecutiveTargetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExecutiveTargetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExecutiveTargets::route('/'),
            'create' => CreateExecutiveTarget::route('/create'),
            'edit' => EditExecutiveTarget::route('/{record}/edit'),
        ];
    }
}
