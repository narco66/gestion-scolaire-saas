<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'eleve_id',
        'classe_id',
        'facture_id',
        'school_year_id',
        'academic_period_id',
        'channel',
        'recipient',
        'subject',
        'message',
        'status',
        'sent_at',
        'sent_by_user_id',
        'meta',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'meta' => 'array',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function eleve() { return $this->belongsTo(Eleve::class); }
    public function classe() { return $this->belongsTo(Classe::class); }
    public function facture() { return $this->belongsTo(Facture::class); }
    public function schoolYear() { return $this->belongsTo(SchoolYear::class); }
    public function academicPeriod() { return $this->belongsTo(AcademicPeriod::class); }
    public function sentBy() { return $this->belongsTo(User::class, 'sent_by_user_id'); }
}

