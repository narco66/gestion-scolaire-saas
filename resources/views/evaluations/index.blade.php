@extends('layouts.app')

@push('styles')
<style>
    :root { --radius:14px; --shadow:0 4px 24px rgba(35,46,71,.10); --shadow-hover:0 8px 32px rgba(35,46,71,.18); }
    .kpi-card { border:none;border-radius:var(--radius);box-shadow:var(--shadow);transition:transform .22s,box-shadow .22s;overflow:hidden; }
    .kpi-card:hover { transform:translateY(-4px);box-shadow:var(--shadow-hover); }
    .kpi-icon { width:56px;height:56px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.6rem;flex-shrink:0; }
    .kpi-value { font-size:2rem;font-weight:700;line-height:1; }
    .kpi-label { font-size:.8rem;color:#6c757d;font-weight:500;text-transform:uppercase;letter-spacing:.05em; }
    .table-card { border:none;border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden; }
    .table-card .card-header { background:#fff;border-bottom:1px solid rgba(0,0,0,.07);padding:1rem 1.5rem; }
    .table thead th { background:#f8f9fc;border-bottom:2px solid #e9ecef;font-size:.78rem;text-transform:uppercase;letter-spacing:.06em;color:#495057;font-weight:600;padding:.85rem 1rem; }
    .table tbody td { padding:.85rem 1rem;vertical-align:middle; }
    .table tbody tr:hover { background:#f8f9fc; }
    .filter-card { border:none;border-radius:var(--radius);box-shadow:var(--shadow);background:#fff; }
    .btn-action { width:32px;height:32px;padding:0;border-radius:8px;display:inline-flex;align-items:center;justify-content:center; }
    .avatar-circle { width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;color:#fff; }
    .note-bar { height:6px;border-radius:3px;background:#e9ecef;overflow:hidden; }
    .note-bar-fill { height:100%;border-radius:3px;transition:width .6s ease; }
    @keyframes fadeInUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
    .fade-in   { animation:fadeInUp .4s ease both; }
    .fade-in-2 { animation:fadeInUp .4s .1s ease both; }
    .fade-in-3 { animation:fadeInUp .4s .2s ease both; }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Page Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 fade-in">
        <div class="d-flex align-items-center gap-2">
            <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-clipboard2-data-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Évaluations</h4>
                <p class="text-muted small mb-0">Notes et résultats des élèves par matière</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('evaluations.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle évaluation
            </a>
            <a href="{{ route('evaluations.export', 'pdf') }}" class="btn btn-outline-danger rounded-3">
                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
            </a>
            <a href="{{ route('evaluations.export', 'xlsx') }}" class="btn btn-outline-success rounded-3">
                <i class="bi bi-file-earmark-excel me-1"></i>Excel
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-clipboard2-data"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalEvals }}">0</div>
                        <div class="kpi-label">Total évaluations</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size:1.8rem;line-height:1;">
                            {{ $moyenneGen }}<span class="text-muted fw-normal" style="font-size:1rem;">/20</span>
                        </div>
                        <div class="kpi-label">Moyenne générale</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-emoji-smile-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $bonnesNotes }}">0</div>
                        <div class="kpi-label">Notes ≥ 14/20</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(220,53,69,.12);color:#dc3545;">
                        <i class="bi bi-emoji-frown-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $mauvaisNotes }}">0</div>
                        <div class="kpi-label">Notes &lt; 10/20</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0 ps-0"
                           placeholder="Élève, matière...">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Matière</label>
                <select name="matiere" class="form-select">
                    <option value="">Toutes les matières</option>
                    @foreach($matieres as $m)
                    <option value="{{ $m }}" @selected(request('matiere') == $m)>{{ $m }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if(request()->hasAny(['q','matiere']))
                <a href="{{ route('evaluations.index') }}" class="btn btn-outline-secondary rounded-3">
                    <i class="bi bi-x-lg"></i>
                </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="table-card card fade-in-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-table text-primary" style="color:#6f42c1 !important;"></i>
                <span class="fw-semibold">Liste des évaluations</span>
                <span class="badge rounded-pill ms-1" style="background:#6f42c1;">{{ $evaluations->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $evaluations->currentPage() }} / {{ $evaluations->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Élève</th>
                        <th>Matière</th>
                        <th>Type</th>
                        <th>Note</th>
                        <th>Période</th>
                        <th>Date</th>
                        <th class="text-center" style="width:110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($evaluations as $eval)
                    @php
                        $eleve = $eval->eleve;
                        $initials = $eleve ? mb_strtoupper(mb_substr($eleve->nom,0,1).mb_substr($eleve->prenom,0,1)) : '?';
                        $colors = ['#0d6efd','#198754','#dc3545','#6f42c1','#fd7e14','#20c997'];
                        $bgColor = $eleve ? $colors[crc32($eleve->nom) % count($colors)] : '#6c757d';
                        $note = (float)($eval->note ?? 0);
                        $noteColor = $note >= 14 ? '#198754' : ($note >= 10 ? '#f59e0b' : '#dc3545');
                        $notePct = min(100, ($note / 20) * 100);
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="background:{{ $bgColor }};">{{ $initials }}</div>
                                <div class="fw-semibold small">{{ $eleve?->nom }} {{ $eleve?->prenom }}</div>
                            </div>
                        </td>
                        <td>
                            <span class="badge rounded-pill" style="background:rgba(111,66,193,.1);color:#6f42c1;border:1px solid rgba(111,66,193,.2);">
                                {{ $eval->matiere }}
                            </span>
                        </td>
                        <td class="text-muted small">{{ $eval->type ?? '—' }}</td>
                        <td style="min-width:120px;">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold" style="color:{{ $noteColor }};font-size:1.1rem;">{{ $note }}</span>
                                <span class="text-muted small">/20</span>
                            </div>
                            <div class="note-bar mt-1">
                                <div class="note-bar-fill" style="width:{{ $notePct }}%;background:{{ $noteColor }};"></div>
                            </div>
                        </td>
                        <td class="text-muted small">{{ $eval->period?->name ?? '—' }}</td>
                        <td class="text-muted small">
                            {{ $eval->date ? \Carbon\Carbon::parse($eval->date)->format('d/m/Y') : '—' }}
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('evaluations.show', $eval) }}" class="btn btn-action btn-outline-info" title="Voir" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                <a href="{{ route('evaluations.edit', $eval) }}" class="btn btn-action btn-outline-warning" title="Modifier" data-bs-toggle="tooltip">
                                    <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                </a>
                                <button type="button" class="btn btn-action btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#delEval{{ $eval->id }}">
                                    <i class="bi bi-trash" style="font-size:.85rem;"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <div class="modal fade" id="delEval{{ $eval->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-sm">
                            <div class="modal-content border-0 shadow-lg rounded-4">
                                <div class="modal-header border-0 pb-0">
                                    <h6 class="modal-title fw-bold text-danger"><i class="bi bi-trash me-1"></i>Supprimer ?</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-muted small">
                                    Évaluation {{ $eval->matiere }} — {{ $eleve?->nom }} {{ $eleve?->prenom }}
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" data-bs-dismiss="modal">Annuler</button>
                                    <form action="{{ route('evaluations.destroy', $eval) }}" method="POST" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm rounded-3">Supprimer</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-clipboard2-data"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucune évaluation trouvée</h6>
                                <a href="{{ route('evaluations.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Créer une évaluation
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3">
            <div class="text-muted small">
                Affichage de <strong>{{ $evaluations->firstItem() ?? 0 }}</strong>
                à <strong>{{ $evaluations->lastItem() ?? 0 }}</strong>
                sur <strong>{{ $evaluations->total() }}</strong> évaluation(s)
            </div>
            {{ $evaluations->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-count]').forEach(el => {
    const target = parseInt(el.dataset.count, 10);
    if (!target) { el.textContent = '0'; return; }
    let current = 0;
    const step = Math.ceil(target / 30);
    const timer = setInterval(() => {
        current = Math.min(current + step, target);
        el.textContent = current.toLocaleString('fr-FR');
        if (current >= target) clearInterval(timer);
    }, 30);
});
var tooltipEls = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
tooltipEls.forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));
</script>
@endpush
