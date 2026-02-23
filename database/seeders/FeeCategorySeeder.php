<?php

namespace Database\Seeders;

use App\Models\FeeCategory;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class FeeCategorySeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['code' => 'SCOLARITE', 'name' => 'Frais de scolarite', 'kind' => 'frais_scolaires'],
            ['code' => 'EXAMEN', 'name' => "Frais d'examens", 'kind' => 'frais_examens'],
            ['code' => 'UNIFORME', 'name' => 'Uniforme', 'kind' => 'frais_particuliers'],
            ['code' => 'TRANSPORT', 'name' => 'Transport', 'kind' => 'frais_particuliers'],
            ['code' => 'CANTINE', 'name' => 'Cantine', 'kind' => 'frais_particuliers'],
            ['code' => 'ACTIVITES', 'name' => 'Activites', 'kind' => 'frais_particuliers'],
        ];

        Tenant::query()->pluck('id')->each(function ($tenantId) use ($templates): void {
            foreach ($templates as $template) {
                FeeCategory::query()->firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $template['code']],
                    [
                        'name' => $template['name'],
                        'kind' => $template['kind'],
                        'is_active' => true,
                    ]
                );
            }
        });
    }
}

