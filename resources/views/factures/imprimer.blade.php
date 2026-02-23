<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Facture {{ $facture->numero }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background: #f5f5f5; width: 35%; }
        .badge { padding: 2px 6px; border: 1px solid #999; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Facture {{ $facture->numero ?? ('#'.$facture->id) }}</h1>
    <div>Genere le {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <tr><th>ID</th><td>{{ $facture->id }}</td></tr>
        <tr><th>Tenant ID</th><td>{{ $facture->tenant_id }}</td></tr>
        <tr><th>Eleve</th><td>{{ trim(($facture->eleve?->nom ?? '').' '.($facture->eleve?->prenom ?? '')) ?: '-' }}</td></tr>
        <tr><th>Date emission</th><td>{{ $facture->date_emission ? \Carbon\Carbon::parse($facture->date_emission)->format('d/m/Y') : '-' }}</td></tr>
        <tr><th>Montant</th><td>{{ number_format((float) $facture->montant, 0, ',', ' ') }} CFA</td></tr>
        <tr><th>Statut</th><td>{{ ucfirst((string) $facture->statut) }}</td></tr>
        <tr><th>Description</th><td>{{ $facture->description ?: '-' }}</td></tr>
        <tr><th>Cree le</th><td>{{ optional($facture->created_at)->format('d/m/Y H:i') }}</td></tr>
        <tr><th>Mis a jour le</th><td>{{ optional($facture->updated_at)->format('d/m/Y H:i') }}</td></tr>
    </table>

    @if($facture->relationLoaded('paiements') && $facture->paiements->count())
        <h2 style="margin-top:16px; font-size:14px;">Paiements lies</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Montant</th>
                    <th>Mode</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach($facture->paiements as $paiement)
                    <tr>
                        <td>{{ $paiement->id }}</td>
                        <td>{{ $paiement->date_paiement ? \Carbon\Carbon::parse($paiement->date_paiement)->format('d/m/Y') : '-' }}</td>
                        <td>{{ number_format((float) $paiement->montant, 0, ',', ' ') }}</td>
                        <td>{{ $paiement->mode }}</td>
                        <td>{{ $paiement->statut }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
