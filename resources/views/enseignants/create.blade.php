@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4"><i class="bi bi-person-badge"></i> Ajouter un enseignant</h2>

    @if($errors->any())
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Merci de corriger les erreurs ci-dessous.</div>
    @endif

    <form action="{{ route('enseignants.store') }}" method="POST" class="card border-0 shadow-sm p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nom <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control @error('nom') is-invalid @enderror" value="{{ old('nom') }}" required>
                @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Prénom</label>
                <input type="text" name="prenom" class="form-control @error('prenom') is-invalid @enderror" value="{{ old('prenom') }}">
                @error('prenom')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Téléphone</label>
                <input type="text" name="telephone" class="form-control @error('telephone') is-invalid @enderror" value="{{ old('telephone') }}">
                @error('telephone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Matière(s) enseignée(s)</label>
                <select name="matieres[]" class="form-select @error('matieres') is-invalid @enderror" multiple>
                    @foreach($matieres as $matiere)
                        <option value="{{ $matiere->id }}" {{ collect(old('matieres'))->contains($matiere->id) ? 'selected' : '' }}>{{ $matiere->nom }}</option>
                    @endforeach
                </select>
                @error('matieres')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Classe(s) attribuée(s)</label>
                <select name="classes[]" class="form-select @error('classes') is-invalid @enderror" multiple>
                    @foreach($classes as $classe)
                        <option value="{{ $classe->id }}" {{ collect(old('classes'))->contains($classe->id) ? 'selected' : '' }}>{{ $classe->nom }}</option>
                    @endforeach
                </select>
                @error('classes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('enseignants.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection
