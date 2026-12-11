<?php

namespace App\Filament\Admin\Pages;

use App\Models\MailSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

class MailSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Configurações de E-mail';

    protected static ?string $title = 'Configurações de E-mail';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.admin.pages.mail-settings-page';

    public ?array $data = [];

    public bool $hasSavedPassword = false;

    public string $testStatus = '';

    public string $testFeedback = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $setting = MailSetting::current();

        if ($setting) {$this->hasSavedPassword = filled($setting->password);$this->form->fill([
                'is_active' => (bool) $setting->is_active,
                'auto_send_enabled' => (bool) $setting->auto_send_enabled,
                'mailer' => $this->normalizeMailer((string) ($setting->mailer ?: 'smtp')),
                'host' => (string) ($setting->host ?? ''),
                'port' => (int) ($setting->port ?: 465),
                'scheme' => $this->normalizeScheme((string) ($setting->scheme ?: 'none')),
                'username' => (string) ($setting->username ?? ''),
                'password' => '',
                'from_address' => (string) ($setting->from_address ?? ''),
                'from_name' => (string) ($setting->from_name ?? ''),
                'notification_emails' => (string) ($setting->notification_emails ?? ''),
            ]);
        } else {
            $this->form->fill([
                'is_active' => true,
                'auto_send_enabled' => true,
                'mailer' => $this->normalizeMailer((string) config('mail.default', 'smtp')),
                'host' => (string) config('mail.mailers.smtp.host', 'smtp.hostinger.com'),
                'port' => (int) config('mail.mailers.smtp.port', 465),
                'scheme' => $this->normalizeScheme((string) (config('mail.mailers.smtp.scheme') ?: 'smtps')),
                'username' => (string) (config('mail.mailers.smtp.username') ?? ''),
                'password' => '',
                'from_address' => (string) (config('mail.from.address') ?? ''),
                'from_name' => (string) (config('mail.from.name') ?? 'OPEC Digital'),
                'notification_emails' => (string) config('pi_notifications.to', ''),
            ]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Servidor de Saída (SMTP)')
                    ->description('As credenciais ficam salvas no banco (com senha criptografada) e substituem os valores do .env automaticamente.')
                    ->columns(3)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Usar estas configurações de SMTP do painel')
                            ->columnSpanFull(),
                        Toggle::make('auto_send_enabled')
                            ->label('Disparar e-mail automático (PI externa cadastrada ou PI interna aprovada)')
                            ->columnSpanFull(),
                        Select::make('mailer')
                            ->label('Mailer')
                            ->options([
                                'smtp' => 'SMTP',
                                'sendmail' => 'Sendmail',
                                'log' => 'Log (apenas teste em arquivo)',
                            ])
                            ->live()
                            ->required(),
                        TextInput::make('host')
                            ->label('Host SMTP')
                            ->placeholder('smtp.hostinger.com')
                            ->required(fn (Get $get): bool => ($get('mailer') ?? 'smtp') === 'smtp')
                            ->maxLength(191),
                        TextInput::make('port')
                            ->label('Porta')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->required(),
                        Select::make('scheme')
                            ->label('Criptografia (MAIL_SCHEME)')
                            ->options([
                                'smtps' => 'smtps (SSL — Porta 465)',
                                'smtp' => 'smtp (STARTTLS — Porta 587)',
                                'none' => 'Sem criptografia',
                            ])
                            ->required(),
                        TextInput::make('username')
                            ->label('Usuário SMTP')
                            ->placeholder('fluxo@hzzq.com.br')
                            ->maxLength(191),
                        TextInput::make('password')
                            ->label('Senha SMTP')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn (): string => $this->hasSavedPassword ? '•••••••• (deixe em branco para manter)' : 'Digite a senha do e-mail')
                            ->helperText(fn (): ?string => $this->hasSavedPassword ? 'Já existe uma senha criptografada salva. Só preencha se quiser alterar.' : null)
                            ->maxLength(255),
                        TextInput::make('from_address')
                            ->label('E-mail Remetente (From Address)')
                            ->email()
                            ->placeholder('fluxo@hzzq.com.br')
                            ->required()
                            ->maxLength(191)
                            ->columnSpan(2),
                        TextInput::make('from_name')
                            ->label('Nome do Remetente (From Name)')
                            ->placeholder('OPEC Digital')
                            ->required()
                            ->maxLength(191),
                    ]),

                Section::make('Destinatários das Notificações de PI')
                    ->description('Informe quem deve receber o e-mail de "NOVO PI" com o resumo e o PDF anexado. Separe vários e-mails por vírgula.')
                    ->schema([
                        Textarea::make('notification_emails')
                            ->label('E-mails de Destino')
                            ->rows(3)
                            ->placeholder('christina@seudominio.com.br, financeiro@seudominio.com.br')
                            ->helperText('Você pode alterar esta lista quando quiser sem mexer em arquivos do servidor.')
                            ->maxLength(2000),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_email')
                ->label('Enviar E-mail de Teste')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->modalHeading('Testar Envio de E-mail')
                ->modalDescription('Salva as configurações atuais e envia uma mensagem de teste para confirmar que o servidor SMTP está respondendo.')
                ->modalSubmitActionLabel('Enviar Teste Agora')
                ->schema([
                    TextInput::make('recipient')
                        ->label('Enviar teste para')
                        ->email()
                        ->default(fn (): string => (string) (auth()->user()?->email ?? ''))
                        ->placeholder('seuemail@dominio.com.br')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->sendTestEmail((string) ($data['recipient'] ?? ''));
                }),
            Action::make('save')
                ->label('Salvar Configurações')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        $state =$this->form->getState();

        $mailer =$this->normalizeMailer((string) ($state['mailer'] ?? 'smtp'));$scheme = $this->normalizeScheme((string) ($state['scheme'] ?? 'smtps'));

        $setting = MailSetting::current() ?? new MailSetting();
        $setting->fill([
            'is_active' => (bool) ($state['is_active'] ?? true),
            'auto_send_enabled' => (bool) ($state['auto_send_enabled'] ?? true),
            'mailer' => $mailer,
            'host' => trim((string) ($state['host'] ?? '')),
            'port' => (int) ($state['port'] ?? 465),
            'scheme' => $scheme === 'none' ? null : $scheme,
            'username' => trim((string) ($state['username'] ?? '')),
            'from_address' => trim((string) ($state['from_address'] ?? '')),
            'from_name' => trim((string) ($state['from_name'] ?? '')),
            'notification_emails' => trim((string) ($state['notification_emails'] ?? '')),
        ]);

        $plainPass = (string) ($state['password'] ?? '');
        if (trim($plainPass) !== '') {$setting->password = Crypt::encryptString($plainPass);$this->hasSavedPassword = true;
            $this->data['password'] = '';
        }

        $setting->save();
        MailSetting::applyRuntimeConfig();

        Notification::make()
            ->title('Configurações de e-mail salvas com sucesso.')
            ->success()
            ->send();
    }

    public function sendTestEmail(string $recipient): void
    {
        $this->testStatus = '';$this->testFeedback = '';

        $email = trim($recipient);
        if ($email === '' or ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->testStatus = 'error';$this->testFeedback = 'Informe um e-mail de destino válido para o teste.';

            Notification::make()->title($this->testFeedback)->danger()->send();

            return;
        }

        try {
            $this->save();
        } catch (ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?: 'Verifique os campos obrigatórios do formulário.';
            $this->testStatus = 'error';
            $this->testFeedback = 'Corrija o cadastro antes de testar: ' .$firstError;

            Notification::make()->title('Erro de validação')->body($firstError)->danger()->persistent()->send();

            return;
        } catch (Throwable $e) {$this->testStatus = 'error';
            $this->testFeedback = 'Erro ao salvar antes do teste: ' .$e->getMessage();

            Notification::make()->title('Erro ao salvar')->body($e->getMessage())->danger()->persistent()->send();

            return;
        }

        try {
            $activeMailer = (string) config('mail.default');
            $activeHost = (string) config('mail.mailers.smtp.host');$activePort = (string) config('mail.mailers.smtp.port');

            $body = "Olá!\n\nEste é um e-mail de teste enviado pelo painel administrativo (Comercial Rede Pampa).\n"
                . "Se você recebeu esta mensagem, a configuração SMTP está funcionando corretamente.\n\n"
                . "Data/Hora: " . now()->format('d/m/Y H:i:s');

            Mail::raw($body, function ($message) use ($email) {
                $message->to($email)->subject('Teste de SMTP - Comercial Rede Pampa');
            });

            $this->testStatus = 'success';
            $this->testFeedback = 'E-mail de teste enviado para ' .$email . ' às ' . now()->format('H:i:s')
                . ' (mailer: ' . $activeMailer . ' | ' . $activeHost . ':' .$activePort . ').';

            Notification::make()
                ->title('E-mail de teste enviado para ' . $email)
                ->success()
                ->send();
        } catch (Throwable $e) {$this->testStatus = 'error';
            $this->testFeedback = 'Falha no envio SMTP: ' .$e->getMessage();

            Notification::make()
                ->title('Falha ao enviar e-mail de teste')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    private function normalizeMailer(string $val): string
    {
        $val = strtolower(trim($val));

        return in_array($val, ['smtp', 'sendmail', 'log'], true) ?$val : 'smtp';
    }

    private function normalizeScheme(string $val): string
    {
        $val = strtolower(trim($val));
        if ($val === 'ssl' or$val === 'smtps') {
            return 'smtps';
        }
        if ($val === 'tls' or $val === 'starttls' or$val === 'smtp') {
            return 'smtp';
        }
        if ($val === 'none' or$val === '') {
            return 'none';
        }

        return 'smtps';
    }
}
