<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\Bulletin;
use App\Models\Evaluation;
use App\Models\Matiere;
use Illuminate\Support\Collection;

class ReportCardService
{
    /**
     * Compute per-subject lines for a bulletin.
     *
     * Returns a Collection of arrays:
     * [
     *   'matiere'       => string,
     *   'coefficient'   => float,
     *   'note'          => float|null,
     *   'note_sur_20'   => string,   // formatted "14.50/20"
     *   'points'        => float,    // note * coeff
     *   'rang_classe'   => int|null,
     *   'total_classe'  => int,
     *   'min_classe'    => float|null,
     *   'max_classe'    => float|null,
     *   'moy_classe'    => float|null,
     *   'appreciation'  => string,
     * ]
     */
    public function computeSubjectLines(Bulletin $bulletin): Collection
    {
        $bulletin->loadMissing(['eleve.classe', 'period']);

        $tenantId = (int) $bulletin->tenant_id;
        $eleveId  = (int) $bulletin->eleve_id;
        $periodId = $bulletin->academic_period_id;
        $classeId = $bulletin->eleve?->classe_id;

        // Get all evaluations for this student and period
        $evaluations = Evaluation::query()
            ->where('tenant_id', $tenantId)
            ->where('eleve_id', $eleveId)
            ->when($periodId, fn ($q) => $q->where('academic_period_id', $periodId))
            ->get(['matiere', 'note', 'type']);

        if ($evaluations->isEmpty()) {
            return collect();
        }

        // Coefficients from Matiere table
        $coefficients = Matiere::query()
            ->where('tenant_id', $tenantId)
            ->pluck('coefficient', 'nom');

        // All classmates' notes per subject (for statistics)
        $classmatesNotes = $this->loadClassmatesNotesBySubject($tenantId, $classeId, $periodId, $bulletin->periode);

        // Compute effective note per subject (rattrapage logic: take max)
        $effectiveBySubject = $this->effectiveNotesBySubject($evaluations);

        return $effectiveBySubject->map(function (float $note, string $matiere) use ($coefficients, $classmatesNotes) {
            $coeff   = (float) ($coefficients[$matiere] ?? 1);
            $points  = round($note * $coeff, 2);

            $classPeerNotes = $classmatesNotes->get($matiere, collect());
            $allNotes       = $classPeerNotes->values()->sort()->values();
            $total          = $allNotes->count();
            $rang           = $total > 0
                ? 1 + $allNotes->filter(fn ($n) => (float) $n > $note)->count()
                : null;

            return [
                'matiere'      => $matiere,
                'coefficient'  => $coeff,
                'note'         => $note,
                'note_sur_20'  => number_format($note, 2) . '/20',
                'points'       => $points,
                'rang_classe'  => $rang,
                'total_classe' => $total,
                'min_classe'   => $total > 0 ? round((float) $allNotes->min(), 2) : null,
                'max_classe'   => $total > 0 ? round((float) $allNotes->max(), 2) : null,
                'moy_classe'   => $total > 0 ? round($allNotes->avg(), 2) : null,
                'appreciation' => $this->subjectAppreciation($note),
            ];
        })->values();
    }

    /**
     * Compute totals from subject lines.
     * Returns ['total_points' => float, 'total_coefficients' => float]
     */
    public function computeTotals(Collection $subjectLines): array
    {
        return [
            'total_points'       => round($subjectLines->sum('points'), 2),
            'total_coefficients' => round($subjectLines->sum('coefficient'), 2),
        ];
    }

    /**
     * Compute the weighted general average from subject lines.
     */
    public function computeGeneralAverage(Collection $subjectLines): ?float
    {
        $totalCoeff = $subjectLines->sum('coefficient');
        if ($totalCoeff <= 0) {
            return null;
        }

        return round($subjectLines->sum('points') / $totalCoeff, 2);
    }

    /**
     * Determine the mention from a general average (scale /20).
     */
    public function determineMention(float $average): string
    {
        return match (true) {
            $average >= 18 => 'Très Bien',
            $average >= 16 => 'Bien',
            $average >= 14 => 'Assez Bien',
            $average >= 12 => 'Passable',
            $average >= 10 => 'Admis',
            default        => 'Insuffisant',
        };
    }

    /**
     * Determine the final decision (only for final term).
     * Pass threshold: 10/20.
     */
    public function determineFinalDecision(?float $average): ?string
    {
        if ($average === null) {
            return null;
        }

        if ($average >= 10.0) {
            return 'admis';
        }

        if ($average >= 8.0) {
            return 'ajourné';
        }

        return 'redoublant';
    }

    /**
     * Whether the academic period is the final term (triggers decision display).
     */
    public function isFinalTerm(?AcademicPeriod $period): bool
    {
        if (! $period) {
            return false;
        }

        return (bool) $period->is_final;
    }

    /**
     * Compute absence statistics for the bulletin's period.
     * Returns ['total' => int, 'justifiees' => int, 'non_justifiees' => int, 'retards' => int]
     */
    public function computeAbsences(Bulletin $bulletin): array
    {
        $bulletin->loadMissing('eleve');

        $query = \App\Models\Absence::query()
            ->where('tenant_id', $bulletin->tenant_id)
            ->where('eleve_id', $bulletin->eleve_id);

        // Filter by period dates if available
        if ($bulletin->period) {
            $query->whereBetween('date', [
                $bulletin->period->start_date,
                $bulletin->period->end_date,
            ]);
        }

        $absences = $query->get(['justifie', 'motif', 'duree']);

        $justifiees    = $absences->where('justifie', true)->count();
        $nonJustifiees = $absences->where('justifie', false)->count();

        return [
            'total'          => $absences->count(),
            'justifiees'     => $justifiees,
            'non_justifiees' => $nonJustifiees,
            'retards'        => 0, // extend if you have a retards table
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function effectiveNotesBySubject(Collection $evaluations): Collection
    {
        return $evaluations
            ->groupBy('matiere')
            ->map(function (Collection $rows): float {
                $regular    = $rows->filter(fn ($r) => mb_strtolower(trim((string) $r->type)) !== 'rattrapage')->max('note');
                $rattrapage = $rows->filter(fn ($r) => mb_strtolower(trim((string) $r->type)) === 'rattrapage')->max('note');

                if ($regular === null && $rattrapage === null) {
                    return 0.0;
                }

                return (float) max($regular ?? 0, $rattrapage ?? 0);
            });
    }

    /**
     * Load all effective notes per subject for all students in the same class.
     * Returns Collection keyed by subject name, each value is a Collection of notes.
     */
    private function loadClassmatesNotesBySubject(int $tenantId, ?int $classeId, ?int $periodId, ?string $periode): Collection
    {
        if (! $classeId) {
            return collect();
        }

        $query = Evaluation::query()
            ->where('evaluations.tenant_id', $tenantId)
            ->join('eleves', 'eleves.id', '=', 'evaluations.eleve_id')
            ->where('eleves.classe_id', $classeId)
            ->select('evaluations.eleve_id', 'evaluations.matiere', 'evaluations.note', 'evaluations.type');

        if ($periodId) {
            $query->where('evaluations.academic_period_id', $periodId);
        } elseif ($periode) {
            $query->where('evaluations.academic_period_id', null)
                  ->whereExists(function ($sub) use ($tenantId, $classeId, $periode): void {
                      // fallback: we can't really join on text periode easily; skip stats
                  });
            // If no periodId, statistics are unavailable — return empty
            return collect();
        }

        $all = $query->get();

        // Compute effective note per eleve per subject
        return $all
            ->groupBy('matiere')
            ->map(function (Collection $rows): Collection {
                return $rows->groupBy('eleve_id')->map(function (Collection $eleveRows): float {
                    $regular    = $eleveRows->filter(fn ($r) => mb_strtolower(trim((string) $r->type)) !== 'rattrapage')->max('note');
                    $rattrapage = $eleveRows->filter(fn ($r) => mb_strtolower(trim((string) $r->type)) === 'rattrapage')->max('note');

                    return (float) max($regular ?? 0, $rattrapage ?? 0);
                });
            });
    }

    private function subjectAppreciation(float $note): string
    {
        return match (true) {
            $note >= 18 => 'Excellent',
            $note >= 16 => 'Très Bien',
            $note >= 14 => 'Bien',
            $note >= 12 => 'Assez Bien',
            $note >= 10 => 'Passable',
            $note >= 8  => 'Insuffisant',
            default     => 'Très Insuffisant',
        };
    }
}
