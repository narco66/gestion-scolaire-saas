@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Remplacements (EDT)</h2>
            <small class="text-muted">Gestion des seances remplacees a date reelle</small>
        </div>
        @can('create', \App\Models\TimetableReplacement::class)
            <a href="{{ route('timetable-replacements.create', request()->query()) }}" class="btn btn-primary">Nouveau remplacement</a>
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
                        <th>Date</th><th>Planning</th><th>Seance source</th><th>Remplacement</th><th>Horaire</th><th>Motif</th><th>Statut</th><th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($replacements as $item)
                    <tr>
                        <td>{{ optional($item->replacement_date)->format('d/m/Y') }}</td>
                        <td>{{ $item->timetable?->name ?? '-' }}</td>
                        <td>
                            @php $src = $item->timetableEntry; @endphp
                            @if($src)
                                <div class="fw-semibold">{{ $src->classe?->nom ?? 'Classe' }}</div>
                                <div class="small text-muted">{{ substr($src->start_time,0,5) }}-{{ substr($src->end_time,0,5) }}</div>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <div class="small">Prof: {{ $item->replacementTeacher ? trim($item->replacementTeacher->nom.' '.$item->replacementTeacher->prenom) : 'Source' }}</div>
                            <div class="small">Salle: {{ $item->replacementRoom?->nom ?? 'Source' }}</div>
                            <div class="small">Matiere: {{ $item->replacementSubject?->nom ?? 'Source' }}</div>
                        </td>
                        <td>{{ $item->start_time && $item->end_time ? substr($item->start_time,0,5).' - '.substr($item->end_time,0,5) : 'Source' }}</td>
                        <td>{{ $item->reason ?? '-' }}</td>
                        <td><span class="badge {{ $item->status === 'confirmed' ? 'bg-success' : ($item->status === 'cancelled' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ strtoupper($item->status) }}</span></td>
                        <td class="text-end">
                            @can('update', $item)
                                <a href="{{ route('timetable-replacements.edit', $item) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                                @if($item->status !== 'cancelled')
                                    <form method="POST" action="{{ route('timetable-replacements.cancel', $item) }}" class="d-inline" onsubmit="return confirm('Annuler ce remplacement ?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Aucun remplacement enregistre.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $replacements->links() }}</div>
</div>
@endsection
