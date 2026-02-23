<?php

namespace Database\Factories;

use App\Models\Classe;
use App\Models\Tenant;
use App\Models\Enseignant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClasseFactory extends Factory
{
    protected $model = Classe::class;

    public function definition(): array
    {
        $levels = [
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

        $selected = $this->faker->randomElement($levels);

        $anneeDebut = $this->faker->numberBetween(2015, now()->year - 1);
        $anneeFin = $anneeDebut + 1;

        return [
            'tenant_id' => Tenant::query()->inRandomOrder()->value('id')
                ?? Tenant::factory()->create()->id,
            'nom'      => $selected['nom'],
            'niveau'   => $selected['niveau'],
            'cycle'    => $selected['cycle'],
            'effectif' => $this->faker->numberBetween(10, 50),
            'professeur_principal_id' => Enseignant::query()->inRandomOrder()->value('id')
                ?? null,
            'annee_scolaire' => $anneeDebut . '-' . $anneeFin,
        ];
    }
}
