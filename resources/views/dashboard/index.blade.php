@extends('layouts.app')

@push('styles')
<style>
:root { --dash-radius:14px; --dash-shadow:0 4px 24px rgba(35,46,71,.09); --dash-shadow-hover:0 12px 40px rgba(35,46,71,.16); }
.kpi-card { background:#fff; border-radius:var(--dash-radius); padding:1.4rem 1.5rem; box-shadow:var(--dash-shadow); border:1px solid #eaedf3; transition:all .3s ease; position:relative; overflow:hidden; }
.kpi-card:hover { box-shadow:var(--dash-shadow-hover); transform:translateY(-3px); }
.kpi-card::after { content:''; position:absolute; top:0; right:0; width:80px; height:80px; border-radius:0 var(--dash-radius) 0 80px; opacity:.06; }
.kpi-card.blue::after{background:#0d6efd;} .kpi-card.green::after{background:#198754;} .kpi-card.orange::after{background:#fd7e14;} .kpi-card.red::after{background:#dc3545;} .kpi-card.purple::after{background:#6f42c1;} .kpi-card.teal::after{background:#20c997;} .kpi-card.cyan::after{background:#0dcaf0;} .kpi-card.indigo::after{background:#6610f2;} .kpi-card.yellow::after{background:#ffc107;} .kpi-card.dark::after{background:#232E47;} .kpi-card.pink::after{background:#d63384;}
.kpi-icon { width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.35rem; margin-bottom:.8rem; }
.kpi-value { font-size:1.75rem; font-weight:800; color:#232E47; line-height:1; margin-bottom:.2rem; }
.kpi-label { font-size:.8rem; color:#6c757d; font-weight:500; }
.kpi-trend { font-size:.75rem; margin-top:.4rem; }
.section-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1.25rem; padding-bottom:.75rem; border-bottom:2px solid #f0f2f7; }
.section-header h6 { font-weight:700; color:#232E47; margin:0; font-size:.82rem; text-transform:uppercase; letter-spacing:1px; }
.section-tag { font-size:.7rem; background:#e8f0fe; color:#0d6efd; padding:.2rem .6rem; border-radius:50px; font-weight:600; }
.chart-card { background:#fff; border-radius:var(--dash-radius); padding:1.5rem; box-shadow:var(--dash-shadow); border:1px solid #eaedf3; height:100%; }
.chart-card .card-title { font-size:.92rem; font-weight:700; color:#232E47; }
.chart-card .card-subtitle { font-size:.78rem; color:#6c757d; }
.module-card { background:#fff; border-radius:12px; padding:1.1rem 1rem; border:1px solid #eaedf3; display:flex; align-items:center; gap:.9rem; text-decoration:none; transition:all .25s; box-shadow:0 1px 8px rgba(35,46,71,.06); }
.module-card:hover { box-shadow:var(--dash-shadow-hover); transform:translateY(-2px); border-color:#c7d7f5; text-decoration:none; }
.module-icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
.module-title { font-size:.88rem; font-weight:700; color:#232E47; margin:0; line-height:1.2; }
.module-desc { font-size:.75rem; color:#6c757d; margin:.1rem 0 0; line-height:1.3; }
.activity-item { display:flex; align-items:flex-start; gap:.8rem; padding:.75rem 0; border-bottom:1px solid #f5f6fa; }
.activity-item:last-child { border-bottom:0; }
.activity-dot { width:34px; height:34px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.9rem; flex-shrink:0; }
.activity-text { font-size:.85rem; color:#232E47; font-weight:500; }
.activity-time { font-size:.75rem; color:#adb5bd; }
.alert-dash { border-radius:12px; border:0; padding:.9rem 1.2rem; display:flex; align-items:center; gap:.8rem; font-size:.88rem; font-weight:500; }
.sub-section-label { font-size:.72rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:#6c757d; margin-bottom:.6rem; margin-top:1rem; }
@keyframes fadeSlideUp { from{opacity:0;transform:translateY(18px);}to{opacity:1;transform:translateY(0);} }
.kpi-card { animation:fadeSlideUp .5s ease both; }
</style>
@endpush

@section('content')
<div class="container-fluid">

    {{-- PAGE HEADER --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="fw-bold mb-0" style="font-size:1.6rem;color:#232E47;">
                <i class="bi bi-speedometer2 me-2 text-primary"></i>Tableau de bord
            </h1>
            <small class="text-muted">{{ now()->translatedFormat('l d F Y') }} &mdash; Bienvenue, {{ Auth::user()->name ?? 'Utilisateur' }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('dashboard.analytics') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-graph-up-arrow me-1"></i>Analytique
            </a>
            <a href="{{ route('eleves.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i>Nouvelle action
            </a>
        </div>
    </div>

    {{-- ALERTES --}}
    @if(($facturesImpayees ?? 0) > 0 || ($absencesDuJour ?? 0) > 0)
    <div class="row g-3 mb-4">
        @if(($facturesImpayees ?? 0) > 0)
        <div class="col-md-6">
            <div class="alert-dash" style="background:#fff5f5;color:#842029;">
                <div style="width:36px;height:36px;border-radius:10px;background:#f8d7da;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-exclamation-triangle-fill" style="color:#dc3545;"></i></div>
                <div><strong>{{ $facturesImpayees }} facture(s) impayée(s)</strong><br><span style="font-size:.8rem;font-weight:400;">Pensez à envoyer des relances.</span></div>
                <a href="{{ route('factures.index', ['statut' => 'impayee']) }}" class="btn btn-sm btn-outline-danger ms-auto">Voir</a>
            </div>
        </div>
        @endif
        @if(($absencesDuJour ?? 0) > 0)
        <div class="col-md-6">
            <div class="alert-dash" style="background:#fffbf0;color:#664d03;">
                <div style="width:36px;height:36px;border-radius:10px;background:#fff3cd;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-calendar-x-fill" style="color:#ffc107;"></i></div>
                <div><strong>{{ $absencesDuJour }} absence(s) aujourd'hui</strong><br><span style="font-size:.8rem;font-weight:400;">À vérifier et traiter.</span></div>
                <a href="{{ route('absences.index') }}" class="btn btn-sm btn-outline-warning ms-auto">Voir</a>
            </div>
        </div>
        @endif
    </div>
    @endif

    {{-- KPIs SCOLARITÉ --}}
    <div class="section-header">
        <h6><i class="bi bi-mortarboard me-2"></i>Scolarité</h6>
        <span class="section-tag">Académique</span>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="kpi-card blue" style="animation-delay:.05s">
            <div class="kpi-icon" style="background:#e8f0fe;"><i class="bi bi-people-fill" style="color:#0d6efd;"></i></div>
            <div class="kpi-value">{{ number_format($eleves_count ?? 0) }}</div>
            <div class="kpi-label">Élèves inscrits</div>
            <div class="kpi-trend"><a href="{{ route('eleves.index') }}" class="text-muted text-decoration-none small">Gérer →</a></div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card green" style="animation-delay:.1s">
            <div class="kpi-icon" style="background:#e9f7ef;"><i class="bi bi-person-badge-fill" style="color:#198754;"></i></div>
            <div class="kpi-value">{{ number_format($enseignants_count ?? 0) }}</div>
            <div class="kpi-label">Enseignants</div>
            <div class="kpi-trend"><a href="{{ route('enseignants.index') }}" class="text-muted text-decoration-none small">Gérer →</a></div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card purple" style="animation-delay:.15s">
            <div class="kpi-icon" style="background:#f3e8ff;"><i class="bi bi-journal-fill" style="color:#6f42c1;"></i></div>
            <div class="kpi-value">{{ number_format($classes_count ?? 0) }}</div>
            <div class="kpi-label">Classes</div>
            <div class="kpi-trend"><a href="{{ route('classes.index') }}" class="text-muted text-decoration-none small">Gérer →</a></div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card {{ ($absencesDuJour ?? 0) > 0 ? 'red' : 'teal' }}" style="animation-delay:.2s">
            <div class="kpi-icon" style="background:{{ ($absencesDuJour ?? 0) > 0 ? '#fde8e8' : '#e6faf5' }};"><i class="bi bi-calendar-x-fill" style="color:{{ ($absencesDuJour ?? 0) > 0 ? '#dc3545' : '#20c997' }};"></i></div>
            <div class="kpi-value">{{ number_format($absencesDuJour ?? 0) }}</div>
            <div class="kpi-label">Absences aujourd'hui</div>
            <div class="kpi-trend"><a href="{{ route('absences.index') }}" class="text-muted text-decoration-none small">Voir →</a></div>
        </div></div>
    </div>

    {{-- KPIs FINANCE --}}
    <div class="section-header">
        <h6><i class="bi bi-cash-stack me-2"></i>Finance</h6>
        <span class="section-tag">Ce mois</span>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="kpi-card green" style="animation-delay:.05s">
            <div class="kpi-icon" style="background:#e9f7ef;"><i class="bi bi-cash-coin" style="color:#198754;"></i></div>
            <div class="kpi-value" style="font-size:1.3rem;">{{ number_format($paiements_mois ?? 0, 0, ',', ' ') }}</div>
            <div class="kpi-label">Encaissements du mois (CFA)</div>
            <div class="kpi-trend text-success small"><i class="bi bi-graph-up-arrow"></i> Mensuel</div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card {{ ($facturesImpayees ?? 0) > 0 ? 'red' : 'green' }}" style="animation-delay:.1s">
            <div class="kpi-icon" style="background:{{ ($facturesImpayees ?? 0) > 0 ? '#fde8e8' : '#e9f7ef' }};"><i class="bi bi-file-earmark-excel-fill" style="color:{{ ($facturesImpayees ?? 0) > 0 ? '#dc3545' : '#198754' }};"></i></div>
            <div class="kpi-value">{{ number_format($facturesImpayees ?? 0) }}</div>
            <div class="kpi-label">Factures impayées</div>
            <div class="kpi-trend"><a href="{{ route('factures.index', ['statut'=>'impayee']) }}" class="text-muted text-decoration-none small">Voir →</a></div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card blue" style="animation-delay:.15s">
            <div class="kpi-icon" style="background:#e8f0fe;"><i class="bi bi-graph-up-arrow" style="color:#0d6efd;"></i></div>
            <div class="kpi-value" style="font-size:1.15rem;">{{ number_format($totalEncaisseAnnee ?? 0, 0, ',', ' ') }}</div>
            <div class="kpi-label">Total encaissé {{ date('Y') }} (CFA)</div>
            <div class="kpi-trend text-primary small"><i class="bi bi-calendar3"></i> Annuel</div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card orange" style="animation-delay:.2s">
            <div class="kpi-icon" style="background:#fff4e8;"><i class="bi bi-wallet2" style="color:#fd7e14;"></i></div>
            <div class="kpi-value" style="font-size:1.3rem;">{{ number_format($depensesMois ?? 0, 0, ',', ' ') }}</div>
            <div class="kpi-label">Dépenses du mois (CFA)</div>
            <div class="kpi-trend"><a href="{{ route('expenses.index') }}" class="text-muted text-decoration-none small">Voir →</a></div>
        </div></div>
    </div>

    {{-- KPIs PÉDAGOGIE + RECOUVREMENT --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="kpi-card indigo" style="animation-delay:.05s">
            <div class="kpi-icon" style="background:#ede8fe;"><i class="bi bi-file-earmark-medical-fill" style="color:#6610f2;"></i></div>
            <div class="kpi-value">{{ number_format($bulletinsGeneres ?? 0) }}</div>
            <div class="kpi-label">Bulletins générés {{ date('Y') }}</div>
            <div class="kpi-trend"><a href="{{ route('bulletins.index') }}" class="text-muted text-decoration-none small">Gérer →</a></div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card cyan" style="animation-delay:.1s">
            <div class="kpi-icon" style="background:#e8f9fc;"><i class="bi bi-trophy-fill" style="color:#0dcaf0;"></i></div>
            <div class="kpi-value">{{ $moyenneGenerale ?? '—' }}<span style="font-size:1rem;">/20</span></div>
            <div class="kpi-label">Moyenne générale</div>
            <div class="kpi-trend"><a href="{{ route('evaluations.index') }}" class="text-muted text-decoration-none small">Évaluations →</a></div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card dark" style="animation-delay:.15s">
            <div class="kpi-icon" style="background:#e8eaf0;"><i class="bi bi-file-earmark-person-fill" style="color:#232E47;"></i></div>
            <div class="kpi-value">{{ number_format($bulletinsPayrolls ?? 0) }}</div>
            <div class="kpi-label">Bulletins de paie {{ date('Y') }}</div>
            <div class="kpi-trend"><a href="{{ route('payrolls.index') }}" class="text-muted text-decoration-none small">Gérer →</a></div>
        </div></div>
        <div class="col-6 col-md-3"><div class="kpi-card {{ ($tauxRecouvrement ?? 0) >= 80 ? 'green' : 'orange' }}" style="animation-delay:.2s">
            <div class="kpi-icon" style="background:{{ ($tauxRecouvrement ?? 0) >= 80 ? '#e9f7ef' : '#fff4e8' }};"><i class="bi bi-percent" style="color:{{ ($tauxRecouvrement ?? 0) >= 80 ? '#198754' : '#fd7e14' }};"></i></div>
            <div class="kpi-value">{{ $tauxRecouvrement ?? 0 }}%</div>
            <div class="kpi-label">Taux de recouvrement</div>
            <div class="kpi-trend">
                @if(($tauxRecouvrement ?? 0) >= 80) <span class="text-success small"><i class="bi bi-check-circle"></i> Bon</span>
                @else <span class="text-warning small"><i class="bi bi-exclamation-circle"></i> À améliorer</span>
                @endif
            </div>
        </div></div>
    </div>

    {{-- GRAPHIQUES --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="chart-card mb-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="card-title">Évolution des encaissements</div>
                        <div class="card-subtitle">Paiements validés par mois — {{ date('Y') }}</div>
                    </div>
                    <span class="badge text-bg-success bg-opacity-10" style="font-size:.75rem;">CFA</span>
                </div>
                <canvas id="paiementsChart" style="height:210px;max-height:210px;"></canvas>
            </div>
            <div class="chart-card">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="card-title">Inscriptions &amp; Absences</div>
                        <div class="card-subtitle">Évolution mensuelle — {{ date('Y') }}</div>
                    </div>
                </div>
                <canvas id="insAbsChart" style="height:190px;max-height:190px;"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="chart-card mb-4">
                <div class="card-title mb-3">Recouvrement factures</div>
                <div class="d-flex justify-content-center">
                    <div style="position:relative;width:150px;height:150px;">
                        <canvas id="recouvrementChart"></canvas>
                        <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                            <div style="font-size:1.4rem;font-weight:800;color:#232E47;">{{ $tauxRecouvrement ?? 0 }}%</div>
                            <div style="font-size:.7rem;color:#6c757d;">payées</div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-center gap-3 mt-2">
                    <span class="small"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#198754;margin-right:4px;"></span>Payées</span>
                    <span class="small"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#f0f2f7;margin-right:4px;"></span>Impayées</span>
                </div>
            </div>
            <div class="chart-card">
                <div class="card-title mb-2">Activité récente</div>
                @forelse($recentPaiements ?? [] as $p)
                <div class="activity-item">
                    <div class="activity-dot" style="background:#e9f7ef;"><i class="bi bi-cash" style="color:#198754;font-size:.85rem;"></i></div>
                    <div>
                        <div class="activity-text">{{ number_format($p->montant ?? 0, 0, ',', ' ') }} CFA</div>
                        <div class="activity-time">{{ $p->facture?->eleve?->nom ?? 'Élève' }} &bull; {{ optional($p->created_at)->diffForHumans() }}</div>
                    </div>
                </div>
                @empty
                @forelse($recentEleves ?? [] as $e)
                <div class="activity-item">
                    <div class="activity-dot" style="background:#e8f0fe;"><i class="bi bi-person-plus" style="color:#0d6efd;font-size:.85rem;"></i></div>
                    <div>
                        <div class="activity-text">{{ $e->nom }} {{ $e->prenom }}</div>
                        <div class="activity-time">Inscription &bull; {{ optional($e->created_at)->diffForHumans() }}</div>
                    </div>
                </div>
                @empty
                <p class="text-muted small text-center py-3 mb-0">Aucune activité récente.</p>
                @endforelse
                @endforelse
            </div>
        </div>
    </div>

    {{-- ACCÈS RAPIDE MODULES --}}
    <div class="section-header">
        <h6><i class="bi bi-grid-3x3-gap me-2"></i>Accès rapide aux modules</h6>
    </div>

    <p class="sub-section-label">SCOLARITÉ</p>
    <div class="row g-3 mb-2">
        @can('viewAny', \App\Models\PreEnrollment::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('pre-enrollments.index') }}" class="module-card"><div class="module-icon" style="background:#e8f4fd;"><i class="bi bi-person-check" style="color:#0dcaf0;"></i></div><div><p class="module-title">Pré-inscriptions</p><p class="module-desc">Dossiers candidats</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Eleve::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('eleves.index') }}" class="module-card"><div class="module-icon" style="background:#e8f0fe;"><i class="bi bi-people-fill" style="color:#0d6efd;"></i></div><div><p class="module-title">Élèves</p><p class="module-desc">{{ $eleves_count ?? 0 }} inscrits</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Famille::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('familles.index') }}" class="module-card"><div class="module-icon" style="background:#f3e8ff;"><i class="bi bi-people-fill" style="color:#6f42c1;"></i></div><div><p class="module-title">Familles</p><p class="module-desc">Tuteurs légaux</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Classe::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('classes.index') }}" class="module-card"><div class="module-icon" style="background:#e9f7ef;"><i class="bi bi-journal-fill" style="color:#198754;"></i></div><div><p class="module-title">Classes</p><p class="module-desc">{{ $classes_count ?? 0 }} classes</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Enseignant::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('enseignants.index') }}" class="module-card"><div class="module-icon" style="background:#fff3cd;"><i class="bi bi-person-badge-fill" style="color:#ffc107;"></i></div><div><p class="module-title">Enseignants</p><p class="module-desc">{{ $enseignants_count ?? 0 }} actifs</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Matiere::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('matieres.index') }}" class="module-card"><div class="module-icon" style="background:#e9f7ef;"><i class="bi bi-book-fill" style="color:#198754;"></i></div><div><p class="module-title">Matières</p><p class="module-desc">{{ $matieres_count ?? 0 }} matières</p></div></a></div>
        @endcan
    </div>

    <p class="sub-section-label">PÉDAGOGIE</p>
    <div class="row g-3 mb-2">
        @can('viewAny', \App\Models\Evaluation::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('evaluations.index') }}" class="module-card"><div class="module-icon" style="background:#fde8e8;"><i class="bi bi-pencil-square" style="color:#dc3545;"></i></div><div><p class="module-title">Évaluations</p><p class="module-desc">Notes & devoirs</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Bulletin::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('bulletins.index') }}" class="module-card"><div class="module-icon" style="background:#ede8fe;"><i class="bi bi-file-earmark-medical-fill" style="color:#6610f2;"></i></div><div><p class="module-title">Bulletins</p><p class="module-desc">{{ $bulletinsGeneres ?? 0 }} générés</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Absence::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('absences.index') }}" class="module-card"><div class="module-icon" style="background:#fff4e8;"><i class="bi bi-calendar-x-fill" style="color:#fd7e14;"></i></div><div><p class="module-title">Absences</p><p class="module-desc">{{ $absencesDuJour ?? 0 }} aujourd'hui</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\EmploiDuTemps::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('emplois-du-temps.index') }}" class="module-card"><div class="module-icon" style="background:#e8f4fd;"><i class="bi bi-calendar-week-fill" style="color:#0dcaf0;"></i></div><div><p class="module-title">Emploi du temps</p><p class="module-desc">Planning cours</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Salle::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('salles.index') }}" class="module-card"><div class="module-icon" style="background:#f0f0f0;"><i class="bi bi-house-door-fill" style="color:#495057;"></i></div><div><p class="module-title">Salles</p><p class="module-desc">Gestion espaces</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Programme::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('programmes.index') }}" class="module-card"><div class="module-icon" style="background:#f0f0f0;"><i class="bi bi-card-list" style="color:#495057;"></i></div><div><p class="module-title">Programmes</p><p class="module-desc">Curricula</p></div></a></div>
        @endcan
    </div>

    <p class="sub-section-label">FINANCE</p>
    <div class="row g-3 mb-2">
        @can('viewAny', \App\Models\Facture::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('factures.index') }}" class="module-card"><div class="module-icon" style="background:#fff3cd;"><i class="bi bi-file-earmark-text-fill" style="color:#ffc107;"></i></div><div><p class="module-title">Factures</p><p class="module-desc">{{ $facturesImpayees ?? 0 }} impayées</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Paiement::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('paiements.index') }}" class="module-card"><div class="module-icon" style="background:#e9f7ef;"><i class="bi bi-cash-stack" style="color:#198754;"></i></div><div><p class="module-title">Paiements</p><p class="module-desc">Encaissements</p></div></a></div>
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('recus.index') }}" class="module-card"><div class="module-icon" style="background:#e8f0fe;"><i class="bi bi-receipt" style="color:#0d6efd;"></i></div><div><p class="module-title">Reçus</p><p class="module-desc">PDF & vérification</p></div></a></div>
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('finance.classes') }}" class="module-card"><div class="module-icon" style="background:#fde8e8;"><i class="bi bi-bar-chart-fill" style="color:#dc3545;"></i></div><div><p class="module-title">Dashboard Finance</p><p class="module-desc">Recouvrement</p></div></a></div>
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('payment-reminders.index') }}" class="module-card"><div class="module-icon" style="background:#fff4e8;"><i class="bi bi-bell-fill" style="color:#fd7e14;"></i></div><div><p class="module-title">Relances</p><p class="module-desc">Impayés</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\FeeCategory::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('fee-categories.index') }}" class="module-card"><div class="module-icon" style="background:#f3e8ff;"><i class="bi bi-tags-fill" style="color:#6f42c1;"></i></div><div><p class="module-title">Catégories frais</p><p class="module-desc">Tarification</p></div></a></div>
        @endcan
    </div>

    <p class="sub-section-label">TRÉSORERIE, DÉPENSES & PAIE</p>
    <div class="row g-3 mb-2">
        @can('viewAny', \App\Models\CashMovement::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('cash-movements.index') }}" class="module-card"><div class="module-icon" style="background:#e8f4fd;"><i class="bi bi-arrow-left-right" style="color:#0dcaf0;"></i></div><div><p class="module-title">Mouvements</p><p class="module-desc">Journal caisse</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Cashbox::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('cashboxes.index') }}" class="module-card"><div class="module-icon" style="background:#e9f7ef;"><i class="bi bi-safe2" style="color:#198754;"></i></div><div><p class="module-title">Caisses</p><p class="module-desc">Multi-caisses</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\BankAccount::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('bank-accounts.index') }}" class="module-card"><div class="module-icon" style="background:#ede8fe;"><i class="bi bi-bank2" style="color:#6610f2;"></i></div><div><p class="module-title">Comptes bancaires</p><p class="module-desc">Relevés</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Expense::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('expenses.index') }}" class="module-card"><div class="module-icon" style="background:#fde8e8;"><i class="bi bi-wallet2" style="color:#dc3545;"></i></div><div><p class="module-title">Dépenses</p><p class="module-desc">Charges</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Payroll::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('payrolls.index') }}" class="module-card"><div class="module-icon" style="background:#fff4e8;"><i class="bi bi-file-earmark-person-fill" style="color:#fd7e14;"></i></div><div><p class="module-title">Bulletins paie</p><p class="module-desc">{{ $bulletinsPayrolls ?? 0 }} cette année</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\SalaryAdvance::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('salary-advances.index') }}" class="module-card"><div class="module-icon" style="background:#e9f7ef;"><i class="bi bi-cash-stack" style="color:#198754;"></i></div><div><p class="module-title">Avances salaires</p><p class="module-desc">Acomptes</p></div></a></div>
        @endcan
    </div>

    <p class="sub-section-label">COMMUNICATION & ADMINISTRATION</p>
    <div class="row g-3 mb-5">
        @can('viewAny', \App\Models\Message::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('messages.index') }}" class="module-card"><div class="module-icon" style="background:#e6faf5;"><i class="bi bi-chat-dots-fill" style="color:#20c997;"></i></div><div><p class="module-title">Messagerie</p><p class="module-desc">Messages internes</p></div></a></div>
        @endcan
        @can('viewAny', \App\Models\Notification::class)
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('notifications.index') }}" class="module-card"><div class="module-icon" style="background:#fff3cd;"><i class="bi bi-bell-fill" style="color:#ffc107;"></i></div><div><p class="module-title">Notifications</p><p class="module-desc">Alertes</p></div></a></div>
        @endcan
        @if(Auth::user()?->hasRole('admin'))
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('utilisateurs.index') }}" class="module-card"><div class="module-icon" style="background:#e8f0fe;"><i class="bi bi-person-gear" style="color:#0d6efd;"></i></div><div><p class="module-title">Utilisateurs</p><p class="module-desc">Gestion accès</p></div></a></div>
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('roles.index') }}" class="module-card"><div class="module-icon" style="background:#f0f0f0;"><i class="bi bi-shield-lock-fill" style="color:#495057;"></i></div><div><p class="module-title">Rôles</p><p class="module-desc">Permissions</p></div></a></div>
        @endif
        @if(Auth::user()?->hasAnyRole(['admin', 'direction']))
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('school-years.index') }}" class="module-card"><div class="module-icon" style="background:#e9f7ef;"><i class="bi bi-calendar3" style="color:#198754;"></i></div><div><p class="module-title">Années scolaires</p><p class="module-desc">Périodes</p></div></a></div>
        @endif
        @if(Auth::user()?->hasAnyRole(['admin', 'direction']) || Auth::user()?->can('audit-logs.view'))
        <div class="col-6 col-md-4 col-lg-2"><a href="{{ route('audit-logs.index') }}" class="module-card"><div class="module-icon" style="background:#fde8e8;"><i class="bi bi-shield-check" style="color:#dc3545;"></i></div><div><p class="module-title">Audit logs</p><p class="module-desc">Traçabilité</p></div></a></div>
        @endif
    </div>

    {{-- NOTIFICATIONS + ACTIONS RAPIDES --}}
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="chart-card">
                <div class="card-title mb-3"><i class="bi bi-bell me-2 text-warning"></i>Notifications récentes</div>
                @forelse($notifications ?? [] as $notif)
                <div class="activity-item">
                    <div class="activity-dot" style="background:#fff3cd;"><i class="bi bi-bell" style="color:#ffc107;font-size:.85rem;"></i></div>
                    <div style="flex:1;">
                        <div class="activity-text">{{ $notif->data['message'] ?? ($notif->message ?? 'Notification') }}</div>
                        <div class="activity-time">{{ optional($notif->created_at)->diffForHumans() }}</div>
                    </div>
                </div>
                @empty
                <div class="text-center py-4">
                    <i class="bi bi-bell-slash text-muted" style="font-size:2rem;"></i>
                    <p class="text-muted small mt-2 mb-0">Aucune notification récente.</p>
                </div>
                @endforelse
            </div>
        </div>
        <div class="col-lg-5">
            <div class="chart-card">
                <div class="card-title mb-3"><i class="bi bi-lightning-charge me-2 text-primary"></i>Actions rapides</div>
                <div class="d-grid gap-2">
                    @can('create', \App\Models\Eleve::class)
                    <a href="{{ route('eleves.create') }}" class="btn btn-outline-primary d-flex align-items-center gap-2">
                        <div style="width:28px;height:28px;border-radius:7px;background:#e8f0fe;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-person-plus" style="color:#0d6efd;font-size:.85rem;"></i></div> Nouvel élève
                    </a>
                    @endcan
                    @can('create', \App\Models\Facture::class)
                    <a href="{{ route('factures.create') }}" class="btn btn-outline-warning d-flex align-items-center gap-2">
                        <div style="width:28px;height:28px;border-radius:7px;background:#fff3cd;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-file-earmark-plus" style="color:#ffc107;font-size:.85rem;"></i></div> Nouvelle facture
                    </a>
                    @endcan
                    @can('create', \App\Models\Paiement::class)
                    <a href="{{ route('paiements.create') }}" class="btn btn-outline-success d-flex align-items-center gap-2">
                        <div style="width:28px;height:28px;border-radius:7px;background:#e9f7ef;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-cash" style="color:#198754;font-size:.85rem;"></i></div> Nouveau paiement
                    </a>
                    @endcan
                    @can('create', \App\Models\Message::class)
                    <a href="{{ route('messages.create') }}" class="btn btn-outline-info d-flex align-items-center gap-2">
                        <div style="width:28px;height:28px;border-radius:7px;background:#e8f4fd;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-envelope" style="color:#0dcaf0;font-size:.85rem;"></i></div> Nouveau message
                    </a>
                    @endcan
                    @can('viewAny', \App\Models\Expense::class)
                    <a href="{{ route('expenses.create') }}" class="btn btn-outline-danger d-flex align-items-center gap-2">
                        <div style="width:28px;height:28px;border-radius:7px;background:#fde8e8;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-wallet2" style="color:#dc3545;font-size:.85rem;"></i></div> Nouvelle dépense
                    </a>
                    @endcan
                    @can('viewAny', \App\Models\FeeSchedule::class)
                    <a href="{{ route('finance.invoices.generate.create') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                        <div style="width:28px;height:28px;border-radius:7px;background:#f0f0f0;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-file-earmark-plus" style="color:#495057;font-size:.85rem;"></i></div> Générer factures
                    </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const months = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];

    // Paiements par mois
    const paiementsRaw = @json($paiementsParMois ?? []);
    const paiementsData = months.map((_, i) => parseFloat(paiementsRaw[i+1] ?? 0));
    new Chart(document.getElementById('paiementsChart'), {
        type: 'line',
        data: {
            labels: months,
            datasets: [{ label: 'Encaissements', data: paiementsData, fill: true, tension: 0.4, borderColor: '#198754', borderWidth: 2.5, backgroundColor: 'rgba(25,135,84,.08)', pointBackgroundColor: '#198754', pointRadius: 4, pointHoverRadius: 6 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y.toLocaleString() + ' CFA' } } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() } } }
        }
    });

    // Inscriptions + Absences
    const insRaw = @json($inscriptionsParMois ?? []);
    const absRaw = @json($absencesParMois ?? []);
    const insData = months.map((_, i) => insRaw[i+1] ?? 0);
    const absData = months.map((_, i) => absRaw[i+1] ?? 0);
    new Chart(document.getElementById('insAbsChart'), {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                { label: 'Inscriptions', data: insData, backgroundColor: 'rgba(13,110,253,.75)', borderRadius: 5 },
                { label: 'Absences', data: absData, backgroundColor: 'rgba(253,126,20,.75)', borderRadius: 5 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, precision: 0 } }
        }
    });

    // Donut recouvrement
    const taux = {{ $tauxRecouvrement ?? 0 }};
    new Chart(document.getElementById('recouvrementChart'), {
        type: 'doughnut',
        data: { datasets: [{ data: [taux, 100 - taux], backgroundColor: ['#198754', '#f0f2f7'], borderWidth: 0 }] },
        options: { cutout: '78%', plugins: { legend: { display: false }, tooltip: { enabled: false } } }
    });
});
</script>
@endpush
