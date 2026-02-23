<?php

// app/Models/Classe.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Classe extends Model
{
    use HasFactory;
    protected $fillable = [
        'tenant_id', 'nom', 'niveau', 'effectif', 'professeur_principal_id', 'annee_scolaire'
    ];

    public function tenant()  { return $this->belongsTo(Tenant::class); }
    public function eleves()  { return $this->hasMany(Eleve::class); }
    public function professeurPrincipal() { return $this->belongsTo(Enseignant::class, 'professeur_principal_id'); }
    public function emploisDuTemps()      { return $this->hasMany(EmploiDuTemps::class); }

    // Pivot n-n : classes/enseignants (autres matières)
    public function enseignants() {
        return $this->belongsToMany(Enseignant::class, 'enseignant_classe')
                    ->withPivot('matiere')->withTimestamps();
    }
}
