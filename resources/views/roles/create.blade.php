@extends('layouts.app')

@section('title', 'Nouveau rôle')

@section('content')
<div class="container py-4">
    <h2>Créer un nouveau rôle</h2>

    <form method="POST" action="{{ route('roles.store') }}" class="mt-3" autocomplete="off">
        @csrf
        <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Nom du rôle *</label>
            <input type="text" class="form-control" name="name" id="name" value="{{ old('name') }}" required>
            @error('name')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-success">Créer</button>
        <a href="{{ route('roles.index') }}" class="btn btn-secondary">Annuler</a>
    </form>
</div>
@endsection
