<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;

class TenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Quelques tenants prédéfinis (optionnel)
        $tenants = [
            [
                'nom'     => 'Gabon Digital Services',
                'domaine' => 'gabon-digital.ga',
                'actif'   => true,
            ],
            [
                'nom'     => 'CongoTech Solutions',
                'domaine' => 'congotech.cg',
                'actif'   => true,
            ],
            [
                'nom'     => 'Mission du Cèdre',
                'domaine' => 'missionducedre.org',
                'actif'   => true,
            ],
        ];

        // Création des tenants prédéfinis (si non existants)
        foreach ($tenants as $tenant) {
            Tenant::firstOrCreate(
                ['domaine' => $tenant['domaine']],
                [
                    'nom'   => $tenant['nom'],
                    'actif' => $tenant['actif'],
                ]
            );
        }

        // Génération de 7 tenants aléatoires pour compléter (modifiez le nombre selon vos besoins)
        Tenant::factory()->count(7)->create();
    }
}
