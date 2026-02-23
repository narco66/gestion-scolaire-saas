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
    .effectif-bar { height:6px;border-radius:3px;background:#e9ecef;overflow:hidden;min-width:80px; }
    .effectif-fill { height:100%;border-radius:3px;background:linear-gradient(90deg,#0d6efd,#20c997); }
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
            <div class="kpi-icon" style="background:rgba(253,126,20,.12);color:#fd7e14;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Classes</h4>
                <p class="text-muted small mb-0">Organisation et structure des classes</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('classes.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle classe
            </a>
            <a href="{{ route('classes.index', ['export'=>'csv']) }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-download me-1"></i>Exporter
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalClasses }}">0</div>
                        <div class="kpi-label">Total classes</div>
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
                        <div class="kpi-value text-dark" data-count="{{ $effectifTotal }}">0</div>
                        <div class="kpi-label">Effectif total</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;">
                        <i class="bi bi-bar-chart-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $effectifMoyen }}">0</div>
                        <div class="kpi-label">Moy. par classe</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(253,126,20,.12);color:#fd7e14;">
                        <i class="bi bi-trophy-fill"></i>
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size:1rem;line-height:1.3;">
                            {{ $plusGrandeClasse?->nom ?? '—' }}
                        </div>
                        <div class="kpi-label">Classe la + grande</div>
                        @if($plusGrandeClasse)
                        <div class="text-muted" style="font-size:.75rem;">
                            {{ $plusGrandeClasse->eleves_count }} élève(s)
                        </div>
                        @endif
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
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0 ps-0"
                           placeholder="Nom, niveau...">
                </div>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if(request('search'))
                <a href="{{ route('classes.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <i class="bi bi-table" style="color:#fd7e14;"></i>
                <span class="fw-semibold">Liste des classes</span>
                <span class="badge rounded-pill ms-1" style="background:#fd7e14;">{{ $classes->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $classes->currentPage() }} / {{ $classes->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Classe</th>
                        <th>Niveau</th>
                        <th>Effectif</th>
                        <th>Prof. principal</th>
                        <th>Créée le</th>
                        <th class="text-end" style="width:110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($classes as $classe)
                    @php
                        $effectif = $classe->eleves_count ?? 0;
                        $maxEffectif = max(1, $effectifTotal > 0 ? $effectifMoyen * 2 : 40);
                        $pct = min(100, ($effectif / $maxEffectif) * 100);
                        $effectifColor = $effectif >= $effectifMoyen * 1.3 ? '#dc3545' : ($effectif >= $effectifMoyen * 0.7 ? '#198754' : '#fd7e14');
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('classes.show', $classe) }}"
                               class="fw-bold text-decoration-none text-dark d-flex align-items-center gap-2">
                                <div style="width:36px;height:36px;border-radius:10px;background:rgba(253,126,20,.12);color:#fd7e14;display:flex;align-items:center;justify-content:center;font-size:.9rem;font-weight:700;flex-shrink:0;">
                                    {{ mb_strtoupper(mb_substr($classe->nom,0,2)) }}
                                </div>
                                {{ $classe->nom }}
                            </a>
                        </td>
                        <td>
                            @if($classe->niveau)
                            <span class="badge rounded-pill" style="background:rgba(111,66,193,.1);color:#6f42c1;border:1px solid rgba(111,66,193,.2);">
                                {{ $classe->niveau }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td style="min-width:130px;">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold" style="color:{{ $effectifColor }};">{{ $effectif }}</span>
                                <span class="text-muted small">élève(s)</span>
                            </div>
                            <div class="effectif-bar mt-1">
                                <div class="effectif-fill" style="width:{{ $pct }}%;background:{{ $effectifColor }};"></div>
                            </div>
                        </td>
                        <td>
                            @if($classe->professeurPrincipal)
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-person-badge text-secondary"></i>
                                <span class="small">{{ $classe->professeurPrincipal->nom }}</span>
                            </div>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $classe->created_at->format('d/m/Y') }}</td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="{{ route('classes.show', $classe) }}" class="btn btn-action btn-outline-info" title="Voir" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                <a href="{{ route('classes.edit', $classe) }}" class="btn btn-action btn-outline-warning" title="Modifier" data-bs-toggle="tooltip">
                                    <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                </a>
                                <form action="{{ route('classes.destroy', $classe) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Supprimer cette classe ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-action btn-outline-danger" title="Supprimer" data-bs-toggle="tooltip">
                                        <i class="bi bi-trash" style="font-size:.85rem;"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-mortarboard"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucune classe trouvée</h6>
                                <a href="{{ route('classes.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Créer une classe
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3">
            <div class="text-muted small"><strong>{{ $classes->total() }}</strong> classe(s)</div>
            {{ $classes->withQueryString()->links('pagination::bootstrap-5') }}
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
