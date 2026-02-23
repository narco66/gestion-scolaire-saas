<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Famille;

class FamilleSeeder extends Seeder
{
    public function run(): void
    {
        Famille::factory(20)->create();
    }
}
