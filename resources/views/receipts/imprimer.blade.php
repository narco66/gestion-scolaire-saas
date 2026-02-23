<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Recu {{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        .header { margin-bottom: 12px; }
        .title { font-size: 18px; font-weight: bold; }
        .muted { color: #666; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px; }
        th { background: #f5f5f5; text-align: left; }
        .totals { margin-top: 12px; width: 45%; margin-left: auto; }
        .totals td { border: 1px solid #ddd; }
        .text-right { text-align: right; }
        .badge { padding: 2px 6px; border: 1px solid #999; display: inline-block; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Recu de paiement {{ $receipt->receipt_number }}</div>
        <div class="muted">Code verification: {{ $receipt->verification_code }}</div>
        <div class="muted">Date/heure: {{ optional($receipt->issued_at)->format('d/m/Y H:i:s') }}</div>
    </div>

    <table>
        <tr>
            <th>Eleve</th>
            <td>{{ $receipt->eleve?->nom }} {{ $receipt->eleve?->prenom }}</td>
            <th>Classe</th>
            <td>{{ $receipt->eleve?->classe?->nom ?? '-' }}</td>
        </tr>
        <tr>
            <th>Payeur</th>
            <td>{{ $receipt->payer_name ?? '-' }}</td>
            <th>Encaisseur</th>
            <td>{{ $receipt->issuedBy?->name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Mode</th>
            <td>{{ $receipt->payment_mode ?? '-' }}</td>
            <th>Reference</th>
            <td>{{ $receipt->payment_reference ?? '-' }}</td>
        </tr>
        <tr>
            <th>Facture</th>
            <td>{{ $receipt->facture?->numero ?? '-' }}</td>
            <th>Statut</th>
            <td><span class="badge">{{ $receipt->status }}</span></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Imputation</th>
                <th>Categorie</th>
                <th class="text-right">Montant</th>
            </tr>
        </thead>
        <tbody>
        @forelse($receipt->paiement?->allocations ?? [] as $allocation)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $allocation->invoiceItem?->label ?? ('Facture '.$allocation->facture_id) }}</td>
                <td>{{ $allocation->invoiceItem?->feeCategory?->name ?? '-' }}</td>
                <td class="text-right">{{ number_format((float) $allocation->amount, 0, ',', ' ') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4">Aucune imputation detaillee.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr><th>Montant paye</th><td class="text-right">{{ number_format((float) $receipt->amount_paid, 0, ',', ' ') }} CFA</td></tr>
        <tr><th>Montant impute</th><td class="text-right">{{ number_format((float) $receipt->allocated_amount, 0, ',', ' ') }} CFA</td></tr>
        <tr><th>Credit eleve</th><td class="text-right">{{ number_format((float) $receipt->credit_amount, 0, ',', ' ') }} CFA</td></tr>
        <tr><th>Reste apres paiement</th><td class="text-right">{{ number_format((float) $receipt->remaining_balance_after, 0, ',', ' ') }} CFA</td></tr>
    </table>

    <p class="muted" style="margin-top: 16px;">
        Empreinte: {{ $receipt->hash }}
    </p>
</body>
</html>

