<?php

namespace App\Filament\Admin\Resources\CommercialFormats\Tables;

use App\Models\CommercialFormat;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CommercialFormatsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Aproveitamento Comercial')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('unit_type')
                    ->label('Cobrança')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'cpm' => 'primary',
                        'pacote' => 'gray',
                        default => 'success',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'cpm' => 'CPM (1.000 imp.)',
                        'pacote' => 'Valor Fechado',
                        default => 'Inserção',
                    }),
                TextColumn::make('scope_type')
                    ->label('Vínculo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'todos' => 'success',
                        'grupo' => 'info',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (CommercialFormat $record): string => $record->scope_label),
                TextColumn::make('table_price')
                    ->label('Valor Tabela')
                    ->money('BRL')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('unit_type')
                    ->label('Cobrança')
                    ->options([
                        'insercao' => 'Inserção',
                        'cpm' => 'CPM (Digital)',
                        'pacote' => 'Valor Fechado',
                    ]),
                SelectFilter::make('scope_type')
                    ->label('Tipo de Vínculo')
                    ->options([
                        'todos' => 'Todos os Veículos',
                        'grupo' => 'Grupo / Vertical',
                        'veiculo' => 'Veículo Específico',
                    ]),
                SelectFilter::make('vehicle_id')
                    ->label('Veículo')
                    ->relationship('vehicle', 'name'),
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
