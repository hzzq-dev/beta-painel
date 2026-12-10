<?php

namespace App\Filament\Admin\Resources\Vehicles\Tables;

use App\Filament\Admin\Resources\Vehicles\VehicleResource;
use App\Models\Vehicle;
use App\Models\VehicleGroup;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VehiclesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')
                    ->label('Logo')
                    ->disk('public')
                    ->height(32),
                TextColumn::make('name')
                    ->label('Veículo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sigla')
                    ->label('Logo Texto')
                    ->badge(),
                TextColumn::make('group_name')
                    ->label('Grupo / Vertical')
                    ->badge()
                    ->color('info'),
                TextColumn::make('city')
                    ->label('Cidade')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('group_name')
                    ->label('Grupo / Vertical')
                    ->options(fn (): array => VehicleGroup::activeOptions()),
            ])
            ->recordActions([
                Action::make('duplicate')
                    ->label('Duplicar')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->url(fn (Vehicle $record): string => VehicleResource::getUrl('create', ['from' => $record->id])),
                EditAction::make()->label('Editar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
