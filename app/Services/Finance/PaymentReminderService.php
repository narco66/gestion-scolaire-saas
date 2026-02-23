<?php

namespace App\Services\Finance;

use App\Jobs\Finance\DispatchPaymentReminderJob;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\PaymentReminder;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PaymentReminderService
{
    public function overdueStudents(int $tenantId, ?int $classeId = null): Collection
    {
        $rows = DB::table('eleves')
            ->leftJoin('classes', 'classes.id', '=', 'eleves.classe_id')
            ->leftJoin('factures', function ($join) {
                $join->on('factures.eleve_id', '=', 'eleves.id');
            })
            ->leftJoinSub(
                DB::table('payment_allocations')
                    ->selectRaw('facture_id, SUM(amount) as allocated_total')
                    ->groupBy('facture_id'),
                'allocs',
                'allocs.facture_id',
                '=',
                'factures.id'
            )
            ->where('eleves.tenant_id', $tenantId)
            ->when($classeId !== null, fn ($q) => $q->where('eleves.classe_id', $classeId))
            ->groupBy('eleves.id', 'eleves.nom', 'eleves.prenom', 'eleves.matricule', 'eleves.classe_id', 'classes.nom')
            ->selectRaw("
                eleves.id as eleve_id,
                eleves.nom,
                eleves.prenom,
                eleves.matricule,
                eleves.classe_id,
                classes.nom as classe_nom,
                COALESCE(SUM(factures.montant - COALESCE(factures.remise,0)),0) as expected_amount,
                COALESCE(SUM(COALESCE(allocs.allocated_total,0)),0) as paid_allocated_amount,
                SUM(CASE
                    WHEN factures.id IS NOT NULL
                     AND (factures.montant - COALESCE(factures.remise,0) - COALESCE(allocs.allocated_total,0)) > 0
                    THEN 1 ELSE 0 END
                ) as overdue_invoices_count,
                MAX(factures.echeance) as last_due_date
            ")
            ->havingRaw('COALESCE(SUM(factures.montant - COALESCE(factures.remise,0)),0) - COALESCE(SUM(COALESCE(allocs.allocated_total,0)),0) > 0')
            ->orderBy('classes.nom')
            ->orderBy('eleves.nom')
            ->get();

        $lastReminderByStudent = PaymentReminder::query()
            ->where('tenant_id', $tenantId)
            ->selectRaw('eleve_id, MAX(created_at) as last_reminded_at')
            ->groupBy('eleve_id')
            ->pluck('last_reminded_at', 'eleve_id');

        return collect($rows)->map(function ($row) use ($lastReminderByStudent) {
            $expected = (float) $row->expected_amount;
            $paid = (float) $row->paid_allocated_amount;
            return [
                'eleve_id' => (int) $row->eleve_id,
                'nom' => $row->nom,
                'prenom' => $row->prenom,
                'matricule' => $row->matricule,
                'classe_id' => $row->classe_id ? (int) $row->classe_id : null,
                'classe_nom' => $row->classe_nom,
                'expected_amount' => $expected,
                'paid_allocated_amount' => $paid,
                'remaining_amount' => max(0, $expected - $paid),
                'overdue_invoices_count' => (int) $row->overdue_invoices_count,
                'last_due_date' => $row->last_due_date,
                'last_reminded_at' => $lastReminderByStudent[$row->eleve_id] ?? null,
            ];
        })->values();
    }

    public function remindersHistory(int $tenantId, ?int $eleveId = null)
    {
        return PaymentReminder::query()
            ->where('tenant_id', $tenantId)
            ->with(['eleve.classe', 'facture', 'sentBy'])
            ->when($eleveId !== null, fn ($q) => $q->where('eleve_id', $eleveId))
            ->orderByDesc('sent_at')
            ->orderByDesc('id');
    }

    public function createManualReminder(Eleve $eleve, array $payload, User $actor): PaymentReminder
    {
        $facture = null;
        if (! empty($payload['facture_id'])) {
            $facture = Facture::query()
                ->where('tenant_id', $eleve->tenant_id)
                ->where('eleve_id', $eleve->id)
                ->findOrFail((int) $payload['facture_id']);
        }

        $channel = $payload['channel'] ?? 'manual';
        $isQueuedChannel = in_array($channel, ['email', 'sms', 'whatsapp'], true);

        $reminder = PaymentReminder::create([
            'tenant_id' => $eleve->tenant_id,
            'eleve_id' => $eleve->id,
            'classe_id' => $eleve->classe_id,
            'facture_id' => $facture?->id,
            'school_year_id' => $payload['school_year_id'] ?? null,
            'academic_period_id' => $payload['academic_period_id'] ?? null,
            'channel' => $channel,
            'recipient' => $payload['recipient'] ?? $eleve->famille?->telephone ?? $eleve->telephone ?? $eleve->email,
            'subject' => $payload['subject'] ?? 'Relance impaye',
            'message' => $payload['message'] ?? null,
            'status' => $isQueuedChannel ? 'queued' : 'sent',
            'sent_at' => $isQueuedChannel ? null : now(),
            'sent_by_user_id' => $actor->id,
            'meta' => [
                'remaining_amount_snapshot' => $payload['remaining_amount_snapshot'] ?? null,
            ],
        ]);

        if ($isQueuedChannel) {
            DispatchPaymentReminderJob::dispatch($reminder->id);
        }

        return $reminder;
    }

    public function overdueInvoicesForStudent(Eleve $eleve)
    {
        return Facture::query()
            ->where('tenant_id', $eleve->tenant_id)
            ->where('eleve_id', $eleve->id)
            ->withSum('allocations', 'amount')
            ->orderByDesc('date_emission')
            ->get()
            ->filter(function (Facture $facture) {
                $expected = max(0, (float) $facture->montant - (float) $facture->remise);
                $paid = (float) ($facture->allocations_sum_amount ?? 0);
                return $expected - $paid > 0;
            })
            ->values();
    }
}
