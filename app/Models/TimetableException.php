<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimetableException extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'timetable_id',
        'exception_date',
        'label',
        'type',
        'scope',
        'classe_id',
        'enseignant_id',
        'salle_id',
        'start_time',
        'end_time',
        'blocks_scheduling',
        'status',
        'notes',
    ];

    protected $casts = [
        'exception_date' => 'date',
        'blocks_scheduling' => 'boolean',
    ];

    public function timetable() { return $this->belongsTo(Timetable::class); }
    public function classe() { return $this->belongsTo(Classe::class); }
    public function enseignant() { return $this->belongsTo(Enseignant::class); }
    public function salle() { return $this->belongsTo(Salle::class); }

    public function scopeForTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}

