@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Fiche enseignant</h2>
            <div class="text-muted">#{{ $enseignant->id }} - {{ $enseignant->nom }} {{ $enseignant->prenom }}</div>
        </div>
        <a href="{{ route('enseignants.edit', $enseignant) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Email :</b> {{ $enseignant->email ?: '-' }}</li>
                        <li class="list-group-item"><b>Telephone :</b> {{ $enseignant->telephone ?: '-' }}</li>
                        <li class="list-group-item"><b>Qualification :</b> {{ $enseignant->qualification ?: '-' }}</li>
                        <li class="list-group-item"><b>Specialisation :</b> {{ $enseignant->specialisation ?: '-' }}</li>
                        <li class="list-group-item"><b>Heures sup :</b> {{ $enseignant->heures_sup ?? 0 }}</li>
                        <li class="list-group-item">
                            <b>Matiere(s) enseignee(s) :</b>
                            <div class="mt-2 d-flex flex-wrap gap-2">
                                @if($enseignant->matieres->isNotEmpty())
                                    @foreach($enseignant->matieres as $matiere)
                                        <span class="badge rounded-pill text-bg-primary">{{ $matiere->nom }}</span>
                                    @endforeach
                                @elseif(!empty($enseignant->matiere))
                                    <span class="badge rounded-pill text-bg-secondary">{{ $enseignant->matiere }}</span>
                                    <span class="small text-muted">Legacy (pivot non synchronise)</span>
                                @else
                                    <span class="text-muted">Aucune matiere associee.</span>
                                @endif
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Classes enseignees</h6>
                    <ul class="list-group">
                        @forelse($enseignant->classes as $classe)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ $classe->nom }} <span class="text-muted">({{ $classe->niveau }})</span></span>
                            <a href="{{ route('classes.show', $classe) }}" class="btn btn-outline-info btn-sm"><i class="bi bi-eye"></i></a>
                        </li>
                        @empty
                        <li class="list-group-item text-muted">Aucune classe associee.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

