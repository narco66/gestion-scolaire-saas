<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'paiement_id',
        'eleve_id',
        'facture_id',
        'issued_by_user_id',
        'receipt_number',
        'fiscal_year',
        'sequence',
        'issued_at',
        'status',
        'payer_name',
        'payment_mode',
        'payment_reference',
        'amount_paid',
        'allocated_amount',
        'credit_amount',
        'remaining_balance_after',
        'verification_code',
        'hash',
        'pdf_path',
        'snapshot',
        'reversal_receipt_id',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'amount_paid' => 'decimal:2',
        'allocated_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
        'remaining_balance_after' => 'decimal:2',
        'snapshot' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function paiement() { return $this->belongsTo(Paiement::class); }
    public function eleve() { return $this->belongsTo(Eleve::class); }
    public function facture() { return $this->belongsTo(Facture::class); }
    public function issuedBy() { return $this->belongsTo(User::class, 'issued_by_user_id'); }
    public function cancelledBy() { return $this->belongsTo(User::class, 'cancelled_by_user_id'); }
    public function reversalReceipt() { return $this->belongsTo(self::class, 'reversal_receipt_id'); }
    public function creditEntries() { return $this->hasMany(StudentCredit::class); }
}

