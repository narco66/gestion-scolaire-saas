@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche absence</h2>
        <a href="{{ route('absences.edit', $absence) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Élève :</b> {{ $absence->eleve?->nom }} {{ $absence->eleve?->prenom }}</li>
                        <li class="list-group-item"><b>Date :</b> {{ \Carbon\Carbon::parse($absence->date)->format('d/m/Y') }}</li>
                        <li class="list-group-item"><b>Durée :</b> {{ $absence->duree }} jour(s)</li>
                        <li class="list-group-item"><b>Motif :</b> {{ $absence->motif ?? '-' }}</li>
                        <li class="list-group-item"><b>Justifiée :</b> <span class="badge bg-{{ $absence->justifie ? 'success' : 'danger' }}">{{ $absence->justifie ? 'Oui' : 'Non' }}</span></li>
                        <li class="list-group-item">
                            <b>Pièce jointe :</b>
                            @if($absence->piece_jointe)
                                <a href="{{ asset($absence->piece_jointe) }}" target="_blank" class="btn btn-outline-info btn-sm"><i class="bi bi-paperclip"></i> Voir</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-6 d-flex align-items-center gap-3">
            <button class="btn btn-outline-primary" onclick="window.print();"><i class="bi bi-printer"></i> Imprimer</button>
        </div>
    </div>
</div>
@endsection
