<?php

// app/Models/EnseignantClasse.php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EnseignantClasse extends Pivot
{
    
    use HasFactory;
    protected $table = 'enseignant_classe';

    protected $fillable = [
        'tenant_id', 'enseignant_id', 'classe_id', 'matiere'
    ];
}
