<?php

namespace App\Services;

use App\Models\PlanAllocation;
use App\Models\PlanAllocationItem;
use App\Models\PricingPlan;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class PricingAllocationSyncService
{
    /**
     * Envia ou atualiza uma Precificação na Gestão de Rateio.
     * Quando atualiza um rateio existente, preserva código, datas, memorando e status.
     */
    public function syncToAllocation(PricingPlan $plan, User $user, bool $forceNew = false): array
    {
        $rawItems = is_array($plan->items) ? $plan->items : [];
        $items = PricingPlan::normalizeItems($rawItems);

        if (count($items) === 0) {
            throw new InvalidArgumentException('Adicione pelo menos 1 item na Precificação antes de enviar para o Rateio.');
        }

        return DB::transaction(function () use ($plan, $user, $forceNew, $items) {
            $allocation = null;
            if (! $forceNew) {
                $allocation = PlanAllocation::where('pricing_plan_id', $plan->id)
                    ->latest('id')
                    ->first();
            }

            $action = $allocation ? 'updated' : 'created';
            if (! $allocation) {
                $year = (int) now()->year;
                $seq = (int) PlanAllocation::withTrashed()->where('reference_year', $year)->max('sequential_number') + 1;
                $allocation = new PlanAllocation();
                $allocation->sequential_number = $seq;
                $allocation->reference_year = $year;
                $allocation->code = 'RAT-' . $year . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $allocation->created_by = $user->id;
                $allocation->status = 'draft';
                $allocation->allocation_mode = 'proportional';
                $allocation->extra_deduction_value = 0;
            }

            // Preserva datas de períodos já configurados no rateio existente
            $existingDatesByLabel = [];
            if (is_array($allocation->periods)) {
                foreach ($allocation->periods as $ep) {
                    $k = mb_strtoupper(trim((string) ($ep['label'] ?? '')));
                    if ($k !== '') {
                        $existingDatesByLabel[$k] = [
                            'date_range' => (string) ($ep['date_range'] ?? ''),
                            'start_date' => $ep['start_date'] ?? null,
                            'end_date' => $ep['end_date'] ?? null,
                        ];
                    }
                }
            }

            $vehiclesMap = Vehicle::pluck('name', 'id');
            $defaultPeriod = trim((string) $plan->period_label) ?: 'COMPETÊNCIA ÚNICA';
            $gDisc = min(100.0, max(0.0, (float) $plan->global_discount_percent));
            $isAgency = $plan->billing_mode === 'agency';
            $commPct = $isAgency ? min(100.0, max(0.0, (float) $plan->agency_commission_percent)) : 0.0;
            $deductComm = $isAgency && $commPct > 0;
            $dec = $plan->round_totals ? 0 : 2;

            // Agrupa itens por período preservando ordem
            $periodOrder = [];
            $itemsByPeriod = [];
            $tableGrossTotal = 0.0;

            foreach ($items as $it) {
                $pLabel = trim((string) ($it['period_label'] ?? '')) ?: $defaultPeriod;
                $pKey = mb_strtoupper($pLabel);
                if (! array_key_exists($pKey, $periodOrder)) {
                    $periodOrder[$pKey] = [
                        'index' => count($periodOrder),
                        'label' => $pLabel,
                    ];
                    $itemsByPeriod[$pKey] = [];
                }

                $qty = max(0.01, (float) ($it['quantity'] ?? 1));
                $basePrice = max(0.0, (float) ($it['base_price'] ?? 0));
                $mult = max(0.01, (float) ($it['multiplier'] ?? 1));
                $itemDisc = min(100.0, max(0.0, (float) ($it['item_discount_percent'] ?? 0)));
                $billing = (string) ($it['billing_type'] ?? 'insercao');

                $unitApplied = round($basePrice * $mult, 2);
                $grossTable = $billing === 'cpm'
                    ? round(($unitApplied * $qty) / 1000.0, 2)
                    : round($unitApplied * $qty, 2);
                $afterItem = round($grossTable * (1.0 - ($itemDisc / 100.0)), $dec);
                $unitEffective = $qty > 0 ? round($afterItem / $qty, 2) : 0.0;

                $tableGrossTotal += $grossTable;

                $vehId = ! empty($it['vehicle_id']) ? (int) $it['vehicle_id'] : null;
                $vehName = trim((string) ($it['vehicle_name'] ?? ''));
                if ($vehName === '' && $vehId && isset($vehiclesMap[$vehId])) {
                    $vehName = (string) $vehiclesMap[$vehId];
                }

                $itemsByPeriod[$pKey][] = [
                    'period_index' => $periodOrder[$pKey]['index'],
                    'period_label' => $pLabel,
                    'vehicle_id' => $vehId,
                    'vehicle_name' => $vehName ?: 'Veículo',
                    'price_table_id' => ! empty($it['price_table_id']) ? (int) $it['price_table_id'] : null,
                    'price_table_entry_id' => ! empty($it['price_table_entry_id']) ? (int) $it['price_table_entry_id'] : null,
                    'commercial_format_id' => null,
                    'entry_type' => mb_substr((string) ($it['entry_type'] ?? 'avulso'), 0, 60),
                    'item_name' => mb_substr(trim((string) ($it['name'] ?? 'Item')), 0, 255) ?: 'Item',
                    'format_label' => mb_substr(trim((string) ($it['format_label'] ?? $it['name'] ?? '')), 0, 120),
                    'duration_label' => mb_substr(trim((string) ($it['duration_label'] ?? '')), 0, 40),
                    'conversion_multiplier' => round($mult, 4),
                    'frequency_schedule' => null,
                    'delivery_summary' => $billing === 'cpm' ? 'CPM' : null,
                    'description' => trim((string) ($it['observations'] ?? '')) ?: null,
                    'quantity' => round($qty, 2),
                    'table_unit_price' => round($basePrice, 2),
                    'unit_price' => $unitEffective,
                    'gross_total' => $afterItem,
                    'share_percent' => 0.0,
                    'net_total' => 0.0,
                    'is_locked' => false,
                ];
            }

            $periodsOut = [];
            $flatItems = [];
            $totalGross = 0.0;
            $sort = 1;

            foreach ($periodOrder as $pKey => $meta) {
                $pItems = $itemsByPeriod[$pKey];
                $pGross = round(array_sum(array_column($pItems, 'gross_total')), 2);
                $pAfterDisc = round($pGross * (1.0 - ($gDisc / 100.0)), $dec);
                $pNet = $deductComm ? round($pAfterDisc * (1.0 - ($commPct / 100.0)), $dec) : $pAfterDisc;

                $totalGross += $pGross;

                $existingDates = $existingDatesByLabel[$pKey] ?? null;
                $periodsOut[] = [
                    'label' => $meta['label'],
                    'date_range' => $existingDates['date_range'] ?? '',
                    'start_date' => $existingDates['start_date'] ?? null,
                    'end_date' => $existingDates['end_date'] ?? null,
                    'gross_total' => $pGross,
                    'discount_percent' => $gDisc,
                    'net_total' => $pNet,
                ];

                $accNet = 0.0;
                $accShare = 0.0;
                $count = count($pItems);

                foreach ($pItems as $i => $row) {
                    $isLast = ($i === $count - 1);
                    if ($pGross > 0) {
                        $share = $isLast
                            ? round(max(0, 100.0 - $accShare), 4)
                            : round(($row['gross_total'] / $pGross) * 100.0, 4);
                        $net = $isLast
                            ? round(max(0, $pNet - $accNet), 2)
                            : round($pNet * ($row['gross_total'] / $pGross), 2);
                    } else {
                        $share = $isLast ? round(max(0, 100.0 - $accShare), 4) : round(100.0 / max(1, $count), 4);
                        $net = 0.0;
                    }
                    $accShare += $share;
                    $accNet += $net;

                    $row['share_percent'] = $share;
                    $row['net_total'] = $net;
                    $row['sort_order'] = $sort++;
                    $flatItems[] = $row;
                }
            }

            $totalGross = round($totalGross, 2);
            $discValue = round($totalGross * ($gDisc / 100.0), $dec);
            $afterDisc = round($totalGross - $discValue, $dec);
            $commValue = $deductComm ? round($afterDisc * ($commPct / 100.0), $dec) : 0.0;
            $extraDed = (float) ($allocation->extra_deduction_value ?? 0);
            $netTotal = round(max(0, $afterDisc - $commValue - $extraDed), $dec);

            $allocation->pricing_plan_id = $plan->id;
            $allocation->title = $plan->title ?: ($allocation->title ?: 'Rateio sem título');
            if (! filled($allocation->campaign_name)) {
                $allocation->campaign_name = $plan->title;
            }
            $allocation->client_id = $plan->client_id;
            $allocation->client_name = $plan->client_name;
            $allocation->agency_id = $isAgency ? $plan->agency_id : null;
            $allocation->agency_name = $isAgency ? $plan->agency_name : null;
            $allocation->executive_id = $plan->executive_id ?: $user->id;
            $allocation->billing_type = $isAgency ? 'agency' : 'direct';
            $allocation->period_label = $plan->period_label ?: $defaultPeriod;
            $allocation->payment_terms = $plan->payment_terms ?: $allocation->payment_terms;
            $allocation->notes = $plan->notes;
            $allocation->periods = $periodsOut;
            $allocation->table_gross_total = round($tableGrossTotal, 2);
            $allocation->gross_total = $totalGross;
            $allocation->discount_percent = $gDisc;
            $allocation->discount_value = $discValue;
            $allocation->agency_commission_percent = $commPct;
            $allocation->agency_commission_value = $commValue;
            $allocation->deduct_agency_commission = $deductComm;
            $allocation->net_total = $netTotal;
            $allocation->save();

            PlanAllocationItem::where('plan_allocation_id', $allocation->id)->delete();
            foreach ($flatItems as $row) {
                $row['plan_allocation_id'] = $allocation->id;
                PlanAllocationItem::create($row);
            }

            return [
                'action' => $action,
                'allocation' => $allocation->fresh('items'),
            ];
        });
    }

    /**
     * Envia ou atualiza um Rateio no módulo de Precificação.
     */
    public function syncToPricing(PlanAllocation $allocation, User $user, bool $forceNew = false): array
    {
        $allocation->loadMissing('items');

        if ($allocation->items->isEmpty()) {
            throw new InvalidArgumentException('Adicione pelo menos 1 item no Rateio antes de enviar para a Precificação.');
        }

        return DB::transaction(function () use ($allocation, $user, $forceNew) {
            $plan = null;
            if (! $forceNew && $allocation->pricing_plan_id) {
                $plan = PricingPlan::find($allocation->pricing_plan_id);
            }

            $action = $plan ? 'updated' : 'created';
            if (! $plan) {
                $plan = new PricingPlan();
                $plan->created_by = $user->id;
                $plan->round_totals = false;
            }

            // Mapa de títulos das tabelas de preço (se existir)
            $ptTitles = [];
            if (Schema::hasTable('price_tables')) {
                $titleCol = Schema::hasColumn('price_tables', 'title') ? 'title'
                    : (Schema::hasColumn('price_tables', 'name') ? 'name' : null);
                if ($titleCol) {
                    $ptIds = $allocation->items->pluck('price_table_id')->filter()->unique()->values()->all();
                    if (! empty($ptIds)) {
                        $ptTitles = DB::table('price_tables')->whereIn('id', $ptIds)->pluck($titleCol, 'id')->all();
                    }
                }
            }

            $rawItems = [];
            foreach ($allocation->items->sortBy(['period_index', 'sort_order', 'id']) as $it) {
                $qty = max(0.01, (float) $it->quantity);
                $mult = max(0.01, (float) ($it->conversion_multiplier ?: 1));
                $tableUnit = max(0.0, (float) ($it->table_unit_price ?? 0));
                $unitPrice = max(0.0, (float) ($it->unit_price ?? 0));

                $basePrice = 0.0;
                $itemDiscPct = 0.0;

                if ($tableUnit > 0) {
                    $expectedUnit = round($tableUnit * $mult, 2);
                    if ($expectedUnit > 0 && $unitPrice > 0 && $unitPrice < $expectedUnit) {
                        $basePrice = $tableUnit;
                        $itemDiscPct = min(100.0, max(0.0, round((1.0 - ($unitPrice / $expectedUnit)) * 100.0, 2)));
                    } else {
                        $basePrice = $unitPrice > 0 ? round($unitPrice / $mult, 2) : $tableUnit;
                    }
                } else {
                    $basePrice = $unitPrice > 0 ? round($unitPrice / $mult, 2) : 0.0;
                }

                $obsParts = array_filter([
                    trim((string) ($it->delivery_summary ?? '')),
                    trim((string) ($it->frequency_schedule ?? '')),
                    trim((string) ($it->description ?? '')),
                ]);

                $rawItems[] = [
                    'source' => ! empty($it->price_table_entry_id) ? 'table' : 'custom',
                    'price_table_id' => $it->price_table_id ? (int) $it->price_table_id : null,
                    'price_table_entry_id' => $it->price_table_entry_id ? (int) $it->price_table_entry_id : null,
                    'price_table_title' => $it->price_table_id ? (string) ($ptTitles[$it->price_table_id] ?? '') : '',
                    'vehicle_id' => $it->vehicle_id ? (int) $it->vehicle_id : null,
                    'vehicle_name' => (string) ($it->vehicle_name ?? ''),
                    'entry_type' => (string) ($it->entry_type ?? ''),
                    'name' => (string) ($it->item_name ?? 'Item'),
                    'format_label' => (string) ($it->format_label ?: $it->item_name ?: ''),
                    'billing_type' => 'insercao',
                    'duration_label' => (string) ($it->duration_label ?? ''),
                    'multiplier' => $mult,
                    'base_price' => $basePrice,
                    'quantity' => $qty,
                    'item_discount_percent' => $itemDiscPct,
                    'period_label' => (string) ($it->period_label ?: $allocation->period_label ?: ''),
                    'observations' => mb_substr(implode(' · ', $obsParts), 0, 500),
                ];
            }

            $normalized = PricingPlan::normalizeItems($rawItems);
            $isAgency = $allocation->billing_type === 'agency';
            $gDisc = min(100.0, max(0.0, (float) $allocation->discount_percent));
            $commPct = ($isAgency && $allocation->deduct_agency_commission)
                ? min(100.0, max(0.0, (float) $allocation->agency_commission_percent))
                : 0.0;

            $summary = PricingPlan::computeSummary($normalized, $gDisc, $commPct, (bool) $plan->round_totals);

            $plan->title = $allocation->title ?: ($allocation->campaign_name ?: $allocation->code);
            $plan->client_id = $allocation->client_id;
            $plan->client_name = $allocation->client_name;
            $plan->agency_id = $isAgency ? $allocation->agency_id : null;
            $plan->agency_name = $isAgency ? $allocation->agency_name : null;
            $plan->executive_id = $allocation->executive_id ?: $user->id;
            $plan->billing_mode = $isAgency ? 'agency' : 'direct';
            $plan->period_label = $allocation->period_label;
            $plan->payment_terms = $allocation->payment_terms;
            $plan->global_discount_percent = $gDisc;
            $plan->agency_commission_percent = $commPct;
            $plan->notes = $allocation->notes;
            $plan->items = $normalized;
            $plan->subtotal_table = $summary['subtotal_table'];
            $plan->subtotal_after_item_discount = $summary['subtotal_after_item_discount'];
            $plan->total_gross = $summary['total_gross'];
            $plan->total_commission = $summary['total_commission'];
            $plan->total_net = $summary['total_net'];
            $plan->save();

            if ((int) $allocation->pricing_plan_id !== (int) $plan->id) {
                $allocation->pricing_plan_id = $plan->id;
                $allocation->save();
            }

            return [
                'action' => $action,
                'plan' => $plan->fresh(),
            ];
        });
    }
}
