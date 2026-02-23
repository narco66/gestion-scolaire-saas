<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Programme;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class ProgrammeSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::query()->get()->each(function (Tenant $tenant): void {
            $classes = Classe::query()->where('tenant_id', $tenant->id)->get();
            $matieres = Matiere::query()->where('tenant_id', $tenant->id)->get();
            if ($classes->isEmpty() || $matieres->isEmpty()) {
                return;
            }

            $schoolYear = now()->year . '-' . (now()->year + 1);

            $classes->take(8)->each(function ($classe) use ($tenant, $matieres, $schoolYear): void {
                $matieres->random(min(4, $matieres->count()))->each(function ($matiere) use ($tenant, $classe, $schoolYear): void {
                    Programme::query()->firstOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'matiere' => $matiere->nom,
                            'niveau' => $classe->niveau ?: $classe->nom,
                            'annee' => $schoolYear,
                        ],
                        [
                            'progression' => 'Progression annuelle standard',
                            'date_debut' => now()->startOfMonth()->toDateString(),
                            'date_fin' => now()->addMonths(9)->endOfMonth()->toDateString(),
                        ]
                    );
                });
            });
        });
    }
}
