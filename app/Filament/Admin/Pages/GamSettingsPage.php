<?php

namespace App\Filament\Admin\Pages;

use App\Models\GamSetting;
use App\Services\GoogleAdManagerService;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Crypt;
use Throwable;
use UnitEnum;

class GamSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Google Ad Manager (API)';

    protected static ?string $title = 'Integração Google Ad Manager (API)';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.admin.pages.gam-settings-page';

    public ?array $data = [];

    public bool $hasSavedCredentials = false;

    public string $savedServiceEmail = '';

    public string $savedNetworkName = '';

    public string $testStatus = '';

    public string $testFeedback = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $setting = GamSetting::current();

        if ($setting) {
            $this->hasSavedCredentials = $setting->hasCredentials();
            $this->savedServiceEmail = (string) ($setting->service_account_email ?? '');
            $this->savedNetworkName = (string) ($setting->network_name ?? '');
            $this->testStatus = (string) ($setting->last_test_status ?? '');
            $this->testFeedback = (string) ($setting->last_test_message ?? '');

            $this->form->fill([
                'is_active' => (bool) $setting->is_active,
                'network_code' => (string) ($setting->network_code ?? ''),
                'default_timezone' => (string) ($setting->default_timezone ?: 'America/Sao_Paulo'),
                'service_account_json' => '',
            ]);
        } else {
            $this->form->fill([
                'is_active' => false,
                'network_code' => '',
                'default_timezone' => 'America/Sao_Paulo',
                'service_account_json' => '',
            ]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Credenciais da API do Google Ad Manager (REST v1)')
                    ->description('O JSON da Service Account fica armazenado com criptografia no banco de dados. A autenticação OAuth2 é feita diretamente via OpenSSL/JWT, sem dependências externas.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Ativar integração automática com o Google Ad Manager')
                            ->helperText('Quando ativo, o módulo OPEC → Relatórios Ad Manager consulta pedidos e entregas diretamente da API.')
                            ->columnSpanFull(),
                        TextInput::make('network_code')
                            ->label('Network Code (Código da Rede GAM)')
                            ->placeholder('Ex.: 21783347309')
                            ->helperText('Encontrado no Google Ad Manager em: Administrador → Configurações globais → Código da rede.')
                            ->required()
                            ->maxLength(60),
                        TextInput::make('default_timezone')
                            ->label('Fuso Horário Padrão')
                            ->placeholder('America/Sao_Paulo')
                            ->default('America/Sao_Paulo')
                            ->maxLength(64),
                        Textarea::make('service_account_json')
                            ->label('Chave JSON da Service Account (Google Cloud)')
                            ->placeholder('Cole aqui o conteúdo completo do arquivo .json baixado no Google Cloud Console (deixe em branco para manter a chave atual já salva).')
                            ->helperText('Crie uma Service Account no Google Cloud com a "Google Ad Manager API" habilitada e adicione o e-mail dela como usuário no GAM (Administrador → Acesso e autorização → Contas de serviço).')
                            ->rows(10)
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $setting = GamSetting::current() ?? new GamSetting();

        $networkCode = preg_replace('/\D+/', '', (string) ($state['network_code'] ?? ''));
        if ($networkCode === '') {
            Notification::make()
                ->title('Network Code inválido')
                ->body('Informe apenas os números do Código da Rede do Google Ad Manager.')
                ->danger()
                ->send();

            return;
        }

        $rawJson = trim((string) ($state['service_account_json'] ?? ''));
        if ($rawJson !== '') {
            $decoded = json_decode($rawJson, true);
            if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
                Notification::make()
                    ->title('JSON da Service Account inválido')
                    ->body('Certifique-se de colar o JSON completo contendo "client_email" e "private_key".')
                    ->danger()
                    ->send();

                return;
            }

            $setting->service_account_email = (string) $decoded['client_email'];
            $setting->service_account_json = Crypt::encryptString($rawJson);
        } elseif (! $setting->hasCredentials()) {
            Notification::make()
                ->title('Chave JSON obrigatória')
                ->body('Cole o conteúdo do JSON da Service Account na primeira configuração.')
                ->danger()
                ->send();

            return;
        }

        $setting->is_active = (bool) ($state['is_active'] ?? false);
        $setting->network_code = $networkCode;
        $setting->default_timezone = trim((string) ($state['default_timezone'] ?? 'America/Sao_Paulo')) ?: 'America/Sao_Paulo';
        $setting->updated_by = auth()->id();
        $setting->save();

        app(GoogleAdManagerService::class)->clearTokenCache();

        $this->hasSavedCredentials = $setting->hasCredentials();
        $this->savedServiceEmail = (string) ($setting->service_account_email ?? '');
        $this->data['service_account_json'] = '';

        Notification::make()
            ->title('Configurações do Google Ad Manager salvas!')
            ->success()
            ->send();
    }

    public function testConnection(): void
    {
        $setting = GamSetting::current();
        if (! $setting || ! $setting->hasCredentials() || blank($setting->network_code)) {
            Notification::make()
                ->title('Salve as credenciais antes de testar')
                ->warning()
                ->send();

            return;
        }

        try {
            $info = app(GoogleAdManagerService::class)->testConnection($setting);
            $msg = "Conectado com sucesso à rede \"{$info['display_name']}\" (Código {$info['network_code']} • Moeda {$info['currency_code']} • Fuso {$info['time_zone']}).";

            $setting->update([
                'network_name' => $info['display_name'],
                'last_tested_at' => now(),
                'last_test_status' => 'ok',
                'last_test_message' => $msg,
            ]);

            $this->savedNetworkName = $info['display_name'];
            $this->testStatus = 'ok';
            $this->testFeedback = $msg;

            Notification::make()
                ->title('Conexão com Ad Manager validada!')
                ->body($msg)
                ->success()
                ->send();
        } catch (Throwable $e) {
            $msg = $e->getMessage();

            $setting->update([
                'last_tested_at' => now(),
                'last_test_status' => 'error',
                'last_test_message' => $msg,
            ]);

            $this->testStatus = 'error';
            $this->testFeedback = $msg;

            Notification::make()
                ->title('Falha na conexão com o Ad Manager')
                ->body($msg)
                ->danger()
                ->send();
        }
    }
}
