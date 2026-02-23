<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Etat financier eleve</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 4px 0; }
        h2 { font-size: 13px; margin: 14px 0 6px 0; }
        .muted { color: #666; font-size: 10px; }
        .grid { width: 100%; margin-top: 8px; }
        .grid td { width: 25%; vertical-align: top; }
        .kpi { border: 1px solid #ddd; padding: 6px; margin-right: 6px; }
        .kpi-label { font-size: 10px; color: #666; }
        .kpi-value { font-size: 12px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #ddd; padding: 5px; }
        th { background: #f4f4f4; text-align: left; }
        .text-right { text-align: right; }
        .small { font-size: 10px; }
    </style>
</head>
<body>
    <h1>Etat financier eleve</h1>
    <div class="muted">
        {{ $eleve->nom }} {{ $eleve->prenom }} | Matricule: {{ $eleve->matricule }} | Classe: {{ $eleve->classe?->nom ?? 'Sans classe' }}
    </div>
    <div class="muted">Genere le {{ now()->format('d/m/Y H:i:s') }}</div>

    <table class="grid" style="border: 0; margin-top: 10px;">
        <tr>
            <td style="border:0;">
                <div class="kpi">
                    <div class="kpi-label">Total attendu</div>
                    <div class="kpi-value">{{ number_format((float) $summary['expected_amount'], 0, ',', ' ') }} CFA</div>
                </div>
            </td>
            <td style="border:0;">
                <div class="kpi">
                    <div class="kpi-label">Paye (impute)</div>
                    <div class="kpi-value">{{ number_format((float) $summary['paid_allocated_amount'], 0, ',', ' ') }} CFA</div>
                </div>
            </td>
            <td style="border:0;">
                <div class="kpi">
                    <div class="kpi-label">Reste a payer</div>
                    <div class="kpi-value">{{ number_format((float) $summary['remaining_amount'], 0, ',', ' ') }} CFA</div>
                </div>
            </td>
            <td style="border:0;">
                <div class="kpi">
                    <div class="kpi-label">Credit eleve</div>
                    <div class="kpi-value">{{ number_format((float) $summary['credit_balance'], 0, ',', ' ') }} CFA</div>
                </div>
            </td>
        </tr>
    </table>

    <h2>Dettes par categorie</h2>
    <table>
        <thead>
            <tr>
                <th>Categorie</th>
                <th>Type</th>
                <th class="text-right">Attendu</th>
                <th class="text-right">Paye</th>
                <th class="text-right">Reste</th>
            </tr>
        </thead>
        <tbody>
        @forelse($debts_by_category as $row)
            <tr>
                <td>{{ $row['category_name'] }}</td>
                <td>{{ str_replace('_', ' ', $row['kind']) }}</td>
                <td class="text-right">{{ number_format((float) $row['expected_amount'], 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format((float) $row['paid_allocated_amount'], 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format((float) $row['remaining_amount'], 0, ',', ' ') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Aucune dette.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Historique des transactions</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Facture</th>
                <th class="text-right">Montant</th>
                <th class="text-right">Impute</th>
                <th>Recu</th>
                <th>Mode</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
        @forelse($payments as $payment)
            <tr>
                <td>{{ optional($payment->date_paiement)->format('d/m/Y') }}</td>
                <td>{{ $payment->facture?->numero ?? '-' }}</td>
                <td class="text-right">{{ number_format((float) $payment->montant, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format((float) $payment->allocations->sum('amount'), 0, ',', ' ') }}</td>
                <td>{{ $payment->receipt?->receipt_number ?? '-' }}</td>
                <td>{{ $payment->mode }}</td>
                <td>{{ $payment->cancelled_at ? 'Annule' : ucfirst((string) $payment->statut) }}</td>
            </tr>
        @empty
            <tr><td colspan="7">Aucun paiement.</td></tr>
        @endforelse
        </tbody>
    </table>

    <p class="muted small" style="margin-top: 10px;">
        Document genere depuis le module Finance. Les montants payes affiches sont bases sur les imputations (payment_allocations).
    </p>
</body>
</html>

