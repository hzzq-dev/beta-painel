<?php

namespace App\Http\Controllers;

use App\Models\PlanPautaCategory;
use App\Models\PlanPautaItem;
use App\Models\PlanPautaShare;
use App\Models\PlanPautaStatus;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicPautaController extends Controller
{
    public function show(Request $request, string $token)
    {
        $share = PlanPautaShare::query()
            ->where('token', $token)
            ->where('is_enabled', true)
            ->firstOrFail();

        PlanPautaShare::whereKey($share->id)->update([
            'views' => (int) ($share->views ?? 0) + 1,
            'last_viewed_at' => now(),
        ]);

        return response()
            ->view('portal.planning-pauta-public', [
                'share' => $share,
                'token' => $token,
                'dataUrl' => route('public.pauta.data', ['token' => $token]),
                'payload' => $this->buildPayload($share),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function data(string $token): JsonResponse
    {
        $share = PlanPautaShare::query()
            ->where('token', $token)
            ->where('is_enabled', true)
            ->firstOrFail();

        return response()
            ->json($this->buildPayload($share))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function extractNames(?array $stored, ?int $legacyUid, ?string $legacyName, $userMap): array
    {
        $source = is_array($stored) && ! empty($stored)
            ? $stored
            : (($legacyUid || filled($legacyName)) ? [['user_id' => $legacyUid, 'name' => (string) $legacyName]] : []);

        $names = [];
        foreach ($source as $p) {
            $uid = ! empty($p['user_id']) ? (int) $p['user_id'] : null;
            $name = ($uid && isset($userMap[$uid])) ? (string) $userMap[$uid]->name : trim((string) ($p['name'] ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }

    private function buildPayload(PlanPautaShare $share): array
    {
        $categories = PlanPautaCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'color']);

        $statuses = PlanPautaStatus::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'color', 'is_done']);

        $vehicleMap = Vehicle::query()->get(['id', 'name'])->keyBy('id');
        $userMap = User::query()->get(['id', 'name'])->keyBy('id');

        $items = PlanPautaItem::query()
            ->with(['client:id,name,trade_name', 'category:id,name,color', 'status:id,name,color,is_done', 'requesterUser:id,name', 'assigneeUser:id,name'])
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->orderBy('due_time')
            ->orderByDesc('id')
            ->get()
            ->map(function (PlanPautaItem $item) use ($vehicleMap, $userMap) {
                $vIds = array_values(array_map('intval', $item->vehicle_ids ?? []));
                $vNames = [];
                foreach ($vIds as $vid) {
                    if (isset($vehicleMap[$vid])) {
                        $vNames[] = (string) $vehicleMap[$vid]->name;
                    }
                }
                $vText = trim((string) ($item->vehicle_text ?? ''));
                if ($vText !== '') {
                    $vNames[] = $vText;
                }

                $reqNames = $this->extractNames($item->requesters, $item->requester_user_id, $item->requesterUser?->name ?: $item->requester_name, $userMap);
                $assNames = $this->extractNames($item->assignees, $item->assignee_user_id, $item->assigneeUser?->name ?: $item->assignee_name, $userMap);

                return [
                    'id' => $item->id,
                    'client_name' => (string) ($item->client?->trade_name ?: $item->client?->name ?: $item->client_name),
                    'category_id' => $item->category_id,
                    'category_name' => (string) ($item->category?->name ?: $item->category_label ?: ''),
                    'category_color' => (string) ($item->category?->color ?: '#64748b'),
                    'status_id' => $item->status_id,
                    'status_name' => (string) ($item->status?->name ?: 'Sem status'),
                    'status_color' => (string) ($item->status?->color ?: '#94a3b8'),
                    'status_is_done' => (bool) ($item->status?->is_done ?? false),
                    'requested_date' => $item->requested_date?->format('Y-m-d'),
                    'due_date' => $item->due_date?->format('Y-m-d'),
                    'due_time' => $item->due_time,
                    'vehicle_display' => implode(', ', $vNames),
                    'requester_names' => $reqNames,
                    'requester_name' => implode(', ', $reqNames),
                    'details' => (string) ($item->details ?? ''),
                    'assignee_names' => $assNames,
                    'assignee_name' => implode(', ', $assNames),
                ];
            })
            ->values();

        return [
            'title' => (string) ($share->title ?: 'Pauta Planejamento'),
            'updated_at' => now()->format('d/m/Y \à\s H:i'),
            'categories' => $categories,
            'statuses' => $statuses,
            'items' => $items,
        ];
    }
}
