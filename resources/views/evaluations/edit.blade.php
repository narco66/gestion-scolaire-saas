@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Modifier evaluation</h2>
        <a href="{{ route('evaluations.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour a la liste</a>
    </div>
    <form method="POST" action="{{ route('evaluations.update', $evaluation) }}" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Eleve *</label>
                <select name="eleve_id" class="form-select" required>
                    @foreach($eleves as $eleve)
                        <option value="{{ $eleve->id }}" @selected(old('eleve_id', $evaluation->eleve_id) == $eleve->id)>{{ $eleve->nom }} {{ $eleve->prenom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Periode</label>
                <select name="academic_period_id" class="form-select">
                    <option value="">-</option>
                    @foreach($periods as $period)
                        <option value="{{ $period->id }}" @selected(old('academic_period_id', $evaluation->academic_period_id) == $period->id)>{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Matiere *</label>
                <input list="matieres-list" name="matiere" value="{{ old('matiere', $evaluation->matiere) }}" class="form-control" required>
                <datalist id="matieres-list">
                    @foreach($matieres as $matiere)
                        <option value="{{ $matiere->nom }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Type *</label>
                <select name="type" class="form-select" required>
                    <option value="Devoir" @selected(old('type', $evaluation->type) === 'Devoir')>Devoir</option>
                    <option value="Controle" @selected(old('type', $evaluation->type) === 'Controle')>Controle</option>
                    <option value="Examen" @selected(old('type', $evaluation->type) === 'Examen')>Examen</option>
                    <option value="Rattrapage" @selected(old('type', $evaluation->type) === 'Rattrapage')>Rattrapage</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Note *</label>
                <input type="number" step="0.01" name="note" value="{{ old('note', $evaluation->note) }}" class="form-control" min="0" max="20" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Date *</label>
                <input type="date" name="date" value="{{ old('date', $evaluation->date) }}" class="form-control" required>
            </div>
            <div class="col-md-12">
                <label class="form-label fw-semibold">Commentaire</label>
                <textarea name="commentaire" class="form-control">{{ old('commentaire', $evaluation->commentaire) }}</textarea>
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Mettre a jour</button>
        </div>
    </form>
</div>
@endsection
