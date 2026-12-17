<?php

namespace App\Filament\Admin\Resources\EmployeeLeaves;

use App\Filament\Admin\Resources\EmployeeLeaves\Pages\CreateEmployeeLeave;
use App\Filament\Admin\Resources\EmployeeLeaves\Pages\EditEmployeeLeave;
use App\Filament\Admin\Resources\EmployeeLeaves\Pages\ListEmployeeLeaves;
use App\Models\Company;
use App\Models\EmployeeLeave;
use App\Models\ModuleSetting;
use App\Models\User;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeLeaveResource extends Resource
{
    protected static ?string $model = EmployeeLeave::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Gestão de Pessoas';

    protected static ?string $modelLabel = 'Férias / Ausência';

    protected static ?string $pluralModelLabel = 'Férias, Folgas & Ausências';

    protected static ?string $navigationLabel = 'Férias, Folgas & Ausências';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return ModuleSetting::isEnabled('admin_hr', true) && $user->hasPermission('admin_hr');
    }

    public static function form(Schema $schema): Schema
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
            ->components([
                Section::make('Colaborador & Tipo de Ausência')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Colaborador / Usuário')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (Set $set, $state): void {
                                if ($state) {
                                    $companyId = User::whereKey($state)->value('company_id');
                                    if ($companyId) {
                                        $set('company_id', $companyId);
                                    }
                                }
                            })
                            ->required(),
                        Select::make('company_id')
                            ->label('Empresa / Razão Social')
                            ->relationship('company', 'legal_name')
                            ->getOptionLabelFromRecordUsing(fn (Company $c): string => $c->display_name)
                            ->searchable(['legal_name', 'trade_name', 'cnpj'])
                            ->preload()
                            ->helperText('Preenchida automaticamente conforme a empresa atual do colaborador.'),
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
                    ]),

                Section::make('Período Aquisitivo & Gozo')
                    ->columns(3)
                    ->schema([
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
                            ->visible(fn (Get $get): bool => $get('leave_type') === 'ferias')
                            ->columnSpan(2),
                        TextInput::make('sell_days')
                            ->label('Abono Pecuniário (dias vendidos)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(10)
                            ->default(0)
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
                        FileUpload::make('attachment_path')
                            ->label('Anexo (Atestado, Aviso ou Recibo de Férias)')
                            ->disk('public')
                            ->directory('hr/leaves')
                            ->visibility('public')
                            ->maxSize(10240)
                            ->openable()
                            ->downloadable()
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Observações')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Colaborador')
                    ->description(fn (EmployeeLeave $record): ?string => collect([$record->user?->registration_number ? "Mat. {$record->user->registration_number}" : null, $record->user?->job_title])->filter()->implode(' • ') ?: null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company.legal_name')
                    ->label('Razão Social')
                    ->formatStateUsing(fn (?string $state, EmployeeLeave $record): string => $record->company?->trade_name ?: ($state ?: '—'))
                    ->sortable(),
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
                    ->alignCenter()
                    ->sortable(),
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
            ->defaultSort('start_date', 'desc')
            ->filters([
                SelectFilter::make('company_id')
                    ->label('Razão Social')
                    ->relationship('company', 'legal_name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('user_id')
                    ->label('Colaborador')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('leave_type')
                    ->label('Tipo')
                    ->options(EmployeeLeave::leaveTypeOptions()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(EmployeeLeave::statusOptions()),
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeLeaves::route('/'),
            'create' => CreateEmployeeLeave::route('/create'),
            'edit' => EditEmployeeLeave::route('/{record}/edit'),
        ];
    }
}
