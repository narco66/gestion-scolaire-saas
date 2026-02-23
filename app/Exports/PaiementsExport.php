<?php
namespace App\Exports;

use App\Models\Paiement;
use Maatwebsite\Excel\Concerns\FromCollection;
use Illuminate\Support\Facades\Auth;

class PaiementsExport implements FromCollection
{
    protected $tenantId;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
    }

    public function collection()
    {
        return Paiement::where('tenant_id', $this->tenantId)
            ->with('facture')
            ->orderByDesc('date_paiement')
            ->get();
    }
}
