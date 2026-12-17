<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Models\AccessProfile;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->description(fn (User $record): ?string => collect([$record->job_title, $record->department])->filter()->implode(' • ') ?: null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company.legal_name')
                    ->label('Razão Social')
                    ->formatStateUsing(fn (?string $state, User $record): string => $record->company?->trade_name ?: ($state ?: '—'))
                    ->description(fn (User $record): ?string => $record->company?->cnpj ?: null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vehicle.name')
                    ->label('Veículo / Emissora')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('contract_type')
                    ->label('Regime')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => $state ? (User::contractTypeOptions()[$state] ?? strtoupper($state)) : '—'),
                TextColumn::make('employment_status')
                    ->label('Situação')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'active' => 'success',
                        'vacation' => 'info',
                        'leave' => 'warning',
                        'terminated' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => User::employmentStatusOptions()[$state ?: 'active'] ?? 'Ativo'),
                TextColumn::make('role')
                    ->label('Perfil')
                    ->badge()
                    ->color(fn (User $record): string => $record->profileBadgeColor())
                    ->formatStateUsing(fn (User $record): string => $record->profileLabel() . ($record->use_custom_permissions ? ' *' : '')),
                TextColumn::make('manager.name')
                    ->label('Gestor')
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Login')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('company_id')
                    ->label('Razão Social')
                    ->relationship('company', 'legal_name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('vehicle_id')
                    ->label('Veículo / Emissora')
                    ->relationship('vehicle', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('contract_type')
                    ->label('Regime')
                    ->options(User::contractTypeOptions()),
                SelectFilter::make('employment_status')
                    ->label('Situação Funcional')
                    ->options(User::employmentStatusOptions()),
                SelectFilter::make('role')
                    ->label('Perfil de Acesso')
                    ->options(fn (): array => collect(AccessProfile::allCached())->mapWithKeys(fn ($p, $slug) => [$slug => $p['name']])->all()),
                TernaryFilter::make('is_active')
                    ->label('Possui Login Ativo'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ficha / Editar')
                    ->visible(fn (User $record): bool => (auth()->user()?->isSuperAdmin() ?? false) || ! $record->isSuperAdmin()),
            ]);
    }
}
