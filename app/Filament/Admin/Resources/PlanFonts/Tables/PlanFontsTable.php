<?php

namespace App\Filament\Admin\Resources\PlanFonts\Tables;

use App\Models\PlanFont;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanFontsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Fonte')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (PlanFont $r): string => "Família PPTX: {$r->family_name}"),
                TextColumn::make('usage_role')
                    ->label('Aplicação')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (?string $state): string => PlanFont::roleOptions()[$state] ?? (string) $state),
                TextColumn::make('file_path')
                    ->label('Arquivo')
                    ->formatStateUsing(fn (?string $state): string => $state ? basename($state) : 'Somente nome PPTX')
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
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