<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'facture_id',
        'fee_category_id',
        'fee_schedule_id',
        'label',
        'quantity',
        'unit_price',
        'amount',
        'discount_amount',
        'allocated_amount',
        'school_year_id',
        'academic_period_id',
        'sort_order',
        'meta',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'allocated_amount' => 'decimal:2',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function facture() { return $this->belongsTo(Facture::class); }
    public function feeCategory() { return $this->belongsTo(FeeCategory::class); }
    public function feeSchedule() { return $this->belongsTo(FeeSchedule::class); }
    public function schoolYear() { return $this->belongsTo(SchoolYear::class); }
    public function academicPeriod() { return $this->belongsTo(AcademicPeriod::class); }
    public function allocations() { return $this->hasMany(PaymentAllocation::class); }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, (float) $this->amount - (float) $this->discount_amount - (float) $this->allocated_amount);
    }
}

