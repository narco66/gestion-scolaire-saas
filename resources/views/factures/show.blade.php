@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche facture</h2>
        <a href="{{ route('factures.edit', $facture) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Numéro :</b> {{ $facture->numero }}</li>
                        <li class="list-group-item"><b>Élève :</b> {{ $facture->eleve?->nom }} {{ $facture->eleve?->prenom }}</li>
                        <li class="list-group-item"><b>Date émission :</b> {{ \Carbon\Carbon::parse($facture->date_emission)->format('d/m/Y') }}</li>
                        <li class="list-group-item"><b>Montant :</b> <span class="badge bg-info">{{ number_format($facture->montant, 0, ',', ' ') }} CFA</span></li>
                        <li class="list-group-item"><b>Statut :</b>
                            <span class="badge bg-{{ $facture->statut === 'payee' ? 'success' : ($facture->statut === 'partielle' ? 'warning' : 'danger') }}">
                                {{ ucfirst($facture->statut) }}
                            </span>
                        </li>
                        <li class="list-group-item"><b>Description :</b> {{ $facture->description ?? '-' }}</li>
                        <li class="list-group-item"><b>Pièce jointe :</b>
                            @if($facture->piece_jointe)
                                <a href="{{ asset($facture->piece_jointe) }}" class="btn btn-outline-info btn-sm" target="_blank"><i class="bi bi-paperclip"></i> Voir</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-6 d-flex align-items-center gap-3">
            <a href="{{ route('factures.imprimer', $facture) }}" class="btn btn-outline-danger" target="_blank"><i class="bi bi-file-earmark-pdf"></i> Exporter PDF</a>
            <button class="btn btn-outline-primary" onclick="window.print();"><i class="bi bi-printer"></i> Imprimer</button>
        </div>
    </div>
</div>
@endsection


