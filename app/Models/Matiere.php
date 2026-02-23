<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;

class Matiere extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'nom',
        'code',
        'description',
        'coefficient',
    ];

    /**
     * Relation avec le tenant.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Relation many-to-many avec les enseignants.
     */
    public function enseignants()
    {
        return $this->belongsToMany(Enseignant::class, 'enseignant_matiere')
            ->withTimestamps();
    }

    protected static function booted(): void
    {
        static::creating(function (Matiere $matiere): void {
            if (! $matiere->tenant_id) {
                $matiere->tenant_id = Auth::user()?->tenant_id
                    ?? Tenant::query()->where('actif', true)->value('id')
                    ?? Tenant::query()->value('id');
            }
        });
    }
}
