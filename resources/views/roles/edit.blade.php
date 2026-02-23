@extends('layouts.app')

@section('title', 'Modifier le rôle')

@section('content')
<div class="container py-4">
    <h2>Modifier le rôle</h2>

    <form method="POST" action="{{ route('roles.update', $role) }}" class="mt-3" autocomplete="off">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Nom du rôle *</label>
            <input type="text" class="form-control" name="name" id="name" value="{{ old('name', $role->name) }}" required>
            @error('name')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="{{ route('roles.index') }}" class="btn btn-secondary">Annuler</a>
    
    <div class="mb-3">
    <label class="form-label fw-semibold">Permissions associées</label>
    <div class="row">
        @foreach(\Spatie\Permission\Models\Permission::all() as $permission)
            <div class="col-md-4">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" 
                        name="permissions[]" value="{{ $permission->name }}"
                        id="permission_{{ $permission->id }}"
                        {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }}>
                    <label class="form-check-label" for="permission_{{ $permission->id }}">
                        {{ $permission->name }}
                    </label>
                </div>
            </div>
        @endforeach
    </div>
</div>
    
</form>
</div>


@endsection
