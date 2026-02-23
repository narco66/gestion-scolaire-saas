<?php

// app/Models/Famille.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Famille extends Model
{
    
    use HasFactory;
    protected $fillable = [
        'tenant_id', 'nom', 'responsable_1', 'responsable_2', 'adresse', 'code', 'statut', 'telephone', 'email'
    ];

    public function tenant()  { return $this->belongsTo(Tenant::class); }
    public function eleves()  { return $this->hasMany(Eleve::class); }
}
