@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche évaluation</h2>
        <a href="{{ route('evaluations.edit', $evaluation) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Élève :</b> {{ $evaluation->eleve?->nom }} {{ $evaluation->eleve?->prenom }}</li>
                        <li class="list-group-item"><b>Matière :</b> {{ $evaluation->matiere }}</li>
                        <li class="list-group-item"><b>Type :</b> {{ $evaluation->type }}</li>
                        <li class="list-group-item"><b>Note :</b> <span class="badge bg-info">{{ $evaluation->note }}/20</span></li>
                        <li class="list-group-item"><b>Date :</b> {{ $evaluation->date }}</li>
                        <li class="list-group-item"><b>Commentaire :</b> {{ $evaluation->commentaire ?? '-' }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-6 d-flex align-items-center">
            <a href="{{ route('evaluations.export.pdf', $evaluation) }}" class="btn btn-outline-danger me-3"><i class="bi bi-file-earmark-pdf"></i> Exporter PDF</a>
            <button class="btn btn-outline-primary" onclick="window.print();"><i class="bi bi-printer"></i> Imprimer</button>
        </div>
    </div>
</div>
@endsection
