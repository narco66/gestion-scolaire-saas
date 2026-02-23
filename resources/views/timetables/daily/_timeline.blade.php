@php
    $entityLabel = $entityLabel ?? null;
    $dateContext = $dateContext ?? ['selected_date' => now()->toDateString(), 'selected_day_of_week' => null, 'exceptions_count' => 0, 'replacements_count' => 0];
    $selectedDate = !empty($dateContext['selected_date']) ? \Carbon\Carbon::parse($dateContext['selected_date']) : null;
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
            <a href="{{ route('timetable-daily.classes', request()->query()) }}" class="btn btn-sm {{ request()->routeIs('timetable-daily.classes') ? 'btn-primary' : 'btn-outline-primary' }}">Classe</a>
            <a href="{{ route('timetable-daily.salles', request()->query()) }}" class="btn btn-sm {{ request()->routeIs('timetable-daily.salles') ? 'btn-primary' : 'btn-outline-primary' }}">Salle</a>
            <a href="{{ route('timetable-daily.enseignants', request()->query()) }}" class="btn btn-sm {{ request()->routeIs('timetable-daily.enseignants') ? 'btn-primary' : 'btn-outline-primary' }}">Enseignant</a>
            @if(request()->routeIs('timetable-daily.classes'))
                <a href="{{ route('timetable-grids.classes', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue semaine</a>
            @elseif(request()->routeIs('timetable-daily.salles'))
                <a href="{{ route('timetable-grids.salles', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue semaine</a>
            @else
                <a href="{{ route('timetable-grids.enseignants', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue semaine</a>
            @endif
            @php
                $dailyScope = request()->routeIs('timetable-daily.classes') ? 'classes' : (request()->routeIs('timetable-daily.salles') ? 'salles' : 'enseignants');
            @endphp
            <a href="{{ route('timetable-exports.daily', array_merge(request()->query(), ['scope' => $dailyScope, 'format' => 'pdf'])) }}" class="btn btn-sm btn-outline-dark">PDF</a>
            <a href="{{ route('timetable-exports.daily', array_merge(request()->query(), ['scope' => $dailyScope, 'format' => 'xlsx'])) }}" class="btn btn-sm btn-outline-dark">Excel</a>
            @if(request()->routeIs('timetable-daily.enseignants'))
                <a href="{{ route('timetable-free-slots.enseignants', request()->query()) }}" class="btn btn-sm btn-outline-success">Creneaux libres</a>
            @elseif(request()->routeIs('timetable-daily.salles'))
                <a href="{{ route('timetable-free-slots.salles', request()->query()) }}" class="btn btn-sm btn-outline-success">Creneaux libres</a>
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
                <label class="form-label fw-semibold">Date reelle *</label>
                <input type="date" name="schedule_date" class="form-control" value="{{ request('schedule_date', $dateContext['selected_date'] ?? now()->toDateString()) }}" onchange="this.form.submit()">
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Jour</div><div class="fs-6 fw-bold">{{ $selectedDate ? $selectedDate->translatedFormat('l d/m/Y') : '-' }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Sessions (hebdo ref.)</div><div class="fs-4 fw-bold">{{ $stats['sessions'] }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Exceptions (jour)</div><div class="fs-4 fw-bold">{{ $dateContext['exceptions_count'] ?? 0 }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Remplacements (jour)</div><div class="fs-4 fw-bold">{{ $dateContext['replacements_count'] ?? 0 }}</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">{{ $entityLabel }}</span>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">Imprimer</button>
        </div>
        <div class="card-body">
            @forelse($dailyRows as $row)
                <div class="border rounded mb-3">
                    <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $row['slot']->label }}</div>
                            <div class="small text-muted">{{ substr($row['slot']->start_time,0,5) }}-{{ substr($row['slot']->end_time,0,5) }}</div>
                        </div>
                        <span class="badge {{ count($row['cells']) ? 'bg-primary' : 'bg-secondary' }}">{{ count($row['cells']) ? count($row['cells']).' element(s)' : 'Libre' }}</span>
                    </div>
                    <div class="p-3">
                        @forelse($row['cells'] as $cell)
                            <div class="border rounded p-2 mb-2 {{ !empty($cell['is_exception_notice']) ? 'border-danger-subtle bg-danger-subtle' : 'bg-white' }}">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ $cell['subject'] }}</div>
                                        <div class="small text-muted">{{ $cell['start'] }} - {{ $cell['end'] }}</div>
                                    </div>
                                    <div class="text-end">
                                        @if(!empty($cell['is_exception_notice']))
                                            <span class="badge bg-danger">EXCEPTION</span>
                                        @else
                                            <span class="badge {{ ($cell['legacy'] ?? false) ? 'bg-secondary' : (($cell['status'] ?? '') === 'published' ? 'bg-success' : 'bg-warning text-dark') }}">
                                                {{ ($cell['legacy'] ?? false) ? 'LEGACY' : strtoupper($cell['status'] ?? 'DRAFT') }}
                                            </span>
                                        @endif
                                        @if(!empty($cell['is_replacement']))<span class="badge bg-info text-dark">REMPLACEMENT</span>@endif
                                        @foreach(($cell['tags'] ?? []) as $tag)
                                            @if(($tag['type'] ?? null) === 'exception')
                                                <span class="badge {{ !empty($tag['blocks']) ? 'bg-danger' : 'bg-secondary' }}" title="{{ $tag['label'] }}">{{ !empty($tag['blocks']) ? 'BLOQUE' : 'INFO' }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                                <div class="small mt-2">
                                    @if(!empty($cell['classe']))<div>Classe: {{ $cell['classe'] }}</div>@endif
                                    @if(!empty($cell['enseignant']))<div>Prof: {{ $cell['enseignant'] }}</div>@endif
                                    @if(!empty($cell['salle']))<div>Salle: {{ $cell['salle'] }}</div>@endif
                                    @if(!empty($cell['replacement_reason']))<div class="text-info-emphasis">Motif remplacement: {{ $cell['replacement_reason'] }}</div>@endif
                                </div>
                            </div>
                        @empty
                            <div class="text-muted small">Aucune seance / exception sur ce creneau.</div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="text-muted">Aucun creneau configure.</div>
            @endforelse
        </div>
    </div>
</div>
