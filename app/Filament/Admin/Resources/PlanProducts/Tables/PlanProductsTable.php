<?php

namespace App\Filament\Admin\Resources\PlanProducts\Tables;

use App\Filament\Admin\Resources\PlanProducts\PlanProductResource;
use App\Models\PlanProduct;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PlanProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('vehicle.name')
                    ->label('Veículo')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Produto / Projeto')
                    ->description(fn (PlanProduct $record): ?string => $record->frequency_schedule ?: $record->determination)
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('category')
                    ->label('Categoria')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => PlanProduct::categoryOptions()[$state] ?? (string) $state),
                TextColumn::make('items_count')
                    ->label('Entregas')
                    ->counts('items')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('base_table_price')
                    ->label('Tabela')
                    ->money('BRL')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('vehicle_id')
                    ->label('Veículo')
                    ->relationship('vehicle', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('category')
                    ->label('Categoria')
                    ->options(PlanProduct::categoryOptions()),
            ])
            ->recordActions([
                Action::make('duplicate')
                    ->label('Duplicar')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->action(function (PlanProduct $record) {
                        $copy = $record->duplicateWithRelations();
                        Notification::make()
                            ->title("Produto duplicado: {$copy->name}")
                            ->success()
                            ->send();

                        return redirect()->to(PlanProductResource::getUrl('edit', ['record' => $copy]));
                    }),
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}