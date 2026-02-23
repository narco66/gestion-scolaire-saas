<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Enseignant extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'tenant_id',
        'nom',
        'prenom',
        'email',
        'telephone',
        'matiere',
        'statut',
        'sexe',
        'qualification',
        'specialisation',
        'utilisateur_id',
        'heures_sup'
    ];

    // Relation avec le tenant
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    // Relation avec l'utilisateur
    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class);
    }

    // Relation N-N avec les classes (table pivot : enseignant_classe)
    public function classes()
    {
        return $this->belongsToMany(Classe::class, 'enseignant_classe')
            ->withPivot('matiere')
            ->withTimestamps();
        // ->withPivot('matiere'); // à activer si la table pivot contient une colonne 'matiere'
    }

    // Relation N-N avec les matières (table pivot : enseignant_matiere)
    public function matieres()
    {
        return $this->belongsToMany(Matiere::class, 'enseignant_matiere')
            ->orderBy('matieres.nom')
            ->withTimestamps();
    }
}
