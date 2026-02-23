<?php

namespace Database\Factories;

use App\Models\Classe;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class PreEnrollmentFactory extends Factory
{
    public function definition(): array
    {
        $tenantId = Tenant::query()->inRandomOrder()->value('id') ?? Tenant::factory()->create()->id;
        return [
            'tenant_id' => $tenantId,
            'desired_class_id' => Classe::query()->where('tenant_id', $tenantId)->inRandomOrder()->value('id'),
            'student_last_name' => $this->faker->lastName,
            'student_first_name' => $this->faker->firstName,
            'gender' => $this->faker->randomElement(['M', 'F']),
            'birth_date' => $this->faker->date(),
            'birth_place' => $this->faker->city,
            'address' => $this->faker->address,
            'guardian_name' => $this->faker->name,
            'guardian_phone' => $this->faker->phoneNumber,
            'guardian_email' => $this->faker->safeEmail,
            'status' => $this->faker->randomElement(['pending', 'approved', 'rejected']),
            'notes' => $this->faker->optional()->sentence(),
            'enrolled_eleve_id' => null,
            'validated_at' => null,
            'enrolled_at' => null,
        ];
    }
}
