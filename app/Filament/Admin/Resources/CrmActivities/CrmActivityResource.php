<?php

namespace App\Filament\Admin\Resources\CrmActivities;

use App\Filament\Admin\Resources\CrmActivities\Pages\CreateCrmActivity;
use App\Filament\Admin\Resources\CrmActivities\Pages\EditCrmActivity;
use App\Filament\Admin\Resources\CrmActivities\Pages\ListCrmActivities;
use App\Models\Client;
use App\Models\CrmActivity;
use App\Models\CrmContactType;
use App\Models\CrmSegment;
use App\Models\CrmSituation;
use App\Models\User;
use App\Models\Vehicle;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CrmActivityResource extends Resource
{

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasPermission')) {
            return false;
        }

        return \App\Models\ModuleSetting::isEnabled('module_crm') && $user->hasPermission('admin_crm');
    }
    protected static ?string $model = CrmActivity::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $modelLabel = 'Atividade / Visita';

    protected static ?string $pluralModelLabel = 'Atividades / Visitas';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Dados do Atendimento')
                ->columns(3)
                ->schema([
                    Select::make('user_id')
                        ->label('Executivo')
                        ->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn () => auth()->id())
                        ->searchable()
                        ->required(),
                    DatePicker::make('activity_date')
                        ->label('Data')
                        ->default(now())
                        ->required(),
                    TimePicker::make('activity_time')
                        ->label('Hora')
                        ->seconds(false)
                        ->required(),
                    Select::make('crm_contact_type_id')
                        ->label('Tipo de Contato')
                        ->options(fn (): array => CrmContactType::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->required(),
                    Select::make('client_id')
                        ->label('Vincular Cliente Cadastrado (opcional)')
                        ->options(fn (): array => Client::orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (Set $set, $state): void {
                            if (! $state) {
                                return;
                            }
                            $client = Client::find($state);
                            if (! $client) {
                                return;
                            }
                            $set('advertiser_name', $client->name);
                            if (! empty($client->address)) {
                                $set('address', $client->address);
                            }
                            if (! empty($client->phone)) {
                                $set('phone', $client->phone);
                            }
                            if (! empty($client->email)) {
                                $set('email', $client->email);
                            }
                        })
                        ->columnSpan(2),
                    TextInput::make('advertiser_name')
                        ->label('Anunciante')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),
                    Select::make('crm_segment_id')
                        ->label('Segmento')
                        ->options(fn (): array => CrmSegment::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('address')
                        ->label('Endereço')
                        ->maxLength(255)
                        ->columnSpan(2),
                    TextInput::make('address_number')
                        ->label('Número')
                        ->maxLength(30),
                    TextInput::make('address_complement')
                        ->label('Complemento')
                        ->maxLength(120),
                    TextInput::make('phone')
                        ->label('Telefone')
                        ->maxLength(40),
                    TextInput::make('mobile')
                        ->label('Celular')
                        ->maxLength(40),
                    TextInput::make('contact_name')
                        ->label('Contato')
                        ->required()
                        ->maxLength(150),
                    TextInput::make('email')
                        ->label('E-mail')
                        ->email()
                        ->maxLength(180),
                    Toggle::make('client_on_air')
                        ->label('Cliente está no ar?')
                        ->default(false),
                    Textarea::make('development')
                        ->label('Desenvolvimento (detalhes do contato)')
                        ->rows(4)
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make('Situação e Desdobramento')
                ->columns(2)
                ->schema([
                    Select::make('crm_situation_id')
                        ->label('Situação')
                        ->options(fn (): array => CrmSituation::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                        ->live()
                        ->required()
                        ->columnSpanFull(),

                    TextInput::make('followup_days')
                        ->label('Retornar em (Dias)')
                        ->numeric()
                        ->live(debounce: 250)
                        ->afterStateUpdated(function (Set $set, Get $get, $state): void {
                            if (is_numeric($state) && (int) $state >= 0) {
                                $base = $get('activity_date') ? Carbon::parse($get('activity_date')) : now();
                                $set('followup_date', $base->copy()->addDays((int) $state)->format('Y-m-d'));
                            }
                        })
                        ->visible(fn (Get $get): bool => (bool) optional(CrmSituation::find($get('crm_situation_id')))->requires_followup),

                    DatePicker::make('followup_date')
                        ->label('Data do Retorno')
                        ->visible(fn (Get $get): bool => (bool) optional(CrmSituation::find($get('crm_situation_id')))->requires_followup),

                    CheckboxList::make('deal_vehicle_ids')
                        ->label('Veículos do Negócio Fechado')
                        ->options(fn (): array => Vehicle::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->columns(3)
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => (bool) optional(CrmSituation::find($get('crm_situation_id')))->is_closed_deal),

                    TextInput::make('deal_value')
                        ->label('Valor (R$)')
                        ->numeric()
                        ->prefix('R$')
                        ->visible(fn (Get $get): bool => (bool) optional(CrmSituation::find($get('crm_situation_id')))->is_closed_deal),

                    DatePicker::make('deal_start_date')
                        ->label('Data Início')
                        ->visible(fn (Get $get): bool => (bool) optional(CrmSituation::find($get('crm_situation_id')))->is_closed_deal),

                    Radio::make('deal_end_type')
                        ->label('Término')
                        ->options([
                            'por_dia' => 'Por Dia',
                            'indeterminada' => 'Indeterminada',
                        ])
                        ->inline()
                        ->live()
                        ->visible(fn (Get $get): bool => (bool) optional(CrmSituation::find($get('crm_situation_id')))->is_closed_deal),

                    DatePicker::make('deal_end_date')
                        ->label('Data de Término')
                        ->visible(fn (Get $get): bool => (bool) optional(CrmSituation::find($get('crm_situation_id')))->is_closed_deal && $get('deal_end_type') === 'por_dia'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('activity_date', 'desc')
            ->columns([
                TextColumn::make('activity_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('activity_time')
                    ->label('Hora')
                    ->formatStateUsing(fn (?string $state): string => $state ? substr($state, 0, 5) : '-'),
                TextColumn::make('user.name')
                    ->label('Executivo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('advertiser_name')
                    ->label('Anunciante')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contactType.name')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('situation.name')
                    ->label('Situação')
                    ->badge()
                    ->color(fn (CrmActivity $record): string => $record->situation?->color ?: 'gray'),
                TextColumn::make('followup_date')
                    ->label('Retorno')
                    ->date('d/m/Y')
                    ->placeholder('-'),
                TextColumn::make('deal_value')
                    ->label('Valor Fechado')
                    ->money('BRL')
                    ->placeholder('-'),
                IconColumn::make('client_on_air')
                    ->label('No ar?')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Executivo')
                    ->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('crm_situation_id')
                    ->label('Situação')
                    ->options(fn (): array => CrmSituation::orderBy('sort_order')->pluck('name', 'id')->all()),
                SelectFilter::make('crm_contact_type_id')
                    ->label('Tipo de Contato')
                    ->options(fn (): array => CrmContactType::orderBy('sort_order')->pluck('name', 'id')->all()),
                SelectFilter::make('crm_segment_id')
                    ->label('Segmento')
                    ->options(fn (): array => CrmSegment::orderBy('name')->pluck('name', 'id')->all()),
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
            'index' => ListCrmActivities::route('/'),
            'create' => CreateCrmActivity::route('/create'),
            'edit' => EditCrmActivity::route('/{record}/edit'),
        ];
    }
}