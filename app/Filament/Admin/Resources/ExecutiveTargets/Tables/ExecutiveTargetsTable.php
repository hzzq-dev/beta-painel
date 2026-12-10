<?php

namespace App\Filament\Admin\Resources\ExecutiveTargets\Tables;

use App\Models\ExecutiveTarget;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExecutiveTargetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('executive.name')
                    ->label('Executivo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('reference_month')
                    ->label('Competência')
                    ->formatStateUsing(fn (ExecutiveTarget $record): string => str_pad((string) $record->reference_month, 2, '0', STR_PAD_LEFT) . '/' . $record->reference_year)
                    ->sortable(),
                TextColumn::make('group_name')
                    ->label('Escopo')
                    ->badge()
                    ->color(fn (?string $state): string => $state ? 'info' : 'gray')
                    ->formatStateUsing(fn (?string $state): string => $state ?: 'Meta Geral'),
                TextColumn::make('target_amount')
                    ->label('Meta')
                    ->money('BRL')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Executivo')
                    ->relationship('executive', 'name'),
                SelectFilter::make('reference_month')
                    ->label('Mês')
                    ->options([
                        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
                    ]),
            ])
            ->recordActions([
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
