<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\Bulletin;
use App\Models\Eleve;
use Illuminate\Database\Seeder;

class BulletinSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Eleve::query()->get() as $eleve) {
            $periods = AcademicPeriod::query()->where('tenant_id', $eleve->tenant_id)->get();

            foreach ($periods as $period) {
                Bulletin::query()->firstOrCreate(
                    [
                        'tenant_id' => $eleve->tenant_id,
                        'eleve_id' => $eleve->id,
                        'academic_period_id' => $period->id,
                    ],
                    [
                        'periode' => $period->name,
                        'moyenne' => rand(8, 18),
                        'appreciations' => 'Bon travail, doit poursuivre ses efforts.',
                        'signature' => 'Direction',
                    ]
                );
            }
        }
    }
}
