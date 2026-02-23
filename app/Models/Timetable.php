<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Timetable extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'school_year_id',
        'academic_period_id',
        'based_on_timetable_id',
        'week_pattern',
        'status',
        'use_time_slots',
        'notes',
        'created_by_user_id',
        'published_by_user_id',
        'superseded_by_timetable_id',
        'published_at',
        'published_revision',
    ];

    protected $casts = [
        'use_time_slots' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function schoolYear() { return $this->belongsTo(SchoolYear::class); }
    public function academicPeriod() { return $this->belongsTo(AcademicPeriod::class); }
    public function basedOn() { return $this->belongsTo(Timetable::class, 'based_on_timetable_id'); }
    public function supersededBy() { return $this->belongsTo(Timetable::class, 'superseded_by_timetable_id'); }
    public function derivedDrafts() { return $this->hasMany(Timetable::class, 'based_on_timetable_id'); }
    public function supersededTimetables() { return $this->hasMany(Timetable::class, 'superseded_by_timetable_id'); }
    public function entries() { return $this->hasMany(TimetableEntry::class); }
    public function exceptions() { return $this->hasMany(TimetableException::class); }
    public function replacements() { return $this->hasMany(TimetableReplacement::class); }
    public function versions() { return $this->hasMany(TimetableVersion::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function publisher() { return $this->belongsTo(User::class, 'published_by_user_id'); }

    public function scopeForTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
