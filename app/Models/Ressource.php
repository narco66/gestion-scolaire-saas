<?php

// app/Models/Ressource.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ressource extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'tenant_id', 'type', 'nom', 'etat', 'affectation', 'planning'
    ];

    protected $casts = [
        'planning' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
}
