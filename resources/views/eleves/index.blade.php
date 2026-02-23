@extends('layouts.app')

@push('styles')
<style>
    :root {
        --accent: #0d6efd;
        --radius: 14px;
        --shadow: 0 4px 24px rgba(35,46,71,.10);
        --shadow-hover: 0 8px 32px rgba(35,46,71,.18);
    }
    /* KPI Cards */
    .kpi-card {
        border: none;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        transition: transform .22s ease, box-shadow .22s ease;
        overflow: hidden;
    }
    .kpi-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-hover); }
    .kpi-icon {
        width: 56px; height: 56px;
        border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.6rem; flex-shrink: 0;
    }
    .kpi-value { font-size: 2rem; font-weight: 700; line-height: 1; }
    .kpi-label { font-size: .8rem; color: #6c757d; font-weight: 500; text-transform: uppercase; letter-spacing: .05em; }
    /* Table card */
    .table-card {
        border: none;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    .table-card .card-header {
        background: #fff;
        border-bottom: 1px solid rgba(0,0,0,.07);
        padding: 1rem 1.5rem;
    }
    .table thead th {
        background: #f8f9fc;
        border-bottom: 2px solid #e9ecef;
        font-size: .78rem;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #495057;
        font-weight: 600;
        padding: .85rem 1rem;
    }
    .table tbody td { padding: .85rem 1rem; vertical-align: middle; }
    .table tbody tr:hover { background: #f8f9fc; }
    /* Avatar */
    .avatar-circle {
        width: 38px; height: 38px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: .85rem; flex-shrink: 0;
        color: #fff;
    }
    /* Status badges */
    .badge-inscrit  { background: rgba(25,135,84,.12); color: #198754; border: 1px solid rgba(25,135,84,.25); }
    .badge-attente  { background: rgba(255,193,7,.12); color: #856404; border: 1px solid rgba(255,193,7,.25); }
    .badge-incomplet{ background: rgba(220,53,69,.12); color: #dc3545; border: 1px solid rgba(220,53,69,.25); }
    .badge-autre    { background: rgba(108,117,125,.12); color: #6c757d; border: 1px solid rgba(108,117,125,.25); }
    /* Filters */
    .filter-card {
        border: none;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        background: #fff;
    }
    /* Actions */
    .btn-action { width: 32px; height: 32px; padding: 0; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; }
    /* Empty state */
    .empty-state { padding: 3rem 1rem; }
    /* Animations */
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .fade-in { animation: fadeInUp .4s ease both; }
    .fade-in-2 { animation: fadeInUp .4s .1s ease both; }
    .fade-in-3 { animation: fadeInUp .4s .2s ease both; }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">

    {{-- ===== ALERTS ===== --}}
    @if(session('error'))
        <div class="alert alert-warning alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ===== PAGE HEADER ===== --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 fade-in">
        <div>
            <div class="d-flex align-items-center gap-2">
                <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0">Élèves</h4>
                    <p class="text-muted small mb-0">Gestion du registre des élèves</p>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('create', App\Models\Eleve::class)
            <a href="{{ route('eleves.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-person-plus-fill me-2"></i>Nouvel élève
            </a>
            @endcan
            <button class="btn btn-outline-secondary rounded-3" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Imprimer
            </button>
        </div>
    </div>

    {{-- ===== KPI CARDS ===== --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalEleves }}">0</div>
                        <div class="kpi-label">Total élèves</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $inscrits }}">0</div>
                        <div class="kpi-label">Inscrits</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(255,193,7,.12);color:#f59e0b;">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $enAttente }}">0</div>
                        <div class="kpi-label">En attente</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(220,53,69,.12);color:#dc3545;">
                        <i class="bi bi-person-x-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $sansClasse }}">0</div>
                        <div class="kpi-label">Sans classe</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== FILTRES ===== --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0 ps-0"
                           placeholder="Nom, prénom, famille...">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Classe</label>
                <select name="classe" class="form-select">
                    <option value="">Toutes les classes</option>
                    @foreach($classes as $classe)
                        <option value="{{ $classe->id }}" @selected(request('classe') == $classe->id)>{{ $classe->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">État dossier</label>
                <div class="d-flex gap-2">
                    <select name="etat" class="form-select">
                        <option value="">Tous les états</option>
                        <option value="inscrit"    @selected(request('etat') === 'inscrit')>Inscrit</option>
                        <option value="en_attente" @selected(request('etat') === 'en_attente')>En attente</option>
                        <option value="incomplet"  @selected(request('etat') === 'incomplet')>Incomplet</option>
                    </select>
                    <button type="submit" class="btn btn-primary px-3 rounded-3">
                        <i class="bi bi-search"></i>
                    </button>
                    @if(request()->hasAny(['q','classe','etat']))
                    <a href="{{ route('eleves.index') }}" class="btn btn-outline-secondary px-3 rounded-3">
                        <i class="bi bi-x-lg"></i>
                    </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- ===== TABLE ===== --}}
    <div class="table-card card fade-in-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-table text-primary"></i>
                <span class="fw-semibold">Liste des élèves</span>
                <span class="badge rounded-pill bg-primary ms-1">{{ $eleves->total() }}</span>
            </div>
            <div class="text-muted small">
                Page {{ $eleves->currentPage() }} / {{ $eleves->lastPage() }}
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:48px;">#</th>
                        <th>Élève</th>
                        <th>Matricule</th>
                        <th>Classe</th>
                        <th>Date naiss.</th>
                        <th>Famille</th>
                        <th>Sexe</th>
                        <th>État dossier</th>
                        <th style="width:110px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($eleves as $idx => $eleve)
                    @php
                        $initials = mb_strtoupper(mb_substr($eleve->nom,0,1).mb_substr($eleve->prenom,0,1));
                        $colors   = ['#0d6efd','#198754','#dc3545','#6f42c1','#fd7e14','#20c997','#e83e8c','#0dcaf0'];
                        $bg       = $colors[crc32($eleve->nom) % count($colors)];
                        $statut   = $eleve->etat_dossier ?? 'inconnu';
                        $badgeClass = match($statut) {
                            'inscrit'    => 'badge-inscrit',
                            'en_attente','en_cours' => 'badge-attente',
                            'incomplet'  => 'badge-incomplet',
                            default      => 'badge-autre',
                        };
                        $statutLabel = match($statut) {
                            'inscrit'    => 'Inscrit',
                            'en_attente' => 'En attente',
                            'en_cours'   => 'En cours',
                            'incomplet'  => 'Incomplet',
                            default      => ucfirst($statut),
                        };
                    @endphp
                    <tr>
                        <td class="text-muted small">{{ $eleves->firstItem() + $idx }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-circle" style="background:{{ $bg }};">{{ $initials }}</div>
                                <div>
                                    <div class="fw-semibold">{{ $eleve->nom }} {{ $eleve->prenom }}</div>
                                    @if($eleve->email)
                                        <div class="text-muted small">{{ $eleve->email }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="font-monospace small text-muted">{{ $eleve->matricule ?? '—' }}</td>
                        <td>
                            @if($eleve->classe)
                                <span class="badge rounded-pill" style="background:rgba(13,110,253,.12);color:#0d6efd;border:1px solid rgba(13,110,253,.2);">
                                    <i class="bi bi-mortarboard me-1"></i>{{ $eleve->classe->nom }}
                                </span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td class="text-muted small">
                            @if($eleve->date_naissance)
                                {{ \Carbon\Carbon::parse($eleve->date_naissance)->format('d/m/Y') }}
                                <div class="text-muted" style="font-size:.72rem;">
                                    {{ \Carbon\Carbon::parse($eleve->date_naissance)->age }} ans
                                </div>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if($eleve->famille)
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-house-heart text-secondary"></i>
                                    <span class="small">{{ $eleve->famille->responsable_1 ?? $eleve->famille->nom ?? '—' }}</span>
                                </div>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($eleve->sexe)
                                @if(strtolower($eleve->sexe) === 'f')
                                    <span class="text-danger"><i class="bi bi-gender-female"></i></span>
                                @else
                                    <span class="text-primary"><i class="bi bi-gender-male"></i></span>
                                @endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge rounded-pill px-3 py-1 {{ $badgeClass }}">
                                {{ $statutLabel }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                @can('view', $eleve)
                                <a href="{{ route('eleves.show', $eleve) }}"
                                   class="btn btn-action btn-outline-info"
                                   title="Voir le dossier" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                @endcan
                                @can('update', $eleve)
                                <a href="{{ route('eleves.edit', $eleve) }}"
                                   class="btn btn-action btn-outline-warning"
                                   title="Modifier" data-bs-toggle="tooltip">
                                    <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                </a>
                                @endcan
                                @can('delete', $eleve)
                                <form action="{{ route('eleves.destroy', $eleve) }}" method="POST"
                                      class="d-inline" onsubmit="return confirm('Supprimer cet élève ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-action btn-outline-danger"
                                            title="Supprimer" data-bs-toggle="tooltip">
                                        <i class="bi bi-trash" style="font-size:.85rem;"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty-state text-center">
                                <div style="font-size:3.5rem;opacity:.25;margin-bottom:1rem;">
                                    <i class="bi bi-people"></i>
                                </div>
                                <h6 class="text-muted fw-normal">Aucun élève trouvé</h6>
                                <p class="text-muted small mb-3">Essayez d'élargir vos critères de recherche.</p>
                                @can('create', App\Models\Eleve::class)
                                <a href="{{ route('eleves.create') }}" class="btn btn-primary btn-sm rounded-3">
                                    <i class="bi bi-person-plus me-1"></i>Inscrire un élève
                                </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{-- Footer pagination --}}
        <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3">
            <div class="text-muted small">
                Affichage de <strong>{{ $eleves->firstItem() ?? 0 }}</strong>
                à <strong>{{ $eleves->lastItem() ?? 0 }}</strong>
                sur <strong>{{ $eleves->total() }}</strong> élève(s)
            </div>
            <div>
                {{ $eleves->withQueryString()->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
// Animated counters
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
// Tooltips
var tooltipEls = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
tooltipEls.forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));
</script>
@endpush
