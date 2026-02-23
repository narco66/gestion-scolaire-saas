@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Emplois du temps V2</h2>
            <small class="text-muted">Planification harmonisee et publication controlee</small>
        </div>
        @can('create', App\Models\Timetable::class)
            <a href="{{ route('timetables.create') }}" class="btn btn-primary">Nouveau planning</a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Annee</th>
                        <th>Periode</th>
                        <th>Semaine</th>
                        <th>Statut</th>
                        <th>Revision</th>
                        <th>Seances</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($timetables as $timetable)
                    <tr>
                        <td>{{ $timetable->id }}</td>
                        <td>{{ $timetable->name }}</td>
                        <td>{{ $timetable->schoolYear?->name ?? '-' }}</td>
                        <td>{{ $timetable->academicPeriod?->name ?? '-' }}</td>
                        <td>{{ strtoupper($timetable->week_pattern) }}</td>
                        <td>
                            <span class="badge {{ $timetable->status === 'published' ? 'bg-success' : ($timetable->status === 'archived' ? 'bg-secondary' : 'bg-warning text-dark') }}">
                                {{ strtoupper($timetable->status) }}
                            </span>
                        </td>
                        <td>
                            @if($timetable->published_revision)
                                <span class="badge text-bg-light border">R{{ $timetable->published_revision }}</span>
                            @else
                                -
                            @endif
                            @if($timetable->basedOn)
                                <div class="small text-muted">Base: #{{ $timetable->basedOn->id }}</div>
                            @endif
                            @if($timetable->supersededBy)
                                <div class="small text-muted">Remplace par: #{{ $timetable->supersededBy->id }}</div>
                            @endif
                        </td>
                        <td>{{ $timetable->entries_count }}</td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="{{ route('timetables.show', $timetable) }}" class="btn btn-sm btn-outline-primary">Ouvrir</a>
                                @can('create', App\Models\Timetable::class)
                                    @if($timetable->status === 'published')
                                        <form method="POST" action="{{ route('timetables.clone-draft', $timetable) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Cloner brouillon</button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Aucun planning V2 cree.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $timetables->links() }}
    </div>
</div>
@endsection
