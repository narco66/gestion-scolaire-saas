<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'fee_category_id',
        'school_year_id',
        'academic_period_id',
        'classe_id',
        'billing_frequency',
        'amount',
        'version',
        'effective_from',
        'effective_to',
        'is_active',
        'meta',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function feeCategory() { return $this->belongsTo(FeeCategory::class); }
    public function schoolYear() { return $this->belongsTo(SchoolYear::class); }
    public function academicPeriod() { return $this->belongsTo(AcademicPeriod::class); }
    public function classe() { return $this->belongsTo(Classe::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}

