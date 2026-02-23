<?php

// app/Models/Facture.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;

class Facture extends Model
{
    
    use HasFactory;

    protected $fillable = [
        'numero', 'tenant_id', 'eleve_id', 'school_year_id', 'academic_period_id', 'montant', 'date_emission', 'statut', 'description', 'echeance', 'remise'
    ];

    protected static function booted(): void
    {
        static::creating(function (self $facture): void {
            if (! $facture->tenant_id) {
                $facture->tenant_id = Auth::user()?->tenant_id
                    ?? Eleve::query()->whereKey($facture->eleve_id)->value('tenant_id');
            }
        });
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function eleve()  { return $this->belongsTo(Eleve::class); }
    public function paiements() { return $this->hasMany(Paiement::class); }
    public function schoolYear() { return $this->belongsTo(SchoolYear::class); }
    public function academicPeriod() { return $this->belongsTo(AcademicPeriod::class); }
    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function allocations() { return $this->hasMany(PaymentAllocation::class); }
    public function cashMovements() { return $this->hasMany(CashMovement::class); }

    public function getAllocatedAmountAttribute(): float
    {
        return (float) $this->allocations()->sum('amount');
    }

    public function getExpectedAmountAttribute(): float
    {
        $itemTotal = (float) $this->items()->sum('amount');
        if ($itemTotal > 0) {
            $discount = (float) $this->items()->sum('discount_amount');
            return max(0, $itemTotal - $discount);
        }

        return max(0, (float) $this->montant - (float) $this->remise);
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, $this->expected_amount - $this->allocated_amount);
    }
}
