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
    .badge-valide { background:rgba(25,135,84,.12);color:#198754;border:1px solid rgba(25,135,84,.25); }
    .badge-annule { background:rgba(220,53,69,.12);color:#dc3545;border:1px solid rgba(220,53,69,.25); }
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
            <div class="kpi-icon" style="background:rgba(32,201,151,.12);color:#20c997;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-file-earmark-check-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Reçus de paiement</h4>
                <p class="text-muted small mb-0">Consultation et impression des reçus</p>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('paiements.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-arrow-left me-2"></i>Retour paiements
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-file-earmark-check"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalRecus }}">0</div>
                        <div class="kpi-label">Total reçus</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $recusValides }}">0</div>
                        <div class="kpi-label">Valides</div>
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
                        <div class="kpi-value text-dark" data-count="{{ $recusAnnules }}">0</div>
                        <div class="kpi-label">Annulés</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(32,201,151,.12);color:#20c997;">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size:1.1rem;line-height:1.2;">
                            {{ number_format($montantTotal, 0, ',', ' ') }}
                            <span class="text-muted small fw-normal">FCFA</span>
                        </div>
                        <div class="kpi-label">Montant validé</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold text-muted mb-1">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ $q }}" class="form-control border-start-0 ps-0"
                           placeholder="N° reçu, code vérification, élève...">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Statut</label>
                <select name="status" class="form-select">
                    <option value="">Tous les statuts</option>
                    <option value="VALIDE" @selected($status === 'VALIDE')>Valide</option>
                    <option value="ANNULE" @selected($status === 'ANNULE')>Annulé</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button class="btn btn-primary rounded-3 flex-grow-1" type="submit">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if($q || $status)
                <a href="{{ route('recus.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <span class="fw-semibold">Liste des reçus</span>
                <span class="badge rounded-pill bg-success ms-1">{{ $receipts->total() }}</span>
            </div>
            <div class="text-muted small">Page {{ $receipts->currentPage() }} / {{ $receipts->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>N° Reçu</th>
                        <th>Date d'émission</th>
                        <th>Élève</th>
                        <th>Classe</th>
                        <th>Montant payé</th>
                        <th>Imputé</th>
                        <th>Crédit</th>
                        <th>Statut</th>
                        <th class="text-center" style="width:120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($receipts as $receipt)
                    @php
                        $isValide = $receipt->status === 'VALIDE';
                        $eleve = $receipt->eleve;
                        $initials = $eleve ? mb_strtoupper(mb_substr($eleve->nom,0,1).mb_substr($eleve->prenom,0,1)) : '?';
                        $colors = ['#0d6efd','#198754','#dc3545','#6f42c1','#fd7e14','#20c997'];
                        $bgColor = $eleve ? $colors[crc32($eleve->nom) % count($colors)] : '#6c757d';
                    @endphp
                    <tr class="{{ !$isValide ? 'opacity-75' : '' }}">
                        <td>
                            <div class="font-monospace fw-semibold small text-primary">{{ $receipt->receipt_number }}</div>
                            @if($receipt->verification_code)
                            <div class="text-muted" style="font-size:.7rem;">{{ $receipt->verification_code }}</div>
                            @endif
                        </td>
                        <td class="text-muted small">
                            {{ optional($receipt->issued_at)->format('d/m/Y') }}
                            <div style="font-size:.72rem;">{{ optional($receipt->issued_at)->format('H:i') }}</div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="background:{{ $bgColor }};">{{ $initials }}</div>
                                <div>
                                    <div class="fw-semibold small">{{ $eleve?->nom }} {{ $eleve?->prenom }}</div>
                                    @if($eleve?->matricule)
                                    <div class="text-muted font-monospace" style="font-size:.7rem;">{{ $eleve->matricule }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($eleve?->classe)
                            <span class="badge rounded-pill" style="background:rgba(13,110,253,.1);color:#0d6efd;border:1px solid rgba(13,110,253,.2);">
                                {{ $eleve->classe->nom }}
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="fw-bold {{ !$isValide ? 'text-decoration-line-through text-muted' : '' }}">
                                {{ number_format((float) $receipt->amount_paid, 0, ',', ' ') }}
                            </span>
                            <span class="text-muted small">FCFA</span>
                        </td>
                        <td class="text-muted small">
                            {{ number_format((float) $receipt->allocated_amount, 0, ',', ' ') }} FCFA
                        </td>
                        <td>
                            @if((float)$receipt->credit_amount > 0)
                            <span class="fw-semibold text-success">
                                +{{ number_format((float)$receipt->credit_amount, 0, ',', ' ') }} FCFA
                            </span>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge rounded-pill px-3 py-1 {{ $isValide ? 'badge-valide' : 'badge-annule' }}">
                                @if($isValide)
                                <i class="bi bi-shield-check me-1"></i>Valide
                                @else
                                <i class="bi bi-x-circle me-1"></i>Annulé
                                @endif
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('recus.show', $receipt) }}"
                                   class="btn btn-action btn-outline-info" title="Voir le reçu" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                <a href="{{ route('recus.imprimer', $receipt) }}" target="_blank"
                                   class="btn btn-action btn-outline-danger" title="Imprimer PDF" data-bs-toggle="tooltip">
                                    <i class="bi bi-file-earmark-pdf" style="font-size:.85rem;"></i>
                                </a>
                                <a href="{{ route('recus.verify', $receipt->verification_code) }}" target="_blank"
                                   class="btn btn-action btn-outline-success" title="Vérifier authenticité" data-bs-toggle="tooltip">
                                    <i class="bi bi-shield-check" style="font-size:.85rem;"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="text-center py-5">
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-file-earmark-check"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucun reçu trouvé</h6>
                                <p class="text-muted small">Les reçus sont générés automatiquement lors de l'enregistrement d'un paiement.</p>
                                <a href="{{ route('paiements.create') }}" class="btn btn-primary btn-sm rounded-3 mt-1">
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
                Affichage de <strong>{{ $receipts->firstItem() ?? 0 }}</strong>
                à <strong>{{ $receipts->lastItem() ?? 0 }}</strong>
                sur <strong>{{ $receipts->total() }}</strong> reçu(s)
            </div>
            {{ $receipts->withQueryString()->links('pagination::bootstrap-5') }}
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
