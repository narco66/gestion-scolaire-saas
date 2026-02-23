@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0">Periodes academiques</h2>
        <a href="{{ route('academic-periods.create') }}" class="btn btn-primary">Nouvelle periode</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Periode</th>
                        <th>Annee</th>
                        <th>Type</th>
                        <th>Debut</th>
                        <th>Fin</th>
                        <th>Cloturee</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periods as $period)
                        <tr>
                            <td>{{ $period->name }}</td>
                            <td>{{ $period->schoolYear?->name }}</td>
                            <td>{{ $period->type }}</td>
                            <td>{{ $period->start_date?->format('d/m/Y') }}</td>
                            <td>{{ $period->end_date?->format('d/m/Y') }}</td>
                            <td>{{ $period->is_closed ? 'Oui' : 'Non' }}</td>
                            <td class="d-flex gap-2">
                                <a href="{{ route('academic-periods.edit', $period) }}" class="btn btn-sm btn-outline-warning">Modifier</a>
                                <form method="POST" action="{{ route('academic-periods.destroy', $period) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">Aucune periode academique.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $periods->links() }}</div>
    </div>
</div>
@endsection
