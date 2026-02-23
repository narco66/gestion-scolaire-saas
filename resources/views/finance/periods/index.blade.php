@extends('layouts.app')

@section('title', 'Périodes financières')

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
    .period-badge { display:inline-flex;align-items:center;gap:.3rem;padding:.28rem .7rem;border-radius:50px;font-size:.73rem;font-weight:600; }
    .scope-all      { background:rgba(111,66,193,.1);color:#6f42c1;border:1px solid rgba(111,66,193,.2); }
    .scope-payments { background:rgba(13,110,253,.1);color:#0d6efd;border:1px solid rgba(13,110,253,.2); }
    .scope-expenses { background:rgba(220,53,69,.1);color:#dc3545;border:1px solid rgba(220,53,69,.2); }
    .scope-payroll  { background:rgba(253,126,20,.1);color:#fd7e14;border:1px solid rgba(253,126,20,.2); }
    .status-open   { background:rgba(25,135,84,.1);color:#198754;border:1px solid rgba(25,135,84,.2); }
    .status-closed { background:rgba(108,117,125,.12);color:#495057;border:1px solid rgba(108,117,125,.25); }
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
            <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-lock-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Périodes financières</h4>
                <p class="text-muted small mb-0">Verrouillage des écritures comptables par plage de dates</p>
            </div>
        </div>
        @can('create', App\Models\FinancialPeriod::class)
        <a href="{{ route('financial-periods.create') }}" class="btn btn-primary px-4 rounded-3">
            <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle période
        </a>
        @endcan
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-calendar-range"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalCount }}">0</div>
                        <div class="kpi-label">Total périodes</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-unlock-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-success" data-count="{{ $openCount }}">0</div>
                        <div class="kpi-label">Ouvertes</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(108,117,125,.12);color:#6c757d;">
                        <i class="bi bi-lock-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-secondary" data-count="{{ $closedCount }}">0</div>
                        <div class="kpi-label">Clôturées</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $scopes }}">0</div>
                        <div class="kpi-label">Portées actives</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Statut</label>
                <select name="status" class="form-select rounded-3">
                    <option value="">Tous les statuts</option>
                    <option value="open"   @selected($status === 'open')>Ouverte</option>
                    <option value="closed" @selected($status === 'closed')>Clôturée</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Portée</label>
                <select name="scope" class="form-select rounded-3">
                    <option value="">Toutes les portées</option>
                    <option value="all"      @selected($scope === 'all')>Toutes (all)</option>
                    <option value="payments" @selected($scope === 'payments')>Paiements</option>
                    <option value="expenses" @selected($scope === 'expenses')>Dépenses</option>
                    <option value="payroll"  @selected($scope === 'payroll')>Paie</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                @if($status !== '' || $scope !== '')
                <a href="{{ route('financial-periods.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <i class="bi bi-table" style="color:#6f42c1;"></i>
                <span class="fw-semibold">Registre des périodes</span>
                <span class="badge rounded-pill ms-1" style="background:#6f42c1;">{{ $periods->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $periods->currentPage() }} / {{ $periods->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Portée</th>
                        <th>Du</th>
                        <th>Au</th>
                        <th>Statut</th>
                        <th>Override admin</th>
                        <th>Créée par</th>
                        <th class="text-end" style="width:100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($periods as $period)
                    @php
                        $scopeClass = 'scope-' . $period->scope;
                        $scopeLabel = match($period->scope) {
                            'all'      => 'Toutes',
                            'payments' => 'Paiements',
                            'expenses' => 'Dépenses',
                            'payroll'  => 'Paie',
                            default    => $period->scope,
                        };
                        $scopeIcon = match($period->scope) {
                            'all'      => 'bi-asterisk',
                            'payments' => 'bi-cash-coin',
                            'expenses' => 'bi-receipt-cutoff',
                            'payroll'  => 'bi-person-badge',
                            default    => 'bi-tag',
                        };
                    @endphp
                    <tr>
                        <td>
                            @can('view', $period)
                            <a href="{{ route('financial-periods.show', $period) }}"
                               class="fw-semibold text-decoration-none text-dark">{{ $period->name }}</a>
                            @else
                            <span class="fw-semibold">{{ $period->name }}</span>
                            @endcan
                            @if($period->schoolYear)
                            <div class="text-muted small">{{ $period->schoolYear->name }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="period-badge {{ $scopeClass }}">
                                <i class="bi {{ $scopeIcon }}"></i>{{ $scopeLabel }}
                            </span>
                        </td>
                        <td class="text-muted small">{{ $period->start_date?->format('d/m/Y') }}</td>
                        <td class="text-muted small">{{ $period->end_date?->format('d/m/Y') }}</td>
                        <td>
                            @if($period->status === 'closed')
                            <span class="period-badge status-closed">
                                <i class="bi bi-lock-fill"></i>Clôturée
                            </span>
                            @else
                            <span class="period-badge status-open">
                                <i class="bi bi-unlock-fill"></i>Ouverte
                            </span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($period->allow_admin_override)
                            <span class="badge rounded-pill" style="background:rgba(25,135,84,.1);color:#198754;border:1px solid rgba(25,135,84,.2);">
                                <i class="bi bi-shield-check me-1"></i>Oui
                            </span>
                            @else
                            <span class="badge rounded-pill" style="background:rgba(220,53,69,.1);color:#dc3545;border:1px solid rgba(220,53,69,.2);">
                                <i class="bi bi-shield-x me-1"></i>Non
                            </span>
                            @endif
                        </td>
                        <td class="text-muted small">
                            {{ $period->creator?->name ?? '—' }}
                            <div class="text-muted" style="font-size:.72rem;">{{ $period->created_at?->format('d/m/Y') }}</div>
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                @can('view', $period)
                                <a href="{{ route('financial-periods.show', $period) }}"
                                   class="btn btn-action btn-outline-info" title="Voir" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-lock"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucune période financière</h6>
                                @can('create', App\Models\FinancialPeriod::class)
                                <a href="{{ route('financial-periods.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Créer une période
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
            <div class="text-muted small"><strong>{{ $periods->total() }}</strong> période(s)</div>
            {{ $periods->withQueryString()->links('pagination::bootstrap-5') }}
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
