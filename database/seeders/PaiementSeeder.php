<?php

namespace Database\Seeders;

use App\Models\Facture;
use App\Models\User;
use App\Services\Finance\PaymentService;
use Illuminate\Database\Seeder;

class PaiementSeeder extends Seeder
{
    public function run(): void
    {
        $paymentService = app(PaymentService::class);
        $modes = ['especes', 'virement', 'cheque', 'mobile_money'];
        $createdOverpayment = false;

        foreach (Facture::query()->with('eleve')->get() as $facture) {
            $forceProcessForCoverage = ! $createdOverpayment;
            // Laisser volontairement des impayes pour couvrir les relances.
            if (! $forceProcessForCoverage && $facture->statut === 'impayee' && rand(0, 1) === 0) {
                continue;
            }

            $actor = User::query()->where('tenant_id', $facture->tenant_id)->first();
            $amount = rand(1000, max(1000, (int) $facture->montant));

            // Garantit la couverture de student_credits via un surplus.
            if (! $createdOverpayment) {
                $amount = (int) $facture->montant + rand(1000, 5000);
                $createdOverpayment = true;
            }

            $paymentService->recordForInvoice($facture, [
                'date_paiement' => now()->subDays(rand(1, 60))->toDateString(),
                'montant' => $amount,
                'mode' => $modes[array_rand($modes)],
                'statut' => 'valide',
                'payer_name' => 'Seeder Paiement',
                'transaction_reference' => 'SEED-'.uniqid(),
            ], $actor);
        }
    }
}
