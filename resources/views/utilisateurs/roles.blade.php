@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4">Gestion des rôles – {{ $utilisateur->name }}</h2>
    <form method="POST" action="{{ route('utilisateurs.roles.update', $utilisateur) }}" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label fw-semibold">Rôles attribués</label>
            <select name="roles[]" class="form-select" multiple required>
                @foreach($roles as $role)
                    <option value="{{ $role->name }}"
                        @if(in_array($role->name, old('roles', $utilisateur->roles->pluck('name')->toArray())))
                            selected
                        @endif
                    >{{ ucfirst($role->name) }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('utilisateurs.index') }}" class="btn btn-outline-secondary">Retour</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Mettre à jour</button>
        </div>
    </form>
</div>
@endsection
