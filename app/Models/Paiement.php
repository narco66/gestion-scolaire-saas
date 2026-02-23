<?php

// app/Models/Paiement.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Paiement extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'facture_id',
        'received_by_user_id',
        'cashbox_id',
        'bank_account_id',
        'montant',
        'payer_name',
        'date_paiement',
        'mode',
        'transaction_reference',
        'statut',
        'notes',
        'support_path',
        'receipt_generated_at',
        'reversal_payment_id',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_paiement' => 'date',
        'receipt_generated_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function tenant()    { return $this->belongsTo(Tenant::class); }
    public function facture()   { return $this->belongsTo(Facture::class); }
    public function allocations() { return $this->hasMany(PaymentAllocation::class); }
    public function receipt() { return $this->hasOne(Receipt::class); }
    public function receivedBy() { return $this->belongsTo(User::class, 'received_by_user_id'); }
    public function cashbox() { return $this->belongsTo(Cashbox::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function cancelledBy() { return $this->belongsTo(User::class, 'cancelled_by_user_id'); }
    public function reversalPayment() { return $this->belongsTo(self::class, 'reversal_payment_id'); }
    public function reversals() { return $this->hasMany(self::class, 'reversal_payment_id'); }
    public function creditEntries() { return $this->hasMany(StudentCredit::class); }
    public function cashMovements() { return $this->hasMany(CashMovement::class); }

    public function getEleveAttribute()
    {
        return $this->facture?->eleve;
    }
}
