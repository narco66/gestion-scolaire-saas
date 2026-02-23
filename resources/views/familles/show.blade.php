@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Dossier famille</h2>
            <div class="text-muted">#{{ $famille->id }} – {{ $famille->responsable_1 }}</div>
        </div>
        <a href="{{ route('familles.edit', $famille) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Informations principales</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Responsable principal :</b> {{ $famille->responsable_1 }}</li>
                        <li class="list-group-item"><b>Responsable secondaire :</b> {{ $famille->responsable_2 ?? '-' }}</li>
                        <li class="list-group-item"><b>Téléphone :</b> {{ $famille->telephone }}</li>
                        <li class="list-group-item"><b>Email :</b> {{ $famille->email }}</li>
                        <li class="list-group-item"><b>Adresse :</b> {{ $famille->adresse }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Enfants de la famille</h6>
                    <ul class="list-group">
                        @forelse($famille->eleves as $eleve)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ $eleve->nom }} {{ $eleve->prenom }} <span class="text-muted">({{ $eleve->classe?->nom ?? 'Non assigné' }})</span></span>
                            <a href="{{ route('eleves.show', $eleve) }}" class="btn btn-outline-info btn-sm"><i class="bi bi-eye"></i></a>
                        </li>
                        @empty
                        <li class="list-group-item text-muted">Aucun élève associé à cette famille.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
