<?php

namespace App\Filament\Admin\Resources\PriceTables\Tables;

use App\Filament\Admin\Resources\PriceTables\PriceTableResource;
use App\Models\PriceTable;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;

class PriceTablesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Tabela')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('vehicle.name')
                    ->label('Veículo')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('region_label')
                    ->label('Praça / Rede')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('entries_count')
                    ->label('Itens')
                    ->counts('entries')
                    ->sortable(),
                Tables\Columns\TextColumn::make('valid_from')
                    ->label('Início')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('valid_until')
                    ->label('Fim')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('manageEntries')
                    ->label('Itens')
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn (PriceTable $record) => PriceTableResource::getUrl('entries', ['record' => $record])),
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-printer')
                    ->url(fn (PriceTable $record) => route('admin.price-tables.pdf', ['priceTable' => $record]))
                    ->openUrlInNewTab(),
                Action::make('syncProducts')
                    ->label('Sincronizar Catálogo')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->action(function (PriceTable $record): void {
                        $synced = $record->syncToPlanProducts();
                        Notification::make()
                            ->title("{$synced} item(ns) sincronizado(s) nos Produtos & Aproveitamentos.")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}