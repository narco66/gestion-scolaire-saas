@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="fw-bold mb-3">Verification de recu</h2>

            @if($receipt)
                <div class="alert alert-success">
                    Recu valide trouve : <strong>{{ $receipt->receipt_number }}</strong>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><b>Statut :</b> {{ $receipt->status }}</li>
                    <li class="list-group-item"><b>Date :</b> {{ optional($receipt->issued_at)->format('d/m/Y H:i:s') }}</li>
                    <li class="list-group-item"><b>Eleve :</b> {{ $receipt->eleve?->nom }} {{ $receipt->eleve?->prenom }}</li>
                    <li class="list-group-item"><b>Classe :</b> {{ $receipt->eleve?->classe?->nom ?? '-' }}</li>
                    <li class="list-group-item"><b>Montant :</b> {{ number_format((float) $receipt->amount_paid, 0, ',', ' ') }} CFA</li>
                    <li class="list-group-item"><b>Reference paiement :</b> {{ $receipt->payment_reference ?? '-' }}</li>
                </ul>
            @else
                <div class="alert alert-danger mb-0">
                    Aucun recu correspondant au code <strong>{{ $code }}</strong>.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

