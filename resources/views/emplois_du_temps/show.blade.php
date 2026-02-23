@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche créneau d’emploi du temps</h2>
        <a href="{{ route('emplois-du-temps.edit', $emploi) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Classe :</b> {{ $emploi->classe?->nom }}</li>
                        <li class="list-group-item"><b>Jour :</b> {{ $emploi->jour }}</li>
                        <li class="list-group-item"><b>Heure début :</b> {{ \Carbon\Carbon::parse($emploi->heure_debut)->format('H:i') }}</li>
                        <li class="list-group-item"><b>Heure fin :</b> {{ \Carbon\Carbon::parse($emploi->heure_fin)->format('H:i') }}</li>
                        <li class="list-group-item"><b>Matière :</b> {{ $emploi->matiere }}</li>
                        <li class="list-group-item"><b>Enseignant :</b> {{ $emploi->enseignant?->nom }}</li>
                        <li class="list-group-item"><b>Salle :</b> {{ $emploi->salle?->nom }}</li>
                        <li class="list-group-item"><b>Remarques :</b> {{ $emploi->remarques ?? '-' }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-5 d-flex align-items-center gap-3">
            <button class="btn btn-outline-primary" onclick="window.print();"><i class="bi bi-printer"></i> Imprimer</button>
        </div>
    </div>
</div>
@endsection
