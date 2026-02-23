<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\Eleve;
use App\Models\Facture;
use App\Models\SchoolYear;
use Illuminate\Database\Seeder;

class FactureSeeder extends Seeder
{
    public function run(): void
    {
        $descriptions = ['Frais de scolarite', 'Frais examens', 'Transport', 'Cantine'];
        $statuts = ['impayee', 'payee', 'partielle'];

        foreach (Eleve::query()->get() as $eleve) {
            $schoolYear = SchoolYear::query()
                ->where('tenant_id', $eleve->tenant_id)
                ->where('is_active', true)
                ->first()
                ?? SchoolYear::query()->where('tenant_id', $eleve->tenant_id)->latest('id')->first();

            $period = $schoolYear
                ? AcademicPeriod::query()
                    ->where('tenant_id', $eleve->tenant_id)
                    ->where('school_year_id', $schoolYear->id)
                    ->inRandomOrder()
                    ->first()
                : null;

            Facture::create([
                'numero' => 'FCT'.$eleve->id.now()->format('ymd').rand(100, 999),
                'eleve_id' => $eleve->id,
                'tenant_id' => $eleve->tenant_id,
                'school_year_id' => $schoolYear?->id,
                'academic_period_id' => $period?->id,
                'date_emission' => now()->subDays(rand(1, 120))->toDateString(),
                'montant' => rand(30000, 120000),
                'statut' => $statuts[array_rand($statuts)],
                'description' => $descriptions[array_rand($descriptions)],
                'echeance' => now()->addDays(rand(10, 60))->toDateString(),
                'remise' => 0,
            ]);
        }
    }
}
