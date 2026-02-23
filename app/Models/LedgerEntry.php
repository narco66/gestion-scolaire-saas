<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LedgerEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'entry_date',
        'entry_type',
        'account_code',
        'account_label',
        'debit',
        'credit',
        'reference_type',
        'reference_id',
        'document_number',
        'description',
        'eleve_id',
        'facture_id',
        'paiement_id',
        'receipt_id',
        'created_by',
        'meta',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function eleve() { return $this->belongsTo(Eleve::class); }
    public function facture() { return $this->belongsTo(Facture::class); }
    public function paiement() { return $this->belongsTo(Paiement::class); }
    public function receipt() { return $this->belongsTo(Receipt::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}

