<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    public function definition(): array
    {
        $destinataire = Utilisateur::query()->inRandomOrder()->first();
        $emetteur = Utilisateur::query()
            ->whereKeyNot($destinataire?->id)
            ->inRandomOrder()
            ->first();

        $tenantId = $destinataire?->tenant_id
            ?? $emetteur?->tenant_id
            ?? Tenant::query()->inRandomOrder()->value('id')
            ?? Tenant::factory()->create()->id;

        return [
            'tenant_id' => $tenantId,
            'emetteur_id' => $emetteur?->id,
            'destinataire_id' => $destinataire?->id,
            'date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'objet' => $this->faker->sentence(4),
            'contenu' => $this->faker->paragraph,
            'type' => 'message',
            'statut' => $this->faker->randomElement(['non_lu', 'lu']),
        ];
    }
}
