<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimetableReplacement extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'timetable_id',
        'timetable_entry_id',
        'replacement_date',
        'replacement_enseignant_id',
        'replacement_salle_id',
        'replacement_matiere_id',
        'start_time',
        'end_time',
        'status',
        'reason',
        'notes',
        'created_by_user_id',
        'approved_by_user_id',
    ];

    protected $casts = [
        'replacement_date' => 'date',
    ];

    public function timetable() { return $this->belongsTo(Timetable::class); }
    public function timetableEntry() { return $this->belongsTo(TimetableEntry::class); }
    public function replacementTeacher() { return $this->belongsTo(Enseignant::class, 'replacement_enseignant_id'); }
    public function replacementRoom() { return $this->belongsTo(Salle::class, 'replacement_salle_id'); }
    public function replacementSubject() { return $this->belongsTo(Matiere::class, 'replacement_matiere_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by_user_id'); }

    public function scopeForTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['planned', 'confirmed']);
    }
}

