<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Perfil')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'admin', 'super_admin' => 'danger',
                        'commercial_admin' => 'warning',
                        'planning_admin' => 'success',
                        'manager' => 'primary',
                        'planner' => 'success',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin', 'super_admin' => 'Super Admin',
                        'commercial_admin' => 'Admin Comercial',
                        'planning_admin' => 'Admin Planejamento',
                        'manager' => 'Gerência',
                        'planner' => 'Planejamento',
                        default => 'Executivo',
                    }),
                IconColumn::make('can_access_commercial')
                    ->label('Comercial')
                    ->boolean(),
                IconColumn::make('can_access_planning')
                    ->label('Planej.')
                    ->boolean(),
                TextColumn::make('manager.name')
                    ->label('Gerente')
                    ->placeholder('—')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Perfil')
                    ->options([
                        'super_admin' => 'Super Admin',
                        'commercial_admin' => 'Admin Comercial',
                        'planning_admin' => 'Admin Planejamento',
                        'manager' => 'Gerência',
                        'executive' => 'Executivo',
                        'planner' => 'Planejamento',
                    ]),
                SelectFilter::make('manager_id')
                    ->label('Gerente')
                    ->relationship('manager', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Editar')
                    ->visible(fn (User $record): bool => (auth()->user()?->isSuperAdmin() ?? false) || ! $record->isSuperAdmin()),
            ]);
    }
}