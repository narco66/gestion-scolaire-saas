<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\PreEnrollment;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class PreEnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = ['pending', 'approved', 'rejected', 'enrolled'];

        Tenant::query()->get()->each(function (Tenant $tenant) use ($statuses): void {
            $classes = Classe::query()->where('tenant_id', $tenant->id)->get();
            $eleves = Eleve::query()->where('tenant_id', $tenant->id)->get();

            for ($i = 1; $i <= 12; $i++) {
                $status = $statuses[array_rand($statuses)];
                $enrolledEleve = $status === 'enrolled' ? $eleves->random() : null;

                PreEnrollment::query()->create([
                    'tenant_id' => $tenant->id,
                    'desired_class_id' => $classes->isNotEmpty() ? $classes->random()->id : null,
                    'student_last_name' => 'Preinscrit'.$i,
                    'student_first_name' => 'Eleve'.$i,
                    'gender' => ['M', 'F'][array_rand(['M', 'F'])],
                    'birth_date' => now()->subYears(rand(6, 16))->subDays(rand(0, 300))->toDateString(),
                    'birth_place' => 'Ville '.$i,
                    'address' => 'Quartier '.$i,
                    'guardian_name' => 'Parent '.$i,
                    'guardian_phone' => '7700'.str_pad((string) rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                    'guardian_email' => "parent{$tenant->id}_{$i}@demo.test",
                    'status' => $status,
                    'notes' => 'Preinscription seedee',
                    'enrolled_eleve_id' => $enrolledEleve?->id,
                    'validated_at' => in_array($status, ['approved', 'enrolled'], true) ? now()->subDays(rand(1, 20)) : null,
                    'enrolled_at' => $status === 'enrolled' ? now()->subDays(rand(1, 10)) : null,
                ]);
            }
        });
    }
}
