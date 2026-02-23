<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'scope',
        'start_date',
        'end_date',
        'status',
        'allow_admin_override',
        'school_year_id',
        'academic_period_id',
        'notes',
        'created_by_user_id',
        'closed_by_user_id',
        'closed_at',
        'closure_reason',
        'reopened_by_user_id',
        'reopened_at',
        'reopen_reason',
        'meta',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'allow_admin_override' => 'boolean',
        'closed_at' => 'datetime',
        'reopened_at' => 'datetime',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function schoolYear() { return $this->belongsTo(SchoolYear::class); }
    public function academicPeriod() { return $this->belongsTo(AcademicPeriod::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function closedBy() { return $this->belongsTo(User::class, 'closed_by_user_id'); }
    public function reopenedBy() { return $this->belongsTo(User::class, 'reopened_by_user_id'); }
}

