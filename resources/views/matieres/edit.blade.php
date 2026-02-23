@extends('layouts.app')

@section('title', 'Modifier la matiere')

@section('content')
<div class="container py-4">
    <h2>Modifier la matiere</h2>

    @if(session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-body small text-muted">
            ID: {{ $matiere->id }} | Tenant: {{ $matiere->tenant_id }} | Cree le: {{ optional($matiere->created_at)->format('d/m/Y H:i') }}
        </div>
    </div>

    <form method="POST" action="{{ route('matieres.update', $matiere) }}" class="mt-3" autocomplete="off">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label for="nom" class="form-label fw-semibold">Nom *</label>
            <input type="text" class="form-control" name="nom" id="nom" value="{{ old('nom', $matiere->nom) }}" required>
            @error('nom')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="code" class="form-label">Code</label>
            <input type="text" class="form-control" name="code" id="code" value="{{ old('code', $matiere->code) }}">
            @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="coefficient" class="form-label">Coefficient *</label>
            <input type="number" class="form-control" name="coefficient" id="coefficient" value="{{ old('coefficient', $matiere->coefficient) }}" min="1" max="20" required>
            @error('coefficient')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" name="description" id="description">{{ old('description', $matiere->description) }}</textarea>
            @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="{{ route('matieres.index') }}" class="btn btn-secondary">Annuler</a>
    </form>
</div>
@endsection
