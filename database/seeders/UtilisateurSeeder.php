<?php


namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Utilisateur;
use Illuminate\Support\Str;

class UtilisateurSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = Tenant::query()->where('actif', true)->value('id')
            ?? Tenant::query()->value('id')
            ?? Tenant::factory()->create(['actif' => true])->id;

        // Admin principal
        $admin = User::firstOrCreate([
            'email' => 'admin@demo.app'
        ], [
            'tenant_id' => $tenantId,
            'name' => 'Administrateur Principal',
            'password' => bcrypt('admin123'),
            'actif' => true,
            'mfa_enabled' => false,
        ]);

        if (! $admin->tenant_id) {
            $admin->tenant_id = $tenantId;
            $admin->saveQuietly();
        }

        $admin->assignRole('admin');

        // 5 enseignants
        User::factory(5)->create()->each(function ($user) {
            $user->assignRole('enseignant');
        });

        // 10 parents
        User::factory(10)->create()->each(function ($user) {
            $user->assignRole('parent');
        });

        // 30 élèves
        User::factory(30)->create()->each(function ($user) {
            $user->assignRole('eleve');
        });

        // 2 comptables
        User::factory(2)->create()->each(function ($user) {
            $user->assignRole('comptable');
        });

        // Synchronise un jeu legacy "utilisateurs" pour les modules qui en dependent (messagerie historique).
        User::query()->get()->each(function (User $user): void {
            $role = $user->getRoleNames()->first() ?: 'utilisateur';
            Utilisateur::query()->firstOrCreate(
                ['email' => $user->email],
                [
                    'tenant_id' => (int) $user->tenant_id,
                    'nom' => $user->name,
                    'login' => Str::slug(strtolower($user->name), '_').'_'.($user->id ?? rand(100, 999)),
                    'mot_de_passe' => bcrypt('password'),
                    'role' => $role,
                    'statut' => $user->actif ? 'actif' : 'inactif',
                ]
            );
        });
    }
}
