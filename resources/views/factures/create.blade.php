@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">{{ isset($facture) ? 'Modifier la facture' : 'Nouvelle facture' }}</h2>
        <a href="{{ route('factures.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <form method="POST" action="{{ isset($facture) ? route('factures.update', $facture) : route('factures.store') }}" class="card border-0 shadow-sm p-4" enctype="multipart/form-data">
        @csrf
        @if(isset($facture)) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Numéro *</label>
                <input type="text" name="numero" value="{{ old('numero', $facture->numero ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Élève *</label>
                <select name="eleve_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach($eleves as $eleve)
                        <option value="{{ $eleve->id }}" @if(old('eleve_id', $facture->eleve_id ?? '') == $eleve->id) selected @endif>{{ $eleve->nom }} {{ $eleve->prenom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Date émission *</label>
                <input type="date" name="date_emission" value="{{ old('date_emission', $facture->date_emission ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Montant *</label>
                <input type="number" name="montant" value="{{ old('montant', $facture->montant ?? '') }}" class="form-control" min="0" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Statut *</label>
                <select name="statut" class="form-select" required>
                    <option value="impayee" @if(old('statut', $facture->statut ?? '')=='impayee') selected @endif>impayee</option>
                    <option value="payee" @if(old('statut', $facture->statut ?? '')=='payee') selected @endif>payee</option>
                    <option value="partielle" @if(old('statut', $facture->statut ?? '')=='partielle') selected @endif>Partielle</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Description</label>
                <input type="text" name="description" value="{{ old('description', $facture->description ?? '') }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pièce jointe</label>
                <input type="file" name="piece_jointe" class="form-control" accept="application/pdf,image/*">
                @if(isset($facture) && $facture->piece_jointe)
                    <small class="text-success">Fichier déjà joint. <a href="{{ asset($facture->piece_jointe) }}" target="_blank">Voir</a></small>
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


