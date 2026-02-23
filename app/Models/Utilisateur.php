<?php

// app/Models/Utilisateur.php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Utilisateur extends Authenticatable
{
    use Notifiable, HasFactory;

    protected $fillable = [
        'tenant_id', 'nom', 'email', 'login', 'mot_de_passe', 'role', 'statut', 'mfa_secret'
    ];

    protected $hidden = ['mot_de_passe', 'remember_token', 'mfa_secret'];

    public function tenant()      { return $this->belongsTo(Tenant::class); }
    public function enseignant()  { return $this->hasOne(Enseignant::class); }

    // Relations messagerie
    public function messagesEnvoyes()   { return $this->hasMany(Message::class, 'emetteur_id'); }
    public function messagesRecus()     { return $this->hasMany(Message::class, 'destinataire_id'); }
}
