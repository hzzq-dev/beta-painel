<?php

namespace App\Filament\Admin\Resources\Clients\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label('ID')
                    ->badge()
                    ->formatStateUsing(fn (?int $state): string => '#' . str_pad((string) ($state ?? 0), 2, '0', STR_PAD_LEFT))
                    ->sortable(),
                TextColumn::make('person_type')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'PJ' ? 'info' : 'warning'),
                TextColumn::make('name')
                    ->label('Razão Social / Nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('document')
                    ->label('CNPJ / CPF')
                    ->searchable(),
                TextColumn::make('email_nf')
                    ->label('E-mail NF/F')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('person_type')
                    ->label('Tipo')
                    ->options([
                        'PJ' => 'Pessoa Jurídica',
                        'PF' => 'Pessoa Física',
                    ]),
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
