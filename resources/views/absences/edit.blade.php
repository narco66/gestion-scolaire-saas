@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">{{ isset($absence) ? 'Modifier l’absence' : 'Nouvelle absence' }}</h2>
        <a href="{{ route('absences.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <form method="POST" action="{{ isset($absence) ? route('absences.update', $absence) : route('absences.store') }}" class="card border-0 shadow-sm p-4" enctype="multipart/form-data">
        @csrf
        @if(isset($absence)) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Élève *</label>
                <select name="eleve_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach($eleves as $eleve)
                        <option value="{{ $eleve->id }}" @if(old('eleve_id', $absence->eleve_id ?? '') == $eleve->id) selected @endif>{{ $eleve->nom }} {{ $eleve->prenom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Date *</label>
                <input type="date" name="date" value="{{ old('date', $absence->date ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Durée (jours) *</label>
                <input type="number" name="duree" value="{{ old('duree', $absence->duree ?? 1) }}" class="form-control" min="1" required>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Motif</label>
                <input type="text" name="motif" value="{{ old('motif', $absence->motif ?? '') }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Justifiée</label>
                <select name="justifie" class="form-select">
                    <option value="0" @if(old('justifie', $absence->justifie ?? 0)=='0') selected @endif>Non</option>
                    <option value="1" @if(old('justifie', $absence->justifie ?? 0)=='1') selected @endif>Oui</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pièce jointe</label>
                <input type="file" name="piece_jointe" class="form-control" accept="application/pdf,image/*">
                @if(isset($absence) && $absence->piece_jointe)
                    <small class="text-success">Fichier déjà joint. <a href="{{ asset($absence->piece_jointe) }}" target="_blank">Voir</a></small>
                @endif
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection
