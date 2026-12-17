<?php

namespace App\Filament\Admin\Resources\CrmWorklogs;

use App\Filament\Admin\Resources\CrmWorklogs\Pages\ManageCrmWorklogs;
use App\Models\CrmJustification;
use App\Models\CrmWorklog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CrmWorklogResource extends Resource
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('module_crm') && $user->hasPermission('admin_crm');
    }
    protected static ?string $model = CrmWorklog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $modelLabel = 'Registro de Expediente';

    protected static ?string $pluralModelLabel = 'Controle de Expediente';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Executivo')
                ->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            DatePicker::make('work_date')
                ->label('Data')
                ->default(now())
                ->required(),
            TimePicker::make('started_at')
                ->label('Início do Expediente')
                ->seconds(false),
            TimePicker::make('lunch_start_at')
                ->label('Início do Almoço')
                ->seconds(false),
            TimePicker::make('lunch_end_at')
                ->label('Fim do Almoço')
                ->seconds(false),
            TimePicker::make('ended_at')
                ->label('Fim do Expediente')
                ->seconds(false),
            Select::make('crm_justification_id')
                ->label('Justificativa')
                ->options(fn (): array => CrmJustification::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                ->searchable()
                ->columnSpanFull(),
            Textarea::make('notes')
                ->label('Observações')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('work_date', 'desc')
            ->columns([
                TextColumn::make('work_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Executivo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('started_at')
                    ->label('Início')
                    ->formatStateUsing(fn (?string $state): string => $state ? substr($state, 0, 5) : '-'),
                TextColumn::make('lunch_start_at')
                    ->label('Almoço (Saída)')
                    ->formatStateUsing(fn (?string $state): string => $state ? substr($state, 0, 5) : '-'),
                TextColumn::make('lunch_end_at')
                    ->label('Almoço (Volta)')
                    ->formatStateUsing(fn (?string $state): string => $state ? substr($state, 0, 5) : '-'),
                TextColumn::make('ended_at')
                    ->label('Término')
                    ->formatStateUsing(fn (?string $state): string => $state ? substr($state, 0, 5) : '-'),
                TextColumn::make('justification.name')
                    ->label('Justificativa')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Executivo')
                    ->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all()),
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

    public static function getPages(): array
    {
        return [
            'index' => ManageCrmWorklogs::route('/'),
        ];
    }
}