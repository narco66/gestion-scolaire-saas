<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Salle;
use App\Models\Tenant;

class SalleSeeder extends Seeder
{
    public function run(): void
    {
        $noms = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];

        // On prend tous les tenants existants (au moins un)
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $tenants[] = Tenant::factory()->create();
        }

        foreach ($tenants as $tenant) {
            foreach ($noms as $nom) {
                Salle::create([
                    'tenant_id' => $tenant->id,
                    'nom' => "Salle $nom",
                    'capacite' => rand(20, 40),
                    'equipements' => 'Tableaux, Projecteur',
                    'est_disponible' => (rand(0, 1) === 1),
                ]);
            }
        }
    }
}
