<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Export des factures</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { margin: 0 0 10px 0; font-size: 18px; }
        .meta { margin-bottom: 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <h1>Liste des factures</h1>
    <div class="meta">Genere le {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Tenant</th>
                <th>Numero</th>
                <th>Eleve</th>
                <th>Date emission</th>
                <th>Montant</th>
                <th>Statut</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            @forelse($factures as $facture)
                <tr>
                    <td>{{ $facture->id }}</td>
                    <td>{{ $facture->tenant_id }}</td>
                    <td>{{ $facture->numero }}</td>
                    <td>{{ trim(($facture->eleve?->nom ?? '').' '.($facture->eleve?->prenom ?? '')) }}</td>
                    <td>{{ $facture->date_emission ? \Carbon\Carbon::parse($facture->date_emission)->format('d/m/Y') : '-' }}</td>
                    <td>{{ number_format((float) $facture->montant, 0, ',', ' ') }}</td>
                    <td>{{ $facture->statut }}</td>
                    <td>{{ $facture->description }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Aucune facture trouvee.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
