@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">{{ isset($utilisateur) ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur' }}</h2>
        <a href="{{ route('utilisateurs.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour a la liste</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $selectedRole = old('role', $utilisateur->role ?? '');
    @endphp

    <form method="POST" action="{{ isset($utilisateur) ? route('utilisateurs.update', $utilisateur) : route('utilisateurs.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        @if(isset($utilisateur)) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nom *</label>
                <input type="text" name="nom" value="{{ old('nom', $utilisateur->nom ?? '') }}" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Email *</label>
                <input type="email" name="email" value="{{ old('email', $utilisateur->email ?? '') }}" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Login *</label>
                <input type="text" name="login" value="{{ old('login', $utilisateur->login ?? '') }}" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Role *</label>
                <select name="role" class="form-select" required>
                    <option value="">Selectionner un role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" @selected($selectedRole === $role->name)>{{ ucfirst($role->name) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">
                    Mot de passe {{ isset($utilisateur) ? '(laisser vide pour conserver)' : '*' }}
                </label>
                <input type="password" name="mot_de_passe" class="form-control" {{ isset($utilisateur) ? '' : 'required' }}>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">
                    Confirmation mot de passe {{ isset($utilisateur) ? '' : '*' }}
                </label>
                <input type="password" name="mot_de_passe_confirmation" class="form-control" {{ isset($utilisateur) ? '' : 'required' }}>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Statut</label>
                <select name="statut" class="form-select">
                    <option value="actif" @selected(old('statut', $utilisateur->statut ?? 'actif') === 'actif')>Actif</option>
                    <option value="inactif" @selected(old('statut', $utilisateur->statut ?? 'actif') === 'inactif')>Inactif</option>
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

