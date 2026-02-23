<?php

// app/Models/Evaluation.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;

class Evaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'eleve_id', 'academic_period_id', 'matiere', 'note', 'type', 'date', 'commentaire'
    ];

    protected static function booted(): void
    {
        static::creating(function (self $evaluation): void {
            if (! $evaluation->tenant_id) {
                $evaluation->tenant_id = Auth::user()?->tenant_id
                    ?? Eleve::query()->whereKey($evaluation->eleve_id)->value('tenant_id');
            }
        });
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function eleve()  { return $this->belongsTo(Eleve::class); }
    public function period() { return $this->belongsTo(AcademicPeriod::class, 'academic_period_id'); }
}
