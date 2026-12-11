<?php

namespace App\Services;

use App\Models\ExecutiveTarget;
use App\Models\InsertionOrder;
use App\Models\InvoicingType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGroup;

class CommercialReportService
{
    public function buildReport(array $filters): array
    {
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $billingType = (string) ($filters['billing_type'] ?? 'all');
        $invoicingType = trim((string) ($filters['invoicing_type'] ?? 'all'));
        if ($invoicingType === '') {
            $invoicingType = 'all';
        }
        $isSpecificInvoicingType = is_numeric($invoicingType) && (int) $invoicingType > 0;
        $groupFilter = trim((string) ($filters['group_name'] ?? ''));
        $vehicleIdFilter = ! empty($filters['vehicle_id']) ? (int) $filters['vehicle_id'] : null;
        $executiveIdFilter = ! empty($filters['executive_id']) ? (int) $filters['executive_id'] : null;
        $executiveIdsScope = ! empty($filters['executive_ids']) && is_array($filters['executive_ids'])
            ? array_values(array_unique(array_map('intval', $filters['executive_ids'])))
            : null;
        $managerScopeId = ! empty($filters['manager_scope_id']) ? (int) $filters['manager_scope_id'] : $executiveIdFilter;

        $vehicles = Vehicle::orderBy('name')->get();
        $vehicleMap = $vehicles->keyBy('id');

        $groups = VehicleGroup::orderBy('name')->pluck('name')->values()->all();
        if ($groups === []) {
            $groups = ['Jornal', 'Digital', 'Rádio', 'TV', 'Rede'];
        }

        $allInvoicingTypes = InvoicingType::orderBy('sort_order')->orderBy('name')->get();
        $byInvoicingType = [];
        foreach ($allInvoicingTypes as $it) {
            $byInvoicingType[$it->id] = array_merge($this->emptyMetricBucket($it->name, null), [
                'id' => $it->id,
                'color' => $it->color ?: 'gray',
                'counts_for_goal' => (bool) $it->counts_for_goal,
            ]);
        }

        $query = InsertionOrder::query()
            ->with(['vehicle', 'client', 'agency', 'executive', 'items', 'invoicingType'])
            ->where('reference_month', $month)
            ->where('reference_year', $year)
            ->whereIn('status', ['approved', 'invoiced', 'pending']);

        if ($billingType === 'direct' || $billingType === 'agency') {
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

        if ($vehicleIdFilter) {
            $query->where('vehicle_id', $vehicleIdFilter);
        }

        if ($executiveIdFilter) {
            $query->where('executive_id', $executiveIdFilter);
        } elseif ($executiveIdsScope !== null) {
            $query->whereIn('executive_id', $executiveIdsScope ?: [0]);
        }

        $orders = $query->orderBy('id')->get();

        $summary = [
            'realized' => ['gross' => 0.0, 'net' => 0.0, 'goal_basis' => 0.0, 'orders_count' => 0],
            'pending' => ['gross' => 0.0, 'net' => 0.0, 'goal_basis' => 0.0, 'orders_count' => 0],
            'projected' => ['gross' => 0.0, 'net' => 0.0, 'goal_basis' => 0.0, 'orders_count' => 0],
        ];

        $byExecutive = [];
        $byVehicle = [];
        $byGroup = [];
        $orderRows = [];

        foreach ($groups as $gName) {
            $byGroup[$gName] = $this->emptyMetricBucket($gName, null);
        }

        foreach ($vehicles as $v) {
            $gName = trim((string) ($v->group_name ?: 'Jornal')) ?: 'Jornal';
            if (! isset($byGroup[$gName])) {
                $byGroup[$gName] = $this->emptyMetricBucket($gName, null);
            }
            $byVehicle[$v->id] = array_merge($this->emptyMetricBucket($v->name, $v->target_basis ?: 'net'), [
                'vehicle_id' => $v->id,
                'group_name' => $gName,
            ]);
        }

        $executives = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        foreach ($executives as $exec) {
            $byExecutive[$exec->id] = array_merge($this->emptyMetricBucket($exec->name, null), [
                'user_id' => $exec->id,
                'role' => $exec->role,
            ]);
        }

        foreach ($orders as $order) {
            $isRealized = in_array($order->status, ['approved', 'invoiced'], true);
            $isPending = $order->status === 'pending';
            $countsForGoal = $order->invoicingType ? (bool) $order->invoicingType->counts_for_goal : true;
            $useGoalValue = $countsForGoal || $isSpecificInvoicingType;

            $execId = (int) ($order->executive_id ?: 0);
            $execName = $order->executive?->name ?: 'Sem Executivo';
            if (! isset($byExecutive[$execId])) {
                $byExecutive[$execId] = array_merge($this->emptyMetricBucket($execName, null), [
                    'user_id' => $execId,
                    'role' => $order->executive?->role ?: 'executive',
                ]);
            }

            $orderGross = 0.0;
            $orderNet = 0.0;
            $orderGoalBasis = 0.0;
            $matchedAnySlice = false;

            $items = $order->items;
            if ($items->isNotEmpty()) {
                foreach ($items as $item) {
                    $vId = (int) ($item->vehicle_id ?: $order->vehicle_id ?: 0);
                    $vModel = $vehicleMap->get($vId) ?? $order->vehicle;
                    $gName = trim((string) ($vModel?->group_name ?: 'Jornal')) ?: 'Jornal';

                    if ($groupFilter !== '' && mb_strtolower($gName) !== mb_strtolower($groupFilter)) {
                        continue;
                    }

                    $matchedAnySlice = true;
                    $itemGross = (float) $item->total_price;
                    $discPct = (float) $order->discount_percent;
                    $itemNet = round($itemGross * (1 - ($discPct / 100)), 2);
                    $basis = $vModel?->target_basis ?: 'net';
                    $rawGoal = $basis === 'gross' ? $itemGross : $itemNet;
                    $itemGoal = $useGoalValue ? $rawGoal : 0.0;

                    $orderGross += $itemGross;
                    $orderNet += $itemNet;
                    $orderGoalBasis += $itemGoal;

                    if (! isset($byGroup[$gName])) {
                        $byGroup[$gName] = $this->emptyMetricBucket($gName, null);
                    }
                    $this->addToBucket($byGroup[$gName], $itemGross, $itemNet, $itemGoal, $isRealized, $isPending);

                    $vKey = $vId ?: 0;
                    if (! isset($byVehicle[$vKey])) {
                        $byVehicle[$vKey] = array_merge($this->emptyMetricBucket($vModel?->name ?: 'Veículo', $basis), [
                            'vehicle_id' => $vKey,
                            'group_name' => $gName,
                        ]);
                    }
                    $this->addToBucket($byVehicle[$vKey], $itemGross, $itemNet, $itemGoal, $isRealized, $isPending);
                }
            } else {
                $vModel = $order->vehicle;
                $vId = (int) ($order->vehicle_id ?: 0);
                $gName = trim((string) ($vModel?->group_name ?: 'Jornal')) ?: 'Jornal';

                if ($groupFilter === '' || mb_strtolower($gName) === mb_strtolower($groupFilter)) {
                    $matchedAnySlice = true;
                    $orderGross = (float) $order->gross_total;
                    $orderNet = (float) $order->net_total;
                    $basis = $vModel?->target_basis ?: 'net';
                    $rawGoal = $basis === 'gross' ? $orderGross : $orderNet;
                    $orderGoalBasis = $useGoalValue ? $rawGoal : 0.0;

                    if (! isset($byGroup[$gName])) {
                        $byGroup[$gName] = $this->emptyMetricBucket($gName, null);
                    }
                    $this->addToBucket($byGroup[$gName], $orderGross, $orderNet, $orderGoalBasis, $isRealized, $isPending);

                    if (! isset($byVehicle[$vId])) {
                        $byVehicle[$vId] = array_merge($this->emptyMetricBucket($vModel?->name ?: 'Veículo', $basis), [
                            'vehicle_id' => $vId,
                            'group_name' => $gName,
                        ]);
                    }
                    $this->addToBucket($byVehicle[$vId], $orderGross, $orderNet, $orderGoalBasis, $isRealized, $isPending);
                }
            }

            if (! $matchedAnySlice) {
                continue;
            }

            $orderGross = round($orderGross, 2);
            $orderNet = round($orderNet, 2);
            $orderGoalBasis = round($orderGoalBasis, 2);

            $this->addToBucket($byExecutive[$execId], $orderGross, $orderNet, $orderGoalBasis, $isRealized, $isPending, true);

            $itKey = (int) ($order->invoicing_type_id ?: 0);
            if (! isset($byInvoicingType[$itKey])) {
                $byInvoicingType[$itKey] = array_merge($this->emptyMetricBucket($order->invoicingType?->name ?: 'Sem Tipo', null), [
                    'id' => $itKey,
                    'color' => $order->invoicingType?->color ?: 'gray',
                    'counts_for_goal' => $countsForGoal,
                ]);
            }
            $this->addToBucket($byInvoicingType[$itKey], $orderGross, $orderNet, $orderGoalBasis, $isRealized, $isPending, true);

            if ($isRealized) {
                $summary['realized']['gross'] += $orderGross;
                $summary['realized']['net'] += $orderNet;
                $summary['realized']['goal_basis'] += $orderGoalBasis;
                $summary['realized']['orders_count'] += 1;
            } elseif ($isPending) {
                $summary['pending']['gross'] += $orderGross;
                $summary['pending']['net'] += $orderNet;
                $summary['pending']['goal_basis'] += $orderGoalBasis;
                $summary['pending']['orders_count'] += 1;
            }

            $summary['projected']['gross'] += $orderGross;
            $summary['projected']['net'] += $orderNet;
            $summary['projected']['goal_basis'] += $orderGoalBasis;
            $summary['projected']['orders_count'] += 1;

            $orderRows[] = [
                'id' => $order->id,
                'pi_number' => $order->pi_number,
                'origin' => $order->origin === 'external' ? 'Externa (Agência)' : 'Sistema',
                'status' => $order->status,
                'executive_name' => $execName,
                'vehicle_name' => $order->vehicle?->name ?: '—',
                'group_name' => $order->vehicle?->group_name ?: '—',
                'client_name' => $order->client?->trade_name ?: ($order->client?->name ?: '—'),
                'billing_type' => $order->billing_type === 'agency' ? 'Agência' : 'Direto',
                'invoicing_type' => $order->invoicingType?->name ?: 'Normal',
                'invoicing_type_color' => $order->invoicingType?->color ?: 'gray',
                'counts_for_goal' => $countsForGoal,
                'gross_total' => $orderGross,
                'net_total' => $orderNet,
                'goal_basis_value' => $orderGoalBasis,
            ];
        }

        $targets = ExecutiveTarget::query()
            ->where('reference_month', $month)
            ->where('reference_year', $year)
            ->get();

        $totalTarget = 0.0;
        $executiveRows = [];
        $allExecMetrics = [];

        foreach ($byExecutive as $execId => $row) {
            $execTargets = $targets->where('user_id', $execId);

            if ($groupFilter !== '') {
                $scopedTargets = $execTargets->filter(
                    fn ($t) => $t->group_name !== null && mb_strtolower(trim($t->group_name)) === mb_strtolower($groupFilter)
                );
                if ($scopedTargets->isEmpty()) {
                    $scopedTargets = $execTargets->filter(fn ($t) => blank($t->group_name));
                }
            } else {
                $scopedTargets = $execTargets;
            }

            $targetAmt = round((float) $scopedTargets->sum('target_amount'), 2);
            $realizedGoal = round($row['realized_goal_basis'], 2);
            $projectedGoal = round($row['projected_goal_basis'], 2);

            $inScope = ($executiveIdFilter !== null)
                ? ($executiveIdFilter === (int) $execId)
                : ($executiveIdsScope === null || in_array((int) $execId, $executiveIdsScope, true));

            if ($inScope) {
                $totalTarget += $targetAmt;
            }

            $attainmentPct = $targetAmt > 0 ? round(($realizedGoal / $targetAmt) * 100, 1) : null;
            $projectedPct = $targetAmt > 0 ? round(($projectedGoal / $targetAmt) * 100, 1) : null;
            $gapAmount = round($targetAmt - $realizedGoal, 2);

            $allExecMetrics[$execId] = [
                'user_id' => $execId,
                'name' => $row['name'],
                'target' => $targetAmt,
                'realized_goal_basis' => $realizedGoal,
                'pending_goal_basis' => round($row['pending_goal_basis'], 2),
                'projected_goal_basis' => $projectedGoal,
            ];

            if (! $inScope) {
                continue;
            }

            if ($targetAmt == 0.0 && $row['projected_orders'] == 0 && $row['role'] !== 'executive') {
                continue;
            }

            $executiveRows[] = [
                'user_id' => $execId,
                'name' => $row['name'],
                'target' => $targetAmt,
                'realized_goal_basis' => $realizedGoal,
                'realized_net' => round($row['realized_net'], 2),
                'realized_gross' => round($row['realized_gross'], 2),
                'pending_goal_basis' => round($row['pending_goal_basis'], 2),
                'projected_goal_basis' => $projectedGoal,
                'projected_net' => round($row['projected_net'], 2),
                'attainment_pct' => $attainmentPct,
                'projected_pct' => $projectedPct,
                'gap_amount' => $gapAmount,
                'realized_orders' => $row['realized_orders'],
                'pending_orders' => $row['pending_orders'],
            ];
        }

        usort($executiveRows, fn ($a, $b) => $b['realized_goal_basis'] <=> $a['realized_goal_basis']);

        $summary['target_total'] = round($totalTarget, 2);
        $summary['attainment_pct'] = $totalTarget > 0
            ? round(($summary['realized']['goal_basis'] / $totalTarget) * 100, 1)
            : null;
        $summary['projected_pct'] = $totalTarget > 0
            ? round(($summary['projected']['goal_basis'] / $totalTarget) * 100, 1)
            : null;

        $vehicleRows = array_values(array_filter(
            $byVehicle,
            fn ($v) => $v['projected_gross'] > 0 || $v['projected_orders'] > 0
        ));
        usort($vehicleRows, fn ($a, $b) => $b['realized_net'] <=> $a['realized_net']);

        $groupRows = array_values(array_filter(
            $byGroup,
            fn ($g) => $g['projected_gross'] > 0 || $g['projected_orders'] > 0
        ));
        usort($groupRows, fn ($a, $b) => $b['realized_net'] <=> $a['realized_net']);

        $invoicingTypeRows = array_values(array_filter(
            $byInvoicingType,
            fn ($it) => $it['projected_orders'] > 0 || $it['projected_gross'] > 0
        ));

        return [
            'filters' => [
                'month' => $month,
                'year' => $year,
                'billing_type' => $billingType,
                'invoicing_type' => $invoicingType,
                'group_name' => $groupFilter,
                'vehicle_id' => $vehicleIdFilter,
                'executive_id' => $executiveIdFilter,
            ],
            'summary' => $summary,
            'executives' => $executiveRows,
            'vehicles' => $vehicleRows,
            'groups' => $groupRows,
            'invoicing_types' => $invoicingTypeRows,
            'manager_teams' => app(\App\Services\ManagerTeamGoalService::class)->evaluate($allExecMetrics, $managerScopeId),
            'orders' => $orderRows,
        ];
    }

    public function buildExecutiveSummary(User $user, int $month, int $year): array
    {
        $report = $this->buildReport([
            'month' => $month,
            'year' => $year,
            'executive_id' => $user->id,
        ]);

        return $report['executives'][0] ?? [
            'target' => 0.0,
            'realized_goal_basis' => 0.0,
            'pending_goal_basis' => 0.0,
            'projected_goal_basis' => 0.0,
            'attainment_pct' => null,
            'projected_pct' => null,
            'gap_amount' => 0.0,
            'realized_orders' => 0,
            'pending_orders' => 0,
        ];
    }

    private function emptyMetricBucket(string $name, ?string $basis): array
    {
        return [
            'name' => $name,
            'target_basis' => $basis,
            'realized_gross' => 0.0,
            'realized_net' => 0.0,
            'realized_goal_basis' => 0.0,
            'pending_gross' => 0.0,
            'pending_net' => 0.0,
            'pending_goal_basis' => 0.0,
            'projected_gross' => 0.0,
            'projected_net' => 0.0,
            'projected_goal_basis' => 0.0,
            'realized_orders' => 0,
            'pending_orders' => 0,
            'projected_orders' => 0,
        ];
    }

    private function addToBucket(
        array &$bucket,
        float $gross,
        float $net,
        float $goalBasis,
        bool $isRealized,
        bool $isPending,
        bool $countOrder = false
    ): void {
        if ($isRealized) {
            $bucket['realized_gross'] += $gross;
            $bucket['realized_net'] += $net;
            $bucket['realized_goal_basis'] += $goalBasis;
            if ($countOrder) {
                $bucket['realized_orders'] += 1;
            }
        } elseif ($isPending) {
            $bucket['pending_gross'] += $gross;
            $bucket['pending_net'] += $net;
            $bucket['pending_goal_basis'] += $goalBasis;
            if ($countOrder) {
                $bucket['pending_orders'] += 1;
            }
        }

        $bucket['projected_gross'] += $gross;
        $bucket['projected_net'] += $net;
        $bucket['projected_goal_basis'] += $goalBasis;
        if ($countOrder) {
            $bucket['projected_orders'] += 1;
        }
    }
}