@extends('layouts.app')

@section('title', 'Matières')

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
    @keyframes fadeInUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
    .fade-in   { animation:fadeInUp .4s ease both; }
    .fade-in-2 { animation:fadeInUp .4s .1s ease both; }
    .fade-in-3 { animation:fadeInUp .4s .2s ease both; }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">

    @if(session('error'))
    <div class="alert alert-warning alert-dismissible fade show rounded-3 border-0 shadow-sm">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Page Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 fade-in">
        <div class="d-flex align-items-center gap-2">
            <div class="kpi-icon" style="background:rgba(13,202,240,.12);color:#0dcaf0;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-book-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Matières</h4>
                <p class="text-muted small mb-0">Programme et coefficients</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('create', App\Models\Matiere::class)
            <a href="{{ route('matieres.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle matière
            </a>
            @endcan
            @can('viewAny', App\Models\Matiere::class)
            <a href="{{ route('matieres.exportExcel') }}" class="btn btn-outline-success rounded-3">
                <i class="bi bi-file-earmark-excel me-1"></i>Excel
            </a>
            <a href="{{ route('matieres.exportPdf') }}" class="btn btn-outline-danger rounded-3">
                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
            </a>
            @endcan
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-4">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-book"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalMatieres }}">0</div>
                        <div class="kpi-label">Total matières</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,202,240,.12);color:#0dcaf0;">
                        <i class="bi bi-trophy"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $avecCoeffPlus }}">0</div>
                        <div class="kpi-label">Coeff. élevé (&gt;1)</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-calculator-fill"></i>
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size:1.8rem;line-height:1;">{{ $coeffMoyen }}</div>
                        <div class="kpi-label">Coeff. moyen</div>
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
                           placeholder="Nom, code matière...">
                </div>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if(request('q'))
                <a href="{{ route('matieres.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <i class="bi bi-table" style="color:#0dcaf0;"></i>
                <span class="fw-semibold">Catalogue des matières</span>
                <span class="badge rounded-pill ms-1" style="background:#0dcaf0;color:#fff;">{{ $matieres->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $matieres->currentPage() }} / {{ $matieres->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th>Code</th>
                        <th>Coefficient</th>
                        <th>Description</th>
                        <th>Créée le</th>
                        <th class="text-end" style="width:110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($matieres as $matiere)
                    @php
                        $coeff = (float)($matiere->coefficient ?? 1);
                        $coeffColor = $coeff >= 3 ? '#dc3545' : ($coeff >= 2 ? '#fd7e14' : '#198754');
                        $coeffBg = $coeff >= 3 ? '220,53,69' : ($coeff >= 2 ? '253,126,20' : '25,135,84');
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:36px;height:36px;border-radius:10px;background:rgba(13,202,240,.12);color:#0dcaf0;display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:700;flex-shrink:0;">
                                    {{ mb_strtoupper(mb_substr($matiere->nom,0,2)) }}
                                </div>
                                @can('view', $matiere)
                                <a href="{{ route('matieres.show', $matiere) }}"
                                   class="fw-semibold text-decoration-none text-dark">{{ $matiere->nom }}</a>
                                @else
                                <span class="fw-semibold">{{ $matiere->nom }}</span>
                                @endcan
                            </div>
                        </td>
                        <td>
                            @if($matiere->code)
                            <span class="badge rounded-pill font-monospace" style="background:rgba(108,117,125,.1);color:#6c757d;border:1px solid rgba(108,117,125,.2);">
                                {{ $matiere->code }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge rounded-pill px-3 py-1 fw-bold"
                                  style="background:rgba({{ $coeffBg }},.12);color:{{ $coeffColor }};border:1px solid rgba({{ $coeffBg }},.25);">
                                ×{{ $matiere->coefficient }}
                            </span>
                        </td>
                        <td class="text-muted small">
                            {{ $matiere->description ? \Illuminate\Support\Str::limit($matiere->description, 70) : '—' }}
                        </td>
                        <td class="text-muted small">
                            {{ optional($matiere->created_at)->format('d/m/Y') }}
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                @can('view', $matiere)
                                <a href="{{ route('matieres.show', $matiere) }}" class="btn btn-action btn-outline-info" title="Voir" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                @endcan
                                @can('update', $matiere)
                                <a href="{{ route('matieres.edit', $matiere) }}" class="btn btn-action btn-outline-warning" title="Modifier" data-bs-toggle="tooltip">
                                    <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                </a>
                                @endcan
                                @can('delete', $matiere)
                                <form action="{{ route('matieres.destroy', $matiere) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Supprimer cette matière ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-action btn-outline-danger" title="Supprimer" data-bs-toggle="tooltip">
                                        <i class="bi bi-trash" style="font-size:.85rem;"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-book"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucune matière trouvée</h6>
                                @can('create', App\Models\Matiere::class)
                                <a href="{{ route('matieres.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Créer une matière
                                </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3">
            <div class="text-muted small"><strong>{{ $matieres->total() }}</strong> matière(s)</div>
            {{ $matieres->withQueryString()->links('pagination::bootstrap-5') }}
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
