<?php

// app/Models/Salle.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Salle extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'tenant_id', 'nom', 'capacite', 'type', 'equipements'
    ];

    protected $casts = [
        'equipements' => 'array',
    ];

    public function tenant()        { return $this->belongsTo(Tenant::class); }
    public function emploisDuTemps(){ return $this->hasMany(EmploiDuTemps::class); }
}
