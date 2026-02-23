<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Classe;
use App\Models\Tenant;

class ClasseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Liste prédéfinie pour chaque tenant
        $classes = [
            ['nom' => 'Petite section',  'niveau' => 'Maternelle', 'cycle' => 'Maternelle'],
            ['nom' => 'Moyenne section', 'niveau' => 'Maternelle', 'cycle' => 'Maternelle'],
            ['nom' => 'Grande section',  'niveau' => 'Maternelle', 'cycle' => 'Maternelle'],
            ['nom' => 'CP',   'niveau' => 'CP',   'cycle' => 'Primaire'],
            ['nom' => 'CE1',  'niveau' => 'CE1',  'cycle' => 'Primaire'],
            ['nom' => 'CE2',  'niveau' => 'CE2',  'cycle' => 'Primaire'],
            ['nom' => 'CM1',  'niveau' => 'CM1',  'cycle' => 'Primaire'],
            ['nom' => 'CM2',  'niveau' => 'CM2',  'cycle' => 'Primaire'],
            ['nom' => '6ème', 'niveau' => '6ème', 'cycle' => 'Collège'],
            ['nom' => '5ème', 'niveau' => '5ème', 'cycle' => 'Collège'],
            ['nom' => '4ème', 'niveau' => '4ème', 'cycle' => 'Collège'],
            ['nom' => '3ème', 'niveau' => '3ème', 'cycle' => 'Collège'],
            ['nom' => '2nde', 'niveau' => '2nde', 'cycle' => 'Lycée'],
            ['nom' => '1ère', 'niveau' => '1ère', 'cycle' => 'Lycée'],
            ['nom' => 'Terminale', 'niveau' => 'Terminale', 'cycle' => 'Lycée'],
        ];

        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $tenants[] = Tenant::factory()->create();
        }

        foreach ($tenants as $tenant) {
            foreach ($classes as $classe) {
                Classe::firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'nom'       => $classe['nom'],
                        'niveau'    => $classe['niveau'],
                        'cycle'     => $classe['cycle'],
                        'annee_scolaire' => now()->year . '-' . (now()->year + 1)
                    ],
                    [
                        'effectif' => random_int(10, 50),
                        // Professeur principal laissé à null, à associer ensuite si besoin
                    ]
                );
            }

            // Ajout de quelques classes aléatoires pour enrichir le jeu de données
            Classe::factory()->count(3)->create([
                'tenant_id' => $tenant->id,
                'annee_scolaire' => now()->year . '-' . (now()->year + 1),
            ]);
        }
    }
}
