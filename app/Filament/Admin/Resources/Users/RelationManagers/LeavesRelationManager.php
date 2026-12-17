<?php

namespace App\Filament\Admin\Resources\Users\RelationManagers;

use App\Models\EmployeeLeave;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeavesRelationManager extends RelationManager
{
    protected static string $relationship = 'leaves';

    protected static ?string $title = 'Férias, Folgas & Ausências';

    protected static ?string $modelLabel = 'Registro';

    protected static ?string $pluralModelLabel = 'Férias, Folgas & Ausências';

    public function form(Schema $schema): Schema
    {
        $recalcDays = function (Get $get, Set $set): void {
            $start = $get('start_date');
            $end = $get('end_date');
            if ($start && $end) {
                try {
                    $s = Carbon::parse($start);
                    $e = Carbon::parse($end);
                    if ($e->greaterThanOrEqualTo($s)) {
                        $set('days_count', $s->diffInDays($e) + 1);
                    }
                } catch (\Throwable) {
                }
            } elseif (! $start && ! $end) {
                $set('days_count', 0);
            }
        };

        return $schema
            ->columns(3)
            ->components([
                Select::make('leave_type')
                    ->label('Tipo')
                    ->options(EmployeeLeave::leaveTypeOptions())
                    ->default('ferias')
                    ->live()
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options(EmployeeLeave::statusOptions())
                    ->default('approved')
                    ->live()
                    ->required(),
                TextInput::make('acquisition_label')
                    ->label('Período Aquisitivo')
                    ->placeholder('Ex: 2024/2025')
                    ->maxLength(30)
                    ->visible(fn (Get $get): bool => $get('leave_type') === 'ferias'),

                DatePicker::make('acquisition_due_date')
                    ->label('Vencimento')
                    ->displayFormat('d/m/Y')
                    ->live()
                    ->afterStateUpdated(function (Set $set, $state): void {
                        if ($state) {
                            try {
                                $due = Carbon::parse($state);
                                $set('acquisition_limit_date', $due->copy()->addMonthsNoOverflow(11)->toDateString());
                            } catch (\Throwable) {
                            }
                        }
                    })
                    ->visible(fn (Get $get): bool => $get('leave_type') === 'ferias'),
                DatePicker::make('acquisition_limit_date')
                    ->label('Data Limite')
                    ->displayFormat('d/m/Y')
                    ->visible(fn (Get $get): bool => $get('leave_type') === 'ferias'),
                TextInput::make('payment_status')
                    ->label('Situação Pagamento')
                    ->placeholder('Ex: EM ABERTO, PG 14/11/2025 15 DIAS')
                    ->default('EM ABERTO')
                    ->maxLength(120)
                    ->visible(fn (Get $get): bool => $get('leave_type') === 'ferias'),

                DatePicker::make('start_date')
                    ->label('Início Gozo / Ausência')
                    ->displayFormat('d/m/Y')
                    ->live()
                    ->afterStateUpdated($recalcDays)
                    ->required(fn (Get $get): bool => $get('leave_type') !== 'ferias' || $get('status') !== 'open'),
                DatePicker::make('end_date')
                    ->label('Término Gozo / Ausência')
                    ->displayFormat('d/m/Y')
                    ->live()
                    ->afterStateUpdated($recalcDays)
                    ->afterOrEqual('start_date')
                    ->required(fn (Get $get): bool => $get('leave_type') !== 'ferias' || $get('status') !== 'open'),
                TextInput::make('days_count')
                    ->label('Dias Gozo')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->helperText('0 se o período ainda estiver EM ABERTO.'),

                TextInput::make('sell_days')
                    ->label('Abono Pecuniário (dias vendidos)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(10)
                    ->default(0)
                    ->visible(fn (Get $get): bool => $get('leave_type') === 'ferias'),
                FileUpload::make('attachment_path')
                    ->label('Anexo (Atestado, Aviso/Recibo de Férias)')
                    ->disk('public')
                    ->directory('hr/leaves')
                    ->visibility('public')
                    ->openable()
                    ->downloadable()
                    ->columnSpan(2),
                Textarea::make('notes')
                    ->label('Observações')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('leave_type')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ferias' => 'success',
                        'folga' => 'info',
                        'atestado', 'licenca_medica' => 'warning',
                        'falta_injustificada' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => EmployeeLeave::leaveTypeOptions()[$state] ?? $state),
                TextColumn::make('acquisition_label')
                    ->label('Per. Aquisitivo')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('acquisition_due_date')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('acquisition_limit_date')
                    ->label('Limite')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('payment_status')
                    ->label('Situação Pagamento')
                    ->placeholder('—'),
                TextColumn::make('start_date')
                    ->label('Início Gozo')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('Término Gozo')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('days_count')
                    ->label('Dias')
                    ->suffix(' d')
                    ->alignCenter(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'gray',
                        'approved' => 'info',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => EmployeeLeave::statusOptions()[$state] ?? $state),
            ])
            ->defaultSort('acquisition_label', 'asc')
            ->headerActions([
                Action::make('generate_periods')
                    ->label('Gerar Períodos Aquisitivos')
                    ->icon('heroicon-o-sparkles')
                    ->color('gray')
                    ->action(function (): void {
                        /** @var User $owner */
                        $owner = $this->getOwnerRecord();
                        if (! $owner->admission_date) {
                            Notification::make()
                                ->title('Informe a Data de Admissão primeiro')
                                ->body('Preencha a Data de Admissão na aba Vínculo, Razão Social & Lotação e salve antes de gerar os períodos.')
                                ->warning()
                                ->send();
                            return;
                        }
                        $count = $owner->generateVacationPeriods();
                        Notification::make()
                            ->title($count > 0 ? "{$count} período(s) aquisitivo(s) gerado(s)" : 'Todos os períodos já estavam gerados')
                            ->success()
                            ->send();
                    }),
                CreateAction::make()->label('Lançar Férias / Ausência'),
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ]);
    }
}
