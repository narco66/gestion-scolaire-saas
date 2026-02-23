@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">{{ isset($classe) ? 'Modifier la classe' : 'Nouvelle classe' }}</h2>
        <a href="{{ route('classes.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <form method="POST" action="{{ isset($classe) ? route('classes.update', $classe) : route('classes.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        @if(isset($classe)) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nom *</label>
                <input type="text" name="nom" value="{{ old('nom', $classe->nom ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Niveau *</label>
                <input type="text" name="niveau" value="{{ old('niveau', $classe->niveau ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Année scolaire *</label>
                <input type="text" name="annee_scolaire" value="{{ old('annee_scolaire', $classe->annee_scolaire ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Effectif</label>
                <input type="number" name="effectif" value="{{ old('effectif', $classe->effectif ?? '') }}" class="form-control" min="0">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Professeur principal</label>
                <select name="professeur_principal_id" class="form-select">
                    <option value="">-- Sélectionner --</option>
                    @foreach($enseignants as $enseignant)
                        <option value="{{ $enseignant->id }}" @if(old('professeur_principal_id', $classe->professeur_principal_id ?? null) == $enseignant->id) selected @endif>{{ $enseignant->nom }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection
