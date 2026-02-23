<?php

// app/Models/Tenant.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tenant extends Model
{
    use HasFactory;
    protected $fillable = ['nom', 'domaine', 'actif'];

    // Relations principales
    public function utilisateurs()   { return $this->hasMany(Utilisateur::class); }
    public function familles()       { return $this->hasMany(Famille::class); }
    public function eleves()         { return $this->hasMany(Eleve::class); }
    public function classes()        { return $this->hasMany(Classe::class); }
    public function enseignants()    { return $this->hasMany(Enseignant::class); }
    public function programmes()     { return $this->hasMany(Programme::class); }
    public function ressources()     { return $this->hasMany(Ressource::class); }
    // etc.
}
