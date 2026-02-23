@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4">{{ isset($permission) ? 'Modifier la permission' : 'Nouvelle permission' }}</h2>
    <form method="POST" action="{{ isset($permission) ? route('permissions.update', $permission) : route('permissions.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        @if(isset($permission)) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Nom *</label>
                <input type="text" name="name" value="{{ old('name', $permission->name ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-7">
                <label class="form-label fw-semibold">Description</label>
                <input type="text" name="description" value="{{ old('description', $permission->description ?? '') }}" class="form-control">
            </div>
            <div class="col-md-12">
                <label class="form-label fw-semibold">Rôles associés</label>
                <select name="roles[]" class="form-select" multiple>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}"
                            @if(isset($permission) && $permission->roles->contains($role)) selected @endif>
                            {{ ucfirst($role->name) }}
                        </option>
                    @endforeach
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

