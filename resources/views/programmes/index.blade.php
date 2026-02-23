@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Programmes</h2>
        <a href="{{ route('programmes.create') }}" class="btn btn-primary">Nouveau programme</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Matiere</th>
                        <th>Niveau</th>
                        <th>Annee</th>
                        <th>Periode</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($programmes as $programme)
                        <tr>
                            <td>{{ $programme->id }}</td>
                            <td>{{ $programme->matiere }}</td>
                            <td>{{ $programme->niveau }}</td>
                            <td>{{ $programme->annee }}</td>
                            <td>{{ $programme->date_debut }} - {{ $programme->date_fin }}</td>
                            <td class="d-flex gap-1">
                                <a href="{{ route('programmes.show', $programme) }}" class="btn btn-sm btn-outline-info">Voir</a>
                                <a href="{{ route('programmes.edit', $programme) }}" class="btn btn-sm btn-outline-warning">Editer</a>
                                <form method="POST" action="{{ route('programmes.destroy', $programme) }}" onsubmit="return confirm('Supprimer ce programme ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">Aucun programme.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center">
            <div>{{ $programmes->total() }} programme(s)</div>
            <div>{{ $programmes->links() }}</div>
        </div>
    </div>
</div>
@endsection

