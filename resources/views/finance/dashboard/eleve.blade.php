@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Situation financiere eleve</h2>
            <div class="text-muted">{{ $eleve->nom }} {{ $eleve->prenom }} | {{ $eleve->matricule }} | {{ $eleve->classe?->nom ?? 'Sans classe' }}</div>
        </div>
        <div class="d-flex gap-2">
            @if($eleve->classe_id)
                <a href="{{ route('finance.classes.show', $eleve->classe_id) }}" class="btn btn-outline-secondary">Retour classe</a>
            @endif
            <a href="{{ route('finance.eleves.export-pdf', $eleve) }}" class="btn btn-danger" target="_blank">
                <i class="bi bi-file-earmark-pdf"></i> Export PDF
            </a>
            <a href="{{ route('payment-reminders.show', $eleve) }}" class="btn btn-outline-warning">
                <i class="bi bi-bell"></i> Relances
            </a>
            <a href="{{ route('eleves.show', $eleve) }}" class="btn btn-outline-secondary">Fiche eleve</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Total attendu</div><div class="fs-5 fw-bold">{{ number_format($summary['expected_amount'], 0, ',', ' ') }} CFA</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Total paye (impute)</div><div class="fs-5 fw-bold text-success">{{ number_format($summary['paid_allocated_amount'], 0, ',', ' ') }} CFA</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Reste a payer</div><div class="fs-5 fw-bold text-danger">{{ number_format($summary['remaining_amount'], 0, ',', ' ') }} CFA</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Credit eleve</div><div class="fs-5 fw-bold text-info">{{ number_format($summary['credit_balance'], 0, ',', ' ') }} CFA</div></div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Dettes par categorie</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Categorie</th>
                                <th>Attendu</th>
                                <th>Paye</th>
                                <th>Reste</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($debts_by_category as $row)
                            <tr>
                                <td>
                                    <div>{{ $row['category_name'] }}</div>
                                    <small class="text-muted">{{ str_replace('_', ' ', $row['kind']) }}</small>
                                </td>
                                <td>{{ number_format($row['expected_amount'], 0, ',', ' ') }}</td>
                                <td class="text-success">{{ number_format($row['paid_allocated_amount'], 0, ',', ' ') }}</td>
                                <td class="text-danger">{{ number_format($row['remaining_amount'], 0, ',', ' ') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Aucune dette</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <strong>Historique des transactions</strong>
                    <a href="{{ route('paiements.create') }}" class="btn btn-sm btn-primary">Nouveau paiement</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Facture</th>
                                <th>Montant</th>
                                <th>Impute</th>
                                <th>Recu</th>
                                <th>Mode</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td>{{ optional($payment->date_paiement)->format('d/m/Y') }}</td>
                                <td>{{ $payment->facture?->numero ?? '-' }}</td>
                                <td>{{ number_format((float) $payment->montant, 0, ',', ' ') }} CFA</td>
                                <td class="text-success">{{ number_format((float) $payment->allocations->sum('amount'), 0, ',', ' ') }} CFA</td>
                                <td>
                                    @if($payment->receipt)
                                        <a href="{{ route('recus.show', $payment->receipt) }}">{{ $payment->receipt->receipt_number }}</a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>{{ $payment->mode }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">Aucun paiement</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
