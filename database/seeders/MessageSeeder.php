<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $utilisateurs = Utilisateur::all();

        foreach ($utilisateurs as $destinataire) {
            $emetteurs = $utilisateurs->where('id', '!=', $destinataire->id);

            if ($emetteurs->isEmpty()) {
                continue;
            }

            for ($i = 0; $i < 5; $i++) {
                $emetteur = $emetteurs->random();

                Message::create([
                    'tenant_id' => $destinataire->tenant_id,
                    'emetteur_id' => $emetteur->id,
                    'destinataire_id' => $destinataire->id,
                    'date' => now()->subDays(rand(0, 30)),
                    'objet' => 'Test Message',
                    'contenu' => 'Ceci est un message de test.',
                    'type' => 'message',
                    'statut' => rand(0, 1) ? 'lu' : 'non_lu',
                ]);
            }
        }
    }
}
