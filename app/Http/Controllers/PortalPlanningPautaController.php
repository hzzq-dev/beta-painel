<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\PlanPautaCategory;
use App\Models\PlanPautaItem;
use App\Models\PlanPautaShare;
use App\Models\PlanPautaStatus;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalPlanningPautaController extends Controller
{
    private function authorizePlanning(?User $user): void
    {
        abort_unless($user && $user->canAccessPlanning(), 403);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizePlanning($user);

        return view('portal.planning-pauta', [
            'user' => $user,
            'isAdmin' => method_exists($user, 'isAdminOrManager') ? $user->isAdminOrManager() : false,
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $this->authorizePlanning($request->user());

        $categories = PlanPautaCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'color', 'sort_order']);

        $statuses = PlanPautaStatus::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'color', 'sort_order', 'is_done']);

        $vehicles = Vehicle::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sigla', 'group_name']);
        $vehicleMap = $vehicles->keyBy('id');

        $clients = Client::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'trade_name'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => trim((string) ($c->trade_name ?: $c->name)),
                'legal_name' => (string) $c->name,
            ])
            ->values();

        $allUsers = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'job_title', 'department', 'is_active']);
        $userMap = $allUsers->keyBy('id');

        $users = $allUsers
            ->where('is_active', true)
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => (string) $u->name,
                'job_title' => (string) ($u->job_title ?? ''),
                'department' => (string) ($u->department ?? ''),
            ])
            ->values();

        $items = PlanPautaItem::query()
            ->with(['client:id,name,trade_name', 'category:id,name,color', 'status:id,name,color,is_done', 'requesterUser:id,name', 'assigneeUser:id,name'])
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->orderBy('due_time')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PlanPautaItem $item) => $this->serializeItem($item, $vehicleMap, $userMap))
            ->values();

        $share = PlanPautaShare::current();

        return response()->json([
            'categories' => $categories,
            'statuses' => $statuses,
            'vehicles' => $vehicles,
            'clients' => $clients,
            'users' => $users,
            'items' => $items,
            'share' => $this->serializeShare($share),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizePlanning($user);

        $data = $this->validateItem($request);
        $data['created_by'] = $user?->id;
        $data['updated_by'] = $user?->id;

        $item = PlanPautaItem::create($data);
        $item->load(['client:id,name,trade_name', 'category:id,name,color', 'status:id,name,color,is_done', 'requesterUser:id,name', 'assigneeUser:id,name']);

        return response()->json([
            'ok' => true,
            'item' => $this->serializeItem($item, Vehicle::all(['id', 'name', 'sigla'])->keyBy('id'), User::all(['id', 'name'])->keyBy('id')),
        ], 201);
    }

    public function update(Request $request, PlanPautaItem $item): JsonResponse
    {
        $user = $request->user();
        $this->authorizePlanning($user);

        $data = $this->validateItem($request);
        $data['updated_by'] = $user?->id;

        $item->update($data);
        $item->load(['client:id,name,trade_name', 'category:id,name,color', 'status:id,name,color,is_done', 'requesterUser:id,name', 'assigneeUser:id,name']);

        return response()->json([
            'ok' => true,
            'item' => $this->serializeItem($item, Vehicle::all(['id', 'name', 'sigla'])->keyBy('id'), User::all(['id', 'name'])->keyBy('id')),
        ]);
    }

    public function quickStatus(Request $request, PlanPautaItem $item): JsonResponse
    {
        $user = $request->user();
        $this->authorizePlanning($user);

        $validated = $request->validate([
            'status_id' => ['nullable', 'integer', 'exists:plan_pauta_statuses,id'],
        ]);

        $item->status_id = $validated['status_id'] ?? null;
        $item->updated_by = $user?->id;
        $item->save();
        $item->load(['client:id,name,trade_name', 'category:id,name,color', 'status:id,name,color,is_done', 'requesterUser:id,name', 'assigneeUser:id,name']);

        return response()->json([
            'ok' => true,
            'item' => $this->serializeItem($item, Vehicle::all(['id', 'name', 'sigla'])->keyBy('id'), User::all(['id', 'name'])->keyBy('id')),
        ]);
    }

    public function destroy(Request $request, PlanPautaItem $item): JsonResponse
    {
        $this->authorizePlanning($request->user());
        $item->delete();

        return response()->json(['ok' => true]);
    }

    public function updateShare(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->authorizePlanning($user);

        $validated = $request->validate([
            'action' => ['required', 'in:enable,disable,regenerate'],
            'title' => ['nullable', 'string', 'max:180'],
        ]);

        $share = PlanPautaShare::current();
        $act = $validated['action'];

        if ($act === 'disable') {
            $share->is_enabled = false;
        } elseif ($act === 'regenerate') {
            $share->token = Str::random(48);
            $share->is_enabled = true;
        } else {
            if (blank($share->token)) {
                $share->token = Str::random(48);
            }
            $share->is_enabled = true;
        }

        if (! empty($validated['title'])) {
            $share->title = trim($validated['title']);
        }
        $share->updated_by = $user?->id;
        $share->save();

        return response()->json([
            'ok' => true,
            'share' => $this->serializeShare($share),
        ]);
    }

    private function normalizePeopleInput(array $list, ?int $legacyId, ?string $legacyName, $userMap): array
    {
        $raw = [];
        if (! empty($list)) {
            $raw = $list;
        } elseif ($legacyId || filled($legacyName)) {
            $raw = [['user_id' => $legacyId, 'name' => (string) $legacyName]];
        }

        $out = [];
        $seen = [];
        foreach ($raw as $entry) {
            $uid = ! empty($entry['user_id']) ? (int) $entry['user_id'] : null;
            $name = trim((string) ($entry['name'] ?? ''));

            if ($uid && isset($userMap[$uid])) {
                $name = (string) $userMap[$uid]->name;
            } else {
                $uid = null;
            }

            if ($name === '') {
                continue;
            }

            $dedupKey = $uid ? "u:{$uid}" : 'n:' . Str::of($name)->ascii()->lower()->trim()->toString();
            if (isset($seen[$dedupKey])) {
                continue;
            }
            $seen[$dedupKey] = true;

            $out[] = [
                'user_id' => $uid,
                'name' => Str::limit($name, 140, ''),
            ];
        }

        return $out;
    }

    private function validateItem(Request $request): array
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:plan_pauta_categories,id'],
            'category_label' => ['nullable', 'string', 'max:120'],
            'status_id' => ['nullable', 'integer', 'exists:plan_pauta_statuses,id'],
            'requested_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'due_time' => ['nullable', 'string', 'max:10'],
            'vehicle_ids' => ['nullable', 'array'],
            'vehicle_ids.*' => ['integer', 'exists:vehicles,id'],
            'vehicle_text' => ['nullable', 'string', 'max:255'],
            'requester_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'requester_name' => ['nullable', 'string', 'max:180'],
            'requesters' => ['nullable', 'array'],
            'requesters.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'requesters.*.name' => ['nullable', 'string', 'max:180'],
            'details' => ['nullable', 'string', 'max:5000'],
            'assignee_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'assignee_name' => ['nullable', 'string', 'max:180'],
            'assignees' => ['nullable', 'array'],
            'assignees.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'assignees.*.name' => ['nullable', 'string', 'max:180'],
        ]);

        $clientId = ! empty($validated['client_id']) ? (int) $validated['client_id'] : null;
        $clientName = trim((string) ($validated['client_name'] ?? ''));
        if ($clientId && $clientName === '') {
            $c = Client::find($clientId);
            $clientName = trim((string) ($c?->trade_name ?: $c?->name ?: ''));
        }
        if ($clientName === '') {
            abort(422, 'Informe o cliente (cadastrado ou manual).');
        }

        $userMap = User::all(['id', 'name'])->keyBy('id');

        $requesters = $this->normalizePeopleInput(
            $validated['requesters'] ?? [],
            ! empty($validated['requester_user_id']) ? (int) $validated['requester_user_id'] : null,
            $validated['requester_name'] ?? null,
            $userMap
        );
        $assignees = $this->normalizePeopleInput(
            $validated['assignees'] ?? [],
            ! empty($validated['assignee_user_id']) ? (int) $validated['assignee_user_id'] : null,
            $validated['assignee_name'] ?? null,
            $userMap
        );

        $firstReqUid = null;
        foreach ($requesters as $p) {
            if (! empty($p['user_id'])) { $firstReqUid = (int) $p['user_id']; break; }
        }
        $firstAssUid = null;
        foreach ($assignees as $p) {
            if (! empty($p['user_id'])) { $firstAssUid = (int) $p['user_id']; break; }
        }

        $reqJoined = Str::limit(implode(', ', array_column($requesters, 'name')), 180, '');
        $assJoined = Str::limit(implode(', ', array_column($assignees, 'name')), 180, '');

        $catId = ! empty($validated['category_id']) ? (int) $validated['category_id'] : null;
        $catLabel = trim((string) ($validated['category_label'] ?? ''));
        if ($catId) {
            $catLabel = (string) (PlanPautaCategory::find($catId)?->name ?? $catLabel);
        }

        $vehicleIds = array_values(array_unique(array_map('intval', $validated['vehicle_ids'] ?? [])));

        return [
            'client_id' => $clientId,
            'client_name' => $clientName,
            'category_id' => $catId,
            'category_label' => $catLabel !== '' ? $catLabel : null,
            'status_id' => ! empty($validated['status_id']) ? (int) $validated['status_id'] : null,
            'requested_date' => $validated['requested_date'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'due_time' => trim((string) ($validated['due_time'] ?? '')) ?: null,
            'vehicle_ids' => $vehicleIds,
            'vehicle_text' => trim((string) ($validated['vehicle_text'] ?? '')) ?: null,
            'requester_user_id' => $firstReqUid,
            'requester_name' => $reqJoined !== '' ? $reqJoined : null,
            'requesters' => $requesters,
            'details' => trim((string) ($validated['details'] ?? '')) ?: null,
            'assignee_user_id' => $firstAssUid,
            'assignee_name' => $assJoined !== '' ? $assJoined : null,
            'assignees' => $assignees,
        ];
    }

    private function resolvePeopleForView(?array $stored, ?int $legacyUid, ?string $legacyName, $userMap): array
    {
        $source = is_array($stored) && ! empty($stored)
            ? $stored
            : (($legacyUid || filled($legacyName)) ? [['user_id' => $legacyUid, 'name' => (string) $legacyName]] : []);

        $out = [];
        foreach ($source as $p) {
            $uid = ! empty($p['user_id']) ? (int) $p['user_id'] : null;
            $name = ($uid && isset($userMap[$uid])) ? (string) $userMap[$uid]->name : trim((string) ($p['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $out[] = [
                'user_id' => ($uid && isset($userMap[$uid])) ? $uid : null,
                'name' => $name,
                'is_registered' => $uid !== null && isset($userMap[$uid]),
            ];
        }

        return $out;
    }

    private function serializeItem(PlanPautaItem $item, $vehicleMap, $userMap): array
    {
        $vIds = array_values(array_map('intval', $item->vehicle_ids ?? []));
        $vNames = [];
        foreach ($vIds as $vid) {
            if (isset($vehicleMap[$vid])) {
                $vNames[] = (string) $vehicleMap[$vid]->name;
            }
        }
        $vText = trim((string) ($item->vehicle_text ?? ''));
        $vehicleDisplayParts = $vNames;
        if ($vText !== '') {
            $vehicleDisplayParts[] = $vText;
        }

        $requesters = $this->resolvePeopleForView(
            $item->requesters,
            $item->requester_user_id,
            $item->requesterUser?->name ?: $item->requester_name,
            $userMap
        );
        $assignees = $this->resolvePeopleForView(
            $item->assignees,
            $item->assignee_user_id,
            $item->assigneeUser?->name ?: $item->assignee_name,
            $userMap
        );

        $reqNames = array_values(array_column($requesters, 'name'));
        $assNames = array_values(array_column($assignees, 'name'));

        return [
            'id' => $item->id,
            'client_id' => $item->client_id,
            'client_name' => (string) ($item->client?->trade_name ?: $item->client?->name ?: $item->client_name),
            'client_is_registered' => $item->client_id !== null,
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
            'vehicle_ids' => $vIds,
            'vehicle_names' => $vNames,
            'vehicle_text' => $vText,
            'vehicle_display' => implode(', ', $vehicleDisplayParts),
            'requesters' => $requesters,
            'requester_names' => $reqNames,
            'requester_user_id' => $item->requester_user_id,
            'requester_name' => implode(', ', $reqNames),
            'details' => (string) ($item->details ?? ''),
            'assignees' => $assignees,
            'assignee_names' => $assNames,
            'assignee_user_id' => $item->assignee_user_id,
            'assignee_name' => implode(', ', $assNames),
            'updated_at' => $item->updated_at?->format('d/m/Y H:i'),
        ];
    }

    private function serializeShare(PlanPautaShare $share): array
    {
        return [
            'is_enabled' => (bool) $share->is_enabled,
            'token' => (string) $share->token,
            'title' => (string) ($share->title ?: 'Pauta Planejamento'),
            'url' => $share->is_enabled && filled($share->token)
                ? route('public.pauta.show', ['token' => $share->token])
                : '',
            'views' => (int) ($share->views ?? 0),
            'last_viewed_at' => $share->last_viewed_at?->format('d/m/Y H:i'),
        ];
    }
}
