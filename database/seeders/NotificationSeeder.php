<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        foreach ($users as $user) {
            DB::table('notifications')->insert([
                'id' => \Str::uuid(),
                //'id' => Illuminate\Support\Str::uuid(),
                'type' => 'App\Notifications\GenericNotification',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => $user->id,
                'data' => json_encode(['message' => 'Bienvenue sur la plateforme!', 'type_icon' => 'bell']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
