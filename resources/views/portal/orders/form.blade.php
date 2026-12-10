@extends('portal.layout')

@section('title', $order->exists ? "Editar {$order->pi_number}" : 'Nova PI — Rede Pampa')

@push('styles')
<style>
    .grid-2 { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:14px; }
    .grid-3 { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; }
    .grid-4 { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px; }
    @media (max-width: 900px) { .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; } }
    .field label { display:block; font-size:12px; font-weight:600; color:#334155; margin-bottom:5px; }
    .field input, .field select, .field textarea {
        width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:7px; font-size:13px; background:#fff;
    }
    .field input:focus, .field select:focus, .field textarea:focus {
        outline:none; border-color:#b91c1c; box-shadow:0 0 0 3px rgba(185,28,28,.1);
    }
    .section-title {
        font-size:14px; font-weight:700; color:#0f172a; margin:0 0 14px;
        padding-bottom:8px; border-bottom:1px solid #e2e8f0;
        display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;
    }
    .pi-grid-wrap { overflow-x:auto; border:1px solid #e2e8f0; border-radius:8px; }
    .pi-grid { width:100%; border-collapse:collapse; font-size:12px; min-width:1360px; }
    .pi-grid th, .pi-grid td { border:1px solid #e2e8f0; padding:3px; text-align:center; vertical-align:middle; }
    .pi-grid thead th { background:#f8fafc; color:#334155; font-weight:700; font-size:11px; }
    .pi-grid thead th.wknd { background:#fee2e2; color:#991b1b; }
    .pi-grid td.wknd { background:#fef2f2; }
    .pi-grid td.left { text-align:left; }
    .dow-sub { display:block; font-size:9px; font-weight:600; color:#64748b; }
    .pi-grid thead th.wknd .dow-sub { color:#b91c1c; }
    .day-cell {
        width:25px; height:25px; padding:0; text-align:center; border:1px solid #cbd5e1;
        border-radius:4px; font-size:11px; font-weight:700; cursor:pointer; background:#fff;
    }
    .day-cell.has-val { background:#b91c1c; color:#fff; border-color:#991b1b; }
    .day-cell.day-disabled { background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0; cursor:not-allowed; }
    .row-tools { display:flex; gap:3px; margin-top:4px; }
    .mini-btn {
        border:1px solid #cbd5e1; background:#f8fafc; color:#334155; border-radius:4px;
        font-size:10px; font-weight:600; padding:2px 5px; cursor:pointer;
    }
    .mini-btn:hover { background:#e2e8f0; }
    .totals-bar {
        display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-top:14px;
    }
    @media (max-width: 900px) { .totals-bar { grid-template-columns: 1fr 1fr; } }
    .total-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; }
    .total-box.highlight { background:#0f172a; color:#fff; border-color:#0f172a; }
    .total-label { font-size:11px; text-transform:uppercase; letter-spacing:.5px; opacity:.75; }
    .total-value { font-size:20px; font-weight:700; margin-top:4px; }
    .modal-backdrop {
        position:fixed; inset:0; background:rgba(15,23,42,.55); display:none;
        align-items:center; justify-content:center; padding:16px; z-index:999;
    }
    .modal-backdrop.open { display:flex; }
    .modal-card { background:#fff; border-radius:10px; max-width:560px; width:100%; padding:22px; }
    .preview-scroll { overflow-x:auto; background:#cbd5e1; padding:20px; border-radius:8px; }
    .a4-sheet {
        background:#fff; width:1060px; margin:0 auto; padding:24px;
        box-shadow:0 8px 28px rgba(15,23,42,.22); color:#111827; font-size:11px;
    }
    .pv-table { width:100%; border-collapse:collapse; margin-bottom:10px; }
    .pv-table td, .pv-table th { border:1px solid #9ca3af; padding:5px 6px; vertical-align:top; }
    .pv-head td { border:1px solid #111827; vertical-align:middle; padding:8px 10px; }
    .pv-lbl { display:block; font-size:9px; text-transform:uppercase; color:#6b7280; font-weight:700; margin-bottom:2px; }
    .pv-val { font-size:11px; font-weight:700; color:#111827; }
    .pv-grid th { background:#1f2937; color:#fff; font-size:9.5px; text-align:center; padding:4px 2px; }
    .pv-grid td { font-size:10px; text-align:center; padding:4px 2px; vertical-align:middle; }
    .pv-grid td.left { text-align:left; padding-left:5px; }
    .pv-grid td.right { text-align:right; padding-right:5px; }
    .pv-hit { background:#fee2e2; color:#991b1b; font-weight:700; }
    .pv-off { background:#f3f4f6; }
    .pv-net { background:#111827; color:#fff; font-weight:700; font-size:12px; }
    .pv-signs { width:100%; border-collapse:collapse; margin-top:26px; }
    .pv-signs td { width:33.33%; text-align:center; padding:0 16px; border:none; }
    .pv-sign-line { border-top:1px solid #374151; padding-top:5px; font-size:10px; color:#374151; }
</style>
@endpush

@section('content')
@php
    $months = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
        5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
        9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
    ];
    $statusOptions = auth()->user()->isAdminOrManager()
        ? ['draft' => 'Rascunho', 'pending' => 'Aguardando Aprovação', 'approved' => 'Aprovada', 'invoiced' => 'Faturada', 'cancelled' => 'Cancelada']
        : ['draft' => 'Rascunho', 'pending' => 'Enviar para Aprovação'];
@endphp

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
    <div>
        <h1 style="margin:0; font-size:22px;">
            {{ $order->exists ? "Pedido de Inserção {$order->pi_number}" : 'Novo Pedido de Inserção (PI)' }}
        </h1>
        <div style="font-size:13px; color:#64748b;">
            {{ $order->exists ? 'A pré-visualização A4 no final acompanha todas as alterações em tempo real.' : 'O número único da PI será gerado automaticamente ao salvar.' }}
        </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="{{ route('portal.orders.index') }}" class="btn btn-outline">Voltar</a>
        <a href="#previewCard" class="btn btn-outline">Ver Prévia A4</a>
        @if ($order->exists)
            <a href="{{ route('portal.orders.pdf', $order) }}" target="_blank" class="btn btn-primary">Abrir PDF A4</a>
        @endif
    </div>
</div>

<form id="piForm" method="POST" action="{{ $order->exists ? route('portal.orders.update', $order) : route('portal.orders.store') }}">
    @csrf
    @if ($order->exists)
        @method('PUT')
    @endif
    <input type="hidden" name="after_save" id="afterSaveInput" value="stay">

    <div class="card">
        <div class="section-title">1. Cabeçalho, Veículo e Faturamento</div>
        <div class="grid-4">
            <div class="field">
                <label>Modalidade de Faturamento *</label>
                <select name="billing_type" id="billingType" required>
                    <option value="direct" @selected(old('billing_type', $order->billing_type) === 'direct')>Anunciante Direto</option>
                    <option value="agency" @selected(old('billing_type', $order->billing_type) === 'agency')>Via Agência (CENP)</option>
                </select>
            </div>
            <div class="field">
                <label>Veículo / Grupo *</label>
                <select name="vehicle_id" id="vehicleSelect" required>
                    <option value="">Selecione...</option>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}" @selected((int) old('vehicle_id', $order->vehicle_id) === $v->id)>{{ $v->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Mês de Veiculação *</label>
                <select name="reference_month" id="refMonth" required>
                    @foreach ($months as $num => $name)
                        <option value="{{ $num }}" @selected((int) old('reference_month', $order->reference_month) === $num)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Ano *</label>
                <input type="number" name="reference_year" id="refYear" min="2024" max="2100" value="{{ old('reference_year', $order->reference_year) }}" required>
            </div>
        </div>

        <div class="grid-3" style="margin-top:14px;">
            <div class="field">
                <label style="display:flex; justify-content:space-between; align-items:center;">
                    <span>Cliente / Anunciante (PJ ou PF) *</span>
                    <button type="button" id="openClientModal" style="border:none; background:none; color:#b91c1c; font-weight:700; font-size:12px; cursor:pointer; padding:0;">+ Novo Cliente</button>
                </label>
                <select name="client_id" id="clientSelect" required>
                    <option value="">Selecione o cliente...</option>
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}" @selected((int) old('client_id', $order->client_id) === $c->id)>
                            {{ ($c->trade_name ?: $c->name) }} — {{ $c->document }} ({{ $c->person_type }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field" id="agencyFieldWrap">
                <label style="display:flex; justify-content:space-between; align-items:center;">
                    <span>Agência *</span>
                    <button type="button" id="openAgencyModal" style="border:none; background:none; color:#b91c1c; font-weight:700; font-size:12px; cursor:pointer; padding:0;">+ Nova Agência</button>
                </label>
                <select name="agency_id" id="agencySelect">
                    <option value="">Selecione a agência...</option>
                    @foreach ($agencies as $a)
                        <option value="{{ $a->id }}" data-commission="{{ (float) $a->default_commission_percent }}"
                            @selected((int) old('agency_id', $order->agency_id) === $a->id)>
                            {{ $a->trade_name ?: $a->name }} — {{ $a->cnpj }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Campanha / Produto *</label>
                <input type="text" name="campaign_name" id="campaignInput" value="{{ old('campaign_name', $order->campaign_name) }}" placeholder="Ex: Campanha Institucional Dezembro" required>
            </div>
        </div>

        <div class="grid-4" style="margin-top:14px;">
            <div class="field">
                <label>Data de Emissão *</label>
                <input type="date" name="issue_date" id="issueDateInput" value="{{ old('issue_date', optional($order->issue_date)->format('Y-m-d')) }}" required>
            </div>
            <div class="field">
                <label>Vencimento</label>
                <input type="date" name="due_date" id="dueDateInput" value="{{ old('due_date', optional($order->due_date)->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label>Condição de Pagamento</label>
                <input type="text" name="payment_terms" id="paymentTermsInput" value="{{ old('payment_terms', $order->payment_terms) }}" placeholder="Ex: 15 DF / Boleto 30 dias">
            </div>
            <div class="field">
                <label>Status</label>
                <select name="status" id="statusSelect">
                    @foreach ($statusOptions as $stKey => $stLabel)
                        <option value="{{ $stKey }}" @selected(old('status', $order->status) === $stKey)>{{ $stLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if (auth()->user()->isAdminOrManager())
            <div class="grid-4" style="margin-top:14px;">
                <div class="field">
                    <label>Executivo Responsável</label>
                    <select name="executive_id" id="executiveSelect">
                        @foreach ($executives as $exec)
                            <option value="{{ $exec->id }}" @selected((int) old('executive_id', $order->executive_id) === $exec->id)>{{ $exec->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="section-title">
            <span>2. Grade de Veiculação (Dias 01 a 31)</span>
            <button type="button" id="addItemBtn" class="btn btn-dark btn-sm">+ Adicionar Linha</button>
        </div>
        <div style="font-size:12px; color:#64748b; margin-bottom:10px;">
            Clique em um dia vazio para marcar <strong>1 inserção</strong>, digite outro número para múltiplas inserções no dia, dê <strong>duplo clique</strong> para limpar ou use os atalhos <strong>Seg-Sex / Todos / Limpar</strong> em cada linha.
        </div>

        <div class="pi-grid-wrap">
            <table class="pi-grid">
                <thead>
                    <tr>
                        <th style="min-width:170px;">Formato / Tabela</th>
                        <th style="min-width:180px;">Programa / Caderno / Posição</th>
                        <th style="min-width:85px;">Vlr Unit.</th>
                        <th style="min-width:54px;">Desc%</th>
                        @for ($d = 1; $d <= 31; $d++)
                            <th class="day-head" data-day="{{ $d }}">
                                {{ str_pad((string) $d, 2, '0', STR_PAD_LEFT) }}
                                <span class="dow-sub"></span>
                            </th>
                        @endfor
                        <th style="min-width:44px;">Ins.</th>
                        <th style="min-width:92px;">Subtotal</th>
                        <th style="width:34px;"></th>
                    </tr>
                </thead>
                <tbody id="itemsBody"></tbody>
            </table>
        </div>

        <div class="grid-4" style="margin-top:16px;">
            <div class="field">
                <label>Desconto Comercial Geral (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="discount_percent" id="generalDiscount"
                       value="{{ old('discount_percent', (float) $order->discount_percent) }}">
            </div>
            <div class="field" id="commissionFieldWrap">
                <label>Comissão de Agência (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="agency_commission_percent" id="agencyCommission"
                       value="{{ old('agency_commission_percent', (float) $order->agency_commission_percent) }}">
            </div>
        </div>

        <div class="totals-bar">
            <div class="total-box">
                <div class="total-label">Total Bruto</div>
                <div class="total-value" id="sumGross">R$ 0,00</div>
            </div>
            <div class="total-box">
                <div class="total-label">Após Desconto Geral</div>
                <div class="total-value" id="sumAfterDiscount">R$ 0,00</div>
            </div>
            <div class="total-box">
                <div class="total-label">Comissão Agência</div>
                <div class="total-value" id="sumCommission">R$ 0,00</div>
            </div>
            <div class="total-box highlight">
                <div class="total-label">Total Líquido a Faturar</div>
                <div class="total-value" id="sumNet">R$ 0,00</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="section-title">3. Material e Observações</div>
        <div class="grid-2">
            <div class="field">
                <label>Especificações / Entrega de Material</label>
                <textarea name="material_notes" id="materialNotesInput" rows="3" placeholder="Ex: Material será enviado pela agência até 24h antes da veiculação.">{{ old('material_notes', $order->material_notes) }}</textarea>
            </div>
            <div class="field">
                <label>Observações Comerciais / Faturamento</label>
                <textarea name="notes" id="notesInput" rows="3" placeholder="Informações complementares que aparecerão na PI.">{{ old('notes', $order->notes) }}</textarea>
            </div>
        </div>
    </div>

    <div style="display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
        <button type="submit" class="btn btn-dark" onclick="document.getElementById('afterSaveInput').value='stay'">Salvar PI</button>
        <button type="submit" class="btn btn-primary" onclick="document.getElementById('afterSaveInput').value='pdf'">Salvar e Gerar PDF A4</button>
    </div>
</form>

<div class="card" id="previewCard">
    <div class="section-title">
        <span>4. Pré-visualização da PI (Formato A4 Paisagem — Tempo Real)</span>
        <div style="display:flex; gap:8px;">
            @if ($order->exists)
                <a href="{{ route('portal.orders.pdf', $order) }}" target="_blank" class="btn btn-primary btn-sm">Baixar / Imprimir PDF Oficial</a>
            @else
                <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('afterSaveInput').value='pdf'; document.getElementById('piForm').requestSubmit();">Salvar e Abrir PDF Oficial</button>
            @endif
        </div>
    </div>
    <div class="preview-scroll">
        <div class="a4-sheet" id="livePreviewSheet"></div>
    </div>
</div>

<div class="modal-backdrop" id="clientModal">
    <div class="modal-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h2 style="margin:0; font-size:17px;">Cadastro Rápido de Cliente</h2>
            <button type="button" id="closeClientModal" class="btn btn-outline btn-sm">Fechar</button>
        </div>
        <div id="clientModalError" class="alert-error" style="display:none; font-size:12px;"></div>
        <div class="grid-2">
            <div class="field">
                <label>Tipo *</label>
                <select id="qcType">
                    <option value="PJ">Pessoa Jurídica (CNPJ)</option>
                    <option value="PF">Pessoa Física (CPF)</option>
                </select>
            </div>
            <div class="field">
                <label id="qcDocLabel">CNPJ *</label>
                <input type="text" id="qcDoc" placeholder="00.000.000/0000-00" maxlength="18">
            </div>
            <div class="field">
                <label id="qcNameLabel">Razão Social *</label>
                <input type="text" id="qcName">
            </div>
            <div class="field">
                <label>Nome Fantasia</label>
                <input type="text" id="qcTrade">
            </div>
            <div class="field">
                <label>E-mail</label>
                <input type="email" id="qcEmail">
            </div>
            <div class="field">
                <label>Telefone</label>
                <input type="text" id="qcPhone">
            </div>
            <div class="field">
                <label>Endereço</label>
                <input type="text" id="qcAddress">
            </div>
            <div class="field">
                <label>Cidade</label>
                <input type="text" id="qcCity" value="Porto Alegre">
            </div>
            <div class="field">
                <label>UF</label>
                <input type="text" id="qcState" value="RS" maxlength="2">
            </div>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
            <button type="button" id="saveQuickClientBtn" class="btn btn-primary">Salvar e Selecionar</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="agencyModal">
    <div class="modal-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h2 style="margin:0; font-size:17px;">Cadastro Rápido de Agência</h2>
            <button type="button" id="closeAgencyModal" class="btn btn-outline btn-sm">Fechar</button>
        </div>
        <div id="agencyModalError" class="alert-error" style="display:none; font-size:12px;"></div>
        <div class="grid-2">
            <div class="field">
                <label>CNPJ *</label>
                <input type="text" id="qaCnpj" placeholder="00.000.000/0000-00" maxlength="18">
            </div>
            <div class="field">
                <label>Comissão Padrão (%)</label>
                <input type="number" step="0.01" id="qaCommission" value="20">
            </div>
            <div class="field">
                <label>Razão Social *</label>
                <input type="text" id="qaName">
            </div>
            <div class="field">
                <label>Nome Fantasia</label>
                <input type="text" id="qaTrade">
            </div>
            <div class="field">
                <label>E-mail</label>
                <input type="email" id="qaEmail">
            </div>
            <div class="field">
                <label>Telefone</label>
                <input type="text" id="qaPhone">
            </div>
            <div class="field">
                <label>Endereço</label>
                <input type="text" id="qaAddress">
            </div>
            <div class="field">
                <label>Cidade</label>
                <input type="text" id="qaCity" value="Porto Alegre">
            </div>
            <div class="field">
                <label>UF</label>
                <input type="text" id="qaState" value="RS" maxlength="2">
            </div>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
            <button type="button" id="saveQuickAgencyBtn" class="btn btn-primary">Salvar e Selecionar</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $formatsForJs = $formats->map(fn ($f) => [
        'id' => $f->id,
        'vehicle_id' => $f->vehicle_id,
        'name' => $f->name,
        'dimensions' => $f->dimensions_or_duration,
        'price' => (float) $f->table_price,
    ])->values()->all();

    $vehiclesForJs = $vehicles->mapWithKeys(fn ($v) => [
        $v->id => [
            'id' => $v->id,
            'name' => $v->name,
            'company_name' => $v->company_name,
            'cnpj' => $v->cnpj,
            'address' => $v->address,
            'logo_url' => $v->logo_path ? asset('storage/' . $v->logo_path) : null,
        ],
    ])->all();

    $clientsForJs = $clients->mapWithKeys(fn ($c) => [
        $c->id => [
            'id' => $c->id,
            'person_type' => $c->person_type,
            'document' => $c->document,
            'name' => $c->name,
            'trade_name' => $c->trade_name,
            'state_registration' => $c->state_registration,
            'address' => $c->address,
            'city' => $c->city,
            'state' => $c->state,
        ],
    ])->all();

    $agenciesForJs = $agencies->mapWithKeys(fn ($a) => [
        $a->id => [
            'id' => $a->id,
            'cnpj' => $a->cnpj,
            'name' => $a->name,
            'trade_name' => $a->trade_name,
            'default_commission_percent' => (float) $a->default_commission_percent,
            'address' => $a->address,
            'city' => $a->city,
            'state' => $a->state,
        ],
    ])->all();

    $initialItemsForJs = old('items', $initialItems);
    $piNumberForJs = $order->exists ? $order->pi_number : 'PI-' . ($order->reference_year ?: now()->year) . '-NOVA';
    $defaultExecutiveName = auth()->user()->name;
@endphp
<script>
const ALL_FORMATS = @json($formatsForJs);
const VEHICLES_MAP = @json($vehiclesForJs);
const CLIENTS_MAP = @json($clientsForJs);
const AGENCIES_MAP = @json($agenciesForJs);
const INITIAL_ITEMS = @json($initialItemsForJs);
const PI_NUMBER = @json($piNumberForJs);
const DEFAULT_EXEC_NAME = @json($defaultExecutiveName);

const MONTH_NAMES = {
    1: 'Janeiro', 2: 'Fevereiro', 3: 'Março', 4: 'Abril',
    5: 'Maio', 6: 'Junho', 7: 'Julho', 8: 'Agosto',
    9: 'Setembro', 10: 'Outubro', 11: 'Novembro', 12: 'Dezembro'
};
const DOW_LETTERS = ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'];

let rowCounter = 0;

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatBRL(val) {
    return (Number(val) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function formatNumberBR(val) {
    return (Number(val) || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatDateBR(iso) {
    if (!iso || !iso.includes('-')) return '—';
    const parts = iso.split('-');
    return parts[2] + '/' + parts[1] + '/' + parts[0];
}

function maskDocument(raw, type) {
    const digits = raw.replace(/\D/g, '');
    if (type === 'PF') {
        const d = digits.slice(0, 11);
        return d
            .replace(/^(\d{3})(\d)/, '$1.$2')
            .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
            .replace(/\.(\d{3})(\d)/, '.$1-$2');
    }
    const d = digits.slice(0, 14);
    return d
        .replace(/^(\d{2})(\d)/, '$1.$2')
        .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
        .replace(/\.(\d{3})(\d)/, '.$1/$2')
        .replace(/(\d{4})(\d)/, '$1-$2');
}

function getMonthYear() {
    return {
        month: parseInt(document.getElementById('refMonth').value || '1', 10),
        year: parseInt(document.getElementById('refYear').value || '2026', 10)
    };
}

function getDaysInSelectedMonth() {
    const { month, year } = getMonthYear();
    return new Date(year, month, 0).getDate();
}

function isWeekendDay(day) {
    const { month, year } = getMonthYear();
    const dow = new Date(year, month - 1, day).getDay();
    return dow === 0 || dow === 6;
}

function buildFormatOptions(selectedId) {
    const selectedVehicle = parseInt(document.getElementById('vehicleSelect').value || '0', 10);
    const filtered = selectedVehicle
        ? ALL_FORMATS.filter(f => f.vehicle_id === selectedVehicle)
        : ALL_FORMATS;
    const list = filtered.length ? filtered : ALL_FORMATS;

    let html = '<option value="">Manual / Livre</option>';
    list.forEach(f => {
        const extra = f.dimensions ? ' (' + f.dimensions + ')' : '';
        const sel = Number(selectedId) === f.id ? ' selected' : '';
        html += '<option value="' + f.id + '" data-price="' + f.price + '" data-label="' + escapeHtml(f.name + extra) + '"' + sel + '>' + escapeHtml(f.name + extra) + '</option>';
    });
    return html;
}

function addRow(item = {}) {
    const idx = rowCounter++;
    const tr = document.createElement('tr');
    tr.dataset.rowIdx = idx;

    const daysObj = item.days || {};
    const maxDays = getDaysInSelectedMonth();

    let daysCells = '';
    for (let d = 1; d <= 31; d++) {
        const val = daysObj[d] || daysObj[String(d)] || '';
        const disabled = d > maxDays;
        const wknd = !disabled && isWeekendDay(d);
        const cls = 'day-cell' + (val ? ' has-val' : '') + (disabled ? ' day-disabled' : '');
        daysCells += '<td class="day-td' + (wknd ? ' wknd' : '') + '" data-day="' + d + '"><input type="text" inputmode="numeric" maxlength="2" class="' + cls + '" data-day="' + d + '" name="items[' + idx + '][days][' + d + ']" value="' + (disabled ? '' : val) + '"' + (disabled ? ' disabled' : '') + '></td>';
    }

    tr.innerHTML =
        '<td class="left">' +
            '<select class="fmt-select" name="items[' + idx + '][commercial_format_id]" style="width:100%; padding:5px; border:1px solid #cbd5e1; border-radius:5px; font-size:12px;">' +
                buildFormatOptions(item.commercial_format_id) +
            '</select>' +
            '<input type="hidden" class="fmt-label" name="items[' + idx + '][format_label]" value="' + escapeHtml(item.format_label || '') + '">' +
        '</td>' +
        '<td class="left">' +
            '<input type="text" class="desc-input" name="items[' + idx + '][description]" value="' + escapeHtml(item.description || '') + '" placeholder="Programa / Caderno / Posição" required style="width:100%; padding:5px 7px; border:1px solid #cbd5e1; border-radius:5px; font-size:12px;">' +
            '<div class="row-tools">' +
                '<button type="button" class="mini-btn fill-wkdays">Seg-Sex</button>' +
                '<button type="button" class="mini-btn fill-all">Todos</button>' +
                '<button type="button" class="mini-btn clear-days">Limpar</button>' +
            '</div>' +
        '</td>' +
        '<td>' +
            '<input type="number" step="0.01" min="0" class="unit-price" name="items[' + idx + '][unit_price]" value="' + (item.unit_price ?? 0) + '" required style="width:80px; padding:5px; border:1px solid #cbd5e1; border-radius:5px; font-size:12px; text-align:right;">' +
        '</td>' +
        '<td>' +
            '<input type="number" step="0.01" min="0" max="100" class="line-discount" name="items[' + idx + '][discount_percent]" value="' + (item.discount_percent ?? 0) + '" style="width:52px; padding:5px; border:1px solid #cbd5e1; border-radius:5px; font-size:12px; text-align:right;">' +
        '</td>' +
        daysCells +
        '<td class="row-ins" style="font-weight:700;">0</td>' +
        '<td class="row-total" style="font-weight:700; text-align:right; white-space:nowrap;">R$ 0,00</td>' +
        '<td><button type="button" class="remove-row" title="Remover" style="border:none; background:none; color:#b91c1c; font-weight:700; cursor:pointer; font-size:15px;">&times;</button></td>';

    document.getElementById('itemsBody').appendChild(tr);
    bindRowEvents(tr);
    recalcAll();
}

function bindRowEvents(tr) {
    tr.querySelector('.fmt-select').addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.value) {
            tr.querySelector('.unit-price').value = opt.dataset.price || 0;
            tr.querySelector('.fmt-label').value = opt.dataset.label || '';
        } else {
            tr.querySelector('.fmt-label').value = '';
        }
        recalcAll();
    });

    tr.querySelector('.desc-input').addEventListener('input', renderPreview);
    tr.querySelector('.unit-price').addEventListener('input', recalcAll);
    tr.querySelector('.line-discount').addEventListener('input', recalcAll);

    tr.querySelector('.fill-wkdays').addEventListener('click', function () {
        tr.querySelectorAll('.day-cell').forEach(cell => {
            if (cell.disabled) return;
            const d = parseInt(cell.dataset.day, 10);
            const active = !isWeekendDay(d);
            cell.value = active ? '1' : '';
            cell.classList.toggle('has-val', active);
        });
        recalcAll();
    });

    tr.querySelector('.fill-all').addEventListener('click', function () {
        tr.querySelectorAll('.day-cell').forEach(cell => {
            if (cell.disabled) return;
            cell.value = '1';
            cell.classList.add('has-val');
        });
        recalcAll();
    });

    tr.querySelector('.clear-days').addEventListener('click', function () {
        tr.querySelectorAll('.day-cell').forEach(cell => {
            cell.value = '';
            cell.classList.remove('has-val');
        });
        recalcAll();
    });

    tr.querySelectorAll('.day-cell').forEach(cell => {
        cell.addEventListener('click', function () {
            if (this.disabled) return;
            if (!this.value) {
                this.value = '1';
                this.classList.add('has-val');
                recalcAll();
            }
            this.select();
        });
        cell.addEventListener('dblclick', function () {
            if (this.disabled) return;
            this.value = '';
            this.classList.remove('has-val');
            recalcAll();
        });
        cell.addEventListener('input', function () {
            const clean = this.value.replace(/[^0-9]/g, '');
            const num = parseInt(clean || '0', 10);
            this.value = num > 0 ? String(num) : '';
            this.classList.toggle('has-val', num > 0);
            recalcAll();
        });
    });

    tr.querySelector('.remove-row').addEventListener('click', function () {
        const body = document.getElementById('itemsBody');
        if (body.children.length > 1) {
            tr.remove();
            recalcAll();
        }
    });
}

function refreshMonthDays() {
    const { month, year } = getMonthYear();
    const maxDays = getDaysInSelectedMonth();

    document.querySelectorAll('.day-head').forEach(th => {
        const d = parseInt(th.dataset.day, 10);
        const sub = th.querySelector('.dow-sub');
        if (d <= maxDays) {
            const dow = new Date(year, month - 1, d).getDay();
            sub.textContent = DOW_LETTERS[dow];
            th.classList.toggle('wknd', dow === 0 || dow === 6);
        } else {
            sub.textContent = '-';
            th.classList.remove('wknd');
        }
    });

    document.querySelectorAll('.day-td').forEach(td => {
        const d = parseInt(td.dataset.day, 10);
        const disabled = d > maxDays;
        td.classList.toggle('wknd', !disabled && isWeekendDay(d));
    });

    document.querySelectorAll('.day-cell').forEach(cell => {
        const d = parseInt(cell.dataset.day, 10);
        const disabled = d > maxDays;
        cell.disabled = disabled;
        cell.classList.toggle('day-disabled', disabled);
        if (disabled) {
            cell.value = '';
            cell.classList.remove('has-val');
        }
    });
    recalcAll();
}

function toggleBillingType() {
    const isAgency = document.getElementById('billingType').value === 'agency';
    document.getElementById('agencyFieldWrap').style.display = isAgency ? '' : 'none';
    document.getElementById('commissionFieldWrap').style.display = isAgency ? '' : 'none';
    document.getElementById('agencySelect').required = isAgency;
    if (!isAgency) {
        document.getElementById('agencyCommission').value = 0;
    } else if (Number(document.getElementById('agencyCommission').value) === 0) {
        const opt = document.getElementById('agencySelect').selectedOptions[0];
        document.getElementById('agencyCommission').value = (opt && opt.dataset.commission) ? opt.dataset.commission : 20;
    }
    recalcAll();
}

function collectSummary() {
    let grossTotal = 0;
    const rows = [];

    document.querySelectorAll('#itemsBody tr').forEach(tr => {
        let insertions = 0;
        const days = {};
        tr.querySelectorAll('.day-cell').forEach(cell => {
            const d = parseInt(cell.dataset.day, 10);
            const qty = cell.disabled ? 0 : parseInt(cell.value || '0', 10);
            if (qty > 0) {
                days[d] = qty;
                insertions += qty;
            }
        });
        const unit = parseFloat(tr.querySelector('.unit-price').value || '0');
        const lineDisc = parseFloat(tr.querySelector('.line-discount').value || '0');
        const subtotal = (unit * insertions) * (1 - lineDisc / 100);
        tr.querySelector('.row-ins').textContent = insertions;
        tr.querySelector('.row-total').textContent = formatBRL(subtotal);
        grossTotal += subtotal;

        const fmtSel = tr.querySelector('.fmt-select');
        const fmtText = fmtSel.value ? fmtSel.options[fmtSel.selectedIndex].text : (tr.querySelector('.fmt-label').value || '—');

        rows.push({
            description: tr.querySelector('.desc-input').value || '—',
            format: fmtText,
            unit: unit,
            days: days,
            insertions: insertions,
            subtotal: subtotal
        });
    });

    const genDisc = parseFloat(document.getElementById('generalDiscount').value || '0');
    const afterDisc = grossTotal * (1 - genDisc / 100);
    const isAgency = document.getElementById('billingType').value === 'agency';
    const commPct = isAgency ? parseFloat(document.getElementById('agencyCommission').value || '0') : 0;
    const commVal = afterDisc * (commPct / 100);
    const netTotal = afterDisc - commVal;

    return { grossTotal, genDisc, afterDisc, isAgency, commPct, commVal, netTotal, rows };
}

function recalcAll() {
    const s = collectSummary();
    document.getElementById('sumGross').textContent = formatBRL(s.grossTotal);
    document.getElementById('sumAfterDiscount').textContent = formatBRL(s.afterDisc);
    document.getElementById('sumCommission').textContent = formatBRL(s.commVal);
    document.getElementById('sumNet').textContent = formatBRL(s.netTotal);
    renderPreview(s);
}

function renderPreview(summaryArg) {
    const s = summaryArg && summaryArg.rows ? summaryArg : collectSummary();
    const { month, year } = getMonthYear();
    const maxDays = getDaysInSelectedMonth();

    const vehicle = VEHICLES_MAP[document.getElementById('vehicleSelect').value] || null;
    const client = CLIENTS_MAP[document.getElementById('clientSelect').value] || null;
    const agency = AGENCIES_MAP[document.getElementById('agencySelect').value] || null;

    const execSelect = document.getElementById('executiveSelect');
    const execName = execSelect ? execSelect.options[execSelect.selectedIndex].text : DEFAULT_EXEC_NAME;

    const campaign = document.getElementById('campaignInput').value || '—';
    const issueDate = formatDateBR(document.getElementById('issueDateInput').value);
    const dueDate = document.getElementById('dueDateInput').value ? formatDateBR(document.getElementById('dueDateInput').value) : '';
    const paymentTerms = document.getElementById('paymentTermsInput').value || '';
    const materialNotes = document.getElementById('materialNotesInput').value || 'Conforme padrão técnico do veículo.';
    const notes = document.getElementById('notesInput').value || '—';

    const logoHtml = (vehicle && vehicle.logo_url)
        ? '<img src="' + escapeHtml(vehicle.logo_url) + '" style="max-height:46px; max-width:180px;" alt="Logo">'
        : '<div style="font-size:16px; font-weight:800; color:#b91c1c;">REDE PAMPA</div>';

    let clientHtml = '<span class="pv-lbl">Anunciante</span><span class="pv-val">Selecione um cliente...</span>';
    if (client) {
        const addr = [client.address, client.city, client.state].filter(Boolean).join(' - ');
        clientHtml =
            '<span class="pv-lbl">Anunciante (' + escapeHtml(client.person_type) + ')</span>' +
            '<span class="pv-val">' + escapeHtml(client.name) + '</span>' +
            (client.trade_name ? ' (' + escapeHtml(client.trade_name) + ')' : '') +
            '<br>' + (client.person_type === 'PF' ? 'CPF: ' : 'CNPJ: ') + '<strong>' + escapeHtml(client.document) + '</strong>' +
            (client.state_registration ? ' &bull; IE: ' + escapeHtml(client.state_registration) : '') +
            (addr ? '<br>' + escapeHtml(addr) : '');
    }

    let agencyHtml =
        '<span class="pv-lbl">Modalidade de Faturamento</span>' +
        '<span class="pv-val">ANUNCIANTE DIRETO</span><br>' +
        'Faturamento direto ao anunciante sem intermediação de agência.';
    if (s.isAgency) {
        if (agency) {
            const aAddr = [agency.address, agency.city, agency.state].filter(Boolean).join(' - ');
            agencyHtml =
                '<span class="pv-lbl">Agência de Publicidade (Faturamento via Agência)</span>' +
                '<span class="pv-val">' + escapeHtml(agency.name) + '</span>' +
                (agency.trade_name ? ' (' + escapeHtml(agency.trade_name) + ')' : '') +
                '<br>CNPJ: <strong>' + escapeHtml(agency.cnpj) + '</strong> &bull; Comissão: ' + formatNumberBR(s.commPct) + '%' +
                (aAddr ? '<br>' + escapeHtml(aAddr) : '');
        } else {
            agencyHtml = '<span class="pv-lbl">Agência de Publicidade</span><span class="pv-val">Selecione uma agência...</span>';
        }
    }

    let dayHeads = '';
    for (let d = 1; d <= 31; d++) {
        dayHeads += '<th style="width:1.75%;">' + String(d).padStart(2, '0') + '</th>';
    }

    let rowsHtml = '';
    s.rows.forEach(r => {
        let cells = '';
        for (let d = 1; d <= 31; d++) {
            if (d > maxDays) {
                cells += '<td class="pv-off"></td>';
            } else if (r.days[d]) {
                cells += '<td class="pv-hit">' + r.days[d] + '</td>';
            } else {
                cells += '<td></td>';
            }
        }
        rowsHtml +=
            '<tr>' +
                '<td class="left">' + escapeHtml(r.description) + '</td>' +
                '<td class="left">' + escapeHtml(r.format) + '</td>' +
                '<td class="right">' + formatNumberBR(r.unit) + '</td>' +
                cells +
                '<td><strong>' + r.insertions + '</strong></td>' +
                '<td class="right"><strong>' + formatNumberBR(r.subtotal) + '</strong></td>' +
            '</tr>';
    });

    document.getElementById('livePreviewSheet').innerHTML =
        '<table class="pv-table pv-head">' +
            '<tr>' +
                '<td style="width:24%;">' + logoHtml + '<div style="font-size:10px; font-weight:700; margin-top:3px;">' + escapeHtml(vehicle ? vehicle.name : 'Selecione o veículo') + '</div></td>' +
                '<td style="width:48%;">' +
                    '<div style="font-size:15px; font-weight:800; color:#b91c1c;">PEDIDO DE INSERÇÃO (PI)</div>' +
                    '<div style="font-size:10px; color:#374151; margin-top:2px;">' + escapeHtml(vehicle && vehicle.company_name ? vehicle.company_name : 'Rede Pampa de Comunicação') + (vehicle && vehicle.cnpj ? ' &bull; CNPJ: ' + escapeHtml(vehicle.cnpj) : '') + '</div>' +
                    (vehicle && vehicle.address ? '<div style="font-size:9.5px; color:#4b5563;">' + escapeHtml(vehicle.address) + '</div>' : '') +
                '</td>' +
                '<td style="width:28%; text-align:right;">' +
                    '<span class="pv-lbl">Número da PI</span>' +
                    '<div style="font-size:16px; font-weight:800;">' + escapeHtml(PI_NUMBER) + '</div>' +
                    '<div style="font-size:10px; margin-top:2px;">Competência: <strong>' + escapeHtml((MONTH_NAMES[month] || month) + '/' + year) + '</strong></div>' +
                    '<div style="font-size:9.5px; color:#4b5563;">Emissão: ' + issueDate + (dueDate ? ' &bull; Venc.: ' + dueDate : '') + '</div>' +
                '</td>' +
            '</tr>' +
        '</table>' +
        '<table class="pv-table">' +
            '<tr><td style="width:50%;">' + clientHtml + '</td><td style="width:50%;">' + agencyHtml + '</td></tr>' +
            '<tr>' +
                '<td><span class="pv-lbl">Campanha / Produto</span><span class="pv-val">' + escapeHtml(campaign) + '</span></td>' +
                '<td><span class="pv-lbl">Executivo / Pagamento</span><span class="pv-val">' + escapeHtml(execName) + '</span>' + (paymentTerms ? ' &bull; Condição: ' + escapeHtml(paymentTerms) : '') + '</td>' +
            '</tr>' +
        '</table>' +
        '<table class="pv-table pv-grid">' +
            '<thead><tr>' +
                '<th style="width:15%; text-align:left; padding-left:5px;">Programa / Caderno / Posição</th>' +
                '<th style="width:12%; text-align:left; padding-left:5px;">Formato</th>' +
                '<th style="width:7%;">Vlr Unit.</th>' +
                dayHeads +
                '<th style="width:3.5%;">Ins.</th>' +
                '<th style="width:8.25%;">Subtotal</th>' +
            '</tr></thead>' +
            '<tbody>' + rowsHtml + '</tbody>' +
        '</table>' +
        '<table class="pv-table">' +
            '<tr>' +
                '<td style="width:55%;" rowspan="4">' +
                    '<span class="pv-lbl">Especificações de Material</span>' +
                    '<div style="margin-bottom:6px;">' + escapeHtml(materialNotes) + '</div>' +
                    '<span class="pv-lbl">Observações</span>' +
                    '<div>' + escapeHtml(notes) + '</div>' +
                '</td>' +
                '<td style="width:23%;"><strong>Total Bruto</strong></td>' +
                '<td style="width:22%; text-align:right;">' + formatBRL(s.grossTotal) + '</td>' +
            '</tr>' +
            '<tr>' +
                '<td><strong>Desconto Comercial (' + formatNumberBR(s.genDisc) + '%)</strong></td>' +
                '<td style="text-align:right;">- ' + formatBRL(s.grossTotal - s.afterDisc) + '</td>' +
            '</tr>' +
            '<tr>' +
                '<td><strong>Comissão Agência (' + formatNumberBR(s.commPct) + '%)</strong></td>' +
                '<td style="text-align:right;">- ' + formatBRL(s.commVal) + '</td>' +
            '</tr>' +
            '<tr>' +
                '<td class="pv-net">TOTAL LÍQUIDO</td>' +
                '<td class="pv-net" style="text-align:right;">' + formatBRL(s.netTotal) + '</td>' +
            '</tr>' +
        '</table>' +
        '<table class="pv-signs">' +
            '<tr>' +
                '<td><div class="pv-sign-line">Executivo de Contas — ' + escapeHtml(execName) + '</div></td>' +
                '<td><div class="pv-sign-line">Aprovação Comercial — Rede Pampa</div></td>' +
                '<td><div class="pv-sign-line">De Acordo — ' + (s.isAgency ? 'Agência / Anunciante' : 'Anunciante') + '</div></td>' +
            '</tr>' +
        '</table>';
}

document.getElementById('addItemBtn').addEventListener('click', () => addRow({}));
document.getElementById('billingType').addEventListener('change', toggleBillingType);
document.getElementById('agencySelect').addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (opt && opt.dataset.commission) {
        document.getElementById('agencyCommission').value = opt.dataset.commission;
    }
    recalcAll();
});
document.getElementById('vehicleSelect').addEventListener('change', function () {
    document.querySelectorAll('.fmt-select').forEach(sel => {
        const prev = sel.value;
        sel.innerHTML = buildFormatOptions(prev);
    });
    renderPreview();
});
document.getElementById('clientSelect').addEventListener('change', renderPreview);
document.getElementById('refMonth').addEventListener('change', refreshMonthDays);
document.getElementById('refYear').addEventListener('input', refreshMonthDays);
document.getElementById('generalDiscount').addEventListener('input', recalcAll);
document.getElementById('agencyCommission').addEventListener('input', recalcAll);

['campaignInput', 'issueDateInput', 'dueDateInput', 'paymentTermsInput', 'materialNotesInput', 'notesInput'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', renderPreview);
});
const execSelEl = document.getElementById('executiveSelect');
if (execSelEl) execSelEl.addEventListener('change', renderPreview);

const clientModal = document.getElementById('clientModal');
document.getElementById('openClientModal').addEventListener('click', () => clientModal.classList.add('open'));
document.getElementById('closeClientModal').addEventListener('click', () => clientModal.classList.remove('open'));
document.getElementById('qcType').addEventListener('change', function () {
    const isPf = this.value === 'PF';
    document.getElementById('qcDocLabel').textContent = isPf ? 'CPF *' : 'CNPJ *';
    document.getElementById('qcDoc').placeholder = isPf ? '000.000.000-00' : '00.000.000/0000-00';
    document.getElementById('qcDoc').maxLength = isPf ? 14 : 18;
    document.getElementById('qcNameLabel').textContent = isPf ? 'Nome Completo *' : 'Razão Social *';
    document.getElementById('qcDoc').value = maskDocument(document.getElementById('qcDoc').value, this.value);
});
document.getElementById('qcDoc').addEventListener('input', function () {
    this.value = maskDocument(this.value, document.getElementById('qcType').value);
});

document.getElementById('saveQuickClientBtn').addEventListener('click', async function () {
    const errBox = document.getElementById('clientModalError');
    errBox.style.display = 'none';
    const payload = {
        person_type: document.getElementById('qcType').value,
        document: document.getElementById('qcDoc').value,
        name: document.getElementById('qcName').value,
        trade_name: document.getElementById('qcTrade').value,
        email: document.getElementById('qcEmail').value,
        phone: document.getElementById('qcPhone').value,
        address: document.getElementById('qcAddress').value,
        city: document.getElementById('qcCity').value,
        state: document.getElementById('qcState').value
    };
    const res = await fetch('{{ route('portal.clients.quick') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok) {
        errBox.textContent = data.message || 'Verifique os campos obrigatórios.';
        errBox.style.display = 'block';
        return;
    }
    CLIENTS_MAP[data.id] = data;
    const sel = document.getElementById('clientSelect');
    sel.add(new Option(data.label, data.id, true, true));
    clientModal.classList.remove('open');
    ['qcDoc', 'qcName', 'qcTrade', 'qcEmail', 'qcPhone', 'qcAddress'].forEach(id => document.getElementById(id).value = '');
    renderPreview();
});

const agencyModal = document.getElementById('agencyModal');
document.getElementById('openAgencyModal').addEventListener('click', () => agencyModal.classList.add('open'));
document.getElementById('closeAgencyModal').addEventListener('click', () => agencyModal.classList.remove('open'));
document.getElementById('qaCnpj').addEventListener('input', function () {
    this.value = maskDocument(this.value, 'PJ');
});

document.getElementById('saveQuickAgencyBtn').addEventListener('click', async function () {
    const errBox = document.getElementById('agencyModalError');
    errBox.style.display = 'none';
    const payload = {
        cnpj: document.getElementById('qaCnpj').value,
        default_commission_percent: document.getElementById('qaCommission').value,
        name: document.getElementById('qaName').value,
        trade_name: document.getElementById('qaTrade').value,
        email: document.getElementById('qaEmail').value,
        phone: document.getElementById('qaPhone').value,
        address: document.getElementById('qaAddress').value,
        city: document.getElementById('qaCity').value,
        state: document.getElementById('qaState').value
    };
    const res = await fetch('{{ route('portal.agencies.quick') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok) {
        errBox.textContent = data.message || 'Verifique os campos obrigatórios.';
        errBox.style.display = 'block';
        return;
    }
    AGENCIES_MAP[data.id] = data;
    const sel = document.getElementById('agencySelect');
    const opt = new Option(data.label, data.id, true, true);
    opt.dataset.commission = data.default_commission_percent;
    sel.add(opt);
    document.getElementById('agencyCommission').value = data.default_commission_percent;
    agencyModal.classList.remove('open');
    ['qaCnpj', 'qaName', 'qaTrade', 'qaEmail', 'qaPhone', 'qaAddress'].forEach(id => document.getElementById(id).value = '');
    recalcAll();
});

if (Array.isArray(INITIAL_ITEMS) && INITIAL_ITEMS.length) {
    INITIAL_ITEMS.forEach(item => addRow(item));
} else {
    addRow({});
}
toggleBillingType();
refreshMonthDays();
</script>
@endpush
