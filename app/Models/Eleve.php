<?php

// app/Models/Eleve.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Eleve extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'matricule', 'nom', 'prenom', 'sexe', 'date_naissance', 'lieu_naissance', 'adresse', 'telephone', 'email', 'photo', 'famille_id', 'classe_id', 'etat_dossier'
    ];

    public function tenant()   { return $this->belongsTo(Tenant::class); }
    public function famille()  { return $this->belongsTo(Famille::class); }
    public function classe()   { return $this->belongsTo(Classe::class); }
    public function classes()  { return $this->hasMany(Classe::class, 'id', 'classe_id'); }

    public function bulletins()    { return $this->hasMany(Bulletin::class); }
    public function absences()     { return $this->hasMany(Absence::class); }
    public function evaluations()  { return $this->hasMany(Evaluation::class); }
    public function factures()     { return $this->hasMany(Facture::class); }
    public function credits()      { return $this->hasMany(StudentCredit::class); }
    public function receipts()     { return $this->hasMany(Receipt::class); }
    public function paymentAllocations() { return $this->hasMany(PaymentAllocation::class); }

    public function getCreditBalanceAttribute(): float
    {
        return (float) $this->credits()
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount ELSE -amount END), 0) as balance")
            ->value('balance');
    }


}
