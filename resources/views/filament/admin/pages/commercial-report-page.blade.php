<x-filament-panels::page>
@php
    $report = $this->reportData;
    $summary = $report['summary'];
    $opts = $this->filterOptions;
    $statusMap = [
        'approved' => ['label' => 'Aprovada', 'color' => 'success'],
        'invoiced' => ['label' => 'Faturada', 'color' => 'info'],
        'pending' => ['label' => 'Aguardando Aprovação', 'color' => 'warning'],
    ];
@endphp

<style>
    .fp-stack { display: flex; flex-direction: column; gap: 1.5rem; }
    .fp-grid-6 { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 1rem; }
    .fp-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
    .fp-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem; }
    @media (max-width: 1100px) { .fp-grid-6 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 1024px) { .fp-grid-4, .fp-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .fp-grid-6, .fp-grid-4, .fp-grid-2 { grid-template-columns: 1fr; } }
    .fp-field-label { display: block; font-size: 0.875rem; font-weight: 500; color: var(--gray-950); margin-bottom: 0.375rem; }
    .dark .fp-field-label { color: #ffffff; }
    .fp-hint { font-size: 0.8125rem; color: var(--gray-500); margin-top: 0.875rem; }
    .fp-stat-label { font-size: 0.875rem; font-weight: 500; color: var(--gray-500); }
    .fp-stat-val { font-size: 1.65rem; font-weight: 600; line-height: 1.25; margin-top: 0.35rem; color: var(--gray-950); letter-spacing: -0.02em; }
    .dark .fp-stat-val { color: #ffffff; }
    .fp-stat-val.is-success { color: #059669; }
    .fp-stat-val.is-warning { color: #d97706; }
    .fp-stat-val.is-info { color: #2563eb; }
    .fp-stat-desc { font-size: 0.8125rem; color: var(--gray-500); margin-top: 0.35rem; }
    .fp-table-wrap { overflow-x: auto; margin: -0.5rem -0.25rem; }
    .fp-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
    .fp-table th { text-align: left; font-size: 0.8125rem; font-weight: 600; color: var(--gray-950); border-bottom: 1px solid rgba(15, 23, 42, 0.08); padding: 0.75rem 0.85rem; white-space: nowrap; }
    .fp-table td { border-bottom: 1px solid rgba(15, 23, 42, 0.06); padding: 0.75rem 0.85rem; color: var(--gray-950); vertical-align: middle; }
    .fp-table tr:last-child td { border-bottom: none; }
    .dark .fp-table th, .dark .fp-table td { color: #f3f4f6; border-color: rgba(255, 255, 255, 0.08); }
    .fp-table th.num, .fp-table td.num { text-align: right; white-space: nowrap; }
    .fp-empty { text-align: center; color: var(--gray-500); padding: 1.5rem !important; }
</style>

<div class="fp-stack">
    <x-filament::section>
        <x-slot name="heading">Filtros</x-slot>
        <x-slot name="description">Realizado = Aprovada + Faturada. Projetado = Realizado + Aguardando Aprovação. Rascunho e Cancelada ficam fora.</x-slot>

        <div class="fp-grid-6">
            <div>
                <label class="fp-field-label">Mês</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="month">
                        @foreach ($opts['months'] as $mNum => $mLabel)
                            <option value="{{ $mNum }}">{{ $mLabel }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="fp-field-label">Ano</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model.live="year" min="2020" max="2099" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="fp-field-label">Grupo / Vertical</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="groupName">
                        <option value="">Todos os grupos</option>
                        @foreach ($opts['groups'] as $gOpt)
                            <option value="{{ $gOpt }}">{{ $gOpt }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="fp-field-label">Veículo</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="vehicleId">
                        <option value="">Todos os veículos</option>
                        @foreach ($opts['vehicles'] as $vId => $vName)
                            <option value="{{ $vId }}">{{ $vName }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="fp-field-label">Executivo</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="executiveId">
                        <option value="">Todos os executivos</option>
                        @foreach ($opts['executives'] as $eId => $eName)
                            <option value="{{ $eId }}">{{ $eName }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="fp-field-label">Modalidade</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="billingType">
                        <option value="all">Direto + Agência</option>
                        <option value="direct">Somente Direto</option>
                        <option value="agency">Somente Agência</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="fp-field-label">Tipo de Faturamento</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="invoicingType">
                        <option value="all">Todos os Tipos</option>
                        <option value="goal_only">Somente Faturáveis (Meta)</option>
                        @foreach ($this->filterOptions['invoicing_types'] as $itId => $itName)
                            <option value="{{ $itId }}">{{ $itName }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>
    </x-filament::section>

    <div class="fp-grid-4">
        <x-filament::section compact>
            <div class="fp-stat-label">Realizado (Aprov. + Fat.)</div>
            <div class="fp-stat-val is-success">R$ {{ number_format($summary['realized']['net'], 2, ',', '.') }}</div>
            <div class="fp-stat-desc">Bruto: R$ {{ number_format($summary['realized']['gross'], 2, ',', '.') }} &bull; {{ $summary['realized']['orders_count'] }} PI(s)</div>
        </x-filament::section>

        <x-filament::section compact>
            <div class="fp-stat-label">Aguardando Aprovação</div>
            <div class="fp-stat-val is-warning">R$ {{ number_format($summary['pending']['net'], 2, ',', '.') }}</div>
            <div class="fp-stat-desc">Bruto: R$ {{ number_format($summary['pending']['gross'], 2, ',', '.') }} &bull; {{ $summary['pending']['orders_count'] }} PI(s)</div>
        </x-filament::section>

        <x-filament::section compact>
            <div class="fp-stat-label">Projetado (Realiz. + Aguard.)</div>
            <div class="fp-stat-val is-info">R$ {{ number_format($summary['projected']['net'], 2, ',', '.') }}</div>
            <div class="fp-stat-desc">Bruto Projetado: R$ {{ number_format($summary['projected']['gross'], 2, ',', '.') }}</div>
        </x-filament::section>

        <x-filament::section compact>
            <div class="fp-stat-label">Meta &times; Realizado / Projetado</div>
            <div class="fp-stat-val">{{ $summary['attainment_pct'] !== null ? $summary['attainment_pct'] . '%' : 'Sem meta' }}</div>
            <div class="fp-stat-desc">
                Meta: R$ {{ number_format($summary['target_total'], 2, ',', '.') }}
                @if ($summary['projected_pct'] !== null)
                    &bull; Proj.: <strong>{{ $summary['projected_pct'] }}%</strong>
                @endif
            </div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">Desempenho por Executivo</x-slot>
        <x-slot name="description">Cálculo conforme a base (Líquido ou Bruto) configurada em cada veículo.</x-slot>

        <div class="fp-table-wrap">
            <table class="fp-table">
                <thead>
                    <tr>
                        <th>Executivo</th>
                        <th class="num">Meta</th>
                        <th class="num">Realizado (Base Meta)</th>
                        <th class="num">% Atingido</th>
                        <th class="num">Aguardando</th>
                        <th class="num">Projetado (Base Meta)</th>
                        <th class="num">% Projetado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['executives'] as $execRow)
                        <tr>
                            <td style="font-weight:600;">{{ $execRow['name'] }}</td>
                            <td class="num">R$ {{ number_format($execRow['target'], 2, ',', '.') }}</td>
                            <td class="num" style="color:#059669; font-weight:600;">R$ {{ number_format($execRow['realized_goal_basis'], 2, ',', '.') }}</td>
                            <td class="num">
                                @if ($execRow['attainment_pct'] !== null)
                                    <x-filament::badge :color="$execRow['attainment_pct'] >= 100 ? 'success' : 'gray'">{{ $execRow['attainment_pct'] }}%</x-filament::badge>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="num" style="color:#d97706;">R$ {{ number_format($execRow['pending_goal_basis'], 2, ',', '.') }}</td>
                            <td class="num" style="color:#2563eb; font-weight:600;">R$ {{ number_format($execRow['projected_goal_basis'], 2, ',', '.') }}</td>
                            <td class="num">
                                @if ($execRow['projected_pct'] !== null)
                                    <x-filament::badge color="info">{{ $execRow['projected_pct'] }}%</x-filament::badge>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="fp-empty">Nenhuma meta ou PI encontrada no período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="fp-grid-2">
        <x-filament::section>
            <x-slot name="heading">Por Grupo / Vertical</x-slot>

            <div class="fp-table-wrap">
                <table class="fp-table">
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th class="num">Realizado Líq.</th>
                            <th class="num">Aguardando Líq.</th>
                            <th class="num">Projetado Líq.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['groups'] as $gRow)
                            <tr>
                                <td style="font-weight:600;">{{ $gRow['name'] }}</td>
                                <td class="num" style="color:#059669; font-weight:600;">R$ {{ number_format($gRow['realized_net'], 2, ',', '.') }}</td>
                                <td class="num" style="color:#d97706;">R$ {{ number_format($gRow['pending_net'], 2, ',', '.') }}</td>
                                <td class="num" style="color:#2563eb; font-weight:600;">R$ {{ number_format($gRow['projected_net'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="fp-empty">Sem movimentação no período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Por Veículo</x-slot>

            <div class="fp-table-wrap">
                <table class="fp-table">
                    <thead>
                        <tr>
                            <th>Veículo</th>
                            <th>Base</th>
                            <th class="num">Realizado Líq.</th>
                            <th class="num">Projetado Líq.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['vehicles'] as $vRow)
                            <tr>
                                <td style="font-weight:600;">{{ $vRow['name'] }}</td>
                                <td>
                                    <x-filament::badge :color="$vRow['target_basis'] === 'gross' ? 'warning' : 'gray'">
                                        {{ $vRow['target_basis'] === 'gross' ? 'Bruto' : 'Líquido' }}
                                    </x-filament::badge>
                                </td>
                                <td class="num" style="color:#059669; font-weight:600;">R$ {{ number_format($vRow['realized_net'], 2, ',', '.') }}</td>
                                <td class="num" style="color:#2563eb; font-weight:600;">R$ {{ number_format($vRow['projected_net'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="fp-empty">Sem movimentação no período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">PIs Consideradas no Período</x-slot>

        <div class="fp-table-wrap">
            <table class="fp-table">
                <thead>
                    <tr>
                        <th>Nº PI</th>
                        <th>Origem</th>
                        <th>Status</th>
                        <th>Executivo</th>
                        <th>Veículo</th>
                        <th>Cliente</th>
                        <th class="num">Bruto</th>
                        <th class="num">Líquido</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['orders'] as $oRow)
                        @php $st = $statusMap[$oRow['status']] ?? ['label' => $oRow['status'], 'color' => 'gray']; @endphp
                        <tr>
                            <td style="font-weight:600;">{{ $oRow['pi_number'] }}</td>
                            <td>
                                <x-filament::badge :color="str_contains((string) ($oRow['origin'] ?? ''), 'Externa') ? 'info' : 'gray'">
                                    {{ $oRow['origin'] ?? 'Sistema' }}
                                </x-filament::badge>
                            </td>
                            <td><x-filament::badge :color="$st['color']">{{ $st['label'] }}</x-filament::badge></td>
                            <td>{{ $oRow['executive_name'] }}</td>
                            <td>{{ $oRow['vehicle_name'] }}</td>
                            <td>{{ $oRow['client_name'] }}</td>
                            <td class="num">R$ {{ number_format($oRow['gross_total'], 2, ',', '.') }}</td>
                            <td class="num" style="font-weight:600;">R$ {{ number_format($oRow['net_total'], 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="fp-empty">Nenhuma PI encontrada com os filtros atuais.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</div>

    @php $__repInv = $this->reportData['invoicing_types'] ?? []; @endphp
    @if (! empty($__repInv))
        <div style="margin-top:18px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <strong style="font-size:14px;color:#0f172a;">Resumo por Tipo de Faturamento</strong>
                <span style="font-size:11.5px;color:#64748b;">Consolidado do mês filtrado</span>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                    <thead>
                        <tr style="border-bottom:1px solid #e2e8f0;text-align:left;color:#64748b;font-size:11px;text-transform:uppercase;">
                            <th style="padding:7px 8px;">Tipo de Faturamento</th>
                            <th style="padding:7px 8px;">Regra Meta</th>
                            <th style="padding:7px 8px;text-align:right;">Qtd. PIs</th>
                            <th style="padding:7px 8px;text-align:right;">Realizado Líq.</th>
                            <th style="padding:7px 8px;text-align:right;">Aguardando Líq.</th>
                            <th style="padding:7px 8px;text-align:right;">Projetado Líq.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($__repInv as $__row)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:8px;font-weight:700;color:#0f172a;">{{ $__row['name'] }}</td>
                                <td style="padding:8px;">
                                    @if ($__row['counts_for_goal'])
                                        <span style="background:#dcfce7;color:#166534;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">Conta na Meta</span>
                                    @else
                                        <span style="background:#f1f5f9;color:#475569;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">Fora da Meta</span>
                                    @endif
                                </td>
                                <td style="padding:8px;text-align:right;">{{ $__row['projected_orders'] }}</td>
                                <td style="padding:8px;text-align:right;">R$ {{ number_format($__row['realized_net'], 2, ',', '.') }}</td>
                                <td style="padding:8px;text-align:right;">R$ {{ number_format($__row['pending_net'], 2, ',', '.') }}</td>
                                <td style="padding:8px;text-align:right;font-weight:700;">R$ {{ number_format($__row['projected_net'], 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @include('filament.admin.partials.manager-teams-card', ['managerTeams' => $this->reportData['manager_teams'] ?? []])
</x-filament-panels::page>
