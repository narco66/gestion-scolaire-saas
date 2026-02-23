<?php

namespace App\Services;

use App\Models\Bulletin;

class BulletinRankingService
{
    public function rankForBulletin(Bulletin $bulletin): array
    {
        $classeId = $bulletin->eleve?->classe_id;

        if (! $classeId) {
            return ['rank' => null, 'total' => 0];
        }

        $query = Bulletin::query()
            ->where('tenant_id', $bulletin->tenant_id)
            ->whereNotNull('moyenne')
            ->whereHas('eleve', fn ($q) => $q->where('classe_id', $classeId));

        if ($bulletin->academic_period_id) {
            $query->where('academic_period_id', $bulletin->academic_period_id);
        } else {
            $query->where('periode', $bulletin->periode);
        }

        $all = $query->orderByDesc('moyenne')->pluck('moyenne');

        if ($all->isEmpty()) {
            return ['rank' => null, 'total' => 0];
        }

        $rank = 1 + $all->filter(fn ($m) => (float) $m > (float) $bulletin->moyenne)->count();

        return ['rank' => $rank, 'total' => $all->count()];
    }
}
