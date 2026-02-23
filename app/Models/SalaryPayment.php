<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id','payroll_id','enseignant_id','cashbox_id','bank_account_id','number','payment_date','amount','mode','reference',
        'status','notes','created_by_user_id','cancelled_by_user_id','cancelled_at','cancellation_reason','meta',
    ];
    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'meta' => 'array',
    ];

    public function payroll() { return $this->belongsTo(Payroll::class); }
    public function enseignant() { return $this->belongsTo(Enseignant::class); }
    public function cashbox() { return $this->belongsTo(Cashbox::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
}

