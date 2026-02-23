<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreEnrollment extends Model
{
    protected $fillable = [
        'tenant_id',
        'desired_class_id',
        'student_last_name',
        'student_first_name',
        'gender',
        'birth_date',
        'birth_place',
        'address',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'status',
        'notes',
        'enrolled_eleve_id',
        'validated_at',
        'enrolled_at',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'validated_at' => 'datetime',
        'enrolled_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function desiredClass(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'desired_class_id');
    }

    public function enrolledEleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'enrolled_eleve_id');
    }
}
