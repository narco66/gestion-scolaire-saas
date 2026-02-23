<?php

namespace App\Exports;

use App\Models\Facture;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class FacturesExport implements FromCollection, WithHeadings
{
    public function __construct(private readonly int $tenantId)
    {
    }

    public function collection()
    {
        return Facture::query()
            ->where('tenant_id', $this->tenantId)
            ->with('eleve')
            ->orderByDesc('date_emission')
            ->get()
            ->map(function (Facture $facture) {
                return [
                    'id' => $facture->id,
                    'tenant_id' => $facture->tenant_id,
                    'numero' => $facture->numero,
                    'eleve' => trim(($facture->eleve?->nom ?? '').' '.($facture->eleve?->prenom ?? '')),
                    'montant' => $facture->montant,
                    'date_emission' => $facture->date_emission,
                    'statut' => $facture->statut,
                    'description' => $facture->description,
                    'created_at' => $facture->created_at,
                    'updated_at' => $facture->updated_at,
                ];
            });
    }

    public function headings(): array
    {
        return ['ID', 'Tenant', 'Numero', 'Eleve', 'Montant', 'Date emission', 'Statut', 'Description', 'Cree le', 'Maj le'];
    }
}

