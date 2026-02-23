<?php

namespace App\Services\Finance;

use App\Models\Classe;
use App\Models\Facture;
use App\Models\FeeSchedule;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceGenerationService
{
    public function generateForClass(Classe $classe, array $options, User $actor): array
    {
        return DB::transaction(function () use ($classe, $options, $actor): array {
            $classe = Classe::query()->with(['eleves' => fn ($q) => $q->orderBy('nom')->orderBy('prenom')])->lockForUpdate()->findOrFail($classe->id);

            $tenantId = (int) $classe->tenant_id;
            $schoolYearId = (int) $options['school_year_id'];
            $academicPeriodId = isset($options['academic_period_id']) && $options['academic_period_id'] !== null
                ? (int) $options['academic_period_id']
                : null;

            $schedules = $this->resolveApplicableSchedules($classe, $schoolYearId, $academicPeriodId, (bool) ($options['only_active_schedules'] ?? true));

            $summary = [
                'classe_id' => $classe->id,
                'classe_nom' => $classe->nom,
                'students_count' => $classe->eleves->count(),
                'schedules_count' => $schedules->count(),
                'invoices_created' => 0,
                'items_created' => 0,
                'students_skipped' => 0,
                'duplicate_items_skipped' => 0,
                'total_amount' => 0.0,
                'generated_invoice_ids' => [],
            ];

            if ($schedules->isEmpty()) {
                return $summary;
            }

            foreach ($classe->eleves as $eleve) {
                $existingScheduleIds = $this->existingBilledScheduleIds(
                    $eleve->id,
                    $schoolYearId,
                    $academicPeriodId
                );

                $candidateSchedules = $schedules
                    ->reject(fn ($schedule) => in_array($schedule->id, $existingScheduleIds, true))
                    ->values();

                $summary['duplicate_items_skipped'] += max(0, $schedules->count() - $candidateSchedules->count());

                if ($candidateSchedules->isEmpty()) {
                    $summary['students_skipped']++;
                    continue;
                }

                $invoice = Facture::create([
                    'tenant_id' => $tenantId,
                    'eleve_id' => $eleve->id,
                    'school_year_id' => $schoolYearId,
                    'academic_period_id' => $academicPeriodId,
                    'numero' => $this->generateInvoiceNumber($tenantId, $eleve->id),
                    'montant' => 0,
                    'date_emission' => $options['date_emission'],
                    'echeance' => $options['echeance'] ?? null,
                    'description' => trim(($options['description_prefix'] ?? 'Facturation automatique') . ' - ' . $classe->nom),
                    'statut' => 'impayee',
                    'remise' => 0,
                ]);

                $invoiceTotal = 0.0;
                $sortOrder = 1;

                foreach ($candidateSchedules as $schedule) {
                    $label = $this->buildItemLabel($schedule, $academicPeriodId);

                    InvoiceItem::create([
                        'tenant_id' => $tenantId,
                        'facture_id' => $invoice->id,
                        'fee_category_id' => $schedule->fee_category_id,
                        'fee_schedule_id' => $schedule->id,
                        'label' => $label,
                        'quantity' => 1,
                        'unit_price' => $schedule->amount,
                        'amount' => $schedule->amount,
                        'discount_amount' => 0,
                        'allocated_amount' => 0,
                        'school_year_id' => $schoolYearId,
                        'academic_period_id' => $academicPeriodId,
                        'sort_order' => $sortOrder++,
                        'meta' => [
                            'generated_by' => 'InvoiceGenerationService',
                            'source_schedule_version' => $schedule->version,
                        ],
                    ]);

                    $invoiceTotal += (float) $schedule->amount;
                    $summary['items_created']++;
                }

                $invoice->update(['montant' => $invoiceTotal]);

                $summary['invoices_created']++;
                $summary['total_amount'] += $invoiceTotal;
                $summary['generated_invoice_ids'][] = $invoice->id;
            }

            return $summary;
        });
    }

    private function resolveApplicableSchedules(Classe $classe, int $schoolYearId, ?int $academicPeriodId, bool $onlyActive): Collection
    {
        $query = FeeSchedule::query()
            ->where('tenant_id', $classe->tenant_id)
            ->with(['feeCategory', 'classe', 'academicPeriod'])
            ->where(function ($q) use ($classe) {
                $q->where('classe_id', $classe->id)->orWhereNull('classe_id');
            })
            ->where(function ($q) use ($schoolYearId) {
                $q->where('school_year_id', $schoolYearId)->orWhereNull('school_year_id');
            });

        if ($academicPeriodId !== null) {
            $query->where(function ($q) use ($academicPeriodId) {
                $q->where('academic_period_id', $academicPeriodId)->orWhereNull('academic_period_id');
            });
        } else {
            $query->whereNull('academic_period_id');
        }

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->orderBy('classe_id')->orderBy('fee_category_id')->orderByDesc('version')->get();
    }

    private function existingBilledScheduleIds(int $eleveId, int $schoolYearId, ?int $academicPeriodId): array
    {
        return DB::table('invoice_items')
            ->join('factures', 'factures.id', '=', 'invoice_items.facture_id')
            ->where('factures.eleve_id', $eleveId)
            ->whereNotNull('invoice_items.fee_schedule_id')
            ->where('invoice_items.school_year_id', $schoolYearId)
            ->when(
                $academicPeriodId !== null,
                fn ($q) => $q->where('invoice_items.academic_period_id', $academicPeriodId),
                fn ($q) => $q->whereNull('invoice_items.academic_period_id')
            )
            ->pluck('invoice_items.fee_schedule_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function buildItemLabel(FeeSchedule $schedule, ?int $academicPeriodId): string
    {
        $base = $schedule->feeCategory?->name ?? ('Tarif #'.$schedule->id);

        if ($schedule->classe) {
            $base .= ' - '.$schedule->classe->nom;
        }

        if ($schedule->academicPeriod) {
            return $base.' ('.$schedule->academicPeriod->name.')';
        }

        if ($academicPeriodId !== null) {
            return $base.' (periode)';
        }

        return $base;
    }

    private function generateInvoiceNumber(int $tenantId, int $eleveId): string
    {
        $date = Carbon::now()->format('YmdHis');
        $suffix = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        return sprintf('FCT-AUTO-%d-%d-%s-%s', $tenantId, $eleveId, $date, $suffix);
    }
}
