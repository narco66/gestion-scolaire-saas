@extends('layouts.app')

@push('styles')
<style>
    :root { --radius:14px; --shadow:0 4px 24px rgba(35,46,71,.10); --shadow-hover:0 8px 32px rgba(35,46,71,.18); }
    .kpi-card { border:none; border-radius:var(--radius); box-shadow:var(--shadow); transition:transform .22s,box-shadow .22s; overflow:hidden; }
    .kpi-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-hover); }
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
    .badge-payee     { background:rgba(25,135,84,.12);color:#198754;border:1px solid rgba(25,135,84,.25); }
    .badge-impayee   { background:rgba(220,53,69,.12);color:#dc3545;border:1px solid rgba(220,53,69,.25); }
    .badge-partielle { background:rgba(255,193,7,.12);color:#856404;border:1px solid rgba(255,193,7,.25); }
    .avatar-circle { width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;color:#fff; }
    @keyframes fadeInUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
    .fade-in   { animation:fadeInUp .4s ease both; }
    .fade-in-2 { animation:fadeInUp .4s .1s ease both; }
    .fade-in-3 { animation:fadeInUp .4s .2s ease both; }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">

    {{-- Alerts --}}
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
            <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Factures</h4>
                <p class="text-muted small mb-0">Gestion des factures et créances</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('factures.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle facture
            </a>
            <a href="{{ route('factures.export', 'pdf') }}" class="btn btn-outline-danger rounded-3">
                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
            </a>
            <a href="{{ route('factures.export', 'xlsx') }}" class="btn btn-outline-success rounded-3">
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
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalFactures }}">0</div>
                        <div class="kpi-label">Total factures</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $facPayees }}">0</div>
                        <div class="kpi-label">Payées</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(220,53,69,.12);color:#dc3545;">
                        <i class="bi bi-exclamation-circle-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $facImpayees }}">0</div>
                        <div class="kpi-label">Impayées</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(255,193,7,.12);color:#f59e0b;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $facPartielles }}">0</div>
                        <div class="kpi-label">Partielles</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Montant impayé banner --}}
    @if($montantImpaye > 0)
    <div class="alert rounded-3 border-0 mb-4 fade-in-2 d-flex align-items-center gap-3"
         style="background:rgba(220,53,69,.08);border-left:4px solid #dc3545 !important;">
        <i class="bi bi-wallet2 text-danger fs-4"></i>
        <div>
            <strong class="text-danger">Montant total impayé :</strong>
            <span class="text-danger fw-bold ms-1">{{ number_format($montantImpaye, 0, ',', ' ') }} FCFA</span>
            <span class="text-muted small ms-2">— {{ $facImpayees }} facture(s) en attente de paiement</span>
        </div>
    </div>
    @endif

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0 ps-0"
                           placeholder="Numéro, élève...">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Statut</label>
                <select name="statut" class="form-select">
                    <option value="">Tous les statuts</option>
                    <option value="payee"     @selected(request('statut')==='payee')>Payée</option>
                    <option value="impayee"   @selected(request('statut')==='impayee')>Impayée</option>
                    <option value="partielle" @selected(request('statut')==='partielle')>Partielle</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if(request()->hasAny(['q','statut']))
                <a href="{{ route('factures.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <i class="bi bi-table text-primary"></i>
                <span class="fw-semibold">Liste des factures</span>
                <span class="badge rounded-pill bg-primary ms-1">{{ $factures->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $factures->currentPage() }} / {{ $factures->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>N° Facture</th>
                        <th>Élève</th>
                        <th>Date émission</th>
                        <th>Échéance</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th class="text-center" style="width:130px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($factures as $facture)
                    @php
                        $statut = $facture->statut ?? 'impayee';
                        $badgeClass = match($statut) {
                            'payee'     => 'badge-payee',
                            'partielle' => 'badge-partielle',
                            default     => 'badge-impayee',
                        };
                        $statutLabel = match($statut) {
                            'payee'     => 'Payée',
                            'partielle' => 'Partielle',
                            'impayee'   => 'Impayée',
                            default     => ucfirst($statut),
                        };
                        $initials = '';
                        $bgColor = '#6c757d';
                        if ($facture->eleve) {
                            $initials = mb_strtoupper(mb_substr($facture->eleve->nom,0,1).mb_substr($facture->eleve->prenom,0,1));
                            $colors = ['#0d6efd','#198754','#dc3545','#6f42c1','#fd7e14','#20c997'];
                            $bgColor = $colors[crc32($facture->eleve->nom) % count($colors)];
                        }
                        $isLate = $statut !== 'payee' && $facture->echeance && \Carbon\Carbon::parse($facture->echeance)->isPast();
                    @endphp
                    <tr class="{{ $isLate ? 'table-danger' : '' }}" style="{{ $isLate ? 'opacity:.9' : '' }}">
                        <td>
                            <div class="font-monospace fw-semibold small text-primary">{{ $facture->numero }}</div>
                            @if($isLate)
                            <span class="badge rounded-pill" style="background:rgba(220,53,69,.12);color:#dc3545;border:1px solid rgba(220,53,69,.25);font-size:.65rem;">
                                <i class="bi bi-alarm me-1"></i>En retard
                            </span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="background:{{ $bgColor }};">{{ $initials ?: '?' }}</div>
                                <div class="fw-semibold small">
                                    {{ $facture->eleve?->nom }} {{ $facture->eleve?->prenom }}
                                </div>
                            </div>
                        </td>
                        <td class="text-muted small">
                            {{ \Carbon\Carbon::parse($facture->date_emission)->format('d/m/Y') }}
                        </td>
                        <td class="small {{ $isLate ? 'text-danger fw-semibold' : 'text-muted' }}">
                            {{ $facture->echeance ? \Carbon\Carbon::parse($facture->echeance)->format('d/m/Y') : '—' }}
                        </td>
                        <td>
                            <span class="fw-bold">{{ number_format($facture->montant, 0, ',', ' ') }}</span>
                            <span class="text-muted small">FCFA</span>
                        </td>
                        <td>
                            <span class="badge rounded-pill px-3 py-1 {{ $badgeClass }}">{{ $statutLabel }}</span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('factures.show', $facture) }}" class="btn btn-action btn-outline-info" title="Voir" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                <a href="{{ route('factures.edit', $facture) }}" class="btn btn-action btn-outline-warning" title="Modifier" data-bs-toggle="tooltip">
                                    <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                </a>
                                <a href="{{ route('factures.imprimer', $facture) }}" target="_blank" class="btn btn-action btn-outline-secondary" title="Imprimer PDF" data-bs-toggle="tooltip">
                                    <i class="bi bi-file-earmark-pdf" style="font-size:.85rem;"></i>
                                </a>
                                <button type="button" class="btn btn-action btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#delModal{{ $facture->id }}"
                                        title="Supprimer">
                                    <i class="bi bi-trash" style="font-size:.85rem;"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    {{-- Delete Modal --}}
                    <div class="modal fade" id="delModal{{ $facture->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-sm">
                            <div class="modal-content border-0 shadow-lg rounded-4">
                                <div class="modal-header border-0 pb-0">
                                    <h6 class="modal-title fw-bold text-danger">
                                        <i class="bi bi-trash me-2"></i>Supprimer la facture ?
                                    </h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-muted small">
                                    Facture <strong>{{ $facture->numero }}</strong> — {{ $facture->eleve?->nom }} {{ $facture->eleve?->prenom }}
                                    <br>Cette action est irréversible.
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" data-bs-dismiss="modal">Annuler</button>
                                    <form action="{{ route('factures.destroy', $facture) }}" method="POST" class="d-inline">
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
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-receipt-cutoff"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucune facture trouvée</h6>
                                <a href="{{ route('factures.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Créer une facture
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
                Affichage de <strong>{{ $factures->firstItem() ?? 0 }}</strong>
                à <strong>{{ $factures->lastItem() ?? 0 }}</strong>
                sur <strong>{{ $factures->total() }}</strong> facture(s)
            </div>
            {{ $factures->withQueryString()->links('pagination::bootstrap-5') }}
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
