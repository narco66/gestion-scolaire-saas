@extends('layouts.app')

@section('title', 'Période : ' . $financialPeriod->name)

@push('styles')
<style>
    :root { --radius:14px; --shadow:0 4px 24px rgba(35,46,71,.10); }
    .detail-card { border:none;border-radius:var(--radius);box-shadow:var(--shadow); }
    .section-title { font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#6c757d;border-bottom:2px solid #e9ecef;padding-bottom:.5rem;margin-bottom:1.25rem; }
    .timeline-item { display:flex;gap:1rem;padding:.75rem 0;border-bottom:1px solid #f0f0f0; }
    .timeline-item:last-child { border-bottom:none; }
    .timeline-dot { width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:5px; }
    .period-badge { display:inline-flex;align-items:center;gap:.3rem;padding:.35rem .9rem;border-radius:50px;font-size:.78rem;font-weight:600; }
    .scope-all      { background:rgba(111,66,193,.1);color:#6f42c1;border:1px solid rgba(111,66,193,.2); }
    .scope-payments { background:rgba(13,110,253,.1);color:#0d6efd;border:1px solid rgba(13,110,253,.2); }
    .scope-expenses { background:rgba(220,53,69,.1);color:#dc3545;border:1px solid rgba(220,53,69,.2); }
    .scope-payroll  { background:rgba(253,126,20,.1);color:#fd7e14;border:1px solid rgba(253,126,20,.2); }
    .status-open   { background:rgba(25,135,84,.1);color:#198754;border:1px solid rgba(25,135,84,.2); }
    .status-closed { background:rgba(108,117,125,.12);color:#495057;border:1px solid rgba(108,117,125,.25); }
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
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('financial-periods.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-1">{{ $financialPeriod->name }}</h4>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @php
                        $scopeClass = 'scope-' . $financialPeriod->scope;
                        $scopeLabel = match($financialPeriod->scope) {
                            'all'      => 'Toutes les écritures',
                            'payments' => 'Paiements',
                            'expenses' => 'Dépenses',
                            'payroll'  => 'Paie',
                            default    => $financialPeriod->scope,
                        };
                    @endphp
                    <span class="period-badge {{ $scopeClass }}">{{ $scopeLabel }}</span>
                    @if($financialPeriod->status === 'closed')
                    <span class="period-badge status-closed"><i class="bi bi-lock-fill me-1"></i>Clôturée</span>
                    @else
                    <span class="period-badge status-open"><i class="bi bi-unlock-fill me-1"></i>Ouverte</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Alerte informative sur le verrouillage --}}
    @if($financialPeriod->status === 'closed')
    <div class="alert rounded-3 border-0 shadow-sm mb-4" style="background:rgba(108,117,125,.08);border:1px solid rgba(108,117,125,.2)!important;">
        <div class="d-flex gap-2 align-items-start">
            <i class="bi bi-lock-fill text-secondary fs-5 flex-shrink-0 mt-1"></i>
            <div>
                <strong>Période verrouillée</strong> — Les écritures de type
                <strong>{{ $scopeLabel }}</strong>
                du <strong>{{ $financialPeriod->start_date?->format('d/m/Y') }}</strong>
                au <strong>{{ $financialPeriod->end_date?->format('d/m/Y') }}</strong>
                sont bloquées.
                @if($financialPeriod->allow_admin_override)
                Un administrateur peut forcer une écriture avec justification (action auditée).
                @else
                <span class="text-danger fw-semibold">L'override administrateur est désactivé sur cette période.</span>
                @endif
            </div>
        </div>
    </div>
    @else
    <div class="alert alert-info rounded-3 border-0 shadow-sm mb-4">
        <i class="bi bi-unlock-fill me-2"></i>
        Cette période est <strong>ouverte</strong>. Aucune restriction d'écriture n'est appliquée.
        Clôturez-la pour verrouiller les écritures entre le
        <strong>{{ $financialPeriod->start_date?->format('d/m/Y') }}</strong> et le
        <strong>{{ $financialPeriod->end_date?->format('d/m/Y') }}</strong>.
    </div>
    @endif

    <div class="row g-4">

        {{-- Détails --}}
        <div class="col-lg-7">
            <div class="card detail-card mb-4">
                <div class="card-body p-4">
                    <div class="section-title">Paramètres de la période</div>
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted fw-normal small">Portée</dt>
                        <dd class="col-sm-7"><span class="period-badge {{ $scopeClass }}">{{ $scopeLabel }}</span></dd>

                        <dt class="col-sm-5 text-muted fw-normal small">Début</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $financialPeriod->start_date?->format('d/m/Y') }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal small">Fin</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $financialPeriod->end_date?->format('d/m/Y') }}</dd>

                        <dt class="col-sm-5 text-muted fw-normal small">Override admin</dt>
                        <dd class="col-sm-7">
                            @if($financialPeriod->allow_admin_override)
                            <span class="badge rounded-pill" style="background:rgba(25,135,84,.1);color:#198754;border:1px solid rgba(25,135,84,.2);">
                                <i class="bi bi-shield-check me-1"></i>Autorisé
                            </span>
                            @else
                            <span class="badge rounded-pill" style="background:rgba(220,53,69,.1);color:#dc3545;border:1px solid rgba(220,53,69,.2);">
                                <i class="bi bi-shield-x me-1"></i>Interdit
                            </span>
                            @endif
                        </dd>

                        @if($financialPeriod->schoolYear)
                        <dt class="col-sm-5 text-muted fw-normal small">Année scolaire</dt>
                        <dd class="col-sm-7">{{ $financialPeriod->schoolYear->name }}</dd>
                        @endif

                        @if($financialPeriod->academicPeriod)
                        <dt class="col-sm-5 text-muted fw-normal small">Période académique</dt>
                        <dd class="col-sm-7">{{ $financialPeriod->academicPeriod->name }}</dd>
                        @endif

                        @if($financialPeriod->notes)
                        <dt class="col-sm-5 text-muted fw-normal small">Notes</dt>
                        <dd class="col-sm-7 text-muted small">{{ $financialPeriod->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            {{-- Historique / Timeline --}}
            <div class="card detail-card">
                <div class="card-body p-4">
                    <div class="section-title">Historique des changements</div>
                    <div class="timeline">
                        {{-- Création --}}
                        <div class="timeline-item">
                            <div class="timeline-dot mt-1" style="background:#0d6efd;"></div>
                            <div>
                                <div class="fw-semibold small">Période créée</div>
                                <div class="text-muted small">
                                    par {{ $financialPeriod->creator?->name ?? 'système' }}
                                    le {{ $financialPeriod->created_at?->format('d/m/Y à H:i') }}
                                </div>
                            </div>
                        </div>

                        {{-- Clôture --}}
                        @if($financialPeriod->closed_at)
                        <div class="timeline-item">
                            <div class="timeline-dot mt-1" style="background:#6c757d;"></div>
                            <div>
                                <div class="fw-semibold small">Période clôturée</div>
                                <div class="text-muted small">
                                    par {{ $financialPeriod->closedBy?->name ?? '—' }}
                                    le {{ $financialPeriod->closed_at?->format('d/m/Y à H:i') }}
                                </div>
                                @if($financialPeriod->closure_reason)
                                <div class="mt-1 p-2 rounded" style="background:#f8f9fa;font-size:.78rem;">
                                    <i class="bi bi-chat-quote me-1 text-muted"></i>{{ $financialPeriod->closure_reason }}
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- Réouverture --}}
                        @if($financialPeriod->reopened_at)
                        <div class="timeline-item">
                            <div class="timeline-dot mt-1" style="background:#198754;"></div>
                            <div>
                                <div class="fw-semibold small">Période réouverte</div>
                                <div class="text-muted small">
                                    par {{ $financialPeriod->reopenedBy?->name ?? '—' }}
                                    le {{ $financialPeriod->reopened_at?->format('d/m/Y à H:i') }}
                                </div>
                                @if($financialPeriod->reopen_reason)
                                <div class="mt-1 p-2 rounded" style="background:#f8f9fa;font-size:.78rem;">
                                    <i class="bi bi-chat-quote me-1 text-muted"></i>{{ $financialPeriod->reopen_reason }}
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="col-lg-5">

            {{-- Formulaire de clôture --}}
            @if($financialPeriod->status === 'open')
            @can('close', $financialPeriod)
            <div class="card detail-card mb-4" style="border-left:4px solid #6c757d!important;">
                <div class="card-body p-4">
                    <div class="section-title">Clôturer cette période</div>
                    <p class="text-muted small mb-3">
                        Une fois clôturée, toutes les écritures de type <strong>{{ $scopeLabel }}</strong>
                        entre le {{ $financialPeriod->start_date?->format('d/m/Y') }} et le
                        {{ $financialPeriod->end_date?->format('d/m/Y') }} seront bloquées.
                    </p>
                    <form method="POST" action="{{ route('financial-periods.close', $financialPeriod) }}"
                          onsubmit="return confirm('Confirmer la clôture de cette période ?')">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Raison de clôture <span class="text-danger">*</span></label>
                            <textarea name="closure_reason" class="form-control rounded-3 @error('closure_reason') is-invalid @enderror"
                                      rows="3" required minlength="5" maxlength="500"
                                      placeholder="Expliquez pourquoi vous clôturez cette période...">{{ old('closure_reason') }}</textarea>
                            @error('closure_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-secondary rounded-3 w-100">
                            <i class="bi bi-lock-fill me-2"></i>Clôturer la période
                        </button>
                    </form>
                </div>
            </div>
            @endcan
            @endif

            {{-- Formulaire de réouverture --}}
            @if($financialPeriod->status === 'closed')
            @can('reopen', $financialPeriod)
            <div class="card detail-card mb-4" style="border-left:4px solid #198754!important;">
                <div class="card-body p-4">
                    <div class="section-title">Réouvrir cette période</div>
                    <p class="text-muted small mb-3">
                        La réouverture autorisera de nouveau les écritures dans cette plage de dates.
                        Cette action est tracée dans l'audit.
                    </p>
                    <form method="POST" action="{{ route('financial-periods.reopen', $financialPeriod) }}"
                          onsubmit="return confirm('Confirmer la réouverture de cette période ?')">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Raison de réouverture <span class="text-danger">*</span></label>
                            <textarea name="reopen_reason" class="form-control rounded-3 @error('reopen_reason') is-invalid @enderror"
                                      rows="3" required minlength="5" maxlength="500"
                                      placeholder="Expliquez pourquoi vous réouvrez cette période...">{{ old('reopen_reason') }}</textarea>
                            @error('reopen_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-success rounded-3 w-100">
                            <i class="bi bi-unlock-fill me-2"></i>Réouvrir la période
                        </button>
                    </form>
                </div>
            </div>
            @endcan
            @endif

            {{-- Card info audit --}}
            <div class="card detail-card" style="background:rgba(13,110,253,.04);border:1px solid rgba(13,110,253,.15)!important;">
                <div class="card-body p-4">
                    <div class="d-flex gap-2 align-items-start">
                        <i class="bi bi-shield-check text-primary fs-5 flex-shrink-0"></i>
                        <div>
                            <div class="fw-semibold small mb-1">Traçabilité & audit</div>
                            <p class="text-muted small mb-0">
                                Toutes les clôtures, réouvertures et overrides administrateurs sont
                                enregistrés dans le journal d'audit avec date, utilisateur et justification.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
