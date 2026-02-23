<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id','enseignant_id','school_year_id','period_year','period_month','number','base_salary','overtime_hours','overtime_amount',
        'bonuses_amount','deductions_amount','advances_deducted_amount','gross_amount','net_amount','paid_amount','remaining_amount',
        'status','pay_date','notes','created_by_user_id','validated_by_user_id','validated_at','cancelled_by_user_id','cancelled_at',
        'cancellation_reason','meta',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'overtime_amount' => 'decimal:2',
        'bonuses_amount' => 'decimal:2',
        'deductions_amount' => 'decimal:2',
        'advances_deducted_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'pay_date' => 'date',
        'validated_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'meta' => 'array',
    ];

    public function enseignant() { return $this->belongsTo(Enseignant::class); }
    public function schoolYear() { return $this->belongsTo(SchoolYear::class); }
    public function payments() { return $this->hasMany(SalaryPayment::class); }
    public function advanceSettlements() { return $this->hasMany(PayrollAdvanceSettlement::class); }
    public function advances() { return $this->belongsToMany(SalaryAdvance::class, 'payroll_advance_settlements')->withPivot('amount')->withTimestamps(); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function validator() { return $this->belongsTo(User::class, 'validated_by_user_id'); }
}

