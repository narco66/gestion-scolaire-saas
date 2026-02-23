<?php

// app/Models/Absence.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;

class Absence extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id', 'eleve_id', 'date', 'motif', 'duree', 'justifie', 'piece_jointe'
    ];

    protected static function booted(): void
    {
        static::creating(function (self $absence): void {
            if (! $absence->tenant_id) {
                $absence->tenant_id = Auth::user()?->tenant_id
                    ?? Eleve::query()->whereKey($absence->eleve_id)->value('tenant_id');
            }
        });
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function eleve()  { return $this->belongsTo(Eleve::class); }
}
