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
    .badge-valide  { background:rgba(25,135,84,.12);color:#198754;border:1px solid rgba(25,135,84,.25); }
    .badge-annule  { background:rgba(220,53,69,.12);color:#dc3545;border:1px solid rgba(220,53,69,.25); }
    .mode-badge    { background:rgba(13,110,253,.10);color:#0d6efd;border:1px solid rgba(13,110,253,.2); }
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
            <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-cash-coin"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Paiements</h4>
                <p class="text-muted small mb-0">Historique et suivi des encaissements</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('paiements.create') }}" class="btn btn-primary px-4 rounded-3">
                <i class="bi bi-plus-circle-fill me-2"></i>Nouveau paiement
            </a>
            <a href="{{ route('paiements.export', 'pdf') }}" class="btn btn-outline-danger rounded-3">
                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
            </a>
            <a href="{{ route('paiements.export', 'xlsx') }}" class="btn btn-outline-success rounded-3">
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
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalPaiements }}">0</div>
                        <div class="kpi-label">Total transactions</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $paiementsValides }}">0</div>
                        <div class="kpi-label">Validés</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(220,53,69,.12);color:#dc3545;">
                        <i class="bi bi-x-circle-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $paiementsAnnules }}">0</div>
                        <div class="kpi-label">Annulés</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size:1.2rem;line-height:1;">
                            {{ number_format($montantMois, 0, ',', ' ') }}
                            <span class="text-muted small fw-normal">FCFA</span>
                        </div>
                        <div class="kpi-label">Encaissé ce mois</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Montant total encaissé banner --}}
    @if($montantTotal > 0)
    <div class="alert rounded-3 border-0 mb-4 fade-in-2 d-flex align-items-center gap-3"
         style="background:rgba(25,135,84,.08);border-left:4px solid #198754 !important;">
        <i class="bi bi-graph-up-arrow text-success fs-4"></i>
        <div>
            <strong class="text-success">Total encaissé (tous temps) :</strong>
            <span class="text-success fw-bold ms-1">{{ number_format($montantTotal, 0, ',', ' ') }} FCFA</span>
            <span class="text-muted small ms-2">— {{ $paiementsValides }} paiement(s) validé(s)</span>
        </div>
    </div>
    @endif

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0 ps-0"
                           placeholder="Élève, référence...">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Mode de paiement</label>
                <select name="mode" class="form-select">
                    <option value="">Tous les modes</option>
                    <option value="especes"  @selected(request('mode')==='especes')>Espèces</option>
                    <option value="cheque"   @selected(request('mode')==='cheque')>Chèque</option>
                    <option value="virement" @selected(request('mode')==='virement')>Virement</option>
                    <option value="mobile"   @selected(request('mode')==='mobile')>Mobile Money</option>
                    <option value="carte"    @selected(request('mode')==='carte')>Carte bancaire</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Statut</label>
                <select name="annule" class="form-select">
                    <option value="">Tous</option>
                    <option value="non" @selected(request('annule')==='non')>Validés</option>
                    <option value="oui" @selected(request('annule')==='oui')>Annulés</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if(request()->hasAny(['q','mode','annule']))
                <a href="{{ route('paiements.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <i class="bi bi-table text-success"></i>
                <span class="fw-semibold">Historique des paiements</span>
                <span class="badge rounded-pill bg-success ms-1">{{ $paiements->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $paiements->currentPage() }} / {{ $paiements->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>N° Facture</th>
                        <th>Élève</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Statut</th>
                        <th>Reçu</th>
                        <th class="text-center" style="width:110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($paiements as $paiement)
                    @php
                        $annule = (bool)$paiement->cancelled_at;
                        $eleve  = $paiement->facture?->eleve;
                        $initials = $eleve ? mb_strtoupper(mb_substr($eleve->nom,0,1).mb_substr($eleve->prenom,0,1)) : '?';
                        $colors = ['#0d6efd','#198754','#dc3545','#6f42c1','#fd7e14','#20c997'];
                        $bgColor = $eleve ? $colors[crc32($eleve->nom) % count($colors)] : '#6c757d';
                        $modeIcons = [
                            'especes'  => 'bi-cash',
                            'cheque'   => 'bi-bank',
                            'virement' => 'bi-arrow-left-right',
                            'mobile'   => 'bi-phone',
                            'carte'    => 'bi-credit-card',
                        ];
                        $modeIcon = $modeIcons[$paiement->mode] ?? 'bi-currency-exchange';
                    @endphp
                    <tr class="{{ $annule ? 'opacity-75' : '' }}">
                        <td>
                            <a href="{{ route('factures.show', $paiement->facture_id) }}"
                               class="font-monospace fw-semibold small text-primary text-decoration-none">
                                {{ $paiement->facture?->numero ?? '—' }}
                            </a>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="background:{{ $bgColor }};">{{ $initials }}</div>
                                <div class="fw-semibold small">
                                    {{ $eleve?->nom }} {{ $eleve?->prenom }}
                                </div>
                            </div>
                        </td>
                        <td class="text-muted small">
                            {{ \Carbon\Carbon::parse($paiement->date_paiement)->format('d/m/Y') }}
                        </td>
                        <td>
                            <span class="fw-bold {{ $annule ? 'text-decoration-line-through text-muted' : '' }}">
                                {{ number_format($paiement->montant, 0, ',', ' ') }}
                            </span>
                            <span class="text-muted small">FCFA</span>
                        </td>
                        <td>
                            @if($paiement->mode)
                            <span class="badge rounded-pill px-2 py-1 mode-badge">
                                <i class="bi {{ $modeIcon }} me-1"></i>{{ ucfirst($paiement->mode) }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($annule)
                            <span class="badge rounded-pill px-3 py-1 badge-annule">
                                <i class="bi bi-x-circle me-1"></i>Annulé
                            </span>
                            @else
                            <span class="badge rounded-pill px-3 py-1 badge-valide">
                                <i class="bi bi-check-circle me-1"></i>Validé
                            </span>
                            @endif
                        </td>
                        <td>
                            @if($paiement->receipt)
                                <div class="font-monospace small text-muted">{{ $paiement->receipt->receipt_number }}</div>
                                <a href="{{ route('recus.show', $paiement->receipt) }}" class="small text-primary text-decoration-none">
                                    <i class="bi bi-eye me-1"></i>Voir
                                </a>
                            @else
                                <span class="text-muted small"><i class="bi bi-hourglass me-1"></i>En attente</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('paiements.show', $paiement) }}" class="btn btn-action btn-outline-info" title="Voir" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                @if($paiement->receipt)
                                <a href="{{ route('recus.imprimer', $paiement->receipt) }}" target="_blank"
                                   class="btn btn-action btn-outline-secondary" title="Reçu PDF" data-bs-toggle="tooltip">
                                    <i class="bi bi-file-earmark-pdf" style="font-size:.85rem;"></i>
                                </a>
                                @endif
                                @if(!$annule)
                                <a href="{{ route('paiements.edit', $paiement) }}" class="btn btn-action btn-outline-warning" title="Modifier" data-bs-toggle="tooltip">
                                    <i class="bi bi-pencil" style="font-size:.85rem;"></i>
                                </a>
                                @endif
                                <form action="{{ route('paiements.destroy', $paiement) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Supprimer ce paiement ?')">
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
                        <td colspan="8">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-cash-coin"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucun paiement trouvé</h6>
                                <a href="{{ route('paiements.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-plus-circle me-1"></i>Enregistrer un paiement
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
                Affichage de <strong>{{ $paiements->firstItem() ?? 0 }}</strong>
                à <strong>{{ $paiements->lastItem() ?? 0 }}</strong>
                sur <strong>{{ $paiements->total() }}</strong> paiement(s)
            </div>
            {{ $paiements->withQueryString()->links('pagination::bootstrap-5') }}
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
