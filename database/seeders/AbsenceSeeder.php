<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Absence;
use App\Models\Eleve;

class AbsenceSeeder extends Seeder
{
    public function run(): void
    {
        $eleves = Eleve::all();

        foreach ($eleves as $eleve) {
            if(rand(0,1)) {
                Absence::create([
                    'tenant_id' => $eleve->tenant_id,
                    'eleve_id' => $eleve->id,
                    'date' => now()->subDays(rand(1, 60)),
                    'duree' => rand(1, 3),
                    'motif' => 'Maladie',
                    'justifie' => (rand(0,1) == 1),
                    'piece_jointe' => null,
                ]);
            }
        }
    }
}
