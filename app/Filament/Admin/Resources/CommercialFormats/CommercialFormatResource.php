<?php

namespace App\Filament\Admin\Resources\CommercialFormats;

use App\Filament\Admin\Resources\CommercialFormats\Pages\CreateCommercialFormat;
use App\Filament\Admin\Resources\CommercialFormats\Pages\EditCommercialFormat;
use App\Filament\Admin\Resources\CommercialFormats\Pages\ListCommercialFormats;
use App\Filament\Admin\Resources\CommercialFormats\Schemas\CommercialFormatForm;
use App\Filament\Admin\Resources\CommercialFormats\Tables\CommercialFormatsTable;
use App\Models\CommercialFormat;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class CommercialFormatResource extends Resource
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('admin_cadastros') && $user->hasPermission('admin_cadastros');
    }
    protected static ?string $model = CommercialFormat::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?string $modelLabel = 'Formato Comercial';

    protected static ?string $pluralModelLabel = 'Aproveitamento Comercial';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return CommercialFormatForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommercialFormatsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommercialFormats::route('/'),
            'create' => CreateCommercialFormat::route('/create'),
            'edit' => EditCommercialFormat::route('/{record}/edit'),
        ];
    }
}
