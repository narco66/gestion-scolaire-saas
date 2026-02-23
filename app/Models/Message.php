<?php

// app/Models/Message.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Message extends Model
{
    
    use HasFactory;
    protected $fillable = [
        'tenant_id', 'emetteur_id', 'destinataire_id', 'date', 'objet', 'contenu', 'type', 'statut'
    ];

    // Compatibilite legacy: certaines vues/anciens ecrans lisent encore $message->lu (bool)
    public function getLuAttribute(): bool
    {
        return (string) $this->statut === 'lu';
    }

    public function tenant()        { return $this->belongsTo(Tenant::class); }
    public function emetteur()      { return $this->belongsTo(Utilisateur::class, 'emetteur_id'); }
    public function destinataire()  { return $this->belongsTo(Utilisateur::class, 'destinataire_id'); }
}
