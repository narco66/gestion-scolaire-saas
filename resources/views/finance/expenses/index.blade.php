@extends('layouts.app')

@section('title', 'Dépenses & Charges')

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
    .status-badge { display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .75rem;border-radius:50px;font-size:.75rem;font-weight:600; }
    .status-valide { background:rgba(25,135,84,.1);color:#198754;border:1px solid rgba(25,135,84,.2); }
    .status-annule { background:rgba(220,53,69,.1);color:#dc3545;border:1px solid rgba(220,53,69,.2); }
    .status-en_attente { background:rgba(255,193,7,.1);color:#856404;border:1px solid rgba(255,193,7,.2); }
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
            <div class="kpi-icon" style="background:rgba(220,53,69,.12);color:#dc3545;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Dépenses & Charges</h4>
                <p class="text-muted small mb-0">Gestion des charges et décaissements</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('create', App\Models\Expense::class)
            <a href="{{ route('expenses.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle dépense
            </a>
            @endcan
            <a href="{{ route('expense-categories.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-tags me-1"></i>Catégories
            </a>
            <a href="{{ route('cash-movements.index') }}" class="btn btn-outline-info rounded-3">
                <i class="bi bi-arrow-left-right me-1"></i>Mouvements
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalDepenses }}">0</div>
                        <div class="kpi-label">Total dépenses</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(220,53,69,.12);color:#dc3545;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark" style="font-size:1.4rem;line-height:1.1;">{{ number_format((float)$montantTotal, 0, ',', ' ') }}</div>
                        <div class="kpi-label">Montant total validé</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(255,193,7,.12);color:#fd7e14;">
                        <i class="bi bi-calendar-month"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark" style="font-size:1.4rem;line-height:1.1;">{{ number_format((float)$montantMois, 0, ',', ' ') }}</div>
                        <div class="kpi-label">Ce mois-ci</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(32,201,151,.12);color:#20c997;">
                        <i class="bi bi-tags-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $categories->count() }}">0</div>
                        <div class="kpi-label">Catégories actives</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Statut</label>
                <select name="status" class="form-select rounded-3">
                    <option value="">Tous les statuts</option>
                    <option value="valide" @selected($status === 'valide')>Validée</option>
                    <option value="annule" @selected($status === 'annule')>Annulée</option>
                    <option value="en_attente" @selected($status === 'en_attente')>En attente</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                @if($status !== '')
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <i class="bi bi-table" style="color:#dc3545;"></i>
                <span class="fw-semibold">Registre des dépenses</span>
                <span class="badge rounded-pill ms-1" style="background:#dc3545;">{{ $expenses->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $expenses->currentPage() }} / {{ $expenses->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Numéro</th>
                        <th>Catégorie</th>
                        <th>Bénéficiaire</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Support</th>
                        <th class="text-end" style="width:90px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($expenses as $expense)
                    @php
                        $statusClass = match($expense->status) {
                            'valide'     => 'status-valide',
                            'annule'     => 'status-annule',
                            default      => 'status-en_attente',
                        };
                        $statusIcon = match($expense->status) {
                            'valide'     => 'bi-check-circle-fill',
                            'annule'     => 'bi-x-circle-fill',
                            default      => 'bi-clock-fill',
                        };
                        $statusLabel = match($expense->status) {
                            'valide'     => 'Validée',
                            'annule'     => 'Annulée',
                            default      => 'En attente',
                        };
                        $support = $expense->cashbox?->name
                            ?? (($expense->bankAccount?->bank_name ?? '') . ($expense->bankAccount ? ' – ' . $expense->bankAccount->account_name : ''));
                    @endphp
                    <tr>
                        <td class="text-muted small fw-semibold">
                            {{ optional($expense->expense_date)->format('d/m/Y') }}
                        </td>
                        <td>
                            <span class="badge rounded-pill font-monospace"
                                  style="background:rgba(108,117,125,.1);color:#6c757d;border:1px solid rgba(108,117,125,.2);">
                                {{ $expense->number }}
                            </span>
                        </td>
                        <td>
                            @if($expense->category)
                            <span class="badge rounded-pill"
                                  style="background:rgba(111,66,193,.1);color:#6f42c1;border:1px solid rgba(111,66,193,.2);">
                                <i class="bi bi-tag me-1"></i>{{ $expense->category->name }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($expense->vendor_name)
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:30px;height:30px;border-radius:8px;background:rgba(220,53,69,.1);color:#dc3545;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;flex-shrink:0;">
                                    {{ mb_strtoupper(mb_substr($expense->vendor_name, 0, 2)) }}
                                </div>
                                <span class="fw-semibold small">{{ $expense->vendor_name }}</span>
                            </div>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="fw-bold" style="color:#dc3545;">
                                {{ number_format((float)$expense->amount, 0, ',', ' ') }}
                                <small class="fw-normal text-muted">{{ $expense->currency }}</small>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge {{ $statusClass }}">
                                <i class="bi {{ $statusIcon }}"></i>{{ $statusLabel }}
                            </span>
                        </td>
                        <td class="text-muted small">
                            @if($support)
                            <i class="bi bi-bank me-1 text-muted"></i>{{ $support }}
                            @else
                            —
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                @can('view', $expense)
                                <a href="{{ route('expenses.show', $expense) }}"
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
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-receipt-cutoff"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucune dépense trouvée</h6>
                                @can('create', App\Models\Expense::class)
                                <a href="{{ route('expenses.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Enregistrer une dépense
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
            <div class="text-muted small"><strong>{{ $expenses->total() }}</strong> dépense(s)</div>
            {{ $expenses->withQueryString()->links('pagination::bootstrap-5') }}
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
