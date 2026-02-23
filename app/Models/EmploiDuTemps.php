<?php

// app/Models/EmploiDuTemps.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EmploiDuTemps extends Model
{
    use HasFactory;
    protected $table = 'emplois_du_temps';
    protected $fillable = [
        'tenant_id',
        'classe_id',
        'enseignant_id',
        'salle_id',
        'jour',
        'heure_debut',
        'heure_fin',
        'creneau',
        'matiere',
        'remarques',
    ];

    public function tenant()      { return $this->belongsTo(Tenant::class); }
    public function classe()      { return $this->belongsTo(Classe::class); }
    public function enseignant()  { return $this->belongsTo(Enseignant::class); }
    public function salle()       { return $this->belongsTo(Salle::class); }
}
