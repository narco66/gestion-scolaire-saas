<?php

namespace Database\Seeders;

use App\Models\Matiere;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class MatiereSeeder extends Seeder
{
    public function run(): void
    {
        $matieres = [
            ['nom' => 'Maths', 'code' => 'MAT', 'coefficient' => 4, 'description' => 'Mathematiques'],
            ['nom' => 'Francais', 'code' => 'FRA', 'coefficient' => 4, 'description' => 'Langue francaise'],
            ['nom' => 'Anglais', 'code' => 'ANG', 'coefficient' => 3, 'description' => 'Langue anglaise'],
            ['nom' => 'Physique', 'code' => 'PHY', 'coefficient' => 3, 'description' => 'Physique'],
            ['nom' => 'SVT', 'code' => 'SVT', 'coefficient' => 3, 'description' => 'Sciences de la vie et de la terre'],
            ['nom' => 'Histoire-Geographie', 'code' => 'HGE', 'coefficient' => 2, 'description' => 'Histoire et geographie'],
            ['nom' => 'EPS', 'code' => 'EPS', 'coefficient' => 1, 'description' => 'Education physique et sportive'],
        ];

        Tenant::query()->pluck('id')->each(function ($tenantId) use ($matieres): void {
            foreach ($matieres as $matiere) {
                Matiere::query()->firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $matiere['code']],
                    [
                        'nom' => $matiere['nom'],
                        'description' => $matiere['description'],
                        'coefficient' => $matiere['coefficient'],
                    ]
                );
            }
        });
    }
}
