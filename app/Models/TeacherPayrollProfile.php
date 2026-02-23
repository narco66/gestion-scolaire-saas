<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherPayrollProfile extends Model
{
    use HasFactory;

    protected $fillable = ['tenant_id', 'enseignant_id', 'base_salary', 'hourly_overtime_rate', 'is_active', 'notes'];
    protected $casts = ['base_salary' => 'decimal:2', 'hourly_overtime_rate' => 'decimal:2', 'is_active' => 'boolean'];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function enseignant() { return $this->belongsTo(Enseignant::class); }
}

