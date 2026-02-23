<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Eleve;
use App\Models\Famille;
use App\Models\Classe;
use App\Models\Tenant;

class EleveSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $tenants[] = Tenant::factory()->create();
        }

        foreach ($tenants as $tenant) {
            $familles = Famille::where('tenant_id', $tenant->id)->get();
            $classes  = Classe::where('tenant_id', $tenant->id)->get();

            if ($familles->isEmpty()) {
                $familles[] = Famille::factory()->create(['tenant_id' => $tenant->id]);
            }
            if ($classes->isEmpty()) {
                $classes[] = Classe::factory()->create(['tenant_id' => $tenant->id]);
            }

            Eleve::factory(50)->create([
                'tenant_id'  => $tenant->id,
                // Les affectations suivantes peuvent être randomisées dans la factory elle-même si souhaité
                'famille_id' => function () use ($familles) {
                    return $familles->random()->id;
                },
                'classe_id'  => function () use ($classes) {
                    return $classes->random()->id;
                },
            ]);
        }
    }
}
