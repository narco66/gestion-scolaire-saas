<?php

namespace Database\Seeders;

use App\Models\Ressource;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class RessourceSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['type' => 'ordinateur', 'nom' => 'Laptop Salle Info 01', 'etat' => 'disponible'],
            ['type' => 'videoprojecteur', 'nom' => 'Projecteur Epson X12', 'etat' => 'disponible'],
            ['type' => 'livre', 'nom' => 'Manuel de Maths 6eme', 'etat' => 'disponible'],
            ['type' => 'tablette', 'nom' => 'Tablette Android 10', 'etat' => 'maintenance'],
        ];

        Tenant::query()->pluck('id')->each(function ($tenantId) use ($rows): void {
            foreach ($rows as $row) {
                Ressource::query()->firstOrCreate(
                    ['tenant_id' => $tenantId, 'nom' => $row['nom']],
                    [
                        'type' => $row['type'],
                        'etat' => $row['etat'],
                        'affectation' => null,
                        'planning' => [],
                    ]
                );
            }
        });
    }
}
