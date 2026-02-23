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
    .avatar-circle { width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;color:#fff; }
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
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Page Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 fade-in">
        <div class="d-flex align-items-center gap-2">
            <div class="kpi-icon" style="background:rgba(232,62,140,.12);color:#e83e8c;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-house-heart-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Familles</h4>
                <p class="text-muted small mb-0">Responsables légaux et tuteurs</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('familles.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-person-plus-fill me-2"></i>Nouvelle famille
            </a>
            <a href="{{ route('familles.export', 'pdf') }}" class="btn btn-outline-danger rounded-3">
                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
            </a>
            <a href="{{ route('familles.export', 'xlsx') }}" class="btn btn-outline-success rounded-3">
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
                        <i class="bi bi-house-heart"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalFamilles }}">0</div>
                        <div class="kpi-label">Total familles</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalEnfants }}">0</div>
                        <div class="kpi-label">Enfants inscrits</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(232,62,140,.12);color:#e83e8c;">
                        <i class="bi bi-heart-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $avecEnfants }}">0</div>
                        <div class="kpi-label">Avec enfant(s)</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(108,117,125,.12);color:#6c757d;">
                        <i class="bi bi-slash-circle"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $sansEnfants }}">0</div>
                        <div class="kpi-label">Sans enfant</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-8">
                <label class="form-label small fw-semibold text-muted mb-1">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0 ps-0"
                           placeholder="Nom responsable, email, téléphone...">
                </div>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if(request('q'))
                <a href="{{ route('familles.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <i class="bi bi-table" style="color:#e83e8c;"></i>
                <span class="fw-semibold">Registre des familles</span>
                <span class="badge rounded-pill ms-1" style="background:#e83e8c;">{{ $familles->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $familles->currentPage() }} / {{ $familles->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Responsable principal</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Adresse</th>
                        <th>Enfant(s)</th>
                        <th class="text-center" style="width:110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($familles as $famille)
                    @php
                        $resp = $famille->responsable_1 ?? 'Famille';
                        $initials = mb_strtoupper(mb_substr($resp,0,2));
                        $colors = ['#0d6efd','#198754','#dc3545','#6f42c1','#fd7e14','#20c997','#e83e8c'];
                        $bgColor = $colors[crc32($resp) % count($colors)];
                        $nbEnfants = $famille->eleves->count();
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-circle" style="background:{{ $bgColor }};">{{ $initials }}</div>
                                <div>
                                    <div class="fw-semibold">{{ $famille->responsable_1 }}</div>
                                    @if($famille->responsable_2)
                                    <div class="text-muted small">{{ $famille->responsable_2 }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="text-muted small">{{ $famille->telephone ?? '—' }}</td>
                        <td class="text-muted small">{{ $famille->email ?? '—' }}</td>
                        <td class="text-muted small" style="max-width:200px;">
                            <span class="text-truncate d-block">{{ $famille->adresse ?? '—' }}</span>
                        </td>
                        <td>
                            @if($nbEnfants > 0)
                            <span class="badge rounded-pill px-3 py-1"
                                  style="background:rgba(25,135,84,.12);color:#198754;border:1px solid rgba(25,135,84,.25);">
                                <i class="bi bi-people me-1"></i>{{ $nbEnfants }} enfant{{ $nbEnfants > 1 ? 's' : '' }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('familles.show', $famille) }}" class="btn btn-action btn-outline-info" title="Voir" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                <a href="{{ route('familles.edit', $famille) }}" class="btn btn-action btn-outline-warning" title="Modifier" data-bs-toggle="tooltip">
                                    <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                </a>
                                <button type="button" class="btn btn-action btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#delFam{{ $famille->id }}">
                                    <i class="bi bi-trash" style="font-size:.85rem;"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <div class="modal fade" id="delFam{{ $famille->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-sm">
                            <div class="modal-content border-0 shadow-lg rounded-4">
                                <div class="modal-header border-0 pb-0">
                                    <h6 class="modal-title fw-bold text-danger"><i class="bi bi-trash me-1"></i>Supprimer ?</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-muted small">
                                    Famille <strong>{{ $famille->responsable_1 }}</strong>
                                    @if($nbEnfants > 0)
                                    <br><span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>{{ $nbEnfants }} enfant(s) associé(s)</span>
                                    @endif
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" data-bs-dismiss="modal">Annuler</button>
                                    <form action="{{ route('familles.destroy', $famille) }}" method="POST" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm rounded-3">Supprimer</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-house-heart"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucune famille enregistrée</h6>
                                <a href="{{ route('familles.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Créer une famille
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3">
            <div class="text-muted small"><strong>{{ $familles->total() }}</strong> famille(s)</div>
            {{ $familles->withQueryString()->links('pagination::bootstrap-5') }}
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
