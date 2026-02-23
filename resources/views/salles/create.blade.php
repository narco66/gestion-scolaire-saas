@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">{{ isset($salle) ? 'Modifier la salle' : 'Nouvelle salle' }}</h2>
        <a href="{{ route('salles.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <form method="POST" action="{{ isset($salle) ? route('salles.update', $salle) : route('salles.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        @if(isset($salle)) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nom *</label>
                <input type="text" name="nom" value="{{ old('nom', $salle->nom ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Capacité *</label>
                <input type="number" name="capacite" value="{{ old('capacite', $salle->capacite ?? '') }}" class="form-control" min="1" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Équipements</label>
                <input type="text" name="equipements" value="{{ old('equipements', $salle->equipements ?? '') }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Disponibilité</label>
                <select name="est_disponible" class="form-select">
                    <option value="1" @if(old('est_disponible', $salle->est_disponible ?? 1)=='1') selected @endif>Disponible</option>
                    <option value="0" @if(old('est_disponible', $salle->est_disponible ?? 1)=='0') selected @endif>Occupée</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Description</label>
                <input type="text" name="description" value="{{ old('description', $salle->description ?? '') }}" class="form-control">
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection

