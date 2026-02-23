@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0">Annees scolaires</h2>
        <a href="{{ route('school-years.create') }}" class="btn btn-primary">Nouvelle annee</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nom</th>
                        <th>Debut</th>
                        <th>Fin</th>
                        <th>Active</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schoolYears as $year)
                        <tr>
                            <td>{{ $year->name }}</td>
                            <td>{{ $year->start_date?->format('d/m/Y') }}</td>
                            <td>{{ $year->end_date?->format('d/m/Y') }}</td>
                            <td>{{ $year->is_active ? 'Oui' : 'Non' }}</td>
                            <td class="d-flex gap-2">
                                <a href="{{ route('school-years.edit', $year) }}" class="btn btn-sm btn-outline-warning">Modifier</a>
                                <form method="POST" action="{{ route('school-years.destroy', $year) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">Aucune annee scolaire.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $schoolYears->links() }}</div>
    </div>
</div>
@endsection
