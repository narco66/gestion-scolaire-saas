<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryAdvance extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id','enseignant_id','cashbox_id','bank_account_id','number','advance_date','amount','remaining_amount',
        'status','reference','description','created_by_user_id','cancelled_by_user_id','cancelled_at','cancellation_reason','meta',
    ];
    protected $casts = [
        'advance_date' => 'date',
        'amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'meta' => 'array',
    ];

    public function enseignant() { return $this->belongsTo(Enseignant::class); }
    public function cashbox() { return $this->belongsTo(Cashbox::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function settlements() { return $this->hasMany(PayrollAdvanceSettlement::class); }
}

