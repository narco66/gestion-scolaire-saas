<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentCredit extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'eleve_id',
        'paiement_id',
        'payment_allocation_id',
        'receipt_id',
        'direction',
        'amount',
        'balance_after',
        'status',
        'fee_category_id',
        'assignment_mode',
        'note',
        'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function eleve() { return $this->belongsTo(Eleve::class); }
    public function paiement() { return $this->belongsTo(Paiement::class); }
    public function paymentAllocation() { return $this->belongsTo(PaymentAllocation::class); }
    public function receipt() { return $this->belongsTo(Receipt::class); }
    public function feeCategory() { return $this->belongsTo(FeeCategory::class); }

    public function scopeForEleve($query, int $eleveId)
    {
        return $query->where('eleve_id', $eleveId);
    }
}

