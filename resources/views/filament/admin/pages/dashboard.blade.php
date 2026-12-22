<x-filament-panels::page>
@if (! $this->canSeeCommercial)
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px;">
        <h2 style="margin:0 0 6px;font-size:18px;font-weight:800;color:#0f172a;">Painel de Administração — Planejamento</h2>
        <p style="margin:0 0 16px;font-size:13.5px;color:#475569;">Gerencie o Mídia Kit institucional dos veículos, os produtos comerciais, entregas de aproveitamento e modificadores de proposta.</p>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="{{ \App\Filament\Admin\Resources\PlanProducts\PlanProductResource::getUrl('index') }}" style="background:#d97706;color:#fff;padding:9px 16px;border-radius:8px;font-weight:700;font-size:13px;text-decoration:none;">Produtos & Aproveitamentos</a>
            <a href="{{ \App\Filament\Admin\Resources\Vehicles\VehicleResource::getUrl('index') }}" style="background:#0f172a;color:#fff;padding:9px 16px;border-radius:8px;font-weight:700;font-size:13px;text-decoration:none;">Veículos & Mídia Kit (.pptx)</a>
        </div>
    </div>
@else
@php
    $data = $this->dashboardData;
    $ys = $data['year_summary'];
    $ps = $data['period_summary'];
    $opts = $this->filterOptions;
    $yearVal = $this->resolvedYear();
    $monthVal = $this->resolvedMonth();
    $periodLabel = $monthVal === 0
        ? 'Ano ' . $yearVal . ' (Acumulado)'
        : ($opts['months'][$monthVal] ?? $monthVal) . ' / ' . $yearVal;

    $yearRealPctBar = min(100, (float) ($ys['attainment_pct'] ?? 0));
    $yearProjPctBar = min(100, (float) ($ys['projected_pct'] ?? 0));

    $mixTotal = $data['mix']['direct_net'] + $data['mix']['agency_net'];
    $directPct = $mixTotal > 0 ? round(($data['mix']['direct_net'] / $mixTotal) * 100, 1) : 0;
    $agencyPct = $mixTotal > 0 ? round(($data['mix']['agency_net'] / $mixTotal) * 100, 1) : 0;
@endphp

<style>
    .db-wrap { display: flex; flex-direction: column; gap: 18px; }
    .db-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px; box-shadow: 0 1px 2px rgba(15,23,42,0.05); }
    .db-filters { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; align-items: end; }
    @media (max-width: 960px) { .db-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .db-filters { grid-template-columns: 1fr; } }
    .db-label { display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 5px; }
    .db-hero { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; border-radius: 12px; padding: 20px 22px; box-shadow: 0 4px 14px rgba(15,23,42,0.12); }
    .db-hero-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 14px; }
    .db-hero-kicker { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #94a3b8; }
    .db-hero-main { font-size: 26px; font-weight: 800; margin-top: 4px; color: #ffffff; }
    .db-hero-stats { display: flex; flex-wrap: wrap; gap: 22px; }
    .db-hero-stat-lbl { font-size: 10.5px; text-transform: uppercase; color: #94a3b8; font-weight: 700; }
    .db-hero-stat-val { font-size: 16px; font-weight: 800; margin-top: 2px; color: #ffffff; }
    .db-progress-track { position: relative; height: 12px; background: rgba(255,255,255,0.14); border-radius: 999px; overflow: hidden; margin-top: 14px; }
    .db-progress-proj { position: absolute; left: 0; top: 0; bottom: 0; background: #60a5fa; border-radius: 999px; transition: width 0.3s ease; }
    .db-progress-real { position: absolute; left: 0; top: 0; bottom: 0; background: #10b981; border-radius: 999px; transition: width 0.3s ease; }
    .db-hero-foot { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-top: 10px; font-size: 12px; color: #cbd5e1; }
    .db-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    @media (max-width: 1024px) { .db-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .db-kpis { grid-template-columns: 1fr; } }
    .db-kpi-title { font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; }
    .db-kpi-val { font-size: 22px; font-weight: 800; margin-top: 6px; color: #0f172a; }
    .db-kpi-val.emerald { color: #059669; }
    .db-kpi-val.amber { color: #d97706; }
    .db-kpi-val.blue { color: #1d4ed8; }
    .db-kpi-sub { font-size: 11.5px; color: #64748b; margin-top: 4px; }
    .db-sec-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 12px; }
    .db-sec-title { font-size: 12.5px; font-weight: 800; text-transform: uppercase; color: #334155; }
    .db-sec-hint { font-size: 11.5px; color: #64748b; }
    .db-chart { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 8px; align-items: end; padding-top: 10px; }
    @media (max-width: 900px) { .db-chart { grid-template-columns: repeat(6, minmax(0, 1fr)); row-gap: 16px; } }
    .db-col { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 8px 4px; border-radius: 10px; border: 1px solid transparent; cursor: pointer; background: #f8fafc; transition: all 0.15s ease; }
    .db-col:hover { border-color: #cbd5e1; background: #f1f5f9; }
    .db-col.active { border-color: #d97706; background: #fffbeb; box-shadow: 0 0 0 1px #d97706; }
    .db-bars { height: 115px; width: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 4px; }
    .db-bar-meta { width: 12px; background: #cbd5e1; border-radius: 4px 4px 0 0; min-height: 2px; }
    .db-bar-val-wrap { position: relative; width: 14px; height: 100%; display: flex; align-items: flex-end; }
    .db-bar-proj { position: absolute; bottom: 0; left: 0; right: 0; background: #93c5fd; border-radius: 4px 4px 0 0; }
    .db-bar-real { position: absolute; bottom: 0; left: 0; right: 0; background: #059669; border-radius: 4px 4px 0 0; }
    .db-col-lbl { font-size: 11px; font-weight: 800; color: #334155; }
    .db-col-pct { font-size: 10px; color: #64748b; font-weight: 600; }
    .db-legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 11.5px; color: #475569; }
    .db-dot { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: middle; }
    .db-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    @media (max-width: 1024px) { .db-grid-2 { grid-template-columns: 1fr; } }
    .db-table-wrap { overflow-x: auto; }
    .db-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .db-table th { text-align: left; font-size: 11px; text-transform: uppercase; color: #64748b; border-bottom: 1px solid #e2e8f0; padding: 8px 10px; white-space: nowrap; }
    .db-table td { border-bottom: 1px solid #f1f5f9; padding: 9px 10px; color: #0f172a; }
    .db-table tr:last-child td { border-bottom: none; }
    .db-table th.num, .db-table td.num { text-align: right; white-space: nowrap; }
    .db-empty { text-align: center; color: #64748b; padding: 18px !important; }
    .db-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #eff6ff; color: #1d4ed8; }
    .db-badge-amber { background: #fef3c7; color: #b45309; }
    .db-mini-bar { height: 7px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 4px; }
    .db-mini-fill { height: 100%; background: #059669; border-radius: 999px; }
</style>

<div class="db-wrap">
    {{-- Filtros com inputs nativos do Filament 5 --}}
    <div class="db-card">
        <div class="db-filters">
            <div>
                <label class="db-label">Ano</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model.live="year" min="2020" max="2099" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="db-label">Período (Ano ou Mês)</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="month">
                        @foreach ($opts['months'] as $mNum => $mLabel)
                            <option value="{{ $mNum }}">{{ $mLabel }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="db-label">Grupo / Vertical</label>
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
                <label class="db-label">Modalidade</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="billingType">
                        <option value="all">Direto + Agência</option>
                        <option value="direct">Somente Direto</option>
                        <option value="agency">Somente Agência</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="db-label">Tipo de Faturamento</label>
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
    </div>

    {{-- Termometro Anual em tom escuro --}}
    <div class="db-hero">
        <div class="db-hero-top">
            <div>
                <div class="db-hero-kicker">Consolidado do Ano {{ $this->year }} @if ($this->groupName) &bull; Grupo {{ $this->groupName }} @endif</div>
                <div class="db-hero-main">
                    R$ {{ number_format($ys['realized_goal_basis'], 2, ',', '.') }}
                    <span style="font-size:14px; font-weight:600; color:#94a3b8;">realizado (base meta)</span>
                </div>
            </div>
            <div class="db-hero-stats">
                <div>
                    <div class="db-hero-stat-lbl">Meta do Ano</div>
                    <div class="db-hero-stat-val">R$ {{ number_format($ys['target_total'], 2, ',', '.') }}</div>
                </div>
                <div>
                    <div class="db-hero-stat-lbl">% Atingido Ano</div>
                    <div class="db-hero-stat-val" style="color:#34d399;">{{ $ys['attainment_pct'] !== null ? $ys['attainment_pct'] . '%' : 'Sem meta' }}</div>
                </div>
                <div>
                    <div class="db-hero-stat-lbl">Projetado Ano</div>
                    <div class="db-hero-stat-val" style="color:#93c5fd;">
                        R$ {{ number_format($ys['projected_goal_basis'], 2, ',', '.') }}
                        @if ($ys['projected_pct'] !== null) ({{ $ys['projected_pct'] }}%) @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="db-progress-track">
            <div class="db-progress-proj" style="width: {{ $yearProjPctBar }}%;"></div>
            <div class="db-progress-real" style="width: {{ $yearRealPctBar }}%;"></div>
        </div>
        <div class="db-hero-foot">
            <span>Líquido Realizado Ano: <strong>R$ {{ number_format($ys['realized_net'], 2, ',', '.') }}</strong> &bull; Bruto Ano: <strong>R$ {{ number_format($ys['realized_gross'], 2, ',', '.') }}</strong></span>
            <span>
                @if ($ys['target_total'] > 0)
                    @if ($ys['gap_amount'] > 0)
                        Faltam <strong>R$ {{ number_format($ys['gap_amount'], 2, ',', '.') }}</strong> para a meta anual
                    @else
                        Meta anual superada em <strong>R$ {{ number_format(abs($ys['gap_amount']), 2, ',', '.') }}</strong>
                    @endif
                @else
                    Cadastre metas mensais em Comercial &rarr; Metas Mensais
                @endif
            </span>
        </div>
    </div>

    {{-- KPIs do Periodo Selecionado --}}
    <div class="db-kpis">
        <div class="db-card">
            <div class="db-kpi-title">Realizado &bull; {{ $periodLabel }}</div>
            <div class="db-kpi-val emerald">R$ {{ number_format($ps['realized_net'], 2, ',', '.') }}</div>
            <div class="db-kpi-sub">Bruto: R$ {{ number_format($ps['realized_gross'], 2, ',', '.') }} &bull; {{ $ps['realized_orders'] }} PI(s)</div>
        </div>
        <div class="db-card">
            <div class="db-kpi-title">Meta &times; Atingimento</div>
            <div class="db-kpi-val">{{ $ps['attainment_pct'] !== null ? $ps['attainment_pct'] . '%' : 'Sem meta' }}</div>
            <div class="db-kpi-sub">Meta: R$ {{ number_format($ps['target_total'], 2, ',', '.') }} &bull; Base Meta: R$ {{ number_format($ps['realized_goal_basis'], 2, ',', '.') }}</div>
        </div>
        <div class="db-card">
            <div class="db-kpi-title">Aguardando &rarr; Projetado</div>
            <div class="db-kpi-val blue">R$ {{ number_format($ps['projected_net'], 2, ',', '.') }}</div>
            <div class="db-kpi-sub">
                Aguardando: <strong style="color:#d97706;">R$ {{ number_format($ps['pending_net'], 2, ',', '.') }}</strong>
                @if ($ps['projected_pct'] !== null) &bull; Proj.: <strong>{{ $ps['projected_pct'] }}%</strong> @endif
            </div>
        </div>
        <div class="db-card">
            <div class="db-kpi-title">Ticket Médio &amp; Mix</div>
            <div class="db-kpi-val amber">R$ {{ number_format($ps['avg_ticket'], 2, ',', '.') }}</div>
            <div class="db-kpi-sub">Direto {{ $directPct }}% &bull; Agência {{ $agencyPct }}% &bull; Externas: {{ $data['mix']['external_orders'] }}</div>
        </div>
    </div>

    {{-- Grafico Mensal Interativo --}}
    <div class="db-card">
        <div class="db-sec-head">
            <div>
                <div class="db-sec-title">Evolução Mensal {{ $this->year }} (Meta &times; Realizado &times; Projetado)</div>
                <div class="db-sec-hint">Clique em um mês para filtrar todo o dashboard (clique novamente para voltar ao ano completo).</div>
            </div>
            <div class="db-legend">
                <span><i class="db-dot" style="background:#cbd5e1;"></i>Meta</span>
                <span><i class="db-dot" style="background:#059669;"></i>Realizado</span>
                <span><i class="db-dot" style="background:#93c5fd;"></i>Projetado</span>
            </div>
        </div>
        <div class="db-chart">
            @foreach ($data['monthly'] as $m)
                @php
                    $metaH = round(($m['target'] / $data['max_monthly']) * 100, 1);
                    $projH = round(($m['projected_goal_basis'] / $data['max_monthly']) * 100, 1);
                    $realH = round(($m['realized_goal_basis'] / $data['max_monthly']) * 100, 1);
                    $isActive = $this->month === $m['month'];
                    $tip = $m['label'] . ': Meta R$ ' . number_format($m['target'], 2, ',', '.')
                        . ' | Realizado R$ ' . number_format($m['realized_goal_basis'], 2, ',', '.')
                        . ' | Projetado R$ ' . number_format($m['projected_goal_basis'], 2, ',', '.');
                @endphp
                <div wire:click="selectMonth({{ $m['month'] }})" class="db-col {{ $isActive ? 'active' : '' }}" title="{{ $tip }}">
                    <div class="db-bars">
                        <div class="db-bar-meta" style="height: {{ max(2, $metaH) }}%;"></div>
                        <div class="db-bar-val-wrap">
                            @if ($projH > 0)
                                <div class="db-bar-proj" style="height: {{ max(3, $projH) }}%;"></div>
                            @endif
                            @if ($realH > 0)
                                <div class="db-bar-real" style="height: {{ max(3, $realH) }}%;"></div>
                            @endif
                        </div>
                    </div>
                    <div class="db-col-lbl">{{ $m['label'] }}</div>
                    <div class="db-col-pct">{{ $m['attainment_pct'] !== null ? $m['attainment_pct'] . '%' : '—' }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Executivo que mais vendeu por Veiculo + Ranking Geral de Executivos --}}
    <div class="db-grid-2">
        <div class="db-card">
            <div class="db-sec-head">
                <div class="db-sec-title">Executivo Líder por Veículo &bull; {{ $periodLabel }}</div>
                <div class="db-sec-hint">Quem mais vendeu em cada veículo</div>
            </div>
            <div class="db-table-wrap">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>Veículo</th>
                            <th>Executivo Líder</th>
                            <th class="num">Venda Líder</th>
                            <th class="num">Total Veículo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['top_by_vehicle'] as $tv)
                            <tr>
                                <td>
                                    <strong>{{ $tv['vehicle_name'] }}</strong>
                                    <div style="font-size:11px; color:#64748b;">{{ $tv['group_name'] }} &bull; Base {{ $tv['target_basis'] === 'gross' ? 'Bruto' : 'Líquido' }}</div>
                                </td>
                                <td>
                                    <span class="db-badge {{ $tv['is_projected_only'] ? 'db-badge-amber' : '' }}">{{ $tv['leader_name'] }}</span>
                                    <div style="font-size:11px; color:#64748b; margin-top:2px;">{{ $tv['leader_share_pct'] }}% do veículo &bull; {{ $tv['leader_orders'] }} PI(s)</div>
                                </td>
                                <td class="num" style="font-weight:700; color:{{ $tv['is_projected_only'] ? '#d97706' : '#059669' }};">
                                    R$ {{ number_format($tv['is_projected_only'] ? $tv['leader_projected'] : $tv['leader_realized'], 2, ',', '.') }}
                                    @if ($tv['is_projected_only']) <div style="font-size:10px; font-weight:600;">aguardando</div> @endif
                                </td>
                                <td class="num">
                                    <strong>R$ {{ number_format($tv['is_projected_only'] ? $tv['vehicle_projected'] : $tv['vehicle_realized'], 2, ',', '.') }}</strong>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="db-empty">Sem vendas aprovadas, faturadas ou pendentes neste período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="db-card">
            <div class="db-sec-head">
                <div class="db-sec-title">Ranking de Executivos &bull; {{ $periodLabel }}</div>
                <div class="db-sec-hint">Base Meta + Principal Veículo</div>
            </div>
            <div class="db-table-wrap">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>Executivo</th>
                            <th class="num">Meta</th>
                            <th class="num">Realizado</th>
                            <th class="num">% Meta</th>
                            <th class="num">Projetado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['executives'] as $idx => $ex)
                            <tr>
                                <td>
                                    <strong>#{{ $idx + 1 }} {{ $ex['name'] }}</strong>
                                    <div style="font-size:11px; color:#64748b;">Forte em: {{ $ex['top_vehicle'] }} &bull; {{ $ex['realized_orders'] }} PI(s)</div>
                                </td>
                                <td class="num">R$ {{ number_format($ex['target'], 2, ',', '.') }}</td>
                                <td class="num" style="color:#059669; font-weight:700;">R$ {{ number_format($ex['realized_goal_basis'], 2, ',', '.') }}</td>
                                <td class="num" style="min-width:75px;">
                                    <strong>{{ $ex['attainment_pct'] !== null ? $ex['attainment_pct'] . '%' : '—' }}</strong>
                                    @if ($ex['attainment_pct'] !== null)
                                        <div class="db-mini-bar"><div class="db-mini-fill" style="width:{{ min(100, $ex['attainment_pct']) }}%;"></div></div>
                                    @endif
                                </td>
                                <td class="num" style="color:#1d4ed8; font-weight:700;">R$ {{ number_format($ex['projected_goal_basis'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="db-empty">Nenhum executivo ou meta cadastrada no período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Por Grupo / Vertical + Top Clientes --}}
    <div class="db-grid-2">
        <div class="db-card">
            <div class="db-sec-head">
                <div class="db-sec-title">Participação por Grupo / Vertical</div>
                <div class="db-sec-hint">{{ $periodLabel }}</div>
            </div>
            <div class="db-table-wrap">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th class="num">Share</th>
                            <th class="num">Realizado Líq.</th>
                            <th class="num">Projetado Líq.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['groups'] as $g)
                            <tr>
                                <td style="min-width:130px;">
                                    <strong>{{ $g['name'] }}</strong>
                                    <div class="db-mini-bar"><div class="db-mini-fill" style="width:{{ min(100, $g['share_pct']) }}%; background:#1d4ed8;"></div></div>
                                </td>
                                <td class="num"><strong>{{ $g['share_pct'] }}%</strong></td>
                                <td class="num" style="color:#059669; font-weight:700;">R$ {{ number_format($g['realized_net'], 2, ',', '.') }}</td>
                                <td class="num" style="color:#1d4ed8; font-weight:700;">R$ {{ number_format($g['projected_net'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="db-empty">Sem movimentação por grupo neste período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="db-card">
            <div class="db-sec-head">
                <div class="db-sec-title">Maiores Clientes no Período</div>
                <div class="db-sec-hint">Top 8 por volume líquido</div>
            </div>
            <div class="db-table-wrap">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th class="num">PIs</th>
                            <th class="num">Realizado Líq.</th>
                            <th class="num">Projetado Líq.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['top_clients'] as $c)
                            <tr>
                                <td><strong>{{ $c['name'] }}</strong></td>
                                <td class="num">{{ $c['orders'] }}</td>
                                <td class="num" style="color:#059669; font-weight:700;">R$ {{ number_format($c['realized_net'], 2, ',', '.') }}</td>
                                <td class="num" style="color:#1d4ed8; font-weight:700;">R$ {{ number_format($c['projected_net'], 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="db-empty">Nenhum cliente com movimentação neste período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    @php
        $oavd = $data['on_air_vs_digital'] ?? ['on_air' => ['realized_net' => 0, 'projected_net' => 0, 'orders' => 0], 'digital' => ['realized_net' => 0, 'projected_net' => 0, 'orders' => 0], 'combined_campaigns' => []];
        $oaReal = (float) ($oavd['on_air']['realized_net'] ?? 0);
        $digReal = (float) ($oavd['digital']['realized_net'] ?? 0);
        $oaProj = (float) ($oavd['on_air']['projected_net'] ?? 0);
        $digProj = (float) ($oavd['digital']['projected_net'] ?? 0);
        $sumReal = $oaReal + $digReal;
        $sumProj = $oaProj + $digProj;
        $oaShare = $sumReal > 0 ? round(($oaReal / $sumReal) * 100, 1) : ($sumProj > 0 ? round(($oaProj / $sumProj) * 100, 1) : 0);
        $digShare = $sumReal > 0 ? round(($digReal / $sumReal) * 100, 1) : ($sumProj > 0 ? round(($digProj / $sumProj) * 100, 1) : 0);
    @endphp

    <div class="db-card">
        <div class="db-sec-head">
            <div>
                <div class="db-sec-title">On-Air (Rádio / TV) &times; Digital &bull; {{ $periodLabel }}</div>
                <div class="db-sec-hint">Separação por natureza do veículo e cruzamento de campanhas/anunciantes com presença nos dois meios</div>
            </div>
            <div class="db-legend">
                <span>On-Air: <strong>{{ $oaShare }}%</strong></span>
                <span>Digital: <strong>{{ $digShare }}%</strong></span>
            </div>
        </div>

        <div class="db-grid-2" style="margin-bottom:14px;">
            <div style="padding:12px 14px; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#475569;">On-Air (Rádio / TV / Jornal)</div>
                <div style="font-size:19px; font-weight:800; color:#059669; margin-top:4px;">R$ {{ number_format($oaReal, 2, ',', '.') }}</div>
                <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                    Projetado: <strong>R$ {{ number_format($oaProj, 2, ',', '.') }}</strong> &bull; {{ $oavd['on_air']['orders'] }} PI(s)
                </div>
            </div>
            <div style="padding:12px 14px; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#475569;">Digital</div>
                <div style="font-size:19px; font-weight:800; color:#1d4ed8; margin-top:4px;">R$ {{ number_format($digReal, 2, ',', '.') }}</div>
                <div style="font-size:11.5px; color:#64748b; margin-top:2px;">
                    Projetado: <strong>R$ {{ number_format($digProj, 2, ',', '.') }}</strong> &bull; {{ $oavd['digital']['orders'] }} PI(s)
                </div>
            </div>
        </div>

        <div class="db-table-wrap">
            <table class="db-table">
                <thead>
                    <tr>
                        <th>Anunciante / Campanha (On-Air + Digital)</th>
                        <th>Comp.</th>
                        <th class="num">On-Air Líq.</th>
                        <th class="num">Digital Líq.</th>
                        <th class="num">Total Combinado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($oavd['combined_campaigns'] as $cc)
                        <tr>
                            <td>
                                <strong>{{ $cc['client_name'] }}</strong>
                                <div style="font-size:11px; color:#64748b;">{{ $cc['campaign_name'] }}</div>
                            </td>
                            <td>{{ $cc['competencia'] }}</td>
                            <td class="num" style="color:#059669; font-weight:700;">R$ {{ number_format($cc['on_air_net'], 2, ',', '.') }}</td>
                            <td class="num" style="color:#1d4ed8; font-weight:700;">R$ {{ number_format($cc['digital_net'], 2, ',', '.') }}</td>
                            <td class="num"><strong>R$ {{ number_format($cc['total_net'], 2, ',', '.') }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="db-empty">
                                Nenhuma campanha/anunciante com PIs simultâneas em On-Air e Digital neste período.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

    @php $__invSummary = $this->dashboardData['by_invoicing_type'] ?? []; @endphp
    @if (! empty($__invSummary))
        <div style="margin-top:18px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <strong style="font-size:14px;color:#0f172a;">Resumo por Tipo de Faturamento</strong>
                <span style="font-size:11.5px;color:#64748b;">Tipos marcados com "Meta" somam no atingimento geral</span>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                    <thead>
                        <tr style="border-bottom:1px solid #e2e8f0;text-align:left;color:#64748b;font-size:11px;text-transform:uppercase;">
                            <th style="padding:7px 8px;">Tipo</th>
                            <th style="padding:7px 8px;">Regra Meta</th>
                            <th style="padding:7px 8px;text-align:right;">Qtd. PIs</th>
                            <th style="padding:7px 8px;text-align:right;">Realizado Líq.</th>
                            <th style="padding:7px 8px;text-align:right;">Aguardando Líq.</th>
                            <th style="padding:7px 8px;text-align:right;">Projetado Líq.</th>
                            <th style="padding:7px 8px;text-align:right;">Partic.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($__invSummary as $__row)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:8px;font-weight:700;color:#0f172a;">{{ $__row['name'] }}</td>
                                <td style="padding:8px;">
                                    @if ($__row['counts_for_goal'])
                                        <span style="background:#dcfce7;color:#166534;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">Conta na Meta</span>
                                    @else
                                        <span style="background:#f1f5f9;color:#475569;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;">Fora da Meta</span>
                                    @endif
                                </td>
                                <td style="padding:8px;text-align:right;">{{ $__row['orders_count'] }}</td>
                                <td style="padding:8px;text-align:right;">R$ {{ number_format($__row['realized_net'], 2, ',', '.') }}</td>
                                <td style="padding:8px;text-align:right;">R$ {{ number_format($__row['pending_net'], 2, ',', '.') }}</td>
                                <td style="padding:8px;text-align:right;font-weight:700;">R$ {{ number_format($__row['projected_net'], 2, ',', '.') }}</td>
                                <td style="padding:8px;text-align:right;">{{ number_format($__row['share_pct'], 1, ',', '.') }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @include('filament.admin.partials.manager-teams-card', ['managerTeams' => $this->dashboardData['manager_teams'] ?? []])
@endif
</x-filament-panels::page>
