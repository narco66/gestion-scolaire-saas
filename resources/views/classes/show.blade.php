@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Fiche classe</h2>
            <div class="text-muted">#{{ $classe->id }} – {{ $classe->nom }}</div>
        </div>
        <a href="{{ route('classes.edit', $classe) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Niveau :</b> {{ $classe->niveau }}</li>
                        <li class="list-group-item"><b>Effectif :</b> {{ $classe->effectif }}</li>
                        <li class="list-group-item"><b>Professeur principal :</b> {{ $classe->professeurPrincipal?->nom ?? '-' }}</li>
                        <li class="list-group-item"><b>Année scolaire :</b> {{ $classe->annee_scolaire }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Élèves de la classe</h6>
                    <ul class="list-group">
                        @forelse($classe->eleves as $eleve)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ $eleve->nom }} {{ $eleve->prenom }}</span>
                            <a href="{{ route('eleves.show', $eleve) }}" class="btn btn-outline-info btn-sm"><i class="bi bi-eye"></i></a>
                        </li>
                        @empty
                        <li class="list-group-item text-muted">Aucun élève assigné à cette classe.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
