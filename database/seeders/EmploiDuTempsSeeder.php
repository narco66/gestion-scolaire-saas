<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EmploiDuTemps;
use App\Models\Classe;
use App\Models\Salle;
use App\Models\Enseignant;

class EmploiDuTempsSeeder extends Seeder
{
    public function run(): void
    {
        $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        $matieres = ['Maths', 'Français', 'SVT', 'Physique', 'Anglais', 'Histoire'];

        $classes = Classe::all();
        foreach ($classes as $classe) {
            $salles = Salle::where('tenant_id', $classe->tenant_id)->get();
            $enseignants = Enseignant::where('tenant_id', $classe->tenant_id)->get();

            if ($salles->isEmpty() || $enseignants->isEmpty()) {
                continue;
            }

            foreach ($jours as $jour) {
                EmploiDuTemps::create([
                                        'tenant_id'      => $classe->tenant_id,
                                        'classe_id'      => $classe->id,
                                        'jour'           => $jour,
                                        'heure_debut'    => '08:00',
                                        'heure_fin'      => '10:00',
                                        'creneau'        => 'Matin', // ou '1', ou autre valeur par défaut
                                        'matiere'        => $matieres[array_rand($matieres)],
                                        'enseignant_id'  => $enseignants->random()->id,
                                        'salle_id'       => $salles->random()->id,
                                        'remarques'      => 'Créneau auto-généré',
                                    ]);
            }
        }
    }
}
