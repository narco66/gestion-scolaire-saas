<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimetableVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'timetable_id',
        'version_no',
        'event_type',
        'label',
        'snapshot',
        'meta',
        'created_by_user_id',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'meta' => 'array',
    ];

    public function timetable() { return $this->belongsTo(Timetable::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by_user_id'); }

    public function scopeForTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }
}

