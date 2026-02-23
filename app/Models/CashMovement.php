<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'cashbox_id', 'bank_account_id', 'movement_type', 'source_type', 'source_id',
        'amount', 'currency', 'movement_date', 'reference', 'status', 'description',
        'eleve_id', 'facture_id', 'paiement_id', 'created_by_user_id', 'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'movement_date' => 'date',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function cashbox() { return $this->belongsTo(Cashbox::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function eleve() { return $this->belongsTo(Eleve::class); }
    public function facture() { return $this->belongsTo(Facture::class); }
    public function paiement() { return $this->belongsTo(Paiement::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
}

