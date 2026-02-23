@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">{{ isset($famille) ? 'Modifier la famille' : 'Nouvelle famille' }}</h2>
        <a href="{{ route('familles.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <form method="POST" action="{{ isset($famille) ? route('familles.update', $famille) : route('familles.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        @if(isset($famille)) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Responsable principal *</label>
                <input type="text" name="responsable_1" value="{{ old('responsable_1', $famille->responsable_1 ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Responsable secondaire</label>
                <input type="text" name="responsable_2" value="{{ old('responsable_2', $famille->responsable_2 ?? '') }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Téléphone</label>
                <input type="text" name="telephone" value="{{ old('telephone', $famille->telephone ?? '') }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" value="{{ old('email', $famille->email ?? '') }}" class="form-control">
            </div>
            <div class="col-md-12">
                <label class="form-label fw-semibold">Adresse</label>
                <input type="text" name="adresse" value="{{ old('adresse', $famille->adresse ?? '') }}" class="form-control">
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection
