@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Categories de frais</h2>
        @can('create', App\Models\FeeCategory::class)
            <a href="{{ route('fee-categories.create') }}" class="btn btn-primary">Nouvelle categorie</a>
        @endcan
    </div>

    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" class="form-control" name="q" value="{{ $q }}" placeholder="Code ou nom">
        </div>
        <div class="col-md-4">
            <select name="kind" class="form-select">
                <option value="">Tous les types</option>
                <option value="frais_scolaires" @selected($kind === 'frais_scolaires')>Frais scolaires</option>
                <option value="frais_examens" @selected($kind === 'frais_examens')>Frais examens</option>
                <option value="frais_particuliers" @selected($kind === 'frais_particuliers')>Frais particuliers</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a href="{{ route('fee-categories.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Code</th>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Active</th>
                        <th>Tarifs</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feeCategories as $feeCategory)
                        <tr>
                            <td>{{ $feeCategory->id }}</td>
                            <td><span class="badge bg-secondary">{{ $feeCategory->code }}</span></td>
                            <td>{{ $feeCategory->name }}</td>
                            <td>{{ str_replace('_', ' ', $feeCategory->kind) }}</td>
                            <td>{{ $feeCategory->is_active ? 'Oui' : 'Non' }}</td>
                            <td>{{ $feeCategory->schedules_count }}</td>
                            <td class="d-flex gap-1">
                                <a href="{{ route('fee-categories.show', $feeCategory) }}" class="btn btn-sm btn-outline-info">Voir</a>
                                @can('update', $feeCategory)
                                    <a href="{{ route('fee-categories.edit', $feeCategory) }}" class="btn btn-sm btn-outline-warning">Modifier</a>
                                @endcan
                                @can('delete', $feeCategory)
                                    <form method="POST" action="{{ route('fee-categories.destroy', $feeCategory) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Aucune categorie.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <div>{{ $feeCategories->total() }} categorie(s)</div>
            <div>{{ $feeCategories->withQueryString()->links() }}</div>
        </div>
    </div>
</div>
@endsection
