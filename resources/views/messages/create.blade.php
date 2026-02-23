@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4">Nouveau message</h2>
    <form method="POST" action="{{ route('messages.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Destinataire *</label>
                <select name="destinataire_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach($utilisateurs as $utilisateur)
                        <option value="{{ $utilisateur->id }}" @if(old('destinataire_id') == $utilisateur->id) selected @endif>{{ $utilisateur->nom ?? $utilisateur->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Objet *</label>
                <input type="text" name="objet" value="{{ old('objet') }}" class="form-control" required>
            </div>
            <div class="col-md-12">
                <label class="form-label fw-semibold">Message *</label>
                <textarea name="contenu" rows="6" class="form-control" required>{{ old('contenu') }}</textarea>
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Envoyer</button>
        </div>
    </form>
</div>
@endsection
