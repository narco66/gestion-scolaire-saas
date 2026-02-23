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
    .table tbody tr.unread { background:#faf8ff; border-left:3px solid #6f42c1; }
    .filter-card { border:none;border-radius:var(--radius);box-shadow:var(--shadow);background:#fff; }
    .btn-action { width:32px;height:32px;padding:0;border-radius:8px;display:inline-flex;align-items:center;justify-content:center; }
    .avatar-circle { width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;color:#fff; }
    .badge-lu     { background:rgba(25,135,84,.12);color:#198754;border:1px solid rgba(25,135,84,.25); }
    .badge-nonlu  { background:rgba(111,66,193,.12);color:#6f42c1;border:1px solid rgba(111,66,193,.25); }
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

    {{-- Page Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 fade-in">
        <div class="d-flex align-items-center gap-2">
            <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;width:44px;height:44px;font-size:1.3rem;border-radius:12px;">
                <i class="bi bi-envelope-fill"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Messagerie</h4>
                <p class="text-muted small mb-0">Communication interne entre membres</p>
            </div>
        </div>
        <a href="{{ route('messages.create') }}" class="btn btn-primary px-4 rounded-3">
            <i class="bi bi-envelope-plus-fill me-2"></i>Nouveau message
        </a>
    </div>

    {{-- Alerte non lus --}}
    @if($nonLus > 0)
    <div class="alert rounded-3 border-0 mb-4 fade-in-2 d-flex align-items-center gap-3"
         style="background:rgba(111,66,193,.08);border-left:4px solid #6f42c1 !important;">
        <i class="bi bi-envelope-exclamation fs-4" style="color:#6f42c1;"></i>
        <div>
            <strong style="color:#6f42c1;">{{ $nonLus }} message(s) non lu(s)</strong>
            <span class="text-muted small ms-2">dans votre boîte de réception</span>
        </div>
    </div>
    @endif

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4 fade-in-2">
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">
                        <i class="bi bi-envelope-paper"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $totalMessages }}">0</div>
                        <div class="kpi-label">Total messages</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;">
                        <i class="bi bi-envelope-exclamation-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $nonLus }}">0</div>
                        <div class="kpi-label">Non lus</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-inbox-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $recus }}">0</div>
                        <div class="kpi-label">Reçus</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="kpi-icon" style="background:rgba(13,202,240,.12);color:#0dcaf0;">
                        <i class="bi bi-send-fill"></i>
                    </div>
                    <div>
                        <div class="kpi-value text-dark" data-count="{{ $envoyes }}">0</div>
                        <div class="kpi-label">Envoyés</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres --}}
    <div class="filter-card p-3 mb-4 fade-in-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Recherche</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0 ps-0"
                           placeholder="Objet du message...">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Boîte</label>
                <select name="type" class="form-select">
                    <option value="">Tous les messages</option>
                    <option value="recus"   @selected(request('type')==='recus')>Reçus</option>
                    <option value="envoyes" @selected(request('type')==='envoyes')>Envoyés</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary rounded-3 flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                @if(request()->hasAny(['q','type']))
                <a href="{{ route('messages.index') }}" class="btn btn-outline-secondary rounded-3">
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
                <span class="fw-semibold">Boîte de messagerie</span>
                <span class="badge rounded-pill ms-1" style="background:#6f42c1;">{{ $messages->total() }}</span>
                @if($nonLus > 0)
                <span class="badge rounded-pill ms-1 bg-danger">{{ $nonLus }} non lu(s)</span>
                @endif
            </div>
            <div class="text-muted small">Page {{ $messages->currentPage() }} / {{ $messages->lastPage() }}</div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Expéditeur</th>
                        <th>Destinataire</th>
                        <th>Objet</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th class="text-center" style="width:90px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($messages as $msg)
                    @php
                        $isUnread = !$msg->lu && $msg->destinataire_id === ($legacyActor->id ?? auth()->id());
                        $expediteur = $msg->expediteur ?? $msg->emetteur ?? null;
                        $destinataire = $msg->destinataire ?? null;
                        $expName = $expediteur?->name ?? $expediteur?->nom ?? '?';
                        $destName = $destinataire?->name ?? $destinataire?->nom ?? '?';
                        $expInitials = mb_strtoupper(mb_substr($expName,0,2));
                        $colors = ['#0d6efd','#198754','#dc3545','#6f42c1','#fd7e14','#20c997'];
                        $expBg = $colors[crc32($expName) % count($colors)];
                    @endphp
                    <tr class="{{ $isUnread ? 'unread fw-semibold' : '' }}">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="background:{{ $expBg }};">{{ $expInitials }}</div>
                                <span class="small">{{ $expName }}</span>
                            </div>
                        </td>
                        <td class="text-muted small">{{ $destName }}</td>
                        <td>
                            <a href="{{ route('messages.show', $msg) }}"
                               class="text-decoration-none {{ $isUnread ? 'text-dark fw-semibold' : 'text-muted' }}">
                                {{ \Illuminate\Support\Str::limit($msg->objet, 55) }}
                            </a>
                        </td>
                        <td class="text-muted small">
                            {{ \Carbon\Carbon::parse($msg->created_at)->format('d/m/Y H:i') }}
                            <div style="font-size:.72rem;">{{ \Carbon\Carbon::parse($msg->created_at)->diffForHumans() }}</div>
                        </td>
                        <td>
                            <span class="badge rounded-pill px-3 py-1 {{ $msg->lu ? 'badge-lu' : 'badge-nonlu' }}">
                                @if($msg->lu)
                                <i class="bi bi-check2-all me-1"></i>Lu
                                @else
                                <i class="bi bi-circle-fill me-1" style="font-size:.5rem;vertical-align:middle;"></i>Non lu
                                @endif
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('messages.show', $msg) }}" class="btn btn-action btn-outline-info" title="Lire" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye" style="font-size:.85rem;"></i>
                                </a>
                                <form action="{{ route('messages.destroy', $msg) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Supprimer ce message ?')">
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
                                <div style="font-size:3.5rem;opacity:.2;"><i class="bi bi-envelope"></i></div>
                                <h6 class="text-muted fw-normal mt-3">Aucun message trouvé</h6>
                                <a href="{{ route('messages.create') }}" class="btn btn-primary btn-sm rounded-3 mt-2">
                                    <i class="bi bi-envelope-plus me-1"></i>Écrire un message
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3">
            <div class="text-muted small"><strong>{{ $messages->total() }}</strong> message(s)</div>
            {{ $messages->withQueryString()->links('pagination::bootstrap-5') }}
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
