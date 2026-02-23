<?php

// app/Models/Programme.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Programme extends Model
{
    use HasFactory;
    protected $fillable = [
        'tenant_id', 'matiere', 'niveau', 'annee', 'progression', 'date_debut', 'date_fin'
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
}
