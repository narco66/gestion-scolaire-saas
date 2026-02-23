@extends('layouts.app')

@php
    $f = $initialFilters ?? [];
    $opts = $filterOptions ?? [];
    $calendarTimeSlotsJs = ($opts['timeSlots'] ?? collect())
        ->map(function ($s) {
            return [
                'id' => $s->id,
                'start' => substr((string) $s->start_time, 0, 5),
                'end' => substr((string) $s->end_time, 0, 5),
            ];
        })
        ->values()
        ->all();
    $calendarClassesJs = ($opts['classes'] ?? collect())->map(fn ($c) => ['id' => $c->id, 'label' => $c->nom])->values()->all();
    $calendarRoomsJs = ($opts['rooms'] ?? collect())->map(fn ($r) => ['id' => $r->id, 'label' => $r->nom])->values()->all();
    $calendarTeachersJs = ($opts['teachers'] ?? collect())->map(fn ($t) => ['id' => $t->id, 'label' => trim(($t->nom ?? '').' '.($t->prenom ?? ''))])->values()->all();
    $calendarSubjectsJs = ($opts['matieres'] ?? collect())->map(fn ($m) => ['id' => $m->id, 'label' => $m->nom])->values()->all();
@endphp

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
<link rel="stylesheet" href="{{ asset('css/timetable-calendar-print.css') }}">
<style>
    .calendar-page .filters-card { border: 0; box-shadow: 0 8px 24px rgba(28, 44, 82, 0.08); border-radius: 1rem; }
    .calendar-page .calendar-card { border: 0; box-shadow: 0 10px 28px rgba(28, 44, 82, 0.10); border-radius: 1rem; overflow: hidden; }
    .calendar-page .fc { background: #fff; }
    .calendar-page .fc-toolbar { padding: .75rem 1rem 0; }
    .calendar-page .fc-scrollgrid { border: 0 !important; }
    .calendar-page .fc-theme-standard td, .calendar-page .fc-theme-standard th { border-color: #e8edf5; }
    .calendar-page .fc-col-header-cell-cushion { color: #1f2a44; text-decoration: none; font-weight: 700; padding: .65rem .25rem; }
    .calendar-page .fc-timegrid-slot-label-cushion { font-size: .78rem; color: #6b7280; }
    .calendar-page .fc-event { border-radius: .65rem; border-width: 1px; padding: 1px 3px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    .calendar-page .fc-event-main { white-space: normal; }
    .calendar-page .tt-ev-title { font-size: .78rem; font-weight: 700; line-height: 1.15; }
    .calendar-page .tt-ev-sub { font-size: .68rem; line-height: 1.1; opacity: .92; margin-top: 2px; }
    .calendar-page .tt-ev-badges { margin-top: 3px; display: flex; gap: 3px; flex-wrap: wrap; }
    .calendar-page .tt-ev-badge { font-size: .58rem; padding: 1px 4px; border-radius: 999px; background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.35); }
    .calendar-page .tt-status-published { background: #157347; border-color: #146c43; }
    .calendar-page .tt-status-draft { background: #9a6700; border-color: #8d5f00; }
    .calendar-page .tt-status-cancelled { background: #b42318; border-color: #912018; text-decoration: line-through; }
    .calendar-page .tt-legacy { background: #4f46e5; border-color: #4338ca; }
    .calendar-page .tt-subject-accent { box-shadow: inset 4px 0 0 var(--tt-subject-color, #0d6efd), 0 2px 8px rgba(0,0,0,.06); }
    .calendar-page .tt-replacement { box-shadow: inset 0 0 0 2px rgba(255,255,255,.35), 0 2px 8px rgba(0,0,0,.06); }
    .calendar-page .tt-conflict { outline: 2px solid #ef4444; outline-offset: 1px; }
    .calendar-page .tt-blocked { opacity: .65; }
    .calendar-page .fc-bg-event.tt-exception-block { background: rgba(220, 38, 38, .12); }
    .calendar-page .tt-exception-info { background: #0d6efd; border-color: #0b5ed7; }
    .calendar-page .calendar-toolbar-meta { font-size: .85rem; color: #64748b; }
    .calendar-page .sticky-filters { position: sticky; top: .5rem; z-index: 5; }
    .calendar-page .legend-dot { width: .75rem; height: .75rem; border-radius: 50%; display: inline-block; }
    .calendar-page .legend-item { font-size: .8rem; color: #4b5563; display: inline-flex; align-items: center; gap: .35rem; }
    .calendar-page .subject-legend { border-top: 1px dashed #e5e7eb; padding-top: .5rem; margin-top: .5rem; }
    .calendar-page .subject-legend .legend-chip { display: inline-flex; align-items: center; gap: .4rem; padding: .2rem .45rem; border-radius: 999px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: .75rem; color: #334155; }
    .calendar-page .subject-legend .legend-chip .legend-dot { width: .65rem; height: .65rem; }
    @media (max-width: 991px) {
        .calendar-page .fc-toolbar { flex-direction: column; gap: .5rem; align-items: stretch; }
        .calendar-page .fc-toolbar-chunk { display: flex; justify-content: center; flex-wrap: wrap; gap: .35rem; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid calendar-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="fw-bold mb-0">Calendrier Emplois du temps</h2>
            <div class="calendar-toolbar-meta">Vue agenda hebdomadaire (standard scolaire) avec filtres et impression</div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-danger" id="btn-export-calendar-pdf"><i class="bi bi-file-earmark-pdf"></i> PDF serveur</button>
            <button type="button" class="btn btn-outline-secondary" id="btn-print-calendar"><i class="bi bi-printer"></i> Imprimer</button>
            <a href="{{ route('timetable-grids.classes') }}" class="btn btn-outline-primary"><i class="bi bi-grid-3x3-gap"></i> Grilles EDT</a>
        </div>
    </div>

    <div class="card filters-card mb-3 sticky-filters">
        <div class="card-body">
            <form id="calendar-filters-form" method="GET" action="{{ route('timetables.calendar') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Vue</label>
                    <select name="view" id="filter-view-scope" class="form-select form-select-sm">
                        <option value="class" @selected(($f['view'] ?? 'class') === 'class')>Par classe</option>
                        <option value="teacher" @selected(($f['view'] ?? '') === 'teacher')>Par enseignant</option>
                        <option value="room" @selected(($f['view'] ?? '') === 'room')>Par salle</option>
                        <option value="all" @selected(($f['view'] ?? '') === 'all')>Global</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Semaine</label>
                    <input type="date" name="week" id="filter-week" class="form-control form-control-sm" value="{{ $f['week'] ?? now()->startOfWeek()->toDateString() }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold small mb-1">Planning EDT V2</label>
                    <select name="timetable_id" id="filter-timetable" class="form-select form-select-sm">
                        <option value="">Auto (publie en priorite)</option>
                        @foreach(($opts['timetables'] ?? collect()) as $tt)
                            <option value="{{ $tt->id }}" @selected((int)($f['timetable_id'] ?? 0) === (int)$tt->id)>
                                {{ $tt->name }} @if($tt->schoolYear) - {{ $tt->schoolYear->name }} @endif @if($tt->academicPeriod) / {{ $tt->academicPeriod->name }} @endif ({{ strtoupper($tt->status) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Annee scolaire</label>
                    <select name="school_year_id" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        @foreach(($opts['schoolYears'] ?? collect()) as $year)
                            <option value="{{ $year->id }}" @selected((int)($f['school_year_id'] ?? 0) === (int)$year->id)>{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold small mb-1">Periode</label>
                    <select name="academic_period_id" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        @foreach(($opts['periods'] ?? collect()) as $period)
                            <option value="{{ $period->id }}" @selected((int)($f['academic_period_id'] ?? 0) === (int)$period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2" data-filter-role="class">
                    <label class="form-label fw-semibold small mb-1">Classe</label>
                    <select name="classe_id" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        @foreach(($opts['classes'] ?? collect()) as $classe)
                            <option value="{{ $classe->id }}" @selected((int)($f['classe_id'] ?? 0) === (int)$classe->id)>{{ $classe->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2" data-filter-role="room">
                    <label class="form-label fw-semibold small mb-1">Salle</label>
                    <select name="salle_id" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        @foreach(($opts['rooms'] ?? collect()) as $salle)
                            <option value="{{ $salle->id }}" @selected((int)($f['salle_id'] ?? 0) === (int)$salle->id)>{{ $salle->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3" data-filter-role="teacher">
                    <label class="form-label fw-semibold small mb-1">Enseignant</label>
                    <select name="enseignant_id" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        @foreach(($opts['teachers'] ?? collect()) as $teacher)
                            <option value="{{ $teacher->id }}" @selected((int)($f['enseignant_id'] ?? 0) === (int)$teacher->id)>{{ trim(($teacher->nom ?? '').' '.($teacher->prenom ?? '')) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Matiere</label>
                    <select name="matiere_id" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        @foreach(($opts['matieres'] ?? collect()) as $matiere)
                            <option value="{{ $matiere->id }}" @selected((int)($f['matiere_id'] ?? 0) === (int)$matiere->id)>{{ $matiere->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label fw-semibold small mb-1">Sem.</label>
                    <select name="week_pattern" class="form-select form-select-sm">
                        <option value="">-</option>
                        <option value="A" @selected(($f['week_pattern'] ?? '') === 'A')>A</option>
                        <option value="B" @selected(($f['week_pattern'] ?? '') === 'B')>B</option>
                        <option value="standard" @selected(($f['week_pattern'] ?? '') === 'standard')>Std</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small mb-1">Statut</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="published" @selected(($f['status'] ?? '') === 'published')>Publie</option>
                        <option value="draft" @selected(($f['status'] ?? '') === 'draft')>Brouillon</option>
                        <option value="cancelled" @selected(($f['status'] ?? '') === 'cancelled')>Annule</option>
                    </select>
                </div>

                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center mt-2 gap-2">
                    <div class="d-flex flex-wrap gap-3">
                        <span class="legend-item"><span class="legend-dot" style="background:#157347"></span> Publie</span>
                        <span class="legend-item"><span class="legend-dot" style="background:#9a6700"></span> Brouillon</span>
                        <span class="legend-item"><span class="legend-dot" style="background:#4f46e5"></span> Legacy</span>
                        <span class="legend-item"><span class="legend-dot" style="background:#ef4444"></span> Conflit</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('timetables.calendar') }}" class="btn btn-outline-secondary btn-sm">Reinitialiser</a>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Appliquer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card calendar-card">
        <div class="card-body p-2 p-md-3">
            <div id="calendar-feedback" class="alert d-none mb-2" role="alert"></div>
            <div id="calendar-suggestion-box" class="d-none mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-warning" id="btn-apply-first-free-slot">
                        <i class="bi bi-magic"></i> Appliquer au 1er creneau libre
                    </button>
                    <span class="small text-muted" id="calendar-suggestion-summary"></span>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                <div id="calendar-current-range" class="calendar-toolbar-meta">Chargement...</div>
                <div id="calendar-source-badge" class="badge text-bg-light">Source: -</div>
            </div>
            <div id="calendar-subject-legend" class="subject-legend d-none" aria-label="Legende des matieres"></div>
            <div id="timetable-calendar"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="calendarEntryEditModal" tabindex="-1" aria-labelledby="calendarEntryEditModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calendarEntryEditModalLabel">Edition rapide de la seance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small mb-3" id="calendar-modal-entry-summary">-</div>
                <form id="calendar-entry-edit-form" class="row g-3">
                    <input type="hidden" name="entry_id">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Debut</label>
                        <input type="time" name="start_time" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Fin</label>
                        <input type="time" name="end_time" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Statut</label>
                        <select name="status" class="form-select">
                            <option value="draft">Brouillon</option>
                            <option value="published">Publie</option>
                            <option value="cancelled">Annule</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Classe</label>
                        <select name="classe_id" class="form-select"></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Enseignant</label>
                        <select name="enseignant_id" class="form-select"></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Salle</label>
                        <select name="salle_id" class="form-select"></select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Matiere</label>
                        <select name="matiere_id" class="form-select">
                            <option value="">-- Libre / libelle --</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Libelle (optionnel)</label>
                        <input type="text" name="subject_label" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Groupe (optionnel)</label>
                        <input type="text" name="group_label" class="form-control" maxlength="80">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" id="calendar-entry-edit-save">
                    <i class="bi bi-check2"></i> Enregistrer
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="calendarReplacementEditModal" tabindex="-1" aria-labelledby="calendarReplacementEditModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calendarReplacementEditModalLabel">Edition rapide du remplacement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small mb-3" id="calendar-modal-replacement-summary">-</div>
                <form id="calendar-replacement-edit-form" class="row g-3">
                    <input type="hidden" name="replacement_id">
                    <input type="hidden" name="timetable_entry_id">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Date remplacement</label>
                        <input type="date" name="replacement_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Debut (optionnel)</label>
                        <input type="time" name="start_time" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Fin (optionnel)</label>
                        <input type="time" name="end_time" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Enseignant remplacant</label>
                        <select name="replacement_enseignant_id" class="form-select">
                            <option value="">-- Conserver l enseignant initial --</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Salle de remplacement</label>
                        <select name="replacement_salle_id" class="form-select">
                            <option value="">-- Conserver la salle initiale --</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Matiere de remplacement</label>
                        <select name="replacement_matiere_id" class="form-select">
                            <option value="">-- Conserver la matiere initiale --</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Statut</label>
                        <select name="status" class="form-select">
                            <option value="planned">Planifie</option>
                            <option value="confirmed">Confirme</option>
                            <option value="cancelled">Annule</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Motif</label>
                        <input type="text" name="reason" class="form-control" maxlength="160">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="button" class="btn btn-outline-danger" id="calendar-replacement-cancel-btn">
                    <i class="bi bi-x-octagon"></i> Annuler le remplacement
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="button" class="btn btn-primary" id="calendar-replacement-edit-save">
                        <i class="bi bi-check2"></i> Enregistrer
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/locales-all.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('timetable-calendar');
    const form = document.getElementById('calendar-filters-form');
    const sourceBadge = document.getElementById('calendar-source-badge');
    const currentRange = document.getElementById('calendar-current-range');
    const scopeSelect = document.getElementById('filter-view-scope');
    const weekInput = document.getElementById('filter-week');

    if (!calendarEl || !form) return;

    const eventEndpoint = @json($eventsEndpoint);
    const freeSlotSuggestionsEndpoint = @json(route('api.timetables.free-slot-suggestions'));
    const exportPdfEndpoint = @json(route('timetables.calendar.export-pdf'));
    const updateEntryUrlTemplate = @json(route('timetable-entries.update', ['timetableEntry' => '__ENTRY__']));
    const updateReplacementUrlTemplate = @json(route('timetable-replacements.update', ['timetableReplacement' => '__REPL__']));
    const cancelReplacementUrlTemplate = @json(route('timetable-replacements.cancel', ['timetableReplacement' => '__REPL__']));
    const csrfToken = @json(csrf_token());
    const canEditEntries = @json((bool) ($canEditCalendarEntries ?? false));
    const minTime = @json(($opts['slotMinTime'] ?? '07:00'));
    const maxTime = @json(($opts['slotMaxTime'] ?? '19:00'));
    const timeSlots = @json($calendarTimeSlotsJs);
    const classOptions = @json($calendarClassesJs);
    const roomOptions = @json($calendarRoomsJs);
    const teacherOptions = @json($calendarTeachersJs);
    const subjectOptions = @json($calendarSubjectsJs);
    const feedbackEl = document.getElementById('calendar-feedback');
    const subjectLegendEl = document.getElementById('calendar-subject-legend');
    const suggestionBoxEl = document.getElementById('calendar-suggestion-box');
    const suggestionSummaryEl = document.getElementById('calendar-suggestion-summary');
    const applyFirstFreeSlotBtn = document.getElementById('btn-apply-first-free-slot');
    const modalEl = document.getElementById('calendarEntryEditModal');
    const modalForm = document.getElementById('calendar-entry-edit-form');
    const modalSummary = document.getElementById('calendar-modal-entry-summary');
    const modalSaveBtn = document.getElementById('calendar-entry-edit-save');
    const editModal = (modalEl && window.bootstrap) ? new window.bootstrap.Modal(modalEl) : null;
    const replacementModalEl = document.getElementById('calendarReplacementEditModal');
    const replacementModalForm = document.getElementById('calendar-replacement-edit-form');
    const replacementModalSummary = document.getElementById('calendar-modal-replacement-summary');
    const replacementModalSaveBtn = document.getElementById('calendar-replacement-edit-save');
    const replacementModalCancelBtn = document.getElementById('calendar-replacement-cancel-btn');
    const replacementEditModal = (replacementModalEl && window.bootstrap) ? new window.bootstrap.Modal(replacementModalEl) : null;
    let currentEditEvent = null;
    let currentReplacementEvent = null;
    let pendingSuggestedResolution = null;
    const subjectColorCache = new Map();

    function updateFilterVisibility() {
        const scope = scopeSelect ? scopeSelect.value : 'class';
        document.querySelectorAll('[data-filter-role]').forEach(function (block) {
            const role = block.getAttribute('data-filter-role');
            if (scope === 'all') {
                block.classList.remove('d-none');
                return;
            }
            block.classList.toggle('d-none', role !== scope);
        });
    }

    function currentFilterParams() {
        const fd = new FormData(form);
        const params = new URLSearchParams();
        fd.forEach((value, key) => {
            if (value !== null && String(value).trim() !== '') {
                params.set(key, value);
            }
        });
        return params;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function showFeedback(type, message) {
        if (!feedbackEl) return;
        feedbackEl.className = 'alert mb-2';
        feedbackEl.classList.add(type === 'error' ? 'alert-danger' : 'alert-success');
        feedbackEl.textContent = message;
        feedbackEl.classList.remove('d-none');
    }

    function clearFeedback() {
        if (!feedbackEl) return;
        feedbackEl.classList.add('d-none');
        feedbackEl.textContent = '';
    }

    function clearSuggestedResolution() {
        pendingSuggestedResolution = null;
        if (suggestionBoxEl) suggestionBoxEl.classList.add('d-none');
        if (suggestionSummaryEl) suggestionSummaryEl.textContent = '';
    }

    function subjectColor(subjectName) {
        const key = String(subjectName || 'Matiere').trim() || 'Matiere';
        if (subjectColorCache.has(key)) return subjectColorCache.get(key);

        const palette = [
            '#0ea5e9', '#22c55e', '#f97316', '#e11d48', '#8b5cf6',
            '#14b8a6', '#eab308', '#ef4444', '#3b82f6', '#10b981',
            '#a855f7', '#f59e0b', '#06b6d4', '#84cc16', '#f43f5e'
        ];
        let hash = 0;
        for (let i = 0; i < key.length; i++) {
            hash = ((hash << 5) - hash) + key.charCodeAt(i);
            hash |= 0;
        }
        const color = palette[Math.abs(hash) % palette.length];
        subjectColorCache.set(key, color);
        return color;
    }

    function renderSubjectLegend(events) {
        if (!subjectLegendEl) return;

        const subjects = new Map();
        (events || []).forEach(function (event) {
            const p = event.extendedProps || {};
            if (p.kind !== 'session') return;
            const label = String(p.subject_name || event.title || '').trim();
            if (!label) return;
            if (!subjects.has(label)) {
                subjects.set(label, subjectColor(label));
            }
        });

        if (subjects.size === 0) {
            subjectLegendEl.classList.add('d-none');
            subjectLegendEl.innerHTML = '';
            return;
        }

        const items = Array.from(subjects.entries())
            .sort((a, b) => a[0].localeCompare(b[0], 'fr'))
            .slice(0, 12)
            .map(([label, color]) => (
                `<span class="legend-chip" title="${escapeHtml(label)}">` +
                `<span class="legend-dot" style="background:${color}"></span>` +
                `<span>${escapeHtml(label)}</span>` +
                `</span>`
            ));

        const extraCount = subjects.size - items.length;
        if (extraCount > 0) {
            items.push(`<span class="legend-chip"><span>+${extraCount} autres</span></span>`);
        }

        subjectLegendEl.innerHTML = items.join(' ');
        subjectLegendEl.classList.remove('d-none');
    }

    function setSuggestedResolution(state) {
        pendingSuggestedResolution = state;
        if (!suggestionBoxEl) return;
        if (!state || !Array.isArray(state.suggestions) || state.suggestions.length === 0) {
            clearSuggestedResolution();
            return;
        }

        const labels = state.suggestions.map(s => s.label).filter(Boolean).slice(0, 5);
        if (suggestionSummaryEl) {
            suggestionSummaryEl.textContent = labels.length
                ? ('Suggestions: ' + labels.join(', '))
                : 'Suggestions de creneaux disponibles';
        }
        suggestionBoxEl.classList.remove('d-none');
    }

    function isoDayFromDate(dateObj) {
        const d = dateObj.getDay(); // 0-6, dimanche=0
        return d === 0 ? 7 : d;
    }

    function hhmm(dateObj) {
        const h = String(dateObj.getHours()).padStart(2, '0');
        const m = String(dateObj.getMinutes()).padStart(2, '0');
        return `${h}:${m}`;
    }

    function findMatchingTimeSlot(start, end) {
        const found = (timeSlots || []).find(slot => slot.start === start && slot.end === end);
        return found ? found.id : null;
    }

    function fillSelect(selectEl, options, selectedValue, placeholder) {
        if (!selectEl) return;
        const current = String(selectedValue ?? '');
        const rows = [];
        if (placeholder !== undefined) {
            rows.push(`<option value="">${escapeHtml(placeholder)}</option>`);
        }
        (options || []).forEach(function (opt) {
            const value = String(opt.id);
            rows.push(`<option value="${escapeHtml(value)}" ${value === current ? 'selected' : ''}>${escapeHtml(opt.label)}</option>`);
        });
        selectEl.innerHTML = rows.join('');
    }

    function isEditableSessionEvent(event) {
        const p = event.extendedProps || {};
        if (!canEditEntries) return false;
        if (p.kind !== 'session') return false;
        if (!p.entry_id) return false; // legacy
        if (p.source !== 'v2') return false;
        if (p.replacement_flag) return false; // date-specifique, ne pas deplacer via le cours de base
        if (p.status === 'cancelled') return false;
        return true;
    }

    function isEditableReplacementEvent(event) {
        const p = event.extendedProps || {};
        if (!canEditEntries) return false;
        return p.kind === 'session' && p.source === 'v2' && !!p.replacement_flag && !!p.replacement_id;
    }

    async function fetchFreeSlotSuggestions(entryProps, payload) {
        try {
            const sResp = await fetch(freeSlotSuggestionsEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    entry_id: entryProps.entry_id,
                    timetable_id: entryProps.timetable_id || null,
                    day_of_week: payload.day_of_week,
                    start_time: payload.start_time,
                    end_time: payload.end_time,
                    time_slot_id: payload.time_slot_id,
                    classe_id: payload.classe_id,
                    enseignant_id: payload.enseignant_id,
                    salle_id: payload.salle_id
                })
            });
            if (!sResp.ok) return [];
            const sData = await sResp.json();
            return Array.isArray(sData?.suggestions) ? sData.suggestions : [];
        } catch (_) {
            return [];
        }
    }

    async function sendEntryUpdate(entryProps, payload) {
        const url = updateEntryUrlTemplate.replace('__ENTRY__', String(entryProps.entry_id));
        const response = await fetch(url, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });

        let data = null;
        const contentType = String(response.headers.get('content-type') || '');
        if (contentType.includes('application/json')) {
            data = await response.json();
        } else {
            data = { message: await response.text() };
        }

        return { response, data };
    }

    async function sendReplacementUpdate(replacementId, payload) {
        const url = updateReplacementUrlTemplate.replace('__REPL__', String(replacementId));
        const response = await fetch(url, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });

        let data = null;
        const contentType = String(response.headers.get('content-type') || '');
        if (contentType.includes('application/json')) {
            data = await response.json();
        } else {
            data = { message: await response.text() };
        }

        return { response, data };
    }

    async function sendReplacementCancel(replacementId) {
        const url = cancelReplacementUrlTemplate.replace('__REPL__', String(replacementId));
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({})
        });

        let data = null;
        const contentType = String(response.headers.get('content-type') || '');
        if (contentType.includes('application/json')) {
            data = await response.json();
        } else {
            data = { message: await response.text() };
        }

        return { response, data };
    }

    async function persistCalendarMove(info) {
        const event = info.event;
        const p = event.extendedProps || {};
        if (!isEditableSessionEvent(event)) {
            info.revert();
            showFeedback('error', 'Cette seance ne peut pas etre deplacee depuis le calendrier.');
            return;
        }

        const start = event.start;
        const end = event.end;
        if (!start || !end) {
            info.revert();
            showFeedback('error', 'Impossible de determiner les horaires de la seance.');
            return;
        }

        const payload = {
            day_of_week: isoDayFromDate(start),
            start_time: hhmm(start),
            end_time: hhmm(end),
            time_slot_id: findMatchingTimeSlot(hhmm(start), hhmm(end)),
            classe_id: p.class_id,
            enseignant_id: p.teacher_id,
            salle_id: p.room_id,
            matiere_id: p.subject_id || null,
            subject_label: p.subject_label || null,
            group_label: p.group_label || null,
            recurrence_rule: p.recurrence_rule || 'weekly',
            status: p.status || 'draft',
            notes: p.notes || null,
        };

        clearFeedback();
        clearSuggestedResolution();

        try {
            const { response, data } = await sendEntryUpdate(p, payload);

            if (!response.ok) {
                const validation = data && data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data && data.message ? data.message : 'Modification refusee.');
                info.revert();
                const suggestions = await fetchFreeSlotSuggestions(p, payload);
                const labels = suggestions.map(s => s.label).filter(Boolean).slice(0, 5);
                const suggestionSuffix = labels.length ? (' Suggestions de creneaux libres: ' + labels.join(', ') + '.') : '';
                setSuggestedResolution({ entryProps: p, payload, suggestions, source: 'drag' });
                showFeedback('error', validation + suggestionSuffix);
                return;
            }

            clearSuggestedResolution();
            showFeedback('success', 'Seance deplacee / redimensionnee avec succes.');
            calendar.refetchEvents();
        } catch (e) {
            info.revert();
            showFeedback('error', 'Erreur reseau lors de la mise a jour de la seance.');
        }
    }

    function openQuickEditModal(event) {
        if (!editModal || !modalForm) return;
        if (!isEditableSessionEvent(event)) {
            showFeedback('error', 'Cette seance ne peut pas etre editee depuis le calendrier.');
            return;
        }

        currentEditEvent = event;
        const p = event.extendedProps || {};
        const start = event.start;
        const end = event.end;

        modalForm.elements['entry_id'].value = String(p.entry_id || '');
        modalForm.elements['start_time'].value = start ? hhmm(start) : '';
        modalForm.elements['end_time'].value = end ? hhmm(end) : '';
        modalForm.elements['status'].value = p.status || 'draft';
        modalForm.elements['subject_label'].value = p.subject_label || '';
        modalForm.elements['group_label'].value = p.group_label || '';
        modalForm.elements['notes'].value = p.notes || '';

        fillSelect(modalForm.elements['classe_id'], classOptions, p.class_id, '-- Selectionner --');
        fillSelect(modalForm.elements['enseignant_id'], teacherOptions, p.teacher_id, '-- Selectionner --');
        fillSelect(modalForm.elements['salle_id'], roomOptions, p.room_id, '-- Selectionner --');
        fillSelect(modalForm.elements['matiere_id'], subjectOptions, p.subject_id, '-- Libre / libelle --');

        if (modalSummary) {
            modalSummary.textContent = [
                (p.subject_name || event.title || 'Seance'),
                p.class_name ? ('Classe: ' + p.class_name) : null,
                p.teacher_name ? ('Prof: ' + p.teacher_name) : null,
                p.room_name ? ('Salle: ' + p.room_name) : null,
                (start && end) ? ('Horaire: ' + hhmm(start) + ' - ' + hhmm(end)) : null,
            ].filter(Boolean).join(' | ');
        }

        editModal.show();
    }

    function openReplacementEditModal(event) {
        if (!replacementEditModal || !replacementModalForm) return;
        if (!isEditableReplacementEvent(event)) {
            showFeedback('error', 'Ce remplacement ne peut pas etre edite depuis le calendrier.');
            return;
        }

        currentReplacementEvent = event;
        const p = event.extendedProps || {};
        const start = event.start;
        const end = event.end;

        replacementModalForm.elements['replacement_id'].value = String(p.replacement_id || '');
        replacementModalForm.elements['timetable_entry_id'].value = String(p.entry_id || '');
        replacementModalForm.elements['replacement_date'].value = start ? start.toISOString().slice(0, 10) : '';
        replacementModalForm.elements['start_time'].value = start ? hhmm(start) : '';
        replacementModalForm.elements['end_time'].value = end ? hhmm(end) : '';
        replacementModalForm.elements['status'].value = p.replacement_status || 'planned';
        replacementModalForm.elements['reason'].value = p.replacement_reason || '';
        replacementModalForm.elements['notes'].value = p.replacement_notes || '';

        fillSelect(replacementModalForm.elements['replacement_enseignant_id'], teacherOptions, p.teacher_id, '-- Conserver l enseignant initial --');
        fillSelect(replacementModalForm.elements['replacement_salle_id'], roomOptions, p.room_id, '-- Conserver la salle initiale --');
        fillSelect(replacementModalForm.elements['replacement_matiere_id'], subjectOptions, p.subject_id, '-- Conserver la matiere initiale --');

        if (replacementModalSummary) {
            replacementModalSummary.textContent = [
                'Seance remplacee',
                (p.subject_name || event.title || 'Cours'),
                p.class_name ? ('Classe: ' + p.class_name) : null,
                p.teacher_name ? ('Affecte: ' + p.teacher_name) : null,
                p.room_name ? ('Salle: ' + p.room_name) : null,
            ].filter(Boolean).join(' | ');
        }

        replacementEditModal.show();
    }

    const initialView = window.innerWidth < 768 ? 'timeGridDay' : (@json($f['calendar_view'] ?? 'timeGridWeek'));
    const initialDate = @json($f['week'] ?? now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString());

    const calendar = new FullCalendar.Calendar(calendarEl, {
        locale: 'fr',
        timeZone: 'local',
        initialView,
        initialDate,
        firstDay: 1,
        slotMinTime: minTime,
        slotMaxTime: maxTime,
        allDaySlot: false,
        nowIndicator: true,
        height: 'auto',
        stickyHeaderDates: true,
        expandRows: true,
        dayMaxEventRows: true,
        slotDuration: '00:30:00',
        slotLabelInterval: '01:00',
        editable: canEditEntries,
        eventStartEditable: canEditEntries,
        eventDurationEditable: canEditEntries,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'timeGridWeek,timeGridDay,dayGridMonth'
        },
        buttonText: {
            today: 'Aujourd hui',
            week: 'Semaine',
            day: 'Jour',
            month: 'Mois'
        },
        events: function(fetchInfo, successCallback, failureCallback) {
            const params = currentFilterParams();
            params.set('start', fetchInfo.startStr);
            params.set('end', fetchInfo.endStr);
            params.set('calendar_view', calendar.view.type);

            fetch(eventEndpoint + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(async (response) => {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then((payload) => {
                    sourceBadge.textContent = 'Source: ' + String(payload?.meta?.source || '-').toUpperCase();
                    successCallback(payload.events || []);
                })
                .catch((error) => {
                    showFeedback('error', 'Impossible de charger les evenements du calendrier.');
                    failureCallback(error);
                });
        },
        eventAllow: function(dropInfo, draggedEvent) {
            return isEditableSessionEvent(draggedEvent);
        },
        eventDrop: persistCalendarMove,
        eventResize: persistCalendarMove,
        eventClick: function(info) {
            const event = info.event;
            const p = event.extendedProps || {};
            if (isEditableSessionEvent(event)) {
                clearSuggestedResolution();
                openQuickEditModal(event);
                return;
            }
            if (isEditableReplacementEvent(event)) {
                clearSuggestedResolution();
                openReplacementEditModal(event);
                return;
            }
            if (p.kind === 'exception') {
                showFeedback('error', 'Exception calendrier: ' + (p.label || event.title));
                return;
            }
            if (p.source === 'legacy') {
                showFeedback('error', 'Seance legacy en lecture seule dans cette vue calendrier.');
                return;
            }
        },
        datesSet: function(info) {
            if (weekInput && (info.view.type === 'timeGridWeek' || info.view.type === 'timeGridDay')) {
                const monday = new Date(info.start);
                if (info.view.type === 'timeGridDay') {
                    const d = new Date(info.start);
                    weekInput.value = d.toISOString().slice(0, 10);
                } else {
                    weekInput.value = monday.toISOString().slice(0, 10);
                }
            }
            currentRange.textContent = 'Periode affichee: ' + info.startStr.slice(0, 10) + ' -> ' + info.endStr.slice(0, 10);
        },
        eventContent: function(arg) {
            const p = arg.event.extendedProps || {};
            const badges = [];
            if (p.replacement_flag) badges.push('<span class="tt-ev-badge">Remplace</span>');
            if (p.cancelled_flag) badges.push('<span class="tt-ev-badge">Annule</span>');
            if (p.conflict_flag) badges.push('<span class="tt-ev-badge">Conflit</span>');
            if (p.status === 'draft') badges.push('<span class="tt-ev-badge">Draft</span>');
            if (p.kind === 'exception') badges.push('<span class="tt-ev-badge">Exception</span>');

            const title = escapeHtml(arg.event.title || '');
            const sub = escapeHtml(p.subtitle || p.label || '');
            const html = `
                <div class="tt-ev-title">${title}</div>
                ${sub ? `<div class="tt-ev-sub">${sub}</div>` : ''}
                ${badges.length ? `<div class="tt-ev-badges">${badges.join('')}</div>` : ''}
            `;
            return { html };
        },
        eventDidMount: function(info) {
            const p = info.event.extendedProps || {};
            if (p.kind === 'session') {
                const c = subjectColor(p.subject_name || info.event.title || 'Matiere');
                info.el.style.setProperty('--tt-subject-color', c);
                info.el.classList.add('tt-subject-accent');
            }
            const lines = [];
            if (p.kind === 'exception') {
                lines.push('Exception: ' + (p.label || info.event.title));
                if (p.blocks_scheduling) lines.push('Blocage de planification');
                if (p.notes) lines.push('Note: ' + p.notes);
            } else {
                lines.push((p.subject_name || info.event.title) + (p.class_name ? ' - ' + p.class_name : ''));
                if (p.teacher_name) lines.push('Prof: ' + p.teacher_name);
                if (p.room_name) lines.push('Salle: ' + p.room_name);
                if (p.group_label) lines.push('Groupe: ' + p.group_label);
                if (p.replacement_flag) lines.push('Remplacement' + (p.replacement_reason ? ' (' + p.replacement_reason + ')' : ''));
                if (p.exception_tags && p.exception_tags.length) {
                    lines.push('Exceptions: ' + p.exception_tags.map(t => t.label).join(', '));
                }
                if (p.conflict_flag) {
                    lines.push('Conflits: ' + (p.conflict_types || []).join(', '));
                }
                lines.push('Statut: ' + (p.status || '-'));
                if (p.notes) lines.push('Note: ' + p.notes);
            }

            info.el.setAttribute('title', lines.join('\n'));
            if (window.bootstrap && window.bootstrap.Tooltip) {
                new window.bootstrap.Tooltip(info.el, {
                    title: lines.join('<br>'),
                    html: true,
                    container: 'body',
                    placement: 'top',
                    trigger: 'hover'
                });
            }
        },
        eventsSet: function(events) {
            renderSubjectLegend(events);
        }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearFeedback();
        const params = currentFilterParams();
        const url = new URL(window.location.href);
        url.search = params.toString();
        window.history.replaceState({}, '', url.toString());
        calendar.refetchEvents();
    });

    if (scopeSelect) {
        scopeSelect.addEventListener('change', updateFilterVisibility);
    }
    updateFilterVisibility();

    document.getElementById('btn-print-calendar')?.addEventListener('click', function () {
        window.print();
    });

    document.getElementById('btn-export-calendar-pdf')?.addEventListener('click', function () {
        const params = currentFilterParams();
        const view = calendar.view;
        if (view && view.activeStart && view.activeEnd) {
            params.set('start', view.activeStart.toISOString().slice(0, 10));
            params.set('end', view.activeEnd.toISOString().slice(0, 10));
            params.set('calendar_view', view.type);
        }
        window.location.href = exportPdfEndpoint + '?' + params.toString();
    });

    modalSaveBtn?.addEventListener('click', async function () {
        if (!modalForm || !currentEditEvent) return;
        const event = currentEditEvent;
        const p = event.extendedProps || {};
        const fd = new FormData(modalForm);

        const startTime = String(fd.get('start_time') || '');
        const endTime = String(fd.get('end_time') || '');
        if (!startTime || !endTime || endTime <= startTime) {
            showFeedback('error', 'L heure de fin doit etre strictement superieure a l heure de debut.');
            return;
        }

        const eventDate = event.start ? new Date(event.start) : null;
        if (!eventDate) {
            showFeedback('error', 'Date de seance introuvable.');
            return;
        }

        const payload = {
            day_of_week: isoDayFromDate(eventDate),
            start_time: startTime,
            end_time: endTime,
            time_slot_id: findMatchingTimeSlot(startTime, endTime),
            classe_id: Number(fd.get('classe_id') || p.class_id || 0),
            enseignant_id: Number(fd.get('enseignant_id') || p.teacher_id || 0),
            salle_id: Number(fd.get('salle_id') || p.room_id || 0),
            matiere_id: fd.get('matiere_id') ? Number(fd.get('matiere_id')) : null,
            subject_label: String(fd.get('subject_label') || '') || null,
            group_label: String(fd.get('group_label') || '') || null,
            recurrence_rule: p.recurrence_rule || 'weekly',
            status: String(fd.get('status') || p.status || 'draft'),
            notes: String(fd.get('notes') || '') || null,
        };

        try {
            modalSaveBtn.disabled = true;
            const { response, data } = await sendEntryUpdate(p, payload);

            if (!response.ok) {
                const validation = data && data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data && data.message ? data.message : 'Modification refusee.');

                const suggestions = await fetchFreeSlotSuggestions(p, payload);
                const labels = suggestions.map(s => s.label).filter(Boolean).slice(0, 5);
                const suggestionSuffix = labels.length ? (' Suggestions de creneaux libres: ' + labels.join(', ') + '.') : '';
                setSuggestedResolution({ entryProps: p, payload, suggestions, source: 'modal' });

                showFeedback('error', validation + suggestionSuffix);
                return;
            }

            editModal?.hide();
            clearSuggestedResolution();
            showFeedback('success', 'Seance mise a jour depuis la modal.');
            calendar.refetchEvents();
        } catch (e) {
            showFeedback('error', 'Erreur reseau lors de la mise a jour.');
        } finally {
            modalSaveBtn.disabled = false;
        }
    });

    replacementModalSaveBtn?.addEventListener('click', async function () {
        if (!replacementModalForm || !currentReplacementEvent) return;

        const event = currentReplacementEvent;
        const p = event.extendedProps || {};
        if (!p.replacement_id) {
            showFeedback('error', 'Remplacement introuvable.');
            return;
        }

        const fd = new FormData(replacementModalForm);
        const startTime = String(fd.get('start_time') || '');
        const endTime = String(fd.get('end_time') || '');
        if ((startTime || endTime) && (!startTime || !endTime || endTime <= startTime)) {
            showFeedback('error', 'Pour un override horaire, heure fin > heure debut est obligatoire.');
            return;
        }

        const payload = {
            timetable_entry_id: Number(fd.get('timetable_entry_id') || p.entry_id || 0),
            replacement_date: String(fd.get('replacement_date') || ''),
            replacement_enseignant_id: fd.get('replacement_enseignant_id') ? Number(fd.get('replacement_enseignant_id')) : null,
            replacement_salle_id: fd.get('replacement_salle_id') ? Number(fd.get('replacement_salle_id')) : null,
            replacement_matiere_id: fd.get('replacement_matiere_id') ? Number(fd.get('replacement_matiere_id')) : null,
            start_time: startTime || null,
            end_time: endTime || null,
            status: String(fd.get('status') || p.replacement_status || 'planned'),
            reason: String(fd.get('reason') || '') || null,
            notes: String(fd.get('notes') || '') || null,
        };

        try {
            replacementModalSaveBtn.disabled = true;
            const { response, data } = await sendReplacementUpdate(p.replacement_id, payload);
            if (!response.ok) {
                const validation = data && data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data && data.message ? data.message : 'Modification du remplacement refusee.');
                showFeedback('error', validation);
                return;
            }

            replacementEditModal?.hide();
            clearSuggestedResolution();
            showFeedback('success', 'Remplacement mis a jour.');
            calendar.refetchEvents();
        } catch (_) {
            showFeedback('error', 'Erreur reseau lors de la mise a jour du remplacement.');
        } finally {
            replacementModalSaveBtn.disabled = false;
        }
    });

    replacementModalCancelBtn?.addEventListener('click', async function () {
        if (!currentReplacementEvent) return;
        const p = currentReplacementEvent.extendedProps || {};
        if (!p.replacement_id) {
            showFeedback('error', 'Remplacement introuvable.');
            return;
        }
        if (!window.confirm('Annuler ce remplacement ?')) {
            return;
        }

        try {
            replacementModalCancelBtn.disabled = true;
            const { response, data } = await sendReplacementCancel(p.replacement_id);
            if (!response.ok) {
                const msg = data && data.message ? data.message : 'Annulation du remplacement refusee.';
                showFeedback('error', msg);
                return;
            }

            replacementEditModal?.hide();
            clearSuggestedResolution();
            showFeedback('success', 'Remplacement annule.');
            calendar.refetchEvents();
        } catch (_) {
            showFeedback('error', 'Erreur reseau lors de l annulation du remplacement.');
        } finally {
            replacementModalCancelBtn.disabled = false;
        }
    });

    applyFirstFreeSlotBtn?.addEventListener('click', async function () {
        if (!pendingSuggestedResolution || !Array.isArray(pendingSuggestedResolution.suggestions) || pendingSuggestedResolution.suggestions.length === 0) {
            showFeedback('error', 'Aucun creneau libre suggere disponible.');
            return;
        }

        const first = pendingSuggestedResolution.suggestions[0];
        const entryProps = pendingSuggestedResolution.entryProps || {};
        const payload = Object.assign({}, pendingSuggestedResolution.payload || {});
        payload.start_time = first.start_time;
        payload.end_time = first.end_time;
        payload.time_slot_id = first.id || findMatchingTimeSlot(first.start_time, first.end_time);

        try {
            applyFirstFreeSlotBtn.disabled = true;
            const { response, data } = await sendEntryUpdate(entryProps, payload);
            if (!response.ok) {
                const validation = data && data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data && data.message ? data.message : 'Application du creneau suggere refusee.');
                showFeedback('error', validation);
                return;
            }

            if (pendingSuggestedResolution.source === 'modal') {
                editModal?.hide();
            }
            clearSuggestedResolution();
            showFeedback('success', 'Seance deplacee sur le premier creneau libre suggere.');
            calendar.refetchEvents();
        } catch (_) {
            showFeedback('error', 'Erreur reseau lors de l application du creneau suggere.');
        } finally {
            applyFirstFreeSlotBtn.disabled = false;
        }
    });

    calendar.render();
});
</script>
@endpush
