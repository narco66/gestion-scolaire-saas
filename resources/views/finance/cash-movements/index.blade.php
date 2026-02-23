@extends('layouts.app')

@section('title', 'Mouvements de trésorerie')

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
    .mvt-badge { display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .8rem;border-radius:50px;font-size:.75rem;font-weight:600; }
    .mvt-encaissement    { background:rgba(25,135,84,.1);color:#198754;border:1px solid rgba(25,135,84,.25); }
    .mvt-decaissement    { background:rgba(220,53,69,.1);color:#dc3545;border:1px solid rgba(220,53,69,.25); }
    .mvt-transfert_entree { background:rgba(13,110,253,.1);color:#0d6efd;border:1px solid rgba(13,110,253,.25); }
    .mvt-transfert_sortie { background:rgba(253,126,20,.1);color:#fd7e14;border:1px solid rgba(253,126,20,.25); }
    .solde-positive { color:#198754; }
    .solde-negative { color:#dc3545; }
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
            <div class="kpi-icon" style="background:rgba(13,202,240,.12);color:#0dcaf0;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-arrow-left-right"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Mouvements de trésorerie</h4>
                <p class="text-muted small mb-0">Flux de caisse et comptes bancaires</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('cashboxes.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-safe me-1"></i>Caisses
            </a>
            <a href="{{ route('bank-accounts.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-bank me-1"></i>Comptes bancaires
            </a>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-danger rounded-3">
                <i class="bi bi-receipt-cutoff me-1"></i>Dépenses
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-arrow-down-circle-fill"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-success" style="font-size:1.35rem;line-height:1.1;">
                            {{ number_format((float)$entrees, 0, ',', ' ') }}
                        </div>
                        <div class="kpi-label">Entrées</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(220,53,69,.12);color:#dc3545;">
                        <i class="bi bi-arrow-up-circle-fill"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-danger" style="font-size:1.35rem;line-height:1.1;">
                            {{ number_format((float)$sorties, 0, ',', ' ') }}
                        </div>
                        <div class="kpi-label">Sorties</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="{{ $soldeNet >= 0 ? 'background:rgba(25,135,84,.12);color:#198754;' : 'background:rgba(220,53,69,.12);color:#dc3545;' }}">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <div class="fw-bold {{ $soldeNet >= 0 ? 'text-success' : 'text-danger' }}" style="font-size:1.35rem;line-height:1.1;">
                            {{ $soldeNet >= 0 ? '+' : '' }}{{ number_format((float)$soldeNet, 0, ',', ' ') }}
                        </div>
                        <div class="kpi-label">Solde net</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-activity"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalMvt }}">0</div>
                        <div class="kpi-label">Total mouvements</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Type de mouvement</label>
                <select name="type" class="form-select rounded-3">
                    <option value="">Tous les types</option>
                    <option value="encaissement"     @selected($type === 'encaissement')>Encaissement</option>
                    <option value="decaissement"     @selected($type === 'decaissement')>Décaissement</option>
                    <option value="transfert_entree" @selected($type === 'transfert_entree')>Transfert entrant</option>
                    <option value="transfert_sortie" @selected($type === 'transfert_sortie')>Transfert sortant</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                @if($type !== '')
                <a href="{{ route('cash-movements.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <span class="fw-semibold">Journal de trésorerie</span>
                <span class="badge rounded-pill ms-1" style="background:#0dcaf0;color:#fff;">{{ $movements->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $movements->currentPage() }} / {{ $movements->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Montant</th>
                        <th>Caisse / Compte</th>
                        <th>Paiement</th>
                        <th>Reçu</th>
                        <th>Élève</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($movements as $m)
                    @php
                        $mvtClass = 'mvt-' . $m->movement_type;
                        $mvtIcon  = match($m->movement_type) {
                            'encaissement'     => 'bi-arrow-down-circle',
                            'decaissement'     => 'bi-arrow-up-circle',
                            'transfert_entree' => 'bi-box-arrow-in-right',
                            'transfert_sortie' => 'bi-box-arrow-right',
                            default            => 'bi-arrow-left-right',
                        };
                        $mvtLabel = match($m->movement_type) {
                            'encaissement'     => 'Encaissement',
                            'decaissement'     => 'Décaissement',
                            'transfert_entree' => 'Transfert entrant',
                            'transfert_sortie' => 'Transfert sortant',
                            default            => $m->movement_type,
                        };
                        $isPositive = in_array($m->movement_type, ['encaissement', 'transfert_entree']);
                        $support = $m->cashbox?->name
                            ?? (($m->bankAccount?->bank_name ?? '') . ($m->bankAccount ? ' – ' . $m->bankAccount->account_name : ''));
                    @endphp
                    <tr>
                        <td class="text-muted small fw-semibold">
                            {{ optional($m->movement_date)->format('d/m/Y') }}
                        </td>
                        <td>
                            <span class="mvt-badge {{ $mvtClass }}">
                                <i class="bi {{ $mvtIcon }}"></i>{{ $mvtLabel }}
                            </span>
                        </td>
                        <td>
                            <span class="fw-bold {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                {{ $isPositive ? '+' : '−' }}
                                {{ number_format((float)$m->amount, 0, ',', ' ') }}
                                <small class="fw-normal text-muted">{{ $m->currency }}</small>
                            </span>
                        </td>
                        <td class="text-muted small">
                            @if($support)
                            <i class="bi bi-safe me-1"></i>{{ $support }}
                            @else
                            <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if($m->paiement_id)
                            <span class="badge rounded-pill font-monospace"
                                  style="background:rgba(13,110,253,.1);color:#0d6efd;border:1px solid rgba(13,110,253,.2);">
                                #{{ $m->paiement_id }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($m->paiement?->receipt?->receipt_number)
                            <span class="badge rounded-pill font-monospace"
                                  style="background:rgba(25,135,84,.1);color:#198754;border:1px solid rgba(25,135,84,.2);">
                                {{ $m->paiement->receipt->receipt_number }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($m->eleve)
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:28px;height:28px;border-radius:7px;background:rgba(13,202,240,.12);color:#0dcaf0;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;">
                                    {{ mb_strtoupper(mb_substr($m->eleve->nom ?? '', 0, 1)) }}
                                </div>
                                <span class="small">{{ $m->eleve->prenom }} {{ $m->eleve->nom }}</span>
                            </div>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td class="text-muted small">
                            {{ $m->description ? \Illuminate\Support\Str::limit($m->description, 50) : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-arrow-left-right"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucun mouvement de trésorerie</h6>
                                <p class="text-muted small">Les mouvements sont générés automatiquement lors des paiements et dépenses.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3">
            <div class="text-muted small"><strong>{{ $movements->total() }}</strong> mouvement(s)</div>
            {{ $movements->withQueryString()->links('pagination::bootstrap-5') }}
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
