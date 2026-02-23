@php
    $entityLabel = $entityLabel ?? null;
    $dateContext = $dateContext ?? ['selected_date' => null, 'selected_day_of_week' => null, 'exceptions_count' => 0, 'replacements_count' => 0];
@endphp

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">{{ $title }}</h2>
            <small class="text-muted">
                @if($selectedTimetable)
                    Planning: {{ $selectedTimetable->name }} · {{ strtoupper($selectedTimetable->status) }}
                @else
                    Aucun planning V2 selectionne (fallback lecture legacy si disponible)
                @endif
            </small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('timetable-grids.classes', request()->query()) }}" class="btn btn-sm {{ request()->routeIs('timetable-grids.classes') ? 'btn-primary' : 'btn-outline-primary' }}">Classe</a>
            <a href="{{ route('timetable-grids.salles', request()->query()) }}" class="btn btn-sm {{ request()->routeIs('timetable-grids.salles') ? 'btn-primary' : 'btn-outline-primary' }}">Salle</a>
            <a href="{{ route('timetable-grids.enseignants', request()->query()) }}" class="btn btn-sm {{ request()->routeIs('timetable-grids.enseignants') ? 'btn-primary' : 'btn-outline-primary' }}">Enseignant</a>
            @if(request()->routeIs('timetable-grids.classes'))
                <a href="{{ route('timetable-daily.classes', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue jour</a>
            @elseif(request()->routeIs('timetable-grids.salles'))
                <a href="{{ route('timetable-daily.salles', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue jour</a>
            @elseif(request()->routeIs('timetable-grids.enseignants'))
                <a href="{{ route('timetable-daily.enseignants', request()->query()) }}" class="btn btn-sm btn-outline-secondary">Vue jour</a>
            @endif
            @php
                $weeklyScope = request()->routeIs('timetable-grids.classes') ? 'classes' : (request()->routeIs('timetable-grids.salles') ? 'salles' : 'enseignants');
            @endphp
            <a href="{{ route('timetable-exports.weekly', array_merge(request()->query(), ['scope' => $weeklyScope, 'format' => 'pdf'])) }}" class="btn btn-sm btn-outline-dark">PDF</a>
            <a href="{{ route('timetable-exports.weekly', array_merge(request()->query(), ['scope' => $weeklyScope, 'format' => 'xlsx'])) }}" class="btn btn-sm btn-outline-dark">Excel</a>
            @if(request()->routeIs('timetable-grids.enseignants'))
                <a href="{{ route('timetable-free-slots.enseignants', request()->query()) }}" class="btn btn-sm btn-outline-success">Creneaux libres</a>
            @elseif(request()->routeIs('timetable-grids.salles'))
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
                <label class="form-label fw-semibold">Date reelle (exceptions/remplacements)</label>
                <input type="date" name="schedule_date" class="form-control" value="{{ request('schedule_date') }}" onchange="this.form.submit()">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Recherche rapide</label>
                <input type="text" class="form-control" id="grid-search" placeholder="Filtrer visuellement (matiere, salle, classe, enseignant)">
            </div>
        </div>
    </form>

    @if(!empty($dateContext['selected_date']))
        <div class="alert alert-info d-flex flex-wrap gap-3 align-items-center">
            <div><strong>Date appliquee:</strong> {{ \Carbon\Carbon::parse($dateContext['selected_date'])->format('d/m/Y') }}</div>
            <div><strong>Exceptions:</strong> {{ $dateContext['exceptions_count'] }}</div>
            <div><strong>Remplacements:</strong> {{ $dateContext['replacements_count'] }}</div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Sessions/semaine</div><div class="fs-4 fw-bold">{{ $stats['sessions'] }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Heures/semaine</div><div class="fs-4 fw-bold">{{ $stats['weekly_hours'] }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Cases occupees</div><div class="fs-4 fw-bold">{{ $stats['occupied_cells'] }}/{{ $stats['total_cells'] }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Taux occupation</div><div class="fs-4 fw-bold">{{ $stats['occupancy_rate'] }}%</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">{{ $entityLabel }}</span>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">Imprimer</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0 timetable-grid">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 140px;">Creneau</th>
                        @foreach($days as $dayNumber => $dayLabel)
                            <th style="min-width: 180px;" class="{{ !empty($dateContext['selected_day_of_week']) && (int)$dateContext['selected_day_of_week'] === (int)$dayNumber ? 'table-info' : '' }}">{{ $dayLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($timeSlots as $slot)
                        <tr>
                            <th class="bg-light">
                                <div class="fw-semibold">{{ $slot->label }}</div>
                                <small class="text-muted">{{ substr($slot->start_time,0,5) }}-{{ substr($slot->end_time,0,5) }}</small>
                            </th>
                            @foreach(array_keys($days) as $dayNumber)
                                @php $cells = $grid[$slot->id][$dayNumber] ?? []; @endphp
                                <td class="grid-cell {{ !empty($dateContext['selected_day_of_week']) && (int)$dateContext['selected_day_of_week'] === (int)$dayNumber ? 'table-info bg-opacity-25' : '' }}">
                                    @forelse($cells as $cell)
                                        <div class="border rounded p-2 mb-2 session-card {{ ($cell['legacy'] ?? false) ? 'bg-light' : 'bg-white' }} {{ !empty($cell['is_exception_notice']) ? 'border-danger-subtle' : '' }}" data-search="{{ strtolower(($cell['subject'] ?? '').' '.($cell['classe'] ?? '').' '.($cell['enseignant'] ?? '').' '.($cell['salle'] ?? '')) }}">
                                            <div class="fw-semibold">{{ $cell['subject'] }}</div>
                                            <div class="small text-muted">{{ $cell['start'] }} - {{ $cell['end'] }}</div>
                                            <div class="small">
                                                @if(!empty($cell['classe']))<span class="d-inline-block me-2">Classe: {{ $cell['classe'] }}</span>@endif
                                                @if(!empty($cell['enseignant']))<span class="d-inline-block me-2">Prof: {{ $cell['enseignant'] }}</span>@endif
                                                @if(!empty($cell['salle']))<span class="d-inline-block">Salle: {{ $cell['salle'] }}</span>@endif
                                            </div>
                                            <div class="mt-1">
                                                <span class="badge {{ ($cell['legacy'] ?? false) ? 'bg-secondary' : (($cell['status'] ?? '') === 'published' ? 'bg-success' : 'bg-warning text-dark') }}">
                                                    @if(!empty($cell['is_exception_notice']))
                                                        EXCEPTION
                                                    @else
                                                        {{ ($cell['legacy'] ?? false) ? 'LEGACY' : strtoupper($cell['status'] ?? 'DRAFT') }}
                                                    @endif
                                                </span>
                                                @if(!empty($cell['is_replacement']))
                                                    <span class="badge bg-info text-dark">REMPLACEMENT</span>
                                                @endif
                                                @foreach(($cell['tags'] ?? []) as $tag)
                                                    @if(($tag['type'] ?? null) === 'exception')
                                                        <span class="badge {{ !empty($tag['blocks']) ? 'bg-danger' : 'bg-secondary' }}" title="{{ $tag['label'] }}">
                                                            {{ !empty($tag['blocks']) ? 'BLOQUE' : 'INFO' }}
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                            @if(!empty($cell['replacement_reason']))
                                                <div class="small text-info-emphasis mt-1">Motif remplacement: {{ $cell['replacement_reason'] }}</div>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-muted small">Libre</span>
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('grid-search');
    if (!search) return;
    search.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.session-card').forEach(function (el) {
            const hay = el.getAttribute('data-search') || '';
            el.style.display = (!q || hay.includes(q)) ? '' : 'none';
        });
    });
});
</script>
@endpush
