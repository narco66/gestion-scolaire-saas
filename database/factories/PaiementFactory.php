<?php

namespace Database\Factories;

use App\Models\Facture;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaiementFactory extends Factory
{
    public function definition(): array
    {
        $modes = ['especes', 'virement', 'cheque', 'mobile_money'];

        $facture = Facture::query()->inRandomOrder()->first();
        $tenantId = $facture?->tenant_id
            ?? Tenant::query()->inRandomOrder()->value('id')
            ?? Tenant::factory()->create()->id;

        return [
            'tenant_id' => $tenantId,
            'facture_id' => $facture?->id,
            'date_paiement' => $this->faker->date('Y-m-d'),
            'montant' => $this->faker->numberBetween(15000, 120000),
            'mode' => $this->faker->randomElement($modes),
            'statut' => $this->faker->randomElement(['valide', 'rejete']),
        ];
    }
}
