<?php

namespace App\Filament\Admin\Resources\InsertionOrders\Pages;

use App\Filament\Admin\Resources\InsertionOrders\InsertionOrderResource;
use App\Models\MailSetting;
use App\Services\PiNotificationService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Throwable;

class EditInsertionOrder extends EditRecord
{
    protected static string $resource = InsertionOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('send_pi_email')
                ->label(fn (): string => filled($this->record->notification_sent_at) ? 'Reenviar E-mail' : 'Enviar E-mail da PI')
                ->icon('heroicon-o-envelope')
                ->color('warning')
                ->modalHeading('Enviar Notificação da PI por E-mail')
                ->modalDescription(fn (): string => ($this->record->origin ?? 'internal') === 'external'
                    ? 'Envia o resumo com o arquivo da PI anexada pela agência. Separe múltiplos e-mails por vírgula.'
                    : 'Envia o resumo da PI com o PDF oficial anexado. Separe múltiplos e-mails por vírgula.')
                ->modalSubmitActionLabel('Enviar Agora')
                ->schema([
                    TextInput::make('recipients')
                        ->label('Destinatários')
                        ->default(fn (): string => (string) (MailSetting::current()?->notification_emails ?: config('pi_notifications.to', '')))
                        ->placeholder('christina@..., opec@...')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $svc = app(PiNotificationService::class);
                    $emails = $svc->parseRecipients((string) ($data['recipients'] ?? ''));

                    if ($emails === []) {
                        Notification::make()
                            ->title('Informe ao menos um e-mail válido.')
                            ->danger()
                            ->send();

                        return;
                    }

                    try {
                        $result = $svc->send($this->record, $emails);
                        if (! ($result['sent'] ?? false)) {
                            Notification::make()
                                ->title('Não foi possível enviar o e-mail')
                                ->body((string) ($result['reason'] ?? 'Verifique o anexo e as configurações de e-mail.'))
                                ->danger()
                                ->persistent()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('E-mail enviado com sucesso para: ' . implode(', ', $emails))
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Erro ao enviar e-mail')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            Action::make('external_pdf')
                ->label('Abrir PI Anexada')
                ->icon('heroicon-o-paper-clip')
                ->color('success')
                ->visible(fn (): bool => ($this->record->origin ?? 'internal') === 'external' and filled($this->record->external_document_path))
                ->url(fn (): string => route('portal.orders.external-file', $this->record))
                ->openUrlInNewTab(),
            Action::make('portal_edit')
                ->label('Abrir na Grade Visual')
                ->icon('heroicon-o-calendar-days')
                ->color('info')
                ->visible(fn (): bool => ($this->record->origin ?? 'internal') !== 'external')
                ->url(fn (): string => route('portal.orders.edit', $this->record)),
            Action::make('pdf')
                ->label('Abrir PDF')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->visible(fn (): bool => ($this->record->origin ?? 'internal') !== 'external')
                ->url(fn (): string => route('portal.orders.pdf', $this->record))
                ->openUrlInNewTab(),
            DeleteAction::make()->label('Excluir'),
            ForceDeleteAction::make()->label('Excluir Permanentemente'),
            RestoreAction::make()->label('Restaurar'),
        ];
    }
}
