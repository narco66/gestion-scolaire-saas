@php
    $dateContext = $dateContext ?? ['selected_date' => now()->toDateString(), 'free_count' => 0, 'blocked_count' => 0];
    $selectedDate = \Carbon\Carbon::parse($dateContext['selected_date']);
@endphp

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">{{ $title }}</h2>
            <small class="text-muted">
                @if($selectedTimetable)
                    Planning: {{ $selectedTimetable->name }} · {{ strtoupper($selectedTimetable->status) }}
                @else
                    Aucun planning V2 selectionne
                @endif
            </small>
        </div>
        <div class="d-flex gap-2">
            @if(request()->routeIs('timetable-free-slots.enseignants'))
                <a href="{{ route('timetable-daily.enseignants', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue jour enseignant</a>
            @else
                <a href="{{ route('timetable-daily.salles', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue jour salle</a>
            @endif
        </div>
    </div>

    <form method="GET" class="card border-0 shadow-sm p-3 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Planning</label>
                <select name="timetable_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Auto --</option>
                    @foreach($timetables as $tt)
                        <option value="{{ $tt->id }}" @selected((int)request('timetable_id') === (int)$tt->id)>{{ $tt->name }} ({{ strtoupper($tt->status) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                {!! $filterSlot !!}
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Date reelle</label>
                <input type="date" name="schedule_date" class="form-control" value="{{ request('schedule_date', $dateContext['selected_date']) }}" onchange="this.form.submit()">
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Date</div><div class="fs-6 fw-bold">{{ $selectedDate->translatedFormat('l d/m/Y') }}</div></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Creneaux libres</div><div class="fs-4 fw-bold text-success">{{ $dateContext['free_count'] }}</div></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Creneaux indisponibles</div><div class="fs-4 fw-bold text-danger">{{ $dateContext['blocked_count'] }}</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">{{ $entityLabel ?? '' }}</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Creneau</th>
                        <th>Heure</th>
                        <th>Statut</th>
                        <th>Raisons / details</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($results as $row)
                    <tr>
                        <td>{{ $row['slot']->label }}</td>
                        <td>{{ substr($row['slot']->start_time,0,5) }}-{{ substr($row['slot']->end_time,0,5) }}</td>
                        <td>
                            <span class="badge {{ $row['status'] === 'free' ? 'bg-success' : 'bg-danger' }}">{{ $row['label'] }}</span>
                        </td>
                        <td>
                            @if($row['status'] === 'free')
                                <span class="text-success">Disponible pour planification.</span>
                            @else
                                <ul class="mb-0 ps-3">
                                    @foreach(($row['messages'] ?? []) as $msg)
                                        <li>{{ $msg }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Aucune plage horaire standard configuree.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

