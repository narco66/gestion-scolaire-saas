@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche salle</h2>
        <a href="{{ route('salles.edit', $salle) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Nom :</b> {{ $salle->nom }}</li>
                        <li class="list-group-item"><b>Capacité :</b> {{ $salle->capacite }} places</li>
                        <li class="list-group-item"><b>Équipements :</b> {{ $salle->equipements ?? '—' }}</li>
                        <li class="list-group-item"><b>Disponibilité :</b>
                            <span class="badge bg-{{ $salle->est_disponible ? 'success' : 'danger' }}">{{ $salle->est_disponible ? 'Disponible' : 'Occupée' }}</span>
                        </li>
                        <li class="list-group-item"><b>Description :</b> {{ $salle->description ?? '—' }}</li>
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
