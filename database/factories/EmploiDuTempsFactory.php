<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EmploiDuTempsFactory extends Factory
{
    public function definition(): array
    {
        $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        $matieres = ['Maths', 'Français', 'SVT', 'Physique', 'Anglais', 'Histoire'];
        return [
            'classe_id'      => null, // renseigné dans le seeder
            'jour'           => $this->faker->randomElement($jours),
            'heure_debut'    => $this->faker->time('H:i'),
            'heure_fin'      => $this->faker->time('H:i'),
            'matiere'        => $this->faker->randomElement($matieres),
            'enseignant_id'  => null, // à renseigner
            'salle_id'       => null,
            'remarques'      => $this->faker->optional()->sentence,
        ];
    }
}
