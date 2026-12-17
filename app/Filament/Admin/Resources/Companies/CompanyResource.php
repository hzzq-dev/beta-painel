<?php

namespace App\Filament\Admin\Resources\Companies;

use App\Filament\Admin\Resources\Companies\Pages\CreateCompany;
use App\Filament\Admin\Resources\Companies\Pages\EditCompany;
use App\Filament\Admin\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use App\Models\ModuleSetting;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|UnitEnum|null $navigationGroup = 'Gestão de Pessoas';

    protected static ?string $modelLabel = 'Empresa / Razão Social';

    protected static ?string $pluralModelLabel = 'Empresas / Razões Sociais';

    protected static ?string $navigationLabel = 'Empresas / Razões Sociais';

    protected static ?int $navigationSort = 3;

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
        return $schema
            ->components([
                Section::make('Dados da Empresa (Razão Social)')
                    ->columns(3)
                    ->schema([
                        TextInput::make('code')
                            ->label('Código da Empresa')
                            ->placeholder('Ex: 4, 5, 6, 8, 9, 10, 19')
                            ->maxLength(20)
                            ->helperText('Exibido na coluna EMPRESA do quadro de escalas.'),
                        TextInput::make('unit_code')
                            ->label('Sigla / Unidade')
                            ->placeholder('Ex: EMPOA')
                            ->maxLength(30)
                            ->helperText('Agrupador lateral no relatório de férias (ex: EMPOA).'),
                        Select::make('segment')
                            ->label('Ramo / Segmento')
                            ->options(Company::segmentOptions())
                            ->default('radio')
                            ->required(),
                        TextInput::make('legal_name')
                            ->label('Razão Social')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),
                        TextInput::make('trade_name')
                            ->label('Nome Fantasia')
                            ->placeholder('Ex: TV Pampa, Rádio Liberdade, Jornal O Sul...')
                            ->maxLength(255),
                        TextInput::make('cnpj')
                            ->label('CNPJ')
                            ->placeholder('00.000.000/0000-00')
                            ->maxLength(30),
                        TextInput::make('city')
                            ->label('Cidade')
                            ->placeholder('Porto Alegre')
                            ->maxLength(120),
                        TextInput::make('state')
                            ->label('UF')
                            ->default('RS')
                            ->maxLength(2),
                        Toggle::make('is_active')
                            ->label('Empresa Ativa')
                            ->default(true)
                            ->inline(false),
                        Textarea::make('notes')
                            ->label('Observações')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Cód.')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('unit_code')
                    ->label('Unidade')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('legal_name')
                    ->label('Razão Social')
                    ->description(fn (Company $record): ?string => $record->trade_name ?: null)
                    ->searchable(['legal_name', 'trade_name', 'code'])
                    ->sortable(),
                TextColumn::make('cnpj')
                    ->label('CNPJ')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('segment')
                    ->label('Segmento')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'tv' => 'danger',
                        'radio' => 'warning',
                        'jornal' => 'info',
                        'internet' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => Company::segmentOptions()[$state] ?? $state),
                TextColumn::make('users_count')
                    ->label('Pessoas')
                    ->counts('users')
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->defaultSort('code')
            ->filters([
                SelectFilter::make('segment')
                    ->label('Segmento')
                    ->options(Company::segmentOptions()),
            ])
            ->recordActions([
                EditAction::make()->label('Editar'),
                DeleteAction::make()->label('Excluir'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }
}
