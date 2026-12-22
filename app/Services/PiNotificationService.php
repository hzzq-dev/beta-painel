<?php

namespace App\Services;

use App\Mail\NewInsertionOrderMail;
use App\Models\InsertionOrder;
use App\Models\MailSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class PiNotificationService
{
    public function parseRecipients(?string $raw = null): array
    {
        $source = $raw !== null ? $raw : (string) config('pi_notifications.to', '');
        $parts = preg_split('/[,;\s]+/', trim($source)) ?: [];

        $valid = [];
        foreach ($parts as $email) {
            $email = trim($email);
            if ($email !== '' and filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $valid[] = $email;
            }
        }

        return array_values(array_unique($valid));
    }

    public function send(InsertionOrder $order, ?array $recipients = null): array
    {
        MailSetting::applyRuntimeConfig();

        $to = $recipients !== null ? $recipients : $this->parseRecipients();
        if ($to === []) {
            return ['sent' => false, 'reason' => 'Nenhum e-mail de destino configurado em Administração -> Configurações de E-mail.'];
        }

        $order->load(['vehicle', 'client', 'agency', 'executive', 'items.commercialFormat']);

        $payload = $this->buildPayload($order);
        $attachmentPath = null;
        $attachmentData = null;
        $attachmentName = null;
        $attachmentMime = null;

        if (($order->origin ?? 'internal') === 'external') {
            $fullPath = $this->resolveExternalDocumentPath($order);
            if (! $fullPath) {
                return [
                    'sent' => false,
                    'reason' => 'Esta PI externa não possui arquivo anexado. Anexe a PI da agência antes de enviar o e-mail.',
                ];
            }

            $ext = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'pdf';
            $safePi = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $order->pi_number);
            $attachmentPath = $fullPath;
            $attachmentName = 'P.I.' . $safePi . '.' . $ext;
            $attachmentMime = mime_content_type($fullPath) ?: 'application/pdf';
        } else {
            $attachmentData = $this->renderInternalPdf($order);
            $safePi = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $order->pi_number);
            $attachmentName = 'P.I.' . $safePi . '.pdf';
            $attachmentMime = 'application/pdf';
        }

        Mail::to($to)->send(new NewInsertionOrderMail(
            payload: $payload,
            attachmentPath: $attachmentPath,
            attachmentData: $attachmentData,
            attachmentName: $attachmentName,
            attachmentMime: $attachmentMime,
        ));

        $order->updateQuietly(['notification_sent_at' => now()]);

        return ['sent' => true, 'recipients' => $to];
    }

    private function buildPayload(InsertionOrder $order): array
    {
        $mesesAbrev = [
            1 => 'jan', 2 => 'fev', 3 => 'mar', 4 => 'abr',
            5 => 'mai', 6 => 'jun', 7 => 'jul', 8 => 'ago',
            9 => 'set', 10 => 'out', 11 => 'nov', 12 => 'dez',
        ];
        $mesAbrev = $mesesAbrev[(int) $order->reference_month] ?? str_pad((string) $order->reference_month, 2, '0', STR_PAD_LEFT);
        $ano2 = substr((string) $order->reference_year, -2);

        $clientSnap = is_array($order->client_snapshot) ? $order->client_snapshot : [];
        $clientName = trim((string) (
            $order->client?->trade_name
            ?: ($order->client?->name
            ?: ($clientSnap['nome'] ?? 'Cliente não informado'))
        ));
        $clientUpper = mb_strtoupper($clientName);

        $vehicleSnap = is_array($order->vehicle_snapshot) ? $order->vehicle_snapshot : [];
        $vehicleName = trim((string) ($order->vehicle?->name ?: ($vehicleSnap['nome'] ?? '—')));

        $agencySnap = is_array($order->agency_snapshot) ? $order->agency_snapshot : [];
        $agencyLabel = 'Direto';
        if ($order->billing_type === 'agency') {
            $agencyLabel = trim((string) ($order->agency?->display_name ?: ($agencySnap['nomeFantasia'] ?? $agencySnap['fantasia'] ?? $agencySnap['razao'] ?? 'Agência')));
        }

        $executiveName = trim((string) ($order->executive?->name ?: ($order->media_seller ?: '—')));

        $campaignPeriod = $this->formatPeriod($order);

        $products = [];
        if ($order->items->isNotEmpty()) {
            foreach ($order->items as $item) {
                $desc = trim((string) ($item->description ?? ''));
                $fmt = trim((string) ($item->format_label ?: ($item->commercialFormat?->name ?? '')));
                $line = '';
                if ($desc !== '' and $fmt !== '') {
                    $line = $desc . ' (' . $fmt . ')';
                } elseif ($desc !== '') {
                    $line = $desc;
                } elseif ($fmt !== '') {
                    $line = $fmt;
                }
                if ($item->pricing_model === 'cpm' and (int) $item->impressions > 0) {
                    $impFmt = number_format((int) $item->impressions, 0, ',', '.');
                    $line = trim($line . ' - ' . $impFmt . ' imp. (CPM)');
                }
                if ($line !== '') {
                    $products[] = $line;
                }
            }
        } elseif (filled($order->external_products)) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $order->external_products) ?: [];
            foreach ($lines as $l) {
                $l = trim($l);
                if ($l !== '') {
                    $products[] = $l;
                }
            }
        }

        if ($products === []) {
            if (filled($order->product_name)) {
                $products[] = trim((string) $order->product_name);
            } elseif (filled($order->campaign_name)) {
                $products[] = trim((string) $order->campaign_name);
            } else {
                $products[] = 'Conforme PI anexa';
            }
        }

        $subjectLine = sprintf('NOVO PI: %s/%s - %s - %s', $mesAbrev, $ano2, $order->pi_number, $clientUpper);

        return [
            'subjectLine' => $subjectLine,
            'clientName' => $clientUpper,
            'netTotal' => (float) $order->net_total,
            'vehicleName' => $vehicleName,
            'agencyLabel' => $agencyLabel,
            'executiveName' => $executiveName,
            'campaignPeriod' => $campaignPeriod,
            'publicationLink' => trim((string) ($order->publication_link ?? '')),
            'products' => $products,
        ];
    }

    private function formatPeriod(InsertionOrder $order): string
    {
        $start = $order->start_date;
        $end = $order->end_date;

        if ($start and $end) {
            if ($start->isSameDay($end)) {
                return $start->format('d/m/Y');
            }
            if ($start->month === $end->month and $start->year === $end->year) {
                return $start->format('d') . ' a ' . $end->format('d/m/Y');
            }

            return $start->format('d/m/Y') . ' a ' . $end->format('d/m/Y');
        }

        if ($start) {
            return $start->format('d/m/Y');
        }

        if ($end) {
            return $end->format('d/m/Y');
        }

        return str_pad((string) $order->reference_month, 2, '0', STR_PAD_LEFT) . '/' . $order->reference_year;
    }

    private function renderInternalPdf(InsertionOrder $order): string
    {
        $v = $order->vehicle;
        $veiDefault = [
            'id' => $v?->id ?? '',
            'nome' => $v?->name ?? '',
            'sigla' => $v?->sigla ?: strtoupper((string) ($v?->name ?? 'REDE PAMPA')),
            'grupo' => $v?->group_name ?: 'Jornal',
            'empresa' => $v?->company_name ?: 'Rede Pampa de Comunicação',
            'endereco' => $v?->address ?? '',
            'cep' => $v?->zip_code ?? '',
            'cidade' => $v?->city ?? '',
            'uf' => $v?->state ?? '',
            'fone' => $v?->phone ?? '',
            'logoData' => $v?->logo_path ? asset('storage/' . $v->logo_path) : '',
            'logoModo' => $v?->logo_mode ?: 'imagem',
        ];
        $vei = array_merge($veiDefault, is_array($order->vehicle_snapshot) ? $order->vehicle_snapshot : []);

        $c = $order->client;
        $isPf = $c?->person_type === 'PF';
        $cliDefault = [
            'id' => $c?->id ?? '',
            'codigo' => (int) ($c?->code ?? 0),
            'tipoPessoa' => $isPf ? 'PF' : 'PJ',
            'nome' => $c ? ($isPf ? $c->name : ($c->trade_name ?: $c->name)) : '',
            'razao' => ($c and ! $isPf) ? $c->name : '',
            'cnpj' => ($c and ! $isPf) ? ($c->document ?? '') : '',
            'cpf' => ($c and $isPf) ? ($c->document ?? '') : '',
            'dataNascimento' => $c?->birth_date ? $c->birth_date->format('Y-m-d') : '',
            'endereco' => $c?->address ?? '',
            'cep' => $c?->zip_code ?? '',
            'cidade' => $c?->city ?? '',
            'uf' => $c?->state ?? '',
            'emailNf' => $c?->email_nf ?: ($c?->email ?? ''),
            'emailCob' => $c?->email_billing ?: ($c?->email ?? ''),
        ];
        $cli = array_merge($cliDefault, is_array($order->client_snapshot) ? $order->client_snapshot : []);

        $a = $order->agency;
        $agDefault = [
            'id' => $a?->id ?? '',
            'razao' => $a?->name ?? '',
            'endereco' => $a?->address ?? '',
            'cep' => $a?->zip_code ?? '',
            'cidade' => $a?->city ?? '',
            'uf' => $a?->state ?? '',
            'cnpj' => $a?->cnpj ?? '',
            'fone' => $a?->phone ?? '',
            'descontoPadrao' => (float) ($a?->default_commission_percent ?? 20),
        ];
        $ag = array_merge($agDefault, is_array($order->agency_snapshot) ? $order->agency_snapshot : []);

        $linhas = $order->items->map(function ($item) {
            $rawDays = $item->days ?? [];
            $days = [];
            if (is_array($rawDays) && $rawDays !== []) {
                if (array_is_list($rawDays)) {
                    foreach ($rawDays as $d) {
                        $dInt = (int) $d;
                        if ($dInt >= 1 && $dInt <= 31) {
                            $days[$dInt] = min(99, ($days[$dInt] ?? 0) + 1);
                        }
                    }
                } else {
                    foreach ($rawDays as $dayKey => $qty) {
                        $dInt = (int) $dayKey;
                        $qInt = min(99, max(0, (int) $qty));
                        if ($dInt >= 1 && $dInt <= 31 && $qInt > 0) {
                            $days[$dInt] = $qInt;
                        }
                    }
                }
                ksort($days, SORT_NUMERIC);
            }

            return [
                'peca' => $item->description ?? '',
                'aproveitamento' => $item->format_label ?: ($item->commercialFormat?->name ?? ''),
                'material' => $item->material ?: 'EMAIL',
                'colocacao' => $item->placement ?: 'INDETERMINADO',
                'tipoCobranca' => in_array($item->pricing_model, ['insercao', 'cpm', 'pacote'], true) ? $item->pricing_model : 'insercao',
                'impressoes' => (int) ($item->impressions ?? 0),
                'dataInicio' => optional($item->start_date)->format('Y-m-d') ?: '',
                'dataFim' => optional($item->end_date)->format('Y-m-d') ?: '',
                'custoUnitario' => (float) $item->unit_price,
                'descontoItem' => (float) ($item->discount_percent ?? 0),
                'dias' => $days,
            ];
        })->values()->all();

        if ($linhas === []) {
            $linhas[] = [
                'peca' => $order->campaign_name ?: 'Veiculação',
                'aproveitamento' => $order->product_name ?: '',
                'material' => 'EMAIL',
                'colocacao' => 'INDETERMINADO',
                'tipoCobranca' => 'pacote',
                'impressoes' => 0,
                'dataInicio' => optional($order->start_date)->format('Y-m-d') ?: '',
                'dataFim' => optional($order->end_date)->format('Y-m-d') ?: '',
                'custoUnitario' => (float) $order->gross_total,
                'descontoItem' => 0,
                'dias' => [],
            ];
        }

        $discountPct = (float) $order->discount_percent;
        if ($discountPct == 0.0 and $order->billing_type === 'agency' and (float) $order->agency_commission_percent > 0) {
            $discountPct = (float) $order->agency_commission_percent;
        }

        $piData = [
            'numero' => $order->pi_number,
            'mes' => (int) $order->reference_month,
            'ano' => (int) $order->reference_year,
            'modalidade' => $order->billing_type === 'agency' ? 'AGENCIA' : 'DIRETO',
            'veiculo' => $vei,
            'campanha' => $order->campaign_name ?? '',
            'produto' => $order->product_name ?? '',
            'emissao' => optional($order->issue_date)->format('Y-m-d') ?: now()->toDateString(),
            'inicio' => optional($order->start_date)->format('Y-m-d') ?: '',
            'termino' => optional($order->end_date)->format('Y-m-d') ?: '',
            'agencia' => $ag,
            'cliente' => $cli,
            'linhas' => $linhas,
            'prazo' => $order->payment_terms ?? '',
            'vencimento' => optional($order->due_date)->format('Y-m-d') ?: '',
            'descontoPadrao' => $discountPct,
            'exibirSomenteBruto' => (bool) ($order->display_gross_only ?? false),
            'midia' => $order->media_seller ?: ($order->executive?->name ?? ''),
            'contatoCliente' => $order->client_contact ?? '',
            'observacoes' => $order->notes ?? '',
        ];

        $logoDataUri = null;
        if ($order->vehicle?->logo_path) {
            $fullPath = storage_path('app/public/' . $order->vehicle->logo_path);
            if (is_file($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/png';
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
            }
        }

        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $piData['mes'], (int) $piData['ano']);

        $pdf = Pdf::loadView('portal.orders.pdf', [
            'order' => $order,
            'pi' => $piData,
            'logoDataUri' => $logoDataUri,
            'daysInMonth' => $daysInMonth,
        ])->setPaper('a4', 'landscape');
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('isFontSubsettingEnabled', false);

        return $pdf->output();
    }

    private function resolveExternalDocumentPath(InsertionOrder $order): ?string
    {
        $relPath = trim((string) ($order->external_document_path ?? ''));
        if ($relPath === '') {
            return null;
        }

        if (Storage::disk('public')->exists($relPath)) {
            $path = Storage::disk('public')->path($relPath);
            if (is_file($path)) {
                return $path;
            }
        }

        if (Storage::disk('local')->exists($relPath)) {
            $path = Storage::disk('local')->path($relPath);
            if (is_file($path)) {
                return $path;
            }
        }

        $fallback = storage_path('app/public/' . ltrim($relPath, '/'));

        return is_file($fallback) ? $fallback : null;
    }
}
