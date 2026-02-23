<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['admin', 'direction', 'directeur', 'secretaire', 'enseignant', 'parent', 'eleve', 'comptable'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $permissions = [
            'utilisateurs.view', 'utilisateurs.create', 'utilisateurs.update', 'utilisateurs.delete',
            'roles.view', 'roles.assign',
            'eleves.view', 'eleves.create', 'eleves.update', 'eleves.delete',
            'enseignants.view', 'enseignants.create', 'enseignants.update', 'enseignants.delete',
            'matieres.view', 'matieres.create', 'matieres.update', 'matieres.delete',
            'salles.view', 'salles.create', 'salles.update', 'salles.delete',
            'emplois.view', 'emplois.create', 'emplois.update', 'emplois.delete',
            'ressources.view', 'ressources.create', 'ressources.update', 'ressources.delete',
            'programmes.view', 'programmes.create', 'programmes.update', 'programmes.delete',
            'classes.view', 'classes.create', 'classes.update', 'classes.delete',
            'familles.view', 'familles.create', 'familles.update', 'familles.delete',
            'evaluations.view', 'evaluations.create', 'evaluations.update', 'evaluations.delete',
            'bulletins.view', 'bulletins.create', 'bulletins.update', 'bulletins.delete',
            'absences.view', 'absences.create', 'absences.update', 'absences.delete',
            'factures.view', 'factures.create', 'factures.update', 'factures.delete',
            'paiements.view', 'paiements.create', 'paiements.update', 'paiements.delete',
            'messages.view', 'messages.create', 'messages.delete',
            'notifications.view', 'notifications.update', 'notifications.delete',
            'audit-logs.view',
        ];
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        Role::findByName('admin')->syncPermissions(Permission::all());
        Role::findByName('direction')->syncPermissions([
            'eleves.view', 'eleves.create', 'eleves.update',
            'enseignants.view', 'enseignants.create', 'enseignants.update',
            'matieres.view', 'matieres.create', 'matieres.update',
            'salles.view', 'salles.create', 'salles.update',
            'emplois.view', 'emplois.create', 'emplois.update',
            'ressources.view', 'ressources.create', 'ressources.update',
            'programmes.view', 'programmes.create', 'programmes.update',
            'classes.view', 'classes.create', 'classes.update',
            'familles.view', 'familles.create', 'familles.update',
            'evaluations.view', 'evaluations.create', 'evaluations.update',
            'bulletins.view', 'bulletins.create', 'bulletins.update',
            'absences.view', 'absences.create', 'absences.update',
            'factures.view', 'factures.create', 'factures.update',
            'paiements.view', 'paiements.create', 'paiements.update',
            'messages.view', 'messages.create', 'messages.delete',
            'notifications.view', 'notifications.update', 'notifications.delete',
            'audit-logs.view',
        ]);
        Role::findByName('directeur')->syncPermissions(Role::findByName('direction')->permissions);
        Role::findByName('secretaire')->syncPermissions([
            'eleves.view', 'eleves.create', 'eleves.update',
            'enseignants.view', 'matieres.view', 'salles.view',
            'emplois.view', 'emplois.create', 'emplois.update',
            'ressources.view', 'ressources.create', 'ressources.update',
            'programmes.view', 'programmes.create', 'programmes.update',
            'classes.view', 'familles.view', 'familles.create', 'familles.update',
            'absences.view', 'absences.create', 'absences.update',
            'bulletins.view',
            'factures.view', 'paiements.view',
            'messages.view', 'messages.create',
            'notifications.view', 'notifications.update',
        ]);
        Role::findByName('enseignant')->syncPermissions([
            'eleves.view',
            'enseignants.view',
            'matieres.view',
            'salles.view',
            'emplois.view',
            'ressources.view',
            'programmes.view',
            'classes.view', 'familles.view',
            'evaluations.view', 'evaluations.create', 'evaluations.update',
            'bulletins.view', 'bulletins.create', 'bulletins.update',
            'absences.view', 'absences.create', 'absences.update',
            'messages.view', 'messages.create',
            'notifications.view', 'notifications.update',
        ]);
        Role::findByName('comptable')->syncPermissions([
            'factures.view', 'factures.create', 'factures.update',
            'paiements.view', 'paiements.create', 'paiements.update',
            'messages.view', 'messages.create',
            'notifications.view', 'notifications.update',
        ]);
        Role::findByName('parent')->syncPermissions([
            'messages.view', 'messages.create',
            'notifications.view', 'notifications.update',
        ]);
        Role::findByName('eleve')->syncPermissions([
            'messages.view', 'messages.create',
            'notifications.view', 'notifications.update',
        ]);
    }
}
