@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Detail programme</h2>
        <a href="{{ route('programmes.edit', $programme) }}" class="btn btn-warning">Modifier</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <ul class="list-group list-group-flush">
                <li class="list-group-item"><b>Matiere:</b> {{ $programme->matiere }}</li>
                <li class="list-group-item"><b>Niveau:</b> {{ $programme->niveau }}</li>
                <li class="list-group-item"><b>Annee:</b> {{ $programme->annee }}</li>
                <li class="list-group-item"><b>Progression:</b> {{ $programme->progression ?? '-' }}</li>
                <li class="list-group-item"><b>Date debut:</b> {{ $programme->date_debut ?? '-' }}</li>
                <li class="list-group-item"><b>Date fin:</b> {{ $programme->date_fin ?? '-' }}</li>
            </ul>
        </div>
    </div>
</div>
@endsection

