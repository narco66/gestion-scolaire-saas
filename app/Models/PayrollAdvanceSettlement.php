<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollAdvanceSettlement extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'payroll_id', 'salary_advance_id', 'amount'];
    protected $casts = ['amount' => 'decimal:2'];

    public function payroll() { return $this->belongsTo(Payroll::class); }
    public function advance() { return $this->belongsTo(SalaryAdvance::class, 'salary_advance_id'); }
}

