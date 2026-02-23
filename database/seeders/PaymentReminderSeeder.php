<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Finance\PaymentReminderService;
use Illuminate\Database\Seeder;

class PaymentReminderSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(PaymentReminderService::class);

        foreach (User::query()->select('tenant_id')->distinct()->pluck('tenant_id')->filter() as $tenantId) {
            $actor = User::query()->where('tenant_id', $tenantId)->first();
            if (! $actor) {
                continue;
            }

            $overdue = $service->overdueStudents((int) $tenantId)->take(5);
            if ($overdue->isEmpty()) {
                $fallbackEleve = \App\Models\Eleve::query()->where('tenant_id', $tenantId)->first();
                if ($fallbackEleve) {
                    $service->createManualReminder($fallbackEleve, [
                        'channel' => 'manual',
                        'recipient' => $fallbackEleve->telephone ?: $fallbackEleve->email,
                        'subject' => 'Relance test',
                        'message' => 'Relance manuelle seedee (fallback).',
                        'remaining_amount_snapshot' => 0,
                    ], $actor);
                }
                continue;
            }

            foreach ($overdue as $row) {
                $eleve = \App\Models\Eleve::query()->where('tenant_id', $tenantId)->find($row['eleve_id']);
                if (! $eleve) {
                    continue;
                }

                $service->createManualReminder($eleve, [
                    'channel' => 'manual',
                    'recipient' => $eleve->telephone ?: $eleve->email,
                    'subject' => 'Relance impaye',
                    'message' => 'Relance de paiement seedee pour test grandeur nature.',
                    'remaining_amount_snapshot' => $row['remaining_amount'] ?? null,
                ], $actor);
            }
        }
    }
}
