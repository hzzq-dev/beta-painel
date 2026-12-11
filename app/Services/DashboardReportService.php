<?php

namespace App\Services;

use App\Models\ExecutiveTarget;
use App\Models\InsertionOrder;
use App\Models\InvoicingType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGroup;

class DashboardReportService
{
    public function build(
        int $year,
        int $month = 0,
        string $groupFilter = '',
        string $billingType = 'all',
        string $invoicingType = 'all'
    ): array {
        $month = ($month >= 1 and $month <= 12) ? $month : 0;
        $groupFilter = trim($groupFilter);
        $invoicingType = trim($invoicingType) !== '' ? trim($invoicingType) : 'all';
        $isSpecificInvoicingType = is_numeric($invoicingType) && (int) $invoicingType > 0;

        $vehicles = Vehicle::orderBy('name')->get();
        $vehicleMap = $vehicles->keyBy('id');

        $groups = VehicleGroup::orderBy('name')->pluck('name')->values()->all();
        if ($groups === []) {
            $groups = ['Jornal', 'Digital', 'Rádio', 'TV', 'Rede'];
        }

        $invoicingTypes = InvoicingType::orderBy('sort_order')->orderBy('name')->get();
        $byInvoicingType = [];
        foreach ($invoicingTypes as $it) {
            $byInvoicingType[$it->id] = [
                'id' => $it->id,
                'name' => $it->name,
                'color' => $it->color ?: 'gray',
                'counts_for_goal' => (bool) $it->counts_for_goal,
                'realized_net' => 0.0,
                'pending_net' => 0.0,
                'projected_net' => 0.0,
                'orders_count' => 0,
                'share_pct' => 0.0,
            ];
        }

        $query = InsertionOrder::query()
            ->with(['vehicle', 'client', 'agency', 'executive', 'items', 'invoicingType'])
            ->where('reference_year', $year)
            ->whereIn('status', ['approved', 'invoiced', 'pending']);

        if (in_array($billingType, ['direct', 'agency'], true)) {
            $query->where('billing_type', $billingType);
        }

        if ($invoicingType === 'goal_only') {
            $query->where(function ($q) {
                $q->whereNull('invoicing_type_id')
                    ->orWhereHas('invoicingType', fn ($iq) => $iq->where('counts_for_goal', true));
            });
        } elseif ($isSpecificInvoicingType) {
            $query->where('invoicing_type_id', (int) $invoicingType);
        }

        $orders = $query->orderBy('id')->get();

        $targets = ExecutiveTarget::query()
            ->where('reference_year', $year)
            ->get();

        $monthLabels = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        $monthly = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthly[$m] = [
                'month' => $m,
                'label' => $monthLabels[$m],
                'target' => 0.0,
                'realized_goal_basis' => 0.0,
                'realized_net' => 0.0,
                'pending_goal_basis' => 0.0,
                'projected_goal_basis' => 0.0,
                'orders_count' => 0,
            ];
        }

        $yearSummary = $this->emptySummary();
        $periodSummary = $this->emptySummary();
        $mix = [
            'direct_net' => 0.0,
            'agency_net' => 0.0,
            'internal_orders' => 0,
            'external_orders' => 0,
        ];

        $executives = User::where('is_active', true)->orderBy('name')->get();
        $byExec = [];
        foreach ($executives as $u) {
            $byExec[$u->id] = [
                'user_id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'target' => 0.0,
                'realized_goal_basis' => 0.0,
                'realized_net' => 0.0,
                'pending_goal_basis' => 0.0,
                'projected_goal_basis' => 0.0,
                'realized_orders' => 0,
                'pending_orders' => 0,
                'vehicles' => [],
            ];
        }

        $byGroup = [];
        foreach ($groups as $gName) {
            $byGroup[$gName] = [
                'name' => $gName,
                'realized_net' => 0.0,
                'realized_goal_basis' => 0.0,
                'pending_net' => 0.0,
                'projected_net' => 0.0,
            ];
        }

        $byVehicle = [];
        foreach ($vehicles as $v) {
            $gName = trim((string) ($v->group_name ?: 'Jornal')) ?: 'Jornal';
            if (! isset($byGroup[$gName])) {
                $byGroup[$gName] = [
                    'name' => $gName,
                    'realized_net' => 0.0,
                    'realized_goal_basis' => 0.0,
                    'pending_net' => 0.0,
                    'projected_net' => 0.0,
                ];
            }
            $byVehicle[$v->id] = [
                'vehicle_id' => $v->id,
                'vehicle_name' => $v->name,
                'group_name' => $gName,
                'target_basis' => $v->target_basis ?: 'net',
                'realized_goal_basis' => 0.0,
                'realized_net' => 0.0,
                'pending_goal_basis' => 0.0,
                'projected_goal_basis' => 0.0,
                'projected_net' => 0.0,
                'execs' => [],
            ];
        }

        $byClient = [];

        foreach ($targets->groupBy('user_id') as $uid => $userTargets) {
            for ($m = 1; $m <= 12; $m++) {
                $mTargets = $userTargets->where('reference_month', $m);
                if ($mTargets->isEmpty()) {
                    continue;
                }

                if ($groupFilter !== '') {
                    $scoped = $mTargets->filter(
                        fn ($t) => $t->group_name !== null and mb_strtolower(trim($t->group_name)) === mb_strtolower($groupFilter)
                    );
                    if ($scoped->isEmpty()) {
                        $scoped = $mTargets->filter(fn ($t) => blank($t->group_name));
                    }
                } else {
                    $scoped = $mTargets;
                }

                $amt = round((float) $scoped->sum('target_amount'), 2);
                $monthly[$m]['target'] += $amt;
                $yearSummary['target_total'] += $amt;

                $inPeriod = ($month === 0 or $m === $month);
                if ($inPeriod) {
                    $periodSummary['target_total'] += $amt;
                    if (isset($byExec[$uid])) {
                        $byExec[$uid]['target'] += $amt;
                    }
                }
            }
        }

        foreach ($orders as $order) {
            $m = (int) $order->reference_month;
            if ($m < 1 or $m > 12) {
                continue;
            }

            $isRealized = in_array($order->status, ['approved', 'invoiced'], true);
            $isPending = $order->status === 'pending';
            $inPeriod = ($month === 0 or $m === $month);
            $countsForGoal = $order->invoicingType ? (bool) $order->invoicingType->counts_for_goal : true;
            $useGoalValue = $countsForGoal || $isSpecificInvoicingType;

            $execId = (int) ($order->executive_id ?: 0);
            $execName = $order->executive?->name ?: 'Sem Executivo';
            if (! isset($byExec[$execId])) {
                $byExec[$execId] = [
                    'user_id' => $execId,
                    'name' => $execName,
                    'role' => $order->executive?->role ?: 'executive',
                    'target' => 0.0,
                    'realized_goal_basis' => 0.0,
                    'realized_net' => 0.0,
                    'pending_goal_basis' => 0.0,
                    'projected_goal_basis' => 0.0,
                    'realized_orders' => 0,
                    'pending_orders' => 0,
                    'vehicles' => [],
                ];
            }

            $slices = [];
            if ($order->items->isNotEmpty()) {
                $discPct = (float) $order->discount_percent;
                foreach ($order->items as $item) {
                    $vId = (int) ($item->vehicle_id ?: $order->vehicle_id ?: 0);
                    $vModel = $vehicleMap->get($vId) ?? $order->vehicle;
                    $gName = trim((string) ($vModel?->group_name ?: 'Jornal')) ?: 'Jornal';
                    if ($groupFilter !== '' and mb_strtolower($gName) !== mb_strtolower($groupFilter)) {
                        continue;
                    }

                    $gross = (float) $item->total_price;
                    $net = round($gross * (1 - ($discPct / 100)), 2);
                    $basis = $vModel?->target_basis ?: 'net';
                    $rawGoal = $basis === 'gross' ? $gross : $net;
                    $goal = $useGoalValue ? $rawGoal : 0.0;

                    $slices[] = [
                        'vehicle_id' => $vId,
                        'vehicle_name' => $vModel?->name ?: 'Veículo',
                        'group_name' => $gName,
                        'basis' => $basis,
                        'gross' => $gross,
                        'net' => $net,
                        'goal' => $goal,
                    ];
                }
            } else {
                $vModel = $order->vehicle;
                $vId = (int) ($order->vehicle_id ?: 0);
                $gName = trim((string) ($vModel?->group_name ?: 'Jornal')) ?: 'Jornal';
                if ($groupFilter === '' or mb_strtolower($gName) === mb_strtolower($groupFilter)) {
                    $gross = (float) $order->gross_total;
                    $net = (float) $order->net_total;
                    $basis = $vModel?->target_basis ?: 'net';
                    $rawGoal = $basis === 'gross' ? $gross : $net;
                    $goal = $useGoalValue ? $rawGoal : 0.0;

                    $slices[] = [
                        'vehicle_id' => $vId,
                        'vehicle_name' => $vModel?->name ?: 'Veículo',
                        'group_name' => $gName,
                        'basis' => $basis,
                        'gross' => $gross,
                        'net' => $net,
                        'goal' => $goal,
                    ];
                }
            }

            if ($slices === []) {
                continue;
            }

            $orderGross = 0.0;
            $orderNet = 0.0;
            $orderGoal = 0.0;
            $countedVehicleForOrder = [];

            foreach ($slices as $s) {
                $orderGross += $s['gross'];
                $orderNet += $s['net'];
                $orderGoal += $s['goal'];

                if (! $inPeriod) {
                    continue;
                }

                $gName = $s['group_name'];
                if (! isset($byGroup[$gName])) {
                    $byGroup[$gName] = [
                        'name' => $gName,
                        'realized_net' => 0.0,
                        'realized_goal_basis' => 0.0,
                        'pending_net' => 0.0,
                        'projected_net' => 0.0,
                    ];
                }

                if ($isRealized) {
                    $byGroup[$gName]['realized_net'] += $s['net'];
                    $byGroup[$gName]['realized_goal_basis'] += $s['goal'];
                } elseif ($isPending) {
                    $byGroup[$gName]['pending_net'] += $s['net'];
                }
                $byGroup[$gName]['projected_net'] += $s['net'];

                $vKey = $s['vehicle_id'];
                if (! isset($byVehicle[$vKey])) {
                    $byVehicle[$vKey] = [
                        'vehicle_id' => $vKey,
                        'vehicle_name' => $s['vehicle_name'],
                        'group_name' => $gName,
                        'target_basis' => $s['basis'],
                        'realized_goal_basis' => 0.0,
                        'realized_net' => 0.0,
                        'pending_goal_basis' => 0.0,
                        'projected_goal_basis' => 0.0,
                        'projected_net' => 0.0,
                        'execs' => [],
                    ];
                }

                if (! isset($byVehicle[$vKey]['execs'][$execId])) {
                    $byVehicle[$vKey]['execs'][$execId] = [
                        'user_id' => $execId,
                        'name' => $execName,
                        'realized_goal_basis' => 0.0,
                        'realized_net' => 0.0,
                        'projected_goal_basis' => 0.0,
                        'orders' => 0,
                    ];
                }

                if ($isRealized) {
                    $byVehicle[$vKey]['realized_goal_basis'] += $s['goal'];
                    $byVehicle[$vKey]['realized_net'] += $s['net'];
                    $byVehicle[$vKey]['execs'][$execId]['realized_goal_basis'] += $s['goal'];
                    $byVehicle[$vKey]['execs'][$execId]['realized_net'] += $s['net'];
                } elseif ($isPending) {
                    $byVehicle[$vKey]['pending_goal_basis'] += $s['goal'];
                }
                $byVehicle[$vKey]['projected_goal_basis'] += $s['goal'];
                $byVehicle[$vKey]['projected_net'] += $s['net'];
                $byVehicle[$vKey]['execs'][$execId]['projected_goal_basis'] += $s['goal'];

                if (! isset($countedVehicleForOrder[$vKey])) {
                    $byVehicle[$vKey]['execs'][$execId]['orders'] += 1;
                    $countedVehicleForOrder[$vKey] = true;
                }

                if (! isset($byExec[$execId]['vehicles'][$vKey])) {
                    $byExec[$execId]['vehicles'][$vKey] = [
                        'name' => $s['vehicle_name'],
                        'value' => 0.0,
                    ];
                }
                $byExec[$execId]['vehicles'][$vKey]['value'] += $isRealized ? $s['goal'] : 0.0;
            }

            $orderGross = round($orderGross, 2);
            $orderNet = round($orderNet, 2);
            $orderGoal = round($orderGoal, 2);

            if ($isRealized) {
                $monthly[$m]['realized_goal_basis'] += $orderGoal;
                $monthly[$m]['realized_net'] += $orderNet;
                $monthly[$m]['orders_count'] += 1;
                $this->addOrderToSummary($yearSummary, $orderGross, $orderNet, $orderGoal, true, false);
            } elseif ($isPending) {
                $monthly[$m]['pending_goal_basis'] += $orderGoal;
                $this->addOrderToSummary($yearSummary, $orderGross, $orderNet, $orderGoal, false, true);
            }
            $monthly[$m]['projected_goal_basis'] += $orderGoal;

            if ($inPeriod) {
                $this->addOrderToSummary($periodSummary, $orderGross, $orderNet, $orderGoal, $isRealized, $isPending);

                $itKey = (int) ($order->invoicing_type_id ?: 0);
                if (! isset($byInvoicingType[$itKey])) {
                    $byInvoicingType[$itKey] = [
                        'id' => $itKey,
                        'name' => $order->invoicingType?->name ?: 'Sem Tipo',
                        'color' => $order->invoicingType?->color ?: 'gray',
                        'counts_for_goal' => $countsForGoal,
                        'realized_net' => 0.0,
                        'pending_net' => 0.0,
                        'projected_net' => 0.0,
                        'orders_count' => 0,
                        'share_pct' => 0.0,
                    ];
                }
                if ($isRealized) {
                    $byInvoicingType[$itKey]['realized_net'] += $orderNet;
                } elseif ($isPending) {
                    $byInvoicingType[$itKey]['pending_net'] += $orderNet;
                }
                $byInvoicingType[$itKey]['projected_net'] += $orderNet;
                $byInvoicingType[$itKey]['orders_count'] += 1;

                if ($isRealized) {
                    $byExec[$execId]['realized_goal_basis'] += $orderGoal;
                    $byExec[$execId]['realized_net'] += $orderNet;
                    $byExec[$execId]['realized_orders'] += 1;

                    if ($order->billing_type === 'agency') {
                        $mix['agency_net'] += $orderNet;
                    } else {
                        $mix['direct_net'] += $orderNet;
                    }
                } elseif ($isPending) {
                    $byExec[$execId]['pending_goal_basis'] += $orderGoal;
                    $byExec[$execId]['pending_orders'] += 1;
                }
                $byExec[$execId]['projected_goal_basis'] += $orderGoal;

                if ($order->origin === 'external') {
                    $mix['external_orders'] += 1;
                } else {
                    $mix['internal_orders'] += 1;
                }

                $clientName = $order->client?->trade_name ?: ($order->client?->name ?: 'Cliente avulso');
                $cKey = (string) ($order->client_id ?: mb_strtolower($clientName));
                if (! isset($byClient[$cKey])) {
                    $byClient[$cKey] = [
                        'name' => $clientName,
                        'realized_net' => 0.0,
                        'projected_net' => 0.0,
                        'orders' => 0,
                    ];
                }
                if ($isRealized) {
                    $byClient[$cKey]['realized_net'] += $orderNet;
                }
                $byClient[$cKey]['projected_net'] += $orderNet;
                $byClient[$cKey]['orders'] += 1;
            }
        }

        $this->finalizeSummary($yearSummary);
        $this->finalizeSummary($periodSummary);

        $maxMonthly = 1.0;
        foreach ($monthly as $mNum => $mRow) {
            $monthly[$mNum]['attainment_pct'] = $mRow['target'] > 0
                ? round(($mRow['realized_goal_basis'] / $mRow['target']) * 100, 1)
                : null;
            $maxMonthly = max($maxMonthly, $mRow['target'], $mRow['projected_goal_basis'], $mRow['realized_goal_basis']);
        }

        $topByVehicle = [];
        foreach ($byVehicle as $vRow) {
            if ($vRow['projected_goal_basis'] <= 0 and $vRow['realized_goal_basis'] <= 0) {
                continue;
            }
            $execList = array_values($vRow['execs']);
            usort($execList, function ($a, $b) {
                $cmp = $b['realized_goal_basis'] <=> $a['realized_goal_basis'];
                if ($cmp !== 0) {
                    return $cmp;
                }

                return $b['projected_goal_basis'] <=> $a['projected_goal_basis'];
            });

            $leader = $execList[0] ?? null;
            $baseTotal = $vRow['realized_goal_basis'] > 0 ? $vRow['realized_goal_basis'] : $vRow['projected_goal_basis'];
            $leaderVal = $leader
                ? ($vRow['realized_goal_basis'] > 0 ? $leader['realized_goal_basis'] : $leader['projected_goal_basis'])
                : 0.0;
            $sharePct = $baseTotal > 0 ? round(($leaderVal / $baseTotal) * 100, 1) : 0.0;

            $topByVehicle[] = [
                'vehicle_name' => $vRow['vehicle_name'],
                'group_name' => $vRow['group_name'],
                'target_basis' => $vRow['target_basis'],
                'vehicle_realized' => round($vRow['realized_goal_basis'], 2),
                'vehicle_projected' => round($vRow['projected_goal_basis'], 2),
                'leader_name' => $leader ? $leader['name'] : '—',
                'leader_realized' => $leader ? round($leader['realized_goal_basis'], 2) : 0.0,
                'leader_projected' => $leader ? round($leader['projected_goal_basis'], 2) : 0.0,
                'leader_orders' => $leader ? $leader['orders'] : 0,
                'leader_share_pct' => $sharePct,
                'is_projected_only' => $vRow['realized_goal_basis'] <= 0,
            ];
        }
        usort($topByVehicle, fn ($a, $b) => ($b['vehicle_realized'] <=> $a['vehicle_realized']) ?: ($b['vehicle_projected'] <=> $a['vehicle_projected']));

        $execRanking = [];
        foreach ($byExec as $eRow) {
            if ($eRow['target'] <= 0 and $eRow['projected_goal_basis'] <= 0 and $eRow['role'] !== 'executive') {
                continue;
            }
            $topVeiName = '—';
            if ($eRow['vehicles'] !== []) {
                $vArr = array_values($eRow['vehicles']);
                usort($vArr, fn ($a, $b) => $b['value'] <=> $a['value']);
                if ($vArr[0]['value'] > 0) {
                    $topVeiName = $vArr[0]['name'];
                }
            }
            $execRanking[] = [
                'name' => $eRow['name'],
                'target' => round($eRow['target'], 2),
                'realized_goal_basis' => round($eRow['realized_goal_basis'], 2),
                'pending_goal_basis' => round($eRow['pending_goal_basis'], 2),
                'projected_goal_basis' => round($eRow['projected_goal_basis'], 2),
                'attainment_pct' => $eRow['target'] > 0 ? round(($eRow['realized_goal_basis'] / $eRow['target']) * 100, 1) : null,
                'projected_pct' => $eRow['target'] > 0 ? round(($eRow['projected_goal_basis'] / $eRow['target']) * 100, 1) : null,
                'realized_orders' => $eRow['realized_orders'],
                'pending_orders' => $eRow['pending_orders'],
                'top_vehicle' => $topVeiName,
            ];
        }
        usort($execRanking, fn ($a, $b) => ($b['realized_goal_basis'] <=> $a['realized_goal_basis']) ?: ($b['projected_goal_basis'] <=> $a['projected_goal_basis']));

        $groupRows = array_values(array_filter($byGroup, fn ($g) => $g['projected_net'] > 0 or $g['realized_net'] > 0));
        $totalGroupBase = array_sum(array_map(fn ($g) => $g['realized_net'] > 0 ? $g['realized_net'] : $g['projected_net'], $groupRows));
        foreach ($groupRows as $i => $g) {
            $val = $g['realized_net'] > 0 ? $g['realized_net'] : $g['projected_net'];
            $groupRows[$i]['share_pct'] = $totalGroupBase > 0 ? round(($val / $totalGroupBase) * 100, 1) : 0.0;
        }
        usort($groupRows, fn ($a, $b) => ($b['realized_net'] <=> $a['realized_net']) ?: ($b['projected_net'] <=> $a['projected_net']));

        $invRows = array_values(array_filter($byInvoicingType, fn ($r) => $r['orders_count'] > 0 || $r['projected_net'] > 0));
        $totalInvBase = array_sum(array_map(fn ($r) => $r['projected_net'], $invRows));
        foreach ($invRows as $i => $r) {
            $invRows[$i]['realized_net'] = round($r['realized_net'], 2);
            $invRows[$i]['pending_net'] = round($r['pending_net'], 2);
            $invRows[$i]['projected_net'] = round($r['projected_net'], 2);
            $invRows[$i]['share_pct'] = $totalInvBase > 0 ? round(($r['projected_net'] / $totalInvBase) * 100, 1) : 0.0;
        }

        $clientRows = array_values($byClient);
        usort($clientRows, fn ($a, $b) => ($b['realized_net'] <=> $a['realized_net']) ?: ($b['projected_net'] <=> $a['projected_net']));
        $clientRows = array_slice($clientRows, 0, 8);

        return [
            'year' => $year,
            'month' => $month,
            'invoicing_type' => $invoicingType,
            'year_summary' => $yearSummary,
            'period_summary' => $periodSummary,
            'monthly' => array_values($monthly),
            'max_monthly' => $maxMonthly,
            'top_by_vehicle' => $topByVehicle,
            'executives' => $execRanking,
            'groups' => $groupRows,
            'by_invoicing_type' => $invRows,
            'manager_teams' => app(\App\Services\ManagerTeamGoalService::class)->evaluate($byExec),
            'top_clients' => $clientRows,
            'mix' => $mix,
            'on_air_vs_digital' => $this->buildOnAirVsDigital($orders, $month, $groupFilter),
        ];
    }

    private function emptySummary(): array
    {
        return [
            'target_total' => 0.0,
            'realized_gross' => 0.0,
            'realized_net' => 0.0,
            'realized_goal_basis' => 0.0,
            'realized_orders' => 0,
            'pending_gross' => 0.0,
            'pending_net' => 0.0,
            'pending_goal_basis' => 0.0,
            'pending_orders' => 0,
            'projected_gross' => 0.0,
            'projected_net' => 0.0,
            'projected_goal_basis' => 0.0,
            'projected_orders' => 0,
            'attainment_pct' => null,
            'projected_pct' => null,
            'gap_amount' => 0.0,
            'avg_ticket' => 0.0,
        ];
    }

    private function addOrderToSummary(array &$s, float $gross, float $net, float $goal, bool $isRealized, bool $isPending): void
    {
        if ($isRealized) {
            $s['realized_gross'] += $gross;
            $s['realized_net'] += $net;
            $s['realized_goal_basis'] += $goal;
            $s['realized_orders'] += 1;
        } elseif ($isPending) {
            $s['pending_gross'] += $gross;
            $s['pending_net'] += $net;
            $s['pending_goal_basis'] += $goal;
            $s['pending_orders'] += 1;
        }
        $s['projected_gross'] += $gross;
        $s['projected_net'] += $net;
        $s['projected_goal_basis'] += $goal;
        $s['projected_orders'] += 1;
    }

    private function finalizeSummary(array &$s): void
    {
        $s['target_total'] = round($s['target_total'], 2);
        $s['realized_gross'] = round($s['realized_gross'], 2);
        $s['realized_net'] = round($s['realized_net'], 2);
        $s['realized_goal_basis'] = round($s['realized_goal_basis'], 2);
        $s['pending_gross'] = round($s['pending_gross'], 2);
        $s['pending_net'] = round($s['pending_net'], 2);
        $s['pending_goal_basis'] = round($s['pending_goal_basis'], 2);
        $s['projected_gross'] = round($s['projected_gross'], 2);
        $s['projected_net'] = round($s['projected_net'], 2);
        $s['projected_goal_basis'] = round($s['projected_goal_basis'], 2);
        $s['attainment_pct'] = $s['target_total'] > 0 ? round(($s['realized_goal_basis'] / $s['target_total']) * 100, 1) : null;
        $s['projected_pct'] = $s['target_total'] > 0 ? round(($s['projected_goal_basis'] / $s['target_total']) * 100, 1) : null;
        $s['gap_amount'] = round($s['target_total'] - $s['realized_goal_basis'], 2);
        $s['avg_ticket'] = $s['realized_orders'] > 0 ? round($s['realized_net'] / $s['realized_orders'], 2) : 0.0;
    }

    private function isDigitalGroup(?string $groupName): bool
    {
        $g = mb_strtolower(trim((string) $groupName));

        return $g === 'digital' or str_contains($g, 'digital') or str_contains($g, 'portal') or str_contains($g, 'web');
    }

    private function buildOnAirVsDigital($orders, int $month, string $groupFilter): array
    {
        $onAir = ['realized_net' => 0.0, 'projected_net' => 0.0, 'orders' => 0];
        $digital = ['realized_net' => 0.0, 'projected_net' => 0.0, 'orders' => 0];
        $byVehicleChannel = [];
        $combos = [];

        foreach ($orders as $order) {
            $m = (int) $order->reference_month;
            if ($m < 1 or $m > 12) {
                continue;
            }
            if ($month !== 0 and $m !== $month) {
                continue;
            }

            $gName = trim((string) ($order->vehicle?->group_name ?: 'Jornal')) ?: 'Jornal';
            if ($groupFilter !== '' and mb_strtolower($gName) !== mb_strtolower($groupFilter)) {
                continue;
            }

            $isRealized = in_array($order->status, ['approved', 'invoiced'], true);
            $netTotal = round((float) $order->net_total, 2);
            $vId = (int) ($order->vehicle_id ?: 0);
            $vName = $order->vehicle?->name ?: 'Veículo';

            $orderDigitalNet = 0.0;
            $orderOnAirNet = 0.0;

            if (($order->origin ?? 'internal') === 'external') {
                $extDig = $order->external_digital_net !== null ? (float) $order->external_digital_net : null;
                if ($extDig !== null and $extDig > 0) {
                    $orderDigitalNet = round(min($netTotal, $extDig), 2);
                    $orderOnAirNet = round(max(0.0, $netTotal - $orderDigitalNet), 2);
                } elseif ($this->isDigitalGroup($gName)) {
                    $orderDigitalNet = $netTotal;
                } else {
                    $orderOnAirNet = $netTotal;
                }
            } elseif ($order->items->isNotEmpty()) {
                $discPct = (float) $order->discount_percent;
                foreach ($order->items as $it) {
                    $lineNet = round(((float) $it->total_price) * (1 - ($discPct / 100)), 2);
                    $ch = (string) ($it->delivery_channel ?? '');
                    $vehSupportsDigital = method_exists($order->vehicle, 'supportsDigitalChannel') ? $order->vehicle->supportsDigitalChannel() : false;
                    $isLineDigital = $ch === 'digital' or ($ch === '' and ($this->isDigitalGroup($gName) || ($vehSupportsDigital && (str_contains(mb_strtolower((string) ($it->description ?? '')), 'digital') || str_contains(mb_strtolower((string) ($it->format_label ?? '')), 'digital') || ($it->pricing_model ?? '') === 'cpm'))));
                    if ($isLineDigital) {
                        $orderDigitalNet = round($orderDigitalNet + $lineNet, 2);
                    } else {
                        $orderOnAirNet = round($orderOnAirNet + $lineNet, 2);
                    }
                }
                $sumLines = round($orderDigitalNet + $orderOnAirNet, 2);
                if ($sumLines <= 0 and $netTotal > 0) {
                    if ($this->isDigitalGroup($gName)) {
                        $orderDigitalNet = $netTotal;
                    } else {
                        $orderOnAirNet = $netTotal;
                    }
                }
            } else {
                if ($this->isDigitalGroup($gName)) {
                    $orderDigitalNet = $netTotal;
                } else {
                    $orderOnAirNet = $netTotal;
                }
            }

            if ($orderOnAirNet > 0) {
                if ($isRealized) {
                    $onAir['realized_net'] = round($onAir['realized_net'] + $orderOnAirNet, 2);
                }
                $onAir['projected_net'] = round($onAir['projected_net'] + $orderOnAirNet, 2);
                $onAir['orders'] += 1;
            }

            if ($orderDigitalNet > 0) {
                if ($isRealized) {
                    $digital['realized_net'] = round($digital['realized_net'] + $orderDigitalNet, 2);
                }
                $digital['projected_net'] = round($digital['projected_net'] + $orderDigitalNet, 2);
                $digital['orders'] += 1;
            }

            if (! isset($byVehicleChannel[$vId])) {
                $byVehicleChannel[$vId] = [
                    'vehicle_name' => $vName,
                    'on_air_realized' => 0.0,
                    'digital_realized' => 0.0,
                    'on_air_projected' => 0.0,
                    'digital_projected' => 0.0,
                ];
            }
            if ($isRealized) {
                $byVehicleChannel[$vId]['on_air_realized'] = round($byVehicleChannel[$vId]['on_air_realized'] + $orderOnAirNet, 2);
                $byVehicleChannel[$vId]['digital_realized'] = round($byVehicleChannel[$vId]['digital_realized'] + $orderDigitalNet, 2);
            }
            $byVehicleChannel[$vId]['on_air_projected'] = round($byVehicleChannel[$vId]['on_air_projected'] + $orderOnAirNet, 2);
            $byVehicleChannel[$vId]['digital_projected'] = round($byVehicleChannel[$vId]['digital_projected'] + $orderDigitalNet, 2);

            $clientName = $order->client?->trade_name ?: ($order->client?->name ?: 'Cliente avulso');
            $camp = trim((string) ($order->campaign_name ?? ''));
            $key = ($order->client_id ?: mb_strtolower($clientName)) . '|' . $m . '|' . mb_strtolower($camp);

            if (! isset($combos[$key])) {
                $combos[$key] = [
                    'client_name' => $clientName,
                    'campaign_name' => $camp !== '' ? $camp : 'Sem campanha informada',
                    'competencia' => str_pad((string) $m, 2, '0', STR_PAD_LEFT) . '/' . $order->reference_year,
                    'on_air_net' => 0.0,
                    'digital_net' => 0.0,
                    'total_net' => 0.0,
                    'has_on_air' => false,
                    'has_digital' => false,
                ];
            }

            if ($orderOnAirNet > 0) {
                $combos[$key]['on_air_net'] = round($combos[$key]['on_air_net'] + $orderOnAirNet, 2);
                $combos[$key]['has_on_air'] = true;
            }
            if ($orderDigitalNet > 0) {
                $combos[$key]['digital_net'] = round($combos[$key]['digital_net'] + $orderDigitalNet, 2);
                $combos[$key]['has_digital'] = true;
            }
            $combos[$key]['total_net'] = round($combos[$key]['total_net'] + $netTotal, 2);
        }

        $combinedCampaigns = array_values(array_filter(
            $combos,
            fn ($c) => $c['has_on_air'] and $c['has_digital']
        ));
        usort($combinedCampaigns, fn ($a, $b) => $b['total_net'] <=> $a['total_net']);

        return [
            'on_air' => $onAir,
            'digital' => $digital,
            'by_vehicle_channel' => $byVehicleChannel,
            'combined_campaigns' => array_slice($combinedCampaigns, 0, 8),
        ];
    }
}