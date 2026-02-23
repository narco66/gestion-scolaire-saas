<?php

// app/Models/Bulletin.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;

class Bulletin extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'eleve_id', 'academic_period_id', 'periode', 'moyenne', 'appreciations', 'signature', 'pdf',
        'bulletin_uid', 'hmac_signature', 'generated_by_id', 'generated_at', 'decision',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $bulletin): void {
            if (! $bulletin->tenant_id) {
                $bulletin->tenant_id = Auth::user()?->tenant_id
                    ?? Eleve::query()->whereKey($bulletin->eleve_id)->value('tenant_id');
            }
        });
    }

    public function tenant()      { return $this->belongsTo(Tenant::class); }
    public function eleve()       { return $this->belongsTo(Eleve::class); }
    public function period()      { return $this->belongsTo(AcademicPeriod::class, 'academic_period_id'); }
    public function generatedBy() { return $this->belongsTo(\App\Models\User::class, 'generated_by_id'); }
}
