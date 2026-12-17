<?php

namespace App\Filament\Admin\Resources\PlanFonts;

use App\Filament\Admin\Resources\PlanFonts\Pages\CreatePlanFont;
use App\Filament\Admin\Resources\PlanFonts\Pages\EditPlanFont;
use App\Filament\Admin\Resources\PlanFonts\Pages\ListPlanFonts;
use App\Filament\Admin\Resources\PlanFonts\Schemas\PlanFontForm;
use App\Filament\Admin\Resources\PlanFonts\Tables\PlanFontsTable;
use App\Models\PlanFont;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PlanFontResource extends Resource
{
    protected static ?string $model = PlanFont::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-language';

    protected static string|UnitEnum|null $navigationGroup = 'Planejamento';

    protected static ?string $modelLabel = 'Fonte do PPTX';

    protected static ?string $pluralModelLabel = 'Fontes do PPTX';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('module_planning') && \App\Models\ModuleSetting::isEnabled('admin_planning_fonts') && $user->hasPermission('admin_planning');
    }

    public static function form(Schema $schema): Schema
    {
        return PlanFontForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanFontsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanFonts::route('/'),
            'create' => CreatePlanFont::route('/create'),
            'edit' => EditPlanFont::route('/{record}/edit'),
        ];
    }
}