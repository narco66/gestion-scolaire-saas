<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cashbox extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'code', 'name', 'currency', 'opening_balance', 'current_balance',
        'is_active', 'is_default', 'description',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function movements() { return $this->hasMany(CashMovement::class); }
    public function paiements() { return $this->hasMany(Paiement::class); }
}

