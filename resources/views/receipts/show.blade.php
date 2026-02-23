@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Recu {{ $receipt->receipt_number }}</h2>
            <div class="text-muted small">Code verification : {{ $receipt->verification_code }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('recus.index') }}" class="btn btn-outline-secondary">Retour</a>
            <a href="{{ route('recus.imprimer', $receipt) }}" target="_blank" class="btn btn-danger">
                <i class="bi bi-file-earmark-pdf"></i> Reimprimer
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Informations generales</strong></div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Statut :</b> {{ $receipt->status }}</li>
                        <li class="list-group-item"><b>Date emission :</b> {{ optional($receipt->issued_at)->format('d/m/Y H:i:s') }}</li>
                        <li class="list-group-item"><b>Eleve :</b> {{ $receipt->eleve?->nom }} {{ $receipt->eleve?->prenom }}</li>
                        <li class="list-group-item"><b>Classe :</b> {{ $receipt->eleve?->classe?->nom ?? '-' }}</li>
                        <li class="list-group-item"><b>Facture :</b> {{ $receipt->facture?->numero ?? '-' }}</li>
                        <li class="list-group-item"><b>Encaisseur :</b> {{ $receipt->issuedBy?->name ?? '-' }}</li>
                        <li class="list-group-item"><b>Mode :</b> {{ $receipt->payment_mode ?? '-' }}</li>
                        <li class="list-group-item"><b>Reference :</b> {{ $receipt->payment_reference ?? '-' }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Montants</strong></div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Montant paye :</b> {{ number_format((float) $receipt->amount_paid, 0, ',', ' ') }} CFA</li>
                        <li class="list-group-item"><b>Montant impute :</b> {{ number_format((float) $receipt->allocated_amount, 0, ',', ' ') }} CFA</li>
                        <li class="list-group-item"><b>Credit eleve :</b> {{ number_format((float) $receipt->credit_amount, 0, ',', ' ') }} CFA</li>
                        <li class="list-group-item"><b>Reste apres paiement :</b> {{ number_format((float) $receipt->remaining_balance_after, 0, ',', ' ') }} CFA</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white"><strong>Detail d'imputation</strong></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Ligne facture</th>
                        <th>Categorie</th>
                        <th>Montant impute</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($receipt->paiement?->allocations ?? [] as $allocation)
                    <tr>
                        <td>{{ $allocation->id }}</td>
                        <td>{{ $allocation->invoiceItem?->label ?? ('Facture '.$allocation->facture_id) }}</td>
                        <td>{{ $allocation->invoiceItem?->feeCategory?->name ?? '-' }}</td>
                        <td>{{ number_format((float) $allocation->amount, 0, ',', ' ') }} CFA</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Aucune imputation detaillee.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

