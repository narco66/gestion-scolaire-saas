<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimetableEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'timetable_id',
        'day_of_week',
        'start_time',
        'end_time',
        'time_slot_id',
        'classe_id',
        'enseignant_id',
        'salle_id',
        'matiere_id',
        'subject_label',
        'group_label',
        'recurrence_rule',
        'status',
        'notes',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    public function timetable() { return $this->belongsTo(Timetable::class); }
    public function timeSlot() { return $this->belongsTo(TimeSlot::class); }
    public function classe() { return $this->belongsTo(Classe::class); }
    public function enseignant() { return $this->belongsTo(Enseignant::class); }
    public function salle() { return $this->belongsTo(Salle::class); }
    public function matiere() { return $this->belongsTo(Matiere::class); }
    public function replacements() { return $this->hasMany(TimetableReplacement::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function updater() { return $this->belongsTo(User::class, 'updated_by_user_id'); }

    public function scopeForTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeForTimetable($query, int $timetableId)
    {
        return $query->where('timetable_id', $timetableId);
    }
}
