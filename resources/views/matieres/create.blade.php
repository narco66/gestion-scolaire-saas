@extends('layouts.app')

@section('title', 'Nouvelle matiere')

@section('content')
<div class="container py-4">
    <h2>Creer une nouvelle matiere</h2>

    @if(session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('matieres.store') }}" class="mt-3" autocomplete="off">
        @csrf
        <div class="mb-3">
            <label for="nom" class="form-label fw-semibold">Nom *</label>
            <input type="text" class="form-control" name="nom" id="nom" value="{{ old('nom') }}" required>
            @error('nom')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="code" class="form-label">Code</label>
            <input type="text" class="form-control" name="code" id="code" value="{{ old('code') }}">
            @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="coefficient" class="form-label">Coefficient *</label>
            <input type="number" class="form-control" name="coefficient" id="coefficient" value="{{ old('coefficient', 1) }}" min="1" max="20" required>
            @error('coefficient')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" name="description" id="description">{{ old('description') }}</textarea>
            @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-success">Creer</button>
        <a href="{{ route('matieres.index') }}" class="btn btn-secondary">Annuler</a>
    </form>
</div>
@endsection
