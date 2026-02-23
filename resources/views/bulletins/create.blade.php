@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Nouveau bulletin</h2>
        <a href="{{ route('bulletins.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour a la liste</a>
    </div>
    <form method="POST" action="{{ route('bulletins.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Eleve *</label>
                <select name="eleve_id" class="form-select" required>
                    <option value="">Selectionner</option>
                    @foreach($eleves as $eleve)
                        <option value="{{ $eleve->id }}" @selected(old('eleve_id') == $eleve->id)>{{ $eleve->nom }} {{ $eleve->prenom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Periode academique</label>
                <select name="academic_period_id" class="form-select">
                    <option value="">-</option>
                    @foreach($periods as $period)
                        <option value="{{ $period->id }}" @selected(old('academic_period_id') == $period->id)>{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Libelle periode *</label>
                <input type="text" name="periode" value="{{ old('periode') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Moyenne (laisser vide pour auto-calcul)</label>
                <input type="number" step="0.01" name="moyenne" value="{{ old('moyenne') }}" class="form-control" min="0" max="20">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Appreciations</label>
                <input type="text" name="appreciations" value="{{ old('appreciations') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Signature</label>
                <input type="text" name="signature" value="{{ old('signature') }}" class="form-control">
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection
