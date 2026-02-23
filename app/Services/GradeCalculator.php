<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\Matiere;
use Illuminate\Support\Collection;

class GradeCalculator
{
    public function weightedAverage(int $tenantId, int $eleveId, ?int $academicPeriodId = null): ?float
    {
        $query = Evaluation::query()
            ->where('tenant_id', $tenantId)
            ->where('eleve_id', $eleveId);

        if ($academicPeriodId) {
            $query->where('academic_period_id', $academicPeriodId);
        }

        $evaluations = $query->get(['matiere', 'type', 'note']);

        if ($evaluations->isEmpty()) {
            return null;
        }

        $coefficients = Matiere::query()
            ->where('tenant_id', $tenantId)
            ->pluck('coefficient', 'nom');

        $effectiveByMatiere = $this->effectiveNotesByMatiere($evaluations);
        $weightedSum = 0.0;
        $totalCoeff = 0.0;

        foreach ($effectiveByMatiere as $matiere => $note) {
            $coeff = (float) ($coefficients[$matiere] ?? 1);
            $weightedSum += ((float) $note) * $coeff;
            $totalCoeff += $coeff;
        }

        if ($totalCoeff <= 0) {
            return null;
        }

        return round($weightedSum / $totalCoeff, 2);
    }

    private function effectiveNotesByMatiere(Collection $evaluations): Collection
    {
        return $evaluations
            ->groupBy('matiere')
            ->map(function (Collection $rows): float {
                $regular = $rows
                    ->reject(fn ($row) => $this->isRattrapageType((string) $row->type))
                    ->max('note');

                $rattrapage = $rows
                    ->filter(fn ($row) => $this->isRattrapageType((string) $row->type))
                    ->max('note');

                if ($regular === null && $rattrapage === null) {
                    return 0.0;
                }

                if ($regular === null) {
                    return (float) $rattrapage;
                }

                if ($rattrapage === null) {
                    return (float) $regular;
                }

                return max((float) $regular, (float) $rattrapage);
            });
    }

    private function isRattrapageType(string $type): bool
    {
        return mb_strtolower(trim($type)) === 'rattrapage';
    }
}
