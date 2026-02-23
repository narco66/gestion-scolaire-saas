@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Modifier l’élève</h2>
        <a href="{{ route('eleves.show', $eleve) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Fiche élève</a>
    </div>
    <form method="POST" action="{{ route('eleves.update', $eleve) }}" class="card border-0 shadow-sm p-4">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nom *</label>
                <input type="text" name="nom" value="{{ old('nom', $eleve->nom) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Prénom *</label>
                <input type="text" name="prenom" value="{{ old('prenom', $eleve->prenom) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Date de naissance *</label>
                <input type="date" name="date_naissance" value="{{ old('date_naissance', $eleve->date_naissance) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Classe</label>
                <select name="classe_id" class="form-select">
                    <option value="">-- Sélectionner --</option>
                    @foreach($classes as $classe)
                        <option value="{{ $classe->id }}" @if(old('classe_id', $eleve->classe_id) == $classe->id) selected @endif>{{ $classe->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Famille *</label>
                <select name="famille_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach($familles as $famille)
                        <option value="{{ $famille->id }}" @if(old('famille_id', $eleve->famille_id) == $famille->id) selected @endif>{{ $famille->responsable_1 }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Adresse</label>
                <input type="text" name="adresse" value="{{ old('adresse', $eleve->adresse) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">État du dossier</label>
                <select name="etat_dossier" class="form-select">
                    <option value="inscrit" @if(old('etat_dossier', $eleve->etat_dossier)=='inscrit') selected @endif>Inscrit</option>
                    <option value="suspendu" @if(old('etat_dossier', $eleve->etat_dossier)=='suspendu') selected @endif>Suspendu</option>
                    <option value="radié" @if(old('etat_dossier', $eleve->etat_dossier)=='radié') selected @endif>Radié</option>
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
