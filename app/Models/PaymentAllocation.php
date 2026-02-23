<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'paiement_id',
        'facture_id',
        'invoice_item_id',
        'eleve_id',
        'amount',
        'allocation_type',
        'sequence',
        'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function paiement() { return $this->belongsTo(Paiement::class); }
    public function facture() { return $this->belongsTo(Facture::class); }
    public function invoiceItem() { return $this->belongsTo(InvoiceItem::class); }
    public function eleve() { return $this->belongsTo(Eleve::class); }
}

