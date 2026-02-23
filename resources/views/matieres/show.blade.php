@extends('layouts.app')

@section('title', 'Detail de la matiere')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Detail de la matiere</h2>
        <a href="{{ route('matieres.index') }}" class="btn btn-secondary">Retour a la liste</a>
    </div>

    @if(session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <table class="table table-sm align-middle mb-0">
                <tbody>
                    <tr><th style="width: 220px;">ID</th><td>{{ $matiere->id }}</td></tr>
                    <tr><th>Tenant ID</th><td>{{ $matiere->tenant_id }}</td></tr>
                    <tr><th>Nom</th><td>{{ $matiere->nom }}</td></tr>
                    <tr><th>Code</th><td>{{ $matiere->code ?: '-' }}</td></tr>
                    <tr><th>Coefficient</th><td>{{ $matiere->coefficient }}</td></tr>
                    <tr><th>Description</th><td>{{ $matiere->description ?: '-' }}</td></tr>
                    <tr><th>Cree le</th><td>{{ optional($matiere->created_at)->format('d/m/Y H:i:s') }}</td></tr>
                    <tr><th>Mis a jour le</th><td>{{ optional($matiere->updated_at)->format('d/m/Y H:i:s') }}</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            @can('update', $matiere)
                <a href="{{ route('matieres.edit', $matiere) }}" class="btn btn-primary">Modifier</a>
            @endcan
            @can('delete', $matiere)
                <form action="{{ route('matieres.destroy', $matiere) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirmer la suppression de cette matiere ?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger">Supprimer</button>
                </form>
            @endcan
        </div>
    </div>
</div>
@endsection
