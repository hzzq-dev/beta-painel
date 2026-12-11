@if (! empty($managerTeams))
    <div style="margin-top:18px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
            <div>
                <strong style="font-size:14px;color:#0f172a;">Metas de Gerência — Regra de Equipe</strong>
                <div style="font-size:11.5px;color:#64748b;">Gerentes com trava ativa só batem a meta quando 100% dos subordinados com meta no período atingem 100%</div>
            </div>
            <span style="font-size:11px;color:#475569;background:#f1f5f9;padding:3px 9px;border-radius:999px;font-weight:700;">
                Consolidado por equipe (sem duplicar total geral)
            </span>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));gap:12px;">
            @foreach ($managerTeams as $mt)
                @php
                    $badgeStyle = match ($mt['status']) {
                        'met' => 'background:#dcfce7;color:#166534;',
                        'blocked' => 'background:#fee2e2;color:#b91c1c;',
                        'pending' => 'background:#fef3c7;color:#b45309;',
                        default => 'background:#f1f5f9;color:#475569;',
                    };
                    $borderCol = match ($mt['status']) {
                        'met' => '#86efac',
                        'blocked' => '#fca5a5',
                        'pending' => '#fde68a',
                        default => '#e2e8f0',
                    };
                @endphp
                <div style="border:1px solid {{ $borderCol }};border-radius:10px;padding:13px 14px;background:#f8fafc;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:8px;">
                        <div>
                            <div style="font-weight:800;font-size:13.5px;color:#0f172a;">{{ $mt['manager_name'] }}</div>
                            <div style="font-size:11.5px;color:#64748b;">
                                Equipe: <strong>{{ $mt['members_met'] }}/{{ $mt['members_with_target'] }}</strong> bateram meta
                                @if ($mt['require_team_goal'])
                                    • <span style="color:#b45309;font-weight:700;">Trava 100% ativa</span>
                                @endif
                            </div>
                        </div>
                        <span style="{{ $badgeStyle }}padding:3px 9px;border-radius:999px;font-size:11px;font-weight:800;white-space:nowrap;">
                            {{ $mt['status_label'] }}
                        </span>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:14px;font-size:12px;color:#334155;padding:7px 0;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;margin-bottom:8px;">
                        <div>Realizado Equipe: <strong>R$ {{ number_format($mt['combined_realized'], 2, ',', '.') }}</strong></div>
                        <div>Meta Equipe: <strong>R$ {{ number_format($mt['combined_target'], 2, ',', '.') }}</strong></div>
                        <div>Consolidado: <strong>{{ $mt['combined_pct'] !== null ? number_format($mt['combined_pct'], 1, ',', '.') . '%' : '—' }}</strong></div>
                    </div>

                    @if ($mt['own_target'] > 0)
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;padding:4px 6px;border-radius:6px;background:#fff;margin-bottom:5px;border:1px solid #e2e8f0;">
                            <span><strong>Carteira própria do gerente</strong></span>
                            <span style="font-weight:700;color:{{ $mt['own_met'] ? '#15803d' : '#b91c1c' }};">
                                R$ {{ number_format($mt['own_realized'], 2, ',', '.') }} / R$ {{ number_format($mt['own_target'], 2, ',', '.') }}
                                ({{ $mt['own_met'] ? 'OK' : 'Falta R$ ' . number_format(max(0, $mt['own_target'] - $mt['own_realized']), 2, ',', '.') }})
                            </span>
                        </div>
                    @endif

                    @if (empty($mt['members']))
                        <div style="font-size:12px;color:#64748b;">Nenhum executivo vinculado a este gerente ainda (configure em Cadastros → Usuários).</div>
                    @else
                        <div style="display:flex;flex-direction:column;gap:4px;">
                            @foreach ($mt['members'] as $mem)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;padding:4px 7px;border-radius:6px;background:#fff;border:1px solid #e2e8f0;">
                                    <span style="color:#0f172a;font-weight:600;">{{ $mem['name'] }}</span>
                                    @if (! $mem['has_target'])
                                        <span style="font-size:11px;color:#64748b;">Sem meta no período</span>
                                    @elseif ($mem['met'])
                                        <span style="font-size:11.5px;font-weight:700;color:#15803d;">
                                            {{ number_format($mem['attainment_pct'], 1, ',', '.') }}% • Batida
                                        </span>
                                    @else
                                        <span style="font-size:11.5px;font-weight:700;color:#b91c1c;">
                                            {{ number_format($mem['attainment_pct'], 1, ',', '.') }}% • Falta R$ {{ number_format($mem['gap_amount'], 2, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif