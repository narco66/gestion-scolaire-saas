<?php

namespace App\Exports;

use App\Models\Matiere;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MatieresExport implements FromCollection, WithHeadings
{
    public function __construct(private readonly int $tenantId)
    {
    }

    public function collection()
    {
        return Matiere::query()
            ->where('tenant_id', $this->tenantId)
            ->orderBy('nom')
            ->get(['id', 'tenant_id', 'nom', 'code', 'coefficient', 'description', 'created_at', 'updated_at']);
    }

    public function headings(): array
    {
        return ['ID', 'Tenant ID', 'Nom', 'Code', 'Coefficient', 'Description', 'Cree le', 'Mis a jour le'];
    }
}
