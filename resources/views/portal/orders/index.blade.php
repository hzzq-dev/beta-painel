@extends('portal.layout')

@section('title', 'Minhas PIs — Rede Pampa')

@section('content')
@php
    $statusLabels = [
        'draft' => 'Rascunho',
        'pending' => 'Aguardando',
        'approved' => 'Aprovada',
        'invoiced' => 'Faturada',
        'cancelled' => 'Cancelada',
    ];
@endphp

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
    <div>
        <h1 style="margin:0; font-size:22px;">Pedidos de Inserção (PI)</h1>
        <div style="color:#64748b; font-size:13px; margin-top:3px;">
            {{ $totalCount }} PI(s) encontrada(s) &bull; Total Líquido: <strong>R$ {{ number_format($totalNet, 2, ',', '.') }}</strong>
        </div>
    </div>
    <a href="{{ route('portal.orders.create') }}" class="btn btn-primary">+ Nova PI</a>
</div>

<div class="card" style="padding:14px 18px;">
    <form method="GET" action="{{ route('portal.orders.index') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por nº da PI, campanha, cliente ou CNPJ/CPF..."
               style="flex:1; min-width:240px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:7px;">
        <select name="status" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:7px; background:#fff;">
            <option value="">Todos os status</option>
            @foreach ($statusLabels as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-dark">Filtrar</button>
        @if (request()->filled('q') || request()->filled('status'))
            <a href="{{ route('portal.orders.index') }}" class="btn btn-outline">Limpar</a>
        @endif
    </form>
</div>

<div class="card" style="padding:0; overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; text-align:left; font-size:12px; color:#475569; text-transform:uppercase;">
                <th style="padding:12px 14px;">Nº PI</th>
                <th style="padding:12px 14px;">Veículo</th>
                <th style="padding:12px 14px;">Anunciante / Agência</th>
                <th style="padding:12px 14px;">Campanha</th>
                <th style="padding:12px 14px;">Competência</th>
                <th style="padding:12px 14px; text-align:right;">Líquido</th>
                <th style="padding:12px 14px;">Status</th>
                <th style="padding:12px 14px; text-align:right;">Ações</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $item)
                <tr style="border-bottom:1px solid #f1f5f9;">
                    <td style="padding:12px 14px; font-weight:700; white-space:nowrap;">{{ $item->pi_number }}</td>
                    <td style="padding:12px 14px;">{{ $item->vehicle?->name ?? '—' }}</td>
                    <td style="padding:12px 14px;">
                        <div style="font-weight:600;">{{ $item->client?->trade_name ?: $item->client?->name }}</div>
                        <div style="font-size:12px; color:#64748b;">
                            {{ $item->billing_type === 'agency' ? 'Agência: ' . ($item->agency?->trade_name ?: $item->agency?->name) : 'Direto' }}
                        </div>
                    </td>
                    <td style="padding:12px 14px;">{{ $item->campaign_name }}</td>
                    <td style="padding:12px 14px; white-space:nowrap;">
                        {{ str_pad((string) $item->reference_month, 2, '0', STR_PAD_LEFT) }}/{{ $item->reference_year }}
                    </td>
                    <td style="padding:12px 14px; text-align:right; font-weight:700; white-space:nowrap;">
                        R$ {{ number_format((float) $item->net_total, 2, ',', '.') }}
                    </td>
                    <td style="padding:12px 14px;">
                        <span class="badge badge-{{ $item->status }}">{{ $statusLabels[$item->status] ?? $item->status }}</span>
                    </td>
                    <td style="padding:12px 14px; text-align:right; white-space:nowrap;">
                        <a href="{{ route('portal.orders.edit', $item) }}" class="btn btn-outline btn-sm">Editar</a>
                        <a href="{{ route('portal.orders.pdf', $item) }}" target="_blank" class="btn btn-primary btn-sm">PDF</a>
                        <form method="POST" action="{{ route('portal.orders.duplicate', $item) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm" title="Duplicar PI">Duplicar</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="padding:36px; text-align:center; color:#64748b;">
                        Nenhuma PI cadastrada ainda. Clique em <strong>+ Nova PI</strong> para começar.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($orders->hasPages())
    <div style="margin-top:14px;">{{ $orders->links() }}</div>
@endif
@endsection
