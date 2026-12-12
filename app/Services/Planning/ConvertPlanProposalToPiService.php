<?php

namespace App\Services\Planning;

use App\Models\InsertionOrder;
use App\Models\InvoicingType;
use App\Models\PlanProposal;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class ConvertPlanProposalToPiService
{
    /**
     * Converte uma proposta aprovada em uma ou mais PIs agrupadas por veiculo.
     *
     * @return array<int, InsertionOrder>
     */
    public function convert(PlanProposal $proposal, User $actor): array
    {
        $proposal->loadMissing([
            'client',
            'agency',
            'executive',
            'products.vehicle',
            'products.items.vehicle',
            'products.modifiers',
        ]);

        if ($proposal->products->isEmpty()) {
            throw new \RuntimeException('Adicione pelo menos um produto à proposta antes de gerar PIs.');
        }

        return DB::transaction(function () use ($proposal, $actor): array {
            $byVehicle = [];

            foreach ($proposal->products as $prod) {
                $mult = max(0.01, (float) ($prod->quantity_multiplier ?: 1));
                $prodTotal = $prod->computedTotal();
                $selectedItems = $prod->items->where('is_selected', true)->values();

                if ($selectedItems->isEmpty()) {
                    $vId = (int) ($prod->vehicle_id ?: 0);
                    $byVehicle[$vId][] = [
                        'vehicle_id' => $vId ?: null,
                        'commercial_format_id' => null,
                        'description' => $prod->name . ($prod->selected_quota ? ' (' . $prod->selected_quota . ')' : ''),
                        'format_label' => $prod->name,
                        'unit_price' => $prodTotal,
                        'channel' => 'on_air',
                    ];
                    continue;
                }

                // Usa valores reais dos itens quando batem com o total, ou distribui proporcionalmente sem erro de centavos
                $anyHasUnitValue = $selectedItems->contains(fn ($it) => (float) $it->unit_value > 0);
                $weightedSum = 0.0;
                $weights = [];
                foreach ($selectedItems as $idx => $it) {
                    $qty = (float) $it->quantity > 0 ? (float) $it->quantity : 1.0;
                    $unitVal = (float) $it->unit_value;
                    $w = $anyHasUnitValue
                        ? ($unitVal > 0 ? ($unitVal * $qty) : 0.0)
                        : $qty;
                    $weights[$idx] = $w;
                    $weightedSum += $w;
                }

                $exactItemSum = round($weightedSum * $mult, 2);
                $useExactItemValues = $anyHasUnitValue && abs($prodTotal - $exactItemSum) < 0.02;

                $lastWeightedIdx = $selectedItems->count() - 1;
                foreach ($weights as $idx => $w) {
                    if ($w > 0) {
                        $lastWeightedIdx = $idx;
                    }
                }
                $allocated = 0.0;

                foreach ($selectedItems as $idx => $it) {
                    $vId = (int) ($it->vehicle_id ?: $prod->vehicle_id ?: 0);
                    if ($useExactItemValues) {
                        $lineTotal = round($weights[$idx] * $mult, 2);
                    } elseif ($weightedSum > 0 && $weights[$idx] <= 0) {
                        $lineTotal = 0.0;
                    } elseif ($idx === $lastWeightedIdx) {
                        $lineTotal = round(max(0.0, $prodTotal - $allocated), 2);
                    } else {
                        $share = $weightedSum > 0 ? ($weights[$idx] / $weightedSum) : (1 / $selectedItems->count());
                        $lineTotal = round($prodTotal * $share, 2);
                    }
                    $allocated += $lineTotal;
                    $qtyTxt = (float) $it->quantity > 0 ? ((int) $it->quantity . 'x ') : '';
                    $isDigital = in_array($it->channel, ['digital', 'youtube', 'redes_sociais'], true);

                    $byVehicle[$vId][] = [
                        'vehicle_id' => $vId ?: null,
                        'commercial_format_id' => $it->commercial_format_id,
                        'description' => trim($prod->name . ' — ' . $qtyTxt . $it->title),
                        'format_label' => $it->title,
                        'unit_price' => $lineTotal,
                        'channel' => $isDigital ? 'digital' : 'on_air',
                    ];
                }
            }

            $createdOrders = [];
            $refDate = $proposal->start_date ?: now();
            $year = (int) $refDate->year;
            $month = (int) $refDate->month;
            $isAgency = $proposal->billing_type === 'agency';
            $discPct = (float) $proposal->discount_percent;
            $defaultInvId = InvoicingType::defaultId();

            $clientSnap = $proposal->client ? [
                'id' => $proposal->client->id,
                'codigo' => $proposal->client->code ?? 0,
                'tipoPessoa' => $proposal->client->person_type ?? 'PJ',
                'nome' => $proposal->client->trade_name ?: $proposal->client->name,
                'razao' => $proposal->client->name,
                'cnpj' => ($proposal->client->person_type ?? 'PJ') === 'PJ' ? ($proposal->client->document ?? '') : '',
                'cpf' => ($proposal->client->person_type ?? 'PJ') !== 'PJ' ? ($proposal->client->document ?? '') : '',
            ] : ['nome' => $proposal->client_name ?: 'Cliente'];

            $agencySnap = ($isAgency && $proposal->agency) ? [
                'id' => $proposal->agency->id,
                'razao' => $proposal->agency->name,
                'cnpj' => $proposal->agency->cnpj ?? '',
            ] : null;

            foreach ($byVehicle as $vId => $lines) {
                $vehicle = $vId > 0 ? Vehicle::find($vId) : Vehicle::where('is_active', true)->first();
                $seq = (int) InsertionOrder::where('reference_year', $year)->max('sequential_number') + 1;
                $sigla = $vehicle?->sigla ?: 'PI';
                $piNumber = $sigla . '-' . $year . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

                $order = InsertionOrder::create([
                    'sequential_number' => $seq,
                    'manual_number' => false,
                    'pi_number' => $piNumber,
                    'billing_type' => $isAgency ? 'agency' : 'direct',
                    'invoicing_type_id' => $defaultInvId,
                    'plan_proposal_id' => $proposal->id,
                    'vehicle_id' => $vehicle?->id,
                    'client_id' => $proposal->client_id,
                    'agency_id' => $isAgency ? $proposal->agency_id : null,
                    'executive_id' => $proposal->executive_id ?: $actor->id,
                    'campaign_name' => $proposal->campaign_name ?: $proposal->title,
                    'product_name' => $proposal->title,
                    'reference_month' => $month,
                    'reference_year' => $year,
                    'issue_date' => now()->toDateString(),
                    'start_date' => $proposal->start_date?->toDateString(),
                    'end_date' => $proposal->end_date?->toDateString(),
                    'payment_terms' => $proposal->payment_terms ?: '10 DFQ',
                    'media_seller' => $proposal->executive?->name ?: $actor->name,
                    'discount_percent' => $discPct,
                    'agency_commission_percent' => $isAgency ? $discPct : 0,
                    'status' => 'draft',
                    'notes' => trim('Gerada automaticamente a partir da Proposta ' . $proposal->proposal_number . '.' . (filled($proposal->general_observations) ? "\n\nCondições Gerais:\n" . trim((string) $proposal->general_observations) : '')),
                    'vehicle_snapshot' => $vehicle ? ['id' => $vehicle->id, 'nome' => $vehicle->name, 'sigla' => $vehicle->sigla] : null,
                    'client_snapshot' => $clientSnap,
                    'agency_snapshot' => $agencySnap,
                ]);

                foreach ($lines as $idx => $ln) {
                    $order->items()->create([
                        'vehicle_id' => $ln['vehicle_id'] ?: $vehicle?->id,
                        'commercial_format_id' => $ln['commercial_format_id'],
                        'description' => $ln['description'],
                        'format_label' => $ln['format_label'],
                        'material' => 'A DEFINIR',
                        'placement' => 'CONFORME PLANO',
                        'pricing_model' => 'pacote',
                        'delivery_channel' => $ln['channel'],
                        'start_date' => $proposal->start_date?->toDateString(),
                        'end_date' => $proposal->end_date?->toDateString(),
                        'unit_price' => $ln['unit_price'],
                        'discount_percent' => 0,
                        'days' => [],
                        'sort_order' => $idx + 1,
                    ]);
                }

                $order->recalculateTotals();
                $createdOrders[] = $order->fresh(['vehicle']);
            }

            $proposal->update([
                'status' => 'converted',
                'approved_at' => $proposal->approved_at ?: now(),
                'converted_at' => now(),
            ]);

            return $createdOrders;
        });
    }
}