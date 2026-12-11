<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;

class ManagerTeamGoalService
{
    /**
     * Avalia gerentes com trava de equipe ou subordinados vinculados
     * sem duplicar valores nos totais gerais da empresa.
     *
     * @param  array<int|string, array<string, mixed>>  $execMetricsMap
     * @return array<int, array<string, mixed>>
     */
    public function evaluate(array $execMetricsMap, ?int $onlyManagerId = null): array
    {
        if (! Schema::hasColumn('users', 'manager_id') || ! Schema::hasColumn('users', 'require_team_goal')) {
            return [];
        }

        $query = User::query()
            ->where('is_active', true)
            ->with(['subordinates' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->where(function ($q) {
                $q->where('require_team_goal', true)
                    ->orWhereHas('subordinates', fn ($sq) => $sq->where('is_active', true));
            })
            ->orderBy('name');

        if ($onlyManagerId) {
            $query->whereKey($onlyManagerId);
        }

        $managers = $query->get();
        $results = [];

        foreach ($managers as $manager) {
            $own = $execMetricsMap[$manager->id] ?? [];
            $ownTarget = round((float) ($own['target'] ?? 0), 2);
            $ownRealized = round((float) ($own['realized_goal_basis'] ?? 0), 2);
            $ownProjected = round((float) ($own['projected_goal_basis'] ?? 0), 2);
            $ownMet = $ownTarget <= 0 || $ownRealized >= $ownTarget;

            $teamTarget = 0.0;
            $teamRealized = 0.0;
            $teamProjected = 0.0;
            $membersWithTarget = 0;
            $membersMet = 0;
            $members = [];
            $missingMembers = [];

            foreach ($manager->subordinates as $sub) {
                $m = $execMetricsMap[$sub->id] ?? [];
                $t = round((float) ($m['target'] ?? 0), 2);
                $r = round((float) ($m['realized_goal_basis'] ?? 0), 2);
                $p = round((float) ($m['projected_goal_basis'] ?? 0), 2);
                $pct = $t > 0 ? round(($r / $t) * 100, 1) : null;
                $gap = $t > 0 ? round(max(0.0, $t - $r), 2) : 0.0;
                $hasTarget = $t > 0;
                $isMet = $hasTarget && $r >= $t;

                $teamTarget += $t;
                $teamRealized += $r;
                $teamProjected += $p;

                if ($hasTarget) {
                    $membersWithTarget++;
                    if ($isMet) {
                        $membersMet++;
                    } else {
                        $missingMembers[] = [
                            'user_id' => $sub->id,
                            'name' => $sub->name,
                            'target' => $t,
                            'realized' => $r,
                            'attainment_pct' => $pct ?? 0.0,
                            'gap_amount' => $gap,
                        ];
                    }
                }

                $members[] = [
                    'user_id' => $sub->id,
                    'name' => $sub->name,
                    'target' => $t,
                    'realized' => $r,
                    'projected' => $p,
                    'attainment_pct' => $pct,
                    'gap_amount' => $gap,
                    'has_target' => $hasTarget,
                    'met' => $isMet,
                ];
            }

            $teamTarget = round($teamTarget, 2);
            $teamRealized = round($teamRealized, 2);
            $teamProjected = round($teamProjected, 2);

            $combinedTarget = round($ownTarget + $teamTarget, 2);
            $combinedRealized = round($ownRealized + $teamRealized, 2);
            $combinedProjected = round($ownProjected + $teamProjected, 2);
            $combinedPct = $combinedTarget > 0 ? round(($combinedRealized / $combinedTarget) * 100, 1) : null;
            $combinedProjectedPct = $combinedTarget > 0 ? round(($combinedProjected / $combinedTarget) * 100, 1) : null;

            $requireLock = (bool) $manager->require_team_goal;
            $hasAnyTarget = $membersWithTarget > 0 || $ownTarget > 0;
            $allTeamMet = ($membersWithTarget === 0 || $membersMet === $membersWithTarget) && $ownMet;

            if (! $hasAnyTarget) {
                $status = 'no_target';
                $statusLabel = 'Sem meta no período';
                $goalMet = false;
            } elseif ($requireLock) {
                if ($allTeamMet) {
                    $status = 'met';
                    $statusLabel = 'Meta Batida (Equipe 100%)';
                    $goalMet = true;
                } elseif ($combinedTarget > 0 && $combinedRealized >= $combinedTarget) {
                    $status = 'blocked';
                    $statusLabel = 'Travada pela Equipe';
                    $goalMet = false;
                } else {
                    $status = 'pending';
                    $statusLabel = 'Em Andamento';
                    $goalMet = false;
                }
            } else {
                if ($combinedRealized >= $combinedTarget) {
                    $status = 'met';
                    $statusLabel = 'Meta Batida';
                    $goalMet = true;
                } else {
                    $status = 'pending';
                    $statusLabel = 'Em Andamento';
                    $goalMet = false;
                }
            }

            $results[] = [
                'manager_id' => $manager->id,
                'manager_name' => $manager->name,
                'require_team_goal' => $requireLock,
                'own_target' => $ownTarget,
                'own_realized' => $ownRealized,
                'own_met' => $ownMet,
                'team_target' => $teamTarget,
                'team_realized' => $teamRealized,
                'team_projected' => $teamProjected,
                'combined_target' => $combinedTarget,
                'combined_realized' => $combinedRealized,
                'combined_projected' => $combinedProjected,
                'combined_pct' => $combinedPct,
                'combined_projected_pct' => $combinedProjectedPct,
                'members_total' => count($members),
                'members_with_target' => $membersWithTarget,
                'members_met' => $membersMet,
                'goal_met' => $goalMet,
                'status' => $status,
                'status_label' => $statusLabel,
                'members' => $members,
                'missing_members' => $missingMembers,
            ];
        }

        return $results;
    }
}