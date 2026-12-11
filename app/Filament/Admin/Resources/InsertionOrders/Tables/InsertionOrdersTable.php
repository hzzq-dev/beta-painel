<?php

namespace App\Filament\Admin\Resources\InsertionOrders\Tables;

use App\Models\Agency;
use App\Models\InsertionOrder;
use App\Models\InvoicingType;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InsertionOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('pi_number')
                    ->label('Nº PI')
                    ->description(fn (InsertionOrder $record): string => trim(
                        str_pad((string) $record->reference_month, 2, '0', STR_PAD_LEFT) . '/' . $record->reference_year
                        . (($record->origin ?? 'internal') === 'external' ? ' • Externa (Agência)' : '')
                    ))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vehicle.name')
                    ->label('Veículo')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client.name')
                    ->label('Anunciante')
                    ->wrap()
                    ->formatStateUsing(fn (InsertionOrder $record): string => $record->client?->trade_name ?: ($record->client?->name ?: '—'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('billing_type')
                    ->label('Modalidade')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'agency' ? 'warning' : 'gray')
                    ->formatStateUsing(fn (?string $state): string => $state === 'agency' ? 'Agência' : 'Direto'),
                TextColumn::make('invoicingType.name')
                    ->label('Tipo Faturamento')
                    ->badge()
                    ->color(fn (InsertionOrder $record): string => $record->invoicingType?->color ?: 'gray')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('agency.name')
                    ->label('Agência')
                    ->wrap()
                    ->placeholder('—')
                    ->state(fn (InsertionOrder $record): ?string => $record->billing_type === 'agency'
                        ? ($record->agency?->display_name ?: null)
                        : null)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('agency', function (Builder $q) use ($search): void {
                            $q->where('name', 'like', "%{$search}%");
                            if ($col = Agency::fantasyColumn()) {
                                $q->orWhere($col, 'like', "%{$search}%");
                            }
                        });
                    })
                    ->sortable(),
                TextColumn::make('executive.name')
                    ->label('Executivo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('net_total')
                    ->label('Líquido')
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'invoiced' => 'info',
                        'pending' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'draft' => 'Rascunho',
                        'pending' => 'Aguardando Aprovação',
                        'approved' => 'Aprovada',
                        'invoiced' => 'Faturada',
                        'cancelled' => 'Cancelada',
                        default => (string) $state,
                    }),
            ])
            ->filters([
                SelectFilter::make('executive_id')
                    ->label('Executivo')
                    ->relationship('executive', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('vehicle_id')
                    ->label('Veículo')
                    ->relationship('vehicle', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('agency_id')
                    ->label('Agência')
                    ->relationship('agency', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Agency $record): string => $record->display_name)
                    ->searchable()
                    ->preload(),
                SelectFilter::make('billing_type')
                    ->label('Modalidade')
                    ->options([
                        'direct' => 'Direto',
                        'agency' => 'Com Agência',
                    ]),
                SelectFilter::make('invoicing_type_id')
                    ->label('Tipo de Faturamento')
                    ->options(fn (): array => InvoicingType::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Rascunho',
                        'pending' => 'Aguardando Aprovação',
                        'approved' => 'Aprovada',
                        'invoiced' => 'Faturada',
                        'cancelled' => 'Cancelada',
                    ]),
                SelectFilter::make('origin')
                    ->label('Origem')
                    ->options([
                        'internal' => 'Gerada no Sistema',
                        'external' => 'Externa (Agência)',
                    ]),
                SelectFilter::make('reference_month')
                    ->label('Mês (Competência)')
                    ->options([
                        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
                    ]),
                Filter::make('reference_year')
                    ->label('Ano (Competência)')
                    ->schema([
                        TextInput::make('year')
                            ->label('Ano (Competência)')
                            ->numeric()
                            ->placeholder('Ex: ' . now()->year)
                            ->minValue(2020)
                            ->maxValue(2099),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            filled($data['year'] ?? null),
                            fn (Builder $q): Builder => $q->where('reference_year', (int) $data['year'])
                        );
                    }),
                Filter::make('issue_period')
                    ->label('Período de Emissão')
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        DatePicker::make('from')
                            ->label('Emissão de')
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('until')
                            ->label('Emissão até')
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                fn (Builder $q): Builder => $q->whereDate('issue_date', '>=', $data['from'])
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                fn (Builder $q): Builder => $q->whereDate('issue_date', '<=', $data['until'])
                            );
                    }),
                TrashedFilter::make()
                    ->label('Excluídas'),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->recordActions([
                Action::make('external_pdf')
                    ->label('PI Anexada')
                    ->icon('heroicon-o-paper-clip')
                    ->color('info')
                    ->visible(fn (InsertionOrder $record): bool => ($record->origin ?? 'internal') === 'external' and filled($record->external_document_path))
                    ->url(fn (InsertionOrder $record): string => route('portal.orders.external-file', $record))
                    ->openUrlInNewTab(),
                Action::make('portal_edit')
                    ->label('Grade Visual')
                    ->icon('heroicon-o-calendar-days')
                    ->color('warning')
                    ->visible(fn (InsertionOrder $record): bool => ($record->origin ?? 'internal') !== 'external')
                    ->url(fn (InsertionOrder $record): string => route('portal.orders.edit', $record)),
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-printer')
                    ->color('warning')
                    ->visible(fn (InsertionOrder $record): bool => ($record->origin ?? 'internal') !== 'external')
                    ->url(fn (InsertionOrder $record): string => route('portal.orders.pdf', $record))
                    ->openUrlInNewTab(),
                EditAction::make()->label('Admin'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
