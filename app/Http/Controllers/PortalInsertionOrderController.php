<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Client;
use App\Models\CommercialFormat;
use App\Models\InsertionOrder;
use App\Models\InvoicingType;
use App\Models\Vehicle;
use App\Models\VehicleGroup;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PortalInsertionOrderController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        if ($u && ! $u->canAccessCommercial() && $u->canAccessPlanning()) {
            return redirect()->route('portal.planning.index');
        }
        return $this->renderPortalIndex($request);
    }

    private function renderPortalIndex(Request $request): View
    {
        return $this->renderPortal($request, null, false);
    }

    public function create(Request $request): View
    {
        return $this->renderPortal($request, null, true);
    }

    public function edit(Request $request, InsertionOrder $order): View
    {
        $this->authorizeOrder($request, $order);

        return $this->renderPortal($request, $order, false);
    }

    public function savePi(Request $request): JsonResponse
    {
        $user = $request->user();
        $id = $request->input('id');
        $isUpdate = is_numeric($id) && (int) $id > 0;

        if ($isUpdate) {
            $order = InsertionOrder::findOrFail((int) $id);
            $this->authorizeOrder($request, $order);
        } else {
            $order = new InsertionOrder();
        }

        $validated = $request->validate([
            'sequencial' => ['required', 'integer', 'min:1'],
            'manualNumero' => ['boolean'],
            'numero' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'in:draft,pending,approved,invoiced,cancelled'],
            'campanha' => ['nullable', 'string', 'max:255'],
            'produto' => ['nullable', 'string', 'max:255'],
            'mes' => ['required', 'integer', 'between:1,12'],
            'ano' => ['required', 'integer', 'between:2020,2099'],
            'emissao' => ['required', 'date'],
            'inicio' => ['nullable', 'date'],
            'termino' => ['nullable', 'date'],
            'modalidade' => ['required', 'in:DIRETO,AGENCIA'],
            'tipoFaturamentoId' => ['nullable', 'integer', 'exists:invoicing_types,id'],
            'prazo' => ['nullable', 'string', 'max:120'],
            'vencimento' => ['nullable', 'date'],
            'descontoPadrao' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'exibirSomenteBruto' => ['nullable', 'boolean'],
            'midia' => ['nullable', 'string', 'max:255'],
            'contatoCliente' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string'],
            'veiculo' => ['nullable', 'array'],
            'cliente' => ['nullable', 'array'],
            'agencia' => ['nullable', 'array'],
            'linhas' => ['required', 'array', 'min:1'],
            'linhas.*.peca' => ['nullable', 'string', 'max:255'],
            'linhas.*.aproveitamento' => ['nullable', 'string', 'max:120'],
            'linhas.*.material' => ['nullable', 'string', 'max:120'],
            'linhas.*.colocacao' => ['nullable', 'string', 'max:120'],
            'linhas.*.tipoCobranca' => ['nullable', 'in:insercao,cpm,pacote'],
            'linhas.*.impressoes' => ['nullable', 'integer', 'min:0'],
            'linhas.*.dataInicio' => ['nullable', 'date'],
            'linhas.*.dataFim' => ['nullable', 'date'],
            'linhas.*.custoUnitario' => ['nullable', 'numeric', 'min:0'],
            'linhas.*.descontoItem' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'linhas.*.dias' => ['nullable', 'array'],
        ]);

        $veiculoInput = $validated['veiculo'] ?? [];
        $clienteInput = $validated['cliente'] ?? [];
        $agenciaInput = $validated['agencia'] ?? [];

        $vehicleId = isset($veiculoInput['id']) && is_numeric($veiculoInput['id'])
            ? Vehicle::whereKey((int) $veiculoInput['id'])->value('id')
            : null;

        $clientId = isset($clienteInput['id']) && is_numeric($clienteInput['id'])
            ? Client::whereKey((int) $clienteInput['id'])->value('id')
            : null;

        $isAgency = $validated['modalidade'] === 'AGENCIA';
        $invoicingTypeId = ! empty($validated['tipoFaturamentoId']) ? (int) $validated['tipoFaturamentoId'] : InvoicingType::defaultId();
        $agencyId = ($isAgency && isset($agenciaInput['id']) && is_numeric($agenciaInput['id']))
            ? Agency::whereKey((int) $agenciaInput['id'])->value('id')
            : null;

        $manualNumero = (bool) ($validated['manualNumero'] ?? false);
        $clientCode = (int) ($clienteInput['codigo'] ?? ($clientId ? Client::whereKey($clientId)->value('code') : 0));

        if ($manualNumero && filled($validated['numero'] ?? null)) {
            $piNumber = trim((string) $validated['numero']);
            $existsOther = InsertionOrder::withTrashed()
                ->where('pi_number', $piNumber)
                ->when($order->exists, fn ($q) => $q->where('id', '!=', $order->id))
                ->exists();
            if ($existsOther) {
                return response()->json([
                    'message' => "O número de PI {$piNumber} já está em uso.",
                ], 422);
            }
        } else {
            $dateStr = date('dmy', strtotime($validated['emissao']));
            $base = ((int) $validated['sequencial']) . str_pad((string) max(0, $clientCode), 2, '0', STR_PAD_LEFT) . $dateStr;
            $candidate = $base;
            $suffix = 1;
            while (
                InsertionOrder::withTrashed()
                    ->where('pi_number', $candidate)
                    ->when($order->exists, fn ($q) => $q->where('id', '!=', $order->id))
                    ->exists()
            ) {
                $candidate = $base . '-' . $suffix;
                $suffix++;
            }
            $piNumber = $candidate;
        }

        if ($vehicleId && isset($veiculoInput['logoData']) && str_starts_with((string) $veiculoInput['logoData'], 'data:image/')) {
            if ($user->isAdminOrManager()) {
                $savedPath = $this->storeBase64Logo((string) $veiculoInput['logoData']);
                if ($savedPath) {
                    Vehicle::whereKey($vehicleId)->update([
                        'logo_path' => $savedPath,
                        'logo_mode' => $veiculoInput['logoModo'] ?? 'imagem',
                    ]);
                    $veiculoInput['logoData'] = asset('storage/' . $savedPath);
                }
            }
        }

        $savedOrder = DB::transaction(function () use (
            $order,
            $validated,
            $user,
            $piNumber,
            $manualNumero,
            $isAgency,
            $invoicingTypeId,
            $vehicleId,
            $clientId,
            $agencyId,
            $veiculoInput,
            $clienteInput,
            $agenciaInput
        ) {
            $status = $validated['status'] ?? ($order->status ?: 'draft');
            if (! $user->isAdminOrManager() && ! in_array($status, ['draft', 'pending'], true)) {
                $status = $order->status ?: 'draft';
            }

            $order->fill([
                'sequential_number' => (int) $validated['sequencial'],
                'manual_number' => $manualNumero,
                'pi_number' => $piNumber,
                'billing_type' => $isAgency ? 'agency' : 'direct',
                'invoicing_type_id' => $invoicingTypeId,
                'vehicle_id' => $vehicleId,
                'client_id' => $clientId,
                'agency_id' => $agencyId,
                'executive_id' => $order->exists ? $order->executive_id : $user->id,
                'campaign_name' => $validated['campanha'] ?? '',
                'product_name' => $validated['produto'] ?? '',
                'reference_month' => (int) $validated['mes'],
                'reference_year' => (int) $validated['ano'],
                'issue_date' => $validated['emissao'],
                'start_date' => $validated['inicio'] ?: null,
                'end_date' => $validated['termino'] ?: null,
                'due_date' => $validated['vencimento'] ?: null,
                'payment_terms' => $validated['prazo'] ?? null,
                'media_seller' => $validated['midia'] ?? $user->name,
                'client_contact' => $validated['contatoCliente'] ?? null,
                'discount_percent' => (float) ($validated['descontoPadrao'] ?? 0),
                'agency_commission_percent' => $isAgency ? (float) ($validated['descontoPadrao'] ?? 0) : 0,
                'display_gross_only' => (bool) ($validated['exibirSomenteBruto'] ?? false),
                'status' => $status,
                'notes' => $validated['observacoes'] ?? null,
                'vehicle_snapshot' => $veiculoInput,
                'client_snapshot' => $clienteInput,
                'agency_snapshot' => $isAgency ? $agenciaInput : null,
            ]);
            $order->save();

            $order->items()->delete();

            foreach (array_values($validated['linhas']) as $index => $line) {
                $pricingModel = $line['tipoCobranca'] ?? 'insercao';
                $days = [];

                if ($pricingModel === 'insercao') {
                    $rawDias = $line['dias'] ?? [];
                    if (is_array($rawDias) && $rawDias !== []) {
                        if (array_is_list($rawDias)) {
                            foreach ($rawDias as $d) {
                                $dInt = (int) $d;
                                if ($dInt >= 1 && $dInt <= 31) {
                                    $days[$dInt] = min(99, ($days[$dInt] ?? 0) + 1);
                                }
                            }
                        } else {
                            foreach ($rawDias as $dayKey => $qty) {
                                $dInt = (int) $dayKey;
                                $qInt = min(99, max(0, (int) $qty));
                                if ($dInt >= 1 && $dInt <= 31 && $qInt > 0) {
                                    $days[$dInt] = $qInt;
                                }
                            }
                        }
                        ksort($days, SORT_NUMERIC);
                    }
                }

                $formatName = trim((string) ($line['aproveitamento'] ?? ''));
                $formatId = $formatName !== ''
                    ? CommercialFormat::where('name', $formatName)->value('id')
                    : null;

                $order->items()->create([
                    'vehicle_id' => $vehicleId,
                    'commercial_format_id' => $formatId,
                    'description' => $line['peca'] ?? '',
                    'format_label' => $formatName,
                    'material' => $line['material'] ?? 'EMAIL',
                    'placement' => $line['colocacao'] ?? 'INDETERMINADO',
                    'pricing_model' => $pricingModel,
                    'impressions' => $pricingModel === 'cpm' ? max(0, (int) ($line['impressoes'] ?? 0)) : null,
                    'start_date' => in_array($pricingModel, ['cpm', 'pacote'], true) ? ($line['dataInicio'] ?: null) : null,
                    'end_date' => in_array($pricingModel, ['cpm', 'pacote'], true) ? ($line['dataFim'] ?: null) : null,
                    'unit_price' => (float) ($line['custoUnitario'] ?? 0),
                    'discount_percent' => round(min(100, max(0, (float) ($line['descontoItem'] ?? 0))), 2),
                    'days' => $days,
                    'sort_order' => $index + 1,
                ]);
            }

            $order->recalculateTotals();

            return $order->fresh(['vehicle', 'client', 'agency', 'executive', 'items']);
        });

        return response()->json([
            'order' => $this->serializeOrder($savedOrder),
            'ultimoSequencial' => (int) InsertionOrder::withTrashed()->max('sequential_number'),
        ]);
    }

    public function deletePi(Request $request, InsertionOrder $order): JsonResponse
    {
        $this->authorizeOrder($request, $order);
        $order->delete();

        return response()->json(['ok' => true]);
    }

    public function saveClient(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $client = (is_numeric($id) && (int) $id > 0) ? Client::findOrFail((int) $id) : new Client();

        $tipo = $request->input('tipoPessoa', 'PJ') === 'PF' ? 'PF' : 'PJ';
        $docRaw = $tipo === 'PF' ? trim((string) $request->input('cpf', '')) : trim((string) $request->input('cnpj', ''));
        $doc = $docRaw !== '' ? $docRaw : null;

        $request->merge(['document_normalized' => $doc]);

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'razao' => ['nullable', 'string', 'max:255'],
            'document_normalized' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('clients', 'document')->ignore($client->id),
            ],
            'dataNascimento' => ['nullable', 'date'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'cep' => ['nullable', 'string', 'max:15'],
            'cidade' => ['nullable', 'string', 'max:100'],
            'uf' => ['nullable', 'string', 'max:5'],
            'emailNf' => ['nullable', 'string', 'max:255'],
            'emailCob' => ['nullable', 'string', 'max:255'],
        ], [
            'nome.required' => 'Informe o nome do cliente.',
            'document_normalized.unique' => 'Já existe um cliente cadastrado com este CPF/CNPJ.',
        ]);

        $client->fill([
            'person_type' => $tipo,
            'document' => $doc,
            'birth_date' => $tipo === 'PF' ? ($validated['dataNascimento'] ?: null) : null,
            'name' => $tipo === 'PF'
                ? $validated['nome']
                : (filled($validated['razao'] ?? null) ? $validated['razao'] : $validated['nome']),
            'trade_name' => $tipo === 'PJ' ? $validated['nome'] : null,
            'address' => $validated['endereco'] ?? null,
            'zip_code' => $validated['cep'] ?? null,
            'city' => $validated['cidade'] ?? null,
            'state' => filled($validated['uf'] ?? null) ? strtoupper((string) $validated['uf']) : null,
            'email' => $validated['emailNf'] ?? $validated['emailCob'] ?? null,
            'email_nf' => $validated['emailNf'] ?? null,
            'email_billing' => $validated['emailCob'] ?? null,
            'is_active' => true,
        ]);
        $client->save();

        return response()->json([
            'cliente' => $this->serializeClient($client->fresh()),
        ]);
    }

    public function deleteClient(Request $request, Client $client): JsonResponse
    {
        if (! $request->user()->isAdminOrManager()) {
            abort(403, 'Apenas administradores podem excluir clientes.');
        }

        $client->delete();

        return response()->json(['ok' => true]);
    }

    public function saveAgency(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $agency = (is_numeric($id) && (int) $id > 0) ? Agency::findOrFail((int) $id) : new Agency();

        $cnpjRaw = trim((string) $request->input('cnpj', ''));
        $cnpj = $cnpjRaw !== '' ? $cnpjRaw : null;
        $request->merge(['cnpj_normalized' => $cnpj]);

        $validated = $request->validate([
            'nomeFantasia' => ['nullable', 'string', 'max:255'],
            'razao' => ['required', 'string', 'max:255'],
            'cnpj_normalized' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('agencies', 'cnpj')->ignore($agency->id),
            ],
            'fone' => ['nullable', 'string', 'max:30'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'cep' => ['nullable', 'string', 'max:15'],
            'cidade' => ['nullable', 'string', 'max:100'],
            'uf' => ['nullable', 'string', 'max:5'],
            'descontoPadrao' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'razao.required' => 'Informe a Razão Social da agência.',
            'cnpj_normalized.unique' => 'Já existe uma agência cadastrada com este CNPJ.',
        ]);

        $agency->fill([
            'name' => $validated['razao'],
            'trade_name' => $agency->trade_name ?: $validated['razao'],
            'cnpj' => $cnpj,
            'phone' => $validated['fone'] ?? null,
            'address' => $validated['endereco'] ?? null,
            'zip_code' => $validated['cep'] ?? null,
            'city' => $validated['cidade'] ?? null,
            'state' => filled($validated['uf'] ?? null) ? strtoupper((string) $validated['uf']) : null,
            'default_commission_percent' => (float) ($validated['descontoPadrao'] ?? 20),
            'is_active' => true,
        ]);
        $agency->save();

        return response()->json([
            'agencia' => $this->serializeAgency($agency->fresh()),
        ]);
    }

    public function deleteAgency(Request $request, Agency $agency): JsonResponse
    {
        if (! $request->user()->isAdminOrManager()) {
            abort(403, 'Apenas administradores podem excluir agências.');
        }

        $agency->delete();

        return response()->json(['ok' => true]);
    }

    public function saveVehicle(Request $request): JsonResponse
    {
        if (! $request->user()->isAdminOrManager()) {
            abort(403, 'Apenas administradores podem gerenciar veículos.');
        }

        $id = $request->input('id');
        $vehicle = (is_numeric($id) && (int) $id > 0) ? Vehicle::findOrFail((int) $id) : new Vehicle();

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'sigla' => ['required', 'string', 'max:60'],
            'grupo' => ['nullable', 'string', 'max:60'],
            'empresa' => ['nullable', 'string', 'max:255'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'cep' => ['nullable', 'string', 'max:15'],
            'cidade' => ['nullable', 'string', 'max:100'],
            'uf' => ['nullable', 'string', 'max:5'],
            'fone' => ['nullable', 'string', 'max:30'],
            'logoData' => ['nullable', 'string'],
            'logoModo' => ['nullable', 'in:imagem,imagem_texto,texto'],
        ]);

        $grupo = trim((string) ($validated['grupo'] ?? 'Jornal')) ?: 'Jornal';
        VehicleGroup::firstOrCreate(['name' => $grupo], ['is_active' => true]);

        $mediaMap = [
            'jornal' => 'jornal',
            'digital' => 'digital',
            'rádio' => 'radio',
            'radio' => 'radio',
            'tv' => 'tv',
            'rede' => 'grupo',
        ];
        $mediaType = $mediaMap[mb_strtolower($grupo)] ?? 'jornal';

        $logoInput = (string) ($validated['logoData'] ?? '');
        if ($logoInput === '') {
            $vehicle->logo_path = null;
        } elseif (str_starts_with($logoInput, 'data:image/')) {
            $savedPath = $this->storeBase64Logo($logoInput);
            if ($savedPath) {
                $vehicle->logo_path = $savedPath;
            }
        }

        $vehicle->fill([
            'name' => $validated['nome'],
            'sigla' => $validated['sigla'],
            'group_name' => $grupo,
            'media_type' => $mediaType,
            'company_name' => $validated['empresa'] ?? 'Rede Pampa de Comunicação',
            'address' => $validated['endereco'] ?? null,
            'zip_code' => $validated['cep'] ?? null,
            'city' => $validated['cidade'] ?? null,
            'state' => filled($validated['uf'] ?? null) ? strtoupper((string) $validated['uf']) : null,
            'phone' => $validated['fone'] ?? null,
            'logo_mode' => $validated['logoModo'] ?? 'imagem',
            'is_active' => true,
        ]);
        $vehicle->save();

        return response()->json([
            'veiculo' => $this->serializeVehicle($vehicle->fresh()),
        ]);
    }

    public function deleteVehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        if (! $request->user()->isAdminOrManager()) {
            abort(403, 'Apenas administradores podem excluir veículos.');
        }

        $vehicle->delete();

        return response()->json(['ok' => true]);
    }

    public function saveFormat(Request $request): JsonResponse
    {
        if (! $request->user()->isAdminOrManager()) {
            abort(403, 'Apenas administradores podem gerenciar aproveitamentos comerciais.');
        }

        $id = $request->input('id');
        $format = (is_numeric($id) && (int) $id > 0) ? CommercialFormat::findOrFail((int) $id) : new CommercialFormat();

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'tipoCobranca' => ['nullable', 'in:insercao,cpm,pacote'],
            'valor' => ['nullable', 'numeric', 'min:0'],
            'vinculo' => ['nullable', 'string', 'max:100'],
            'vehicleIds' => ['nullable', 'array'],
            'vehicleIds.*' => ['integer'],
        ]);

        $vinculo = trim((string) ($validated['vinculo'] ?? 'todos'));
        $scopeType = 'todos';
        $scopeGroup = null;
        $vehicleId = null;
        $rawIds = array_values(array_unique(array_filter(array_map('intval', $validated['vehicleIds'] ?? []), fn ($v) => $v > 0)));
        $validVehicleIds = $rawIds !== [] ? Vehicle::whereIn('id', $rawIds)->pluck('id')->map(fn ($v) => (int) $v)->values()->all() : [];

        if (str_starts_with($vinculo, 'grupo:')) {
            $scopeType = 'grupo';
            $scopeGroup = trim(substr($vinculo, 6));
            $validVehicleIds = [];
        } elseif (str_starts_with($vinculo, 'vei:')) {
            $vid = (int) substr($vinculo, 4);
            if ($vid > 0 && Vehicle::whereKey($vid)->exists()) {
                $scopeType = 'veiculo';
                $vehicleId = $vid;
                if (! in_array($vid, $validVehicleIds, true)) {
                    array_unshift($validVehicleIds, $vid);
                }
            }
        } elseif ($validVehicleIds !== []) {
            $scopeType = 'veiculo';
            $vehicleId = $validVehicleIds[0];
            $vinculo = 'vei:' . $vehicleId;
        }

        $format->fill([
            'scope_type' => $scopeType,
            'scope_group' => $scopeGroup,
            'vehicle_id' => $vehicleId,
            'vehicle_ids' => $scopeType === 'veiculo' ? $validVehicleIds : null,
            'name' => $validated['nome'],
            'unit_type' => $validated['tipoCobranca'] ?? 'insercao',
            'table_price' => (float) ($validated['valor'] ?? 0),
            'is_active' => true,
        ]);
        $format->save();

        return response()->json([
            'aproveitamento' => $this->serializeFormat($format->fresh()),
        ]);
    }

    public function deleteFormat(Request $request, CommercialFormat $format): JsonResponse
    {
        if (! $request->user()->isAdminOrManager()) {
            abort(403, 'Apenas administradores podem excluir aproveitamentos comerciais.');
        }

        $format->delete();

        return response()->json(['ok' => true]);
    }

    public function pdf(Request $request, InsertionOrder $order)
    {
        if (($order->origin ?? 'internal') === 'external') {
            return app(\App\Http\Controllers\PortalExternalDocumentController::class)->show(request(), $order);
        }

        $this->authorizeOrder($request, $order);
        $order->load(['vehicle', 'client', 'agency', 'executive', 'items']);

        $piData = $this->serializeOrder($order);
        $logoDataUri = null;

        if ($order->vehicle?->logo_path) {
            $fullPath = storage_path('app/public/' . $order->vehicle->logo_path);
            if (is_file($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/png';
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
            }
        } elseif (! empty($piData['veiculo']['logoData']) && str_starts_with((string) $piData['veiculo']['logoData'], 'data:image/')) {
            $logoDataUri = $piData['veiculo']['logoData'];
        }

        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $piData['mes'], (int) $piData['ano']);

        $pdf = Pdf::loadView('portal.orders.pdf', [
            'order' => $order,
            'pi' => $piData,
            'logoDataUri' => $logoDataUri,
            'daysInMonth' => $daysInMonth,
        ])->setPaper('a4', 'landscape');

        $filename = 'PI_' . preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $order->pi_number) . '.pdf';

        return $pdf->stream($filename);
    }

    private function renderPortal(Request $request, ?InsertionOrder $editingOrder, bool $forceNew): View
    {
        $user = $request->user();

        $vehicles = Vehicle::where('is_active', true)->orderBy('name')->get();
        $clients = Client::where('is_active', true)->orderBy('code')->orderBy('name')->get();
        $agencies = Agency::where('is_active', true)->orderBy('name')->get();
        $formats = CommercialFormat::where('is_active', true)->orderBy('name')->get();

        $priceTables = \App\Models\PriceTable::query()
            ->where('is_active', true)
            ->with([
                'entries' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
                'conversions' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
            ->orderBy('id')
            ->get();

        $entryTypeLabels = \App\Models\PriceTableEntry::entryTypeOptions();

        $serializedPriceTables = $priceTables->map(function (\App\Models\PriceTable $pt) use ($entryTypeLabels): array {
            return [
                'id' => $pt->id,
                'vehicle_id' => $pt->vehicle_id,
                'title' => $pt->title,
                'region_label' => $pt->region_label ?? '',
                'conversions' => $pt->conversions->map(fn ($c) => [
                    'duration_label' => (string) $c->duration_label,
                    'multiplier' => (float) $c->multiplier,
                    'notes' => (string) ($c->notes ?? ''),
                ])->values()->all(),
                'entries' => $pt->entries->map(function ($e) use ($pt, $entryTypeLabels): array {
                    $name = trim((string) $e->name);
                    $fmt = trim((string) ($e->format_label ?? ''));
                    $label = ($name !== '' && $fmt !== '' && ! str_contains(mb_strtolower($name), mb_strtolower($fmt)))
                        ? "{$name} ({$fmt})"
                        : ($name !== '' ? $name : $fmt);
                    $label = \Illuminate\Support\Str::limit($label, 115, '');

                    $haystack = mb_strtolower($name . ' ' . $fmt);
                    if (str_contains($haystack, 'cpm')) {
                        $tipoCobranca = 'cpm';
                    } elseif (in_array($e->entry_type, ['patrocinio_programa', 'patrocinio_quadro', 'rede_especial'], true)) {
                        $tipoCobranca = 'pacote';
                    } else {
                        $tipoCobranca = 'insercao';
                    }

                    return [
                        'id' => $e->id,
                        'vehicle_id' => $e->vehicle_id ?: $pt->vehicle_id,
                        'entry_type' => (string) ($e->entry_type ?: 'avulso'),
                        'entry_type_label' => $entryTypeLabels[$e->entry_type] ?? 'Tabela de Preços',
                        'name' => $name,
                        'format_label' => $fmt,
                        'label' => $label,
                        'time_slot' => trim((string) ($e->time_slot ?? '')),
                        'frequency_schedule' => trim((string) ($e->frequency_schedule ?? '')),
                        'observations' => trim((string) ($e->observations ?? '')),
                        'valor' => (float) $e->base_price,
                        'tipoCobranca' => $tipoCobranca,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $defaultConversions = \App\Models\PriceTable::defaultConversions();

        $historyQuery = InsertionOrder::with(['vehicle', 'client', 'agency', 'executive', 'items'])
            ->latest('id')
            ->limit(250);

        if (! $user->isAdminOrManager()) {
            $historyQuery->where('executive_id', $user->id);
        }

        $historyModels = $historyQuery->get();
        $ultimoSequencial = (int) InsertionOrder::withTrashed()->max('sequential_number');

        $serializedVehicles = $vehicles->map(fn (Vehicle $v) => $this->serializeVehicle($v))->values()->all();
        $serializedClients = $clients->map(fn (Client $c) => $this->serializeClient($c))->values()->all();
        $serializedAgencies = $agencies->map(fn (Agency $a) => $this->serializeAgency($a))->values()->all();
        $serializedFormats = $formats->map(fn (CommercialFormat $f) => $this->serializeFormat($f))->values()->all();
        $serializedHistory = $historyModels->map(fn (InsertionOrder $o) => $this->serializeOrder($o))->values()->all();

        if ($editingOrder) {
            $editingOrder->load(['vehicle', 'client', 'agency', 'executive', 'items']);
            $initialPi = $this->serializeOrder($editingOrder);
        } elseif (! $forceNew && count($serializedHistory) > 0) {
            $initialPi = $serializedHistory[0];
        } else {
            $initialPi = $this->makeEmptyPi($user->name, $ultimoSequencial + 1, $serializedVehicles[0] ?? null, $serializedFormats);
        }

        $portalPayload = [
            'csrfToken' => csrf_token(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'isAdmin' => $user->isAdminOrManager(),
            ],
            'routes' => [
                'admin' => '/admin',
                'logout' => route('logout'),
                'savePi' => route('portal.api.pis.save'),
                'deletePiBase' => url('/api/portal/pis'),
                'pdfBase' => url('/pi'),
                'reportData' => route('portal.api.report.data'),
                'reportExcel' => route('portal.report.excel'),
                'reportCsv' => route('portal.report.csv'),
                'reportPdf' => route('portal.report.pdf'),
                'saveCliente' => route('portal.api.clients.save'),
                'deleteClienteBase' => url('/api/portal/clientes'),
                'saveAgencia' => route('portal.api.agencies.save'),
                'deleteAgenciaBase' => url('/api/portal/agencias'),
                'saveVeiculo' => route('portal.api.vehicles.save'),
                'deleteVeiculoBase' => url('/api/portal/veiculos'),
                'saveAproveitamento' => route('portal.api.formats.save'),
                'deleteAproveitamentoBase' => url('/api/portal/aproveitamentos'),
            ],
            'grupos' => VehicleGroup::where('is_active', true)->orderBy('name')->pluck('name')->values()->all(),
            'veiculos' => $serializedVehicles,
            'clientes' => $serializedClients,
            'agencias' => $serializedAgencies,
            'aproveitamentos' => $serializedFormats,
            'tabelasPrecos' => $serializedPriceTables,
            'conversoesPadrao' => $defaultConversions,
            'historico' => $serializedHistory,
            'ultimoSequencial' => $ultimoSequencial,
            'initialPi' => $initialPi,
        ];

        return view('portal.app', compact('portalPayload'));
    }

    private function serializeVehicle(Vehicle $v): array
    {
        return [
            'id' => $v->id,
            'nome' => $v->name,
            'sigla' => $v->sigla ?: strtoupper($v->name),
            'grupo' => $v->group_name ?: 'Jornal',
            'empresa' => $v->company_name ?: 'Rede Pampa de Comunicação',
            'endereco' => $v->address ?? '',
            'cep' => $v->zip_code ?? '',
            'cidade' => $v->city ?? '',
            'uf' => $v->state ?? '',
            'fone' => $v->phone ?? '',
            'logoData' => $v->logo_path ? asset('storage/' . $v->logo_path) : '',
            'logoModo' => $v->logo_mode ?: 'imagem',
        ];
    }

    private function serializeClient(Client $c): array
    {
        $isPf = $c->person_type === 'PF';

        return [
            'id' => $c->id,
            'codigo' => (int) ($c->code ?? 0),
            'tipoPessoa' => $isPf ? 'PF' : 'PJ',
            'nome' => $isPf ? $c->name : ($c->trade_name ?: $c->name),
            'razao' => $isPf ? '' : $c->name,
            'cnpj' => $isPf ? '' : ($c->document ?? ''),
            'cpf' => $isPf ? ($c->document ?? '') : '',
            'dataNascimento' => $c->birth_date ? $c->birth_date->format('Y-m-d') : '',
            'endereco' => $c->address ?? '',
            'cep' => $c->zip_code ?? '',
            'cidade' => $c->city ?? '',
            'uf' => $c->state ?? '',
            'emailNf' => $c->email_nf ?: ($c->email ?? ''),
            'emailCob' => $c->email_billing ?: ($c->email ?? ''),
        ];
    }

    private function serializeAgency(Agency $a): array
    {
        return [
            'id' => $a->id,
            'razao' => $a->name,
                'nomeFantasia' => $a->trade_name ?? '',
            'endereco' => $a->address ?? '',
            'cep' => $a->zip_code ?? '',
            'cidade' => $a->city ?? '',
            'uf' => $a->state ?? '',
            'cnpj' => $a->cnpj ?? '',
            'fone' => $a->phone ?? '',
            'descontoPadrao' => (float) $a->default_commission_percent,
        ];
    }

    private function serializeFormat(CommercialFormat $f): array
    {
        if ($f->scope_type === 'todos') {
            $vinculo = 'todos';
        } elseif ($f->scope_type === 'grupo') {
            $vinculo = 'grupo:' . ($f->scope_group ?: '');
        } elseif ($f->vehicle_id) {
            $vinculo = 'vei:' . $f->vehicle_id;
        } else {
            $vinculo = 'todos';
        }

        $unitType = in_array($f->unit_type, ['insercao', 'cpm', 'pacote'], true)
            ? $f->unit_type
            : 'insercao';

        return [
            'id' => $f->id,
            'nome' => $f->name,
            'tipoCobranca' => $unitType,
            'valor' => (float) $f->table_price,
            'vinculo' => $vinculo,
        ];
    }

    private function serializeOrder(InsertionOrder $order): array
    {
        $veiDefault = $order->vehicle
            ? $this->serializeVehicle($order->vehicle)
            : [
                'id' => '', 'nome' => '', 'sigla' => 'REDE PAMPA', 'grupo' => 'Jornal',
                'empresa' => 'Rede Pampa de Comunicação', 'endereco' => '', 'cep' => '',
                'cidade' => '', 'uf' => '', 'fone' => '', 'logoData' => '', 'logoModo' => 'imagem',
            ];
        $vei = array_merge($veiDefault, is_array($order->vehicle_snapshot) ? $order->vehicle_snapshot : []);
        if ($order->vehicle && $order->vehicle->logo_path && empty($vei['logoData'])) {
            $vei['logoData'] = asset('storage/' . $order->vehicle->logo_path);
        }

        $cliDefault = $order->client
            ? $this->serializeClient($order->client)
            : [
                'id' => '', 'codigo' => 0, 'tipoPessoa' => 'PJ', 'nome' => '', 'razao' => '',
                'cnpj' => '', 'cpf' => '', 'dataNascimento' => '', 'endereco' => '',
                'cep' => '', 'cidade' => '', 'uf' => '', 'emailNf' => '', 'emailCob' => '',
            ];
        $cli = array_merge($cliDefault, is_array($order->client_snapshot) ? $order->client_snapshot : []);

        $agDefault = $order->agency
            ? $this->serializeAgency($order->agency)
            : [
                'id' => '', 'razao' => '', 'endereco' => '', 'cep' => '', 'cidade' => '',
                'uf' => '', 'cnpj' => '', 'fone' => '', 'descontoPadrao' => 20,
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
                'peca' => '',
                'aproveitamento' => '',
                'material' => 'EMAIL',
                'colocacao' => 'INDETERMINADO',
                'tipoCobranca' => 'insercao',
                'impressoes' => 0,
                'dataInicio' => '',
                'dataFim' => '',
                'custoUnitario' => 0,
                'descontoItem' => 0,
                'dias' => [],
            ];
        }

        $discountPct = (float) $order->discount_percent;
        if ($discountPct == 0.0 && $order->billing_type === 'agency' && (float) $order->agency_commission_percent > 0) {
            $discountPct = (float) $order->agency_commission_percent;
        }

        return [
            'id' => $order->id,
            'sequencial' => (int) ($order->sequential_number ?: $order->id),
            'manualNumero' => (bool) $order->manual_number,
            'numero' => $order->pi_number,
            'status' => $order->status ?: 'draft',
            'executiveId' => $order->executive_id ? (int) $order->executive_id : null,
            'executiveName' => $order->executive?->name ?? '',
            'veiculo' => $vei,
            'campanha' => $order->campaign_name ?? '',
            'produto' => $order->product_name ?? '',
            'mes' => (int) $order->reference_month,
            'ano' => (int) $order->reference_year,
            'emissao' => optional($order->issue_date)->format('Y-m-d') ?: now()->toDateString(),
            'inicio' => optional($order->start_date)->format('Y-m-d') ?: '',
            'termino' => optional($order->end_date)->format('Y-m-d') ?: '',
            'modalidade' => $order->billing_type === 'agency' ? 'AGENCIA' : 'DIRETO',
            'tipoFaturamentoId' => $order->invoicing_type_id ?: InvoicingType::defaultId(),
            'tipoFaturamentoNome' => $order->invoicingType?->name ?: 'Normal',
            'tipoFaturamentoCor' => $order->invoicingType?->color ?: 'primary',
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
    }

    private function makeEmptyPi(string $userName, int $nextSeq, ?array $firstVehicle, array $formats): array
    {
        $today = now()->toDateString();
        $veiculo = $firstVehicle ?: [
            'id' => '', 'nome' => '', 'sigla' => 'REDE PAMPA', 'grupo' => 'Jornal',
            'empresa' => 'Rede Pampa de Comunicação', 'endereco' => '', 'cep' => '',
            'cidade' => 'Porto Alegre', 'uf' => 'RS', 'fone' => '', 'logoData' => '', 'logoModo' => 'imagem',
        ];
        $firstAp = $formats[0] ?? null;
        $firstTipo = $firstAp ? ($firstAp['tipoCobranca'] ?? 'insercao') : 'insercao';

        return [
            'id' => null,
            'sequencial' => $nextSeq,
            'manualNumero' => false,
            'numero' => $nextSeq . '00' . now()->format('dmy'),
            'status' => 'draft',
            'executiveName' => $userName,
            'veiculo' => $veiculo,
            'campanha' => '',
            'produto' => '',
            'mes' => now()->month,
            'ano' => now()->year,
            'emissao' => $today,
            'inicio' => '',
            'termino' => '',
            'modalidade' => 'DIRETO',
            'tipoFaturamentoId' => InvoicingType::defaultId(),
            'tipoFaturamentoNome' => 'Normal',
            'tipoFaturamentoCor' => 'primary',
            'agencia' => [
                'id' => '', 'razao' => '', 'endereco' => '', 'cep' => '', 'cidade' => '',
                'uf' => '', 'cnpj' => '', 'fone' => '', 'descontoPadrao' => 20,
            ],
            'cliente' => [
                'id' => '', 'codigo' => 0, 'tipoPessoa' => 'PJ', 'nome' => '', 'razao' => '',
                'cnpj' => '', 'cpf' => '', 'dataNascimento' => '', 'endereco' => '',
                'cep' => '', 'cidade' => '', 'uf' => '', 'emailNf' => '', 'emailCob' => '',
            ],
            'linhas' => [[
                'peca' => '',
                'aproveitamento' => $firstAp ? $firstAp['nome'] : '',
                'material' => 'EMAIL',
                'colocacao' => 'INDETERMINADO',
                'tipoCobranca' => $firstTipo,
                'impressoes' => $firstTipo === 'cpm' ? 100000 : 0,
                'dataInicio' => '',
                'dataFim' => '',
                'custoUnitario' => $firstAp ? $firstAp['valor'] : 0,
                'dias' => [],
            ]],
            'prazo' => '10DFQ',
            'vencimento' => '',
            'descontoPadrao' => 0,
            'exibirSomenteBruto' => false,
            'midia' => $userName,
            'contatoCliente' => '',
            'observacoes' => '',
        ];
    }

    private function storeBase64Logo(string $dataUri): ?string
    {
        if (! preg_match('#^data:image/(png|jpeg|jpg|webp|svg\+xml);base64,(.+)$#s', $dataUri, $matches)) {
            return null;
        }

        $ext = match ($matches[1]) {
            'jpeg', 'jpg' => 'jpg',
            'svg+xml' => 'svg',
            default => $matches[1],
        };

        $binary = base64_decode($matches[2], true);
        if ($binary === false) {
            return null;
        }

        $filename = 'vehicles/logos/' . Str::uuid() . '.' . $ext;
        Storage::disk('public')->put($filename, $binary);

        return $filename;
    }

    private function authorizeOrder(Request $request, InsertionOrder $order): void
    {
        $user = $request->user();
        if (! $user->isAdminOrManager() && (int) $order->executive_id !== (int) $user->id) {
            abort(403, 'Você não tem permissão para acessar esta PI.');
        }
    }
}
