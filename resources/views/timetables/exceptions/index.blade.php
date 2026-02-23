@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Exceptions calendaires (EDT)</h2>
            <small class="text-muted">Jours feries, fermetures, examens, evenements et blocages ponctuels</small>
        </div>
        @can('create', \App\Models\TimetableException::class)
            <a href="{{ route('timetable-exceptions.create', request()->query()) }}" class="btn btn-primary">Nouvelle exception</a>
        @endcan
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

    <form method="GET" class="card border-0 shadow-sm p-3 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Planning</label>
                <select name="timetable_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Tous --</option>
                    @foreach($timetables as $tt)
                        <option value="{{ $tt->id }}" @selected((int)request('timetable_id') === (int)$tt->id)>{{ $tt->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th><th>Libelle</th><th>Type</th><th>Portee</th><th>Planning</th><th>Plage</th><th>Blocage</th><th>Statut</th><th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($exceptions as $item)
                    <tr>
                        <td>{{ optional($item->exception_date)->format('d/m/Y') }}</td>
                        <td>{{ $item->label }}</td>
                        <td>{{ strtoupper($item->type) }}</td>
                        <td>
                            {{ strtoupper($item->scope) }}
                            @if($item->classe) <div class="small text-muted">Classe: {{ $item->classe->nom }}</div> @endif
                            @if($item->enseignant) <div class="small text-muted">Prof: {{ trim($item->enseignant->nom.' '.$item->enseignant->prenom) }}</div> @endif
                            @if($item->salle) <div class="small text-muted">Salle: {{ $item->salle->nom }}</div> @endif
                        </td>
                        <td>{{ $item->timetable?->name ?? 'Global' }}</td>
                        <td>{{ $item->start_time && $item->end_time ? substr($item->start_time,0,5).' - '.substr($item->end_time,0,5) : 'Journee' }}</td>
                        <td><span class="badge {{ $item->blocks_scheduling ? 'bg-danger' : 'bg-secondary' }}">{{ $item->blocks_scheduling ? 'Oui' : 'Non' }}</span></td>
                        <td><span class="badge {{ $item->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ strtoupper($item->status) }}</span></td>
                        <td class="text-end">
                            @can('update', $item)
                                <a href="{{ route('timetable-exceptions.edit', $item) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                                @if($item->status !== 'cancelled')
                                    <form method="POST" action="{{ route('timetable-exceptions.cancel', $item) }}" class="d-inline" onsubmit="return confirm('Annuler cette exception ?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Aucune exception calendaire.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $exceptions->links() }}</div>
</div>
@endsection
