@extends('layouts.app')

@push('styles')
<style>
    .analytics-card { border: 0; box-shadow: 0 0.35rem 1rem rgba(35,46,71,.08); border-radius: 14px; }
    .analytics-card .card-header { background: #fff; border-bottom: 1px solid #eef1f5; font-weight: 600; }
    .kpi-compact .card-body { padding: .85rem .9rem; }
    .kpi-compact .kpi-label { font-size: .72rem; color: #6c757d; text-transform: uppercase; letter-spacing: .04em; margin-bottom: .15rem; }
    .kpi-compact .kpi-value { font-size: 1.35rem; font-weight: 700; line-height: 1.1; }
    .kpi-compact .kpi-icon {
        width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;
        font-size: .95rem; flex-shrink: 0;
    }
    .pill-stat {
        display: inline-flex; align-items: center; gap: .35rem;
        border-radius: 999px; padding: .35rem .6rem; font-size: .8rem;
        background: #f6f8fb; border: 1px solid #edf1f6; color: #495057;
    }
    .metric-ring canvas { max-width: 140px; max-height: 140px; }
    .top-table td, .top-table th { vertical-align: middle; }
    .rank-badge {
        width: 26px; height: 26px; border-radius: 999px; display: inline-flex;
        align-items: center; justify-content: center; font-size: .75rem; font-weight: 700;
        background: #eef2ff; color: #4f46e5;
    }
    .chart-wrap { position: relative; min-height: 280px; }
    .chart-wrap canvas { width: 100% !important; height: 260px !important; }
    .nav-pills.analytics-tabs .nav-link {
        border-radius: 10px; color: #495057; font-weight: 600; padding: .45rem .8rem;
    }
    .nav-pills.analytics-tabs .nav-link.active {
        background: #232E47; color: #fff;
    }
    .table thead th { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="mb-1 fw-bold"><i class="bi bi-bar-chart"></i> Analytique et Statistiques</h1>
            <div class="text-muted small">Vue synthese pedagogique et financiere (tenant courant)</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="pill-stat"><i class="bi bi-calendar3"></i> Annee {{ now()->year }}</span>
            <span class="pill-stat"><i class="bi bi-clock-history"></i> MAJ {{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-2 col-lg-3 col-md-4">
            <div class="card analytics-card kpi-compact h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <div class="kpi-label">Eleves</div>
                        <div class="kpi-value text-primary">{{ $totalEleves ?? 0 }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e9f2ff;color:#0d6efd;"><i class="bi bi-people"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-2 col-lg-3 col-md-4">
            <div class="card analytics-card kpi-compact h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <div class="kpi-label">Matieres</div>
                        <div class="kpi-value text-dark">{{ $totalMatieres ?? 0 }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#eef2f7;color:#344054;"><i class="bi bi-book"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-2 col-lg-3 col-md-4">
            <div class="card analytics-card kpi-compact h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <div class="kpi-label">Absences jour</div>
                        <div class="kpi-value text-danger">{{ $absencesDuJour ?? 0 }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#ffe9ec;color:#dc3545;"><i class="bi bi-calendar-x"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-2 col-lg-3 col-md-4">
            <div class="card analytics-card kpi-compact h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <div class="kpi-label">Factures impayees</div>
                        <div class="kpi-value text-warning">{{ $facturesImpayees ?? 0 }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#fff5e5;color:#fd7e14;"><i class="bi bi-file-earmark-x"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-2 col-lg-3 col-md-4">
            <div class="card analytics-card kpi-compact h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <div class="kpi-label">Bulletins generes</div>
                        <div class="kpi-value text-success">{{ $bulletinsGeneres ?? 0 }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e9f8ef;color:#198754;"><i class="bi bi-file-earmark-check"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-2 col-lg-3 col-md-4">
            <div class="card analytics-card kpi-compact h-100">
                <div class="card-body d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <div class="kpi-label">Moyenne generale</div>
                        <div class="kpi-value text-info">{{ $moyenneGenerale ?? '-' }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e8fbff;color:#0dcaf0;"><i class="bi bi-graph-up"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-5">
            <div class="card analytics-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Effectifs par niveau (agrege)</span>
                    <span class="badge text-bg-light">{{ isset($parNiveau) ? $parNiveau->count() : 0 }} niveau(x)</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Niveau</th>
                                    <th class="text-end">Eleves</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($parNiveau as $niveau)
                                <tr>
                                    <td>{{ $niveau->niveau_label ?? $niveau->nom }}</td>
                                    <td class="text-end fw-semibold">{{ $niveau->eleves_count }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-4">Aucune donnee de niveau.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <div class="row g-3 h-100">
                <div class="col-md-6">
                    <div class="card analytics-card h-100">
                        <div class="card-header">Taux d'absenteisme</div>
                        <div class="card-body d-flex flex-column align-items-center justify-content-center metric-ring">
                            <canvas id="absenteismeChart"></canvas>
                            <div class="mt-3 fw-bold text-danger">{{ number_format($tauxAbsenteisme ?? 0, 1) }}%</div>
                            <div class="text-muted small text-center">Base annuelle estimee (jours ouvres)</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card analytics-card h-100">
                        <div class="card-header">Paiement des factures</div>
                        <div class="card-body d-flex flex-column align-items-center justify-content-center metric-ring">
                            <canvas id="facturesChart"></canvas>
                            <div class="mt-3 fw-bold text-success">{{ number_format($tauxFacturesPayees ?? 0, 1) }}% payees</div>
                            <div class="text-muted small text-center">Part des factures payees sur le total</div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card analytics-card h-100">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span>Evolutions mensuelles</span>
                            <ul class="nav nav-pills analytics-tabs" id="analyticsTrendTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="tab-inscriptions" data-bs-toggle="pill" data-bs-target="#pane-inscriptions" type="button" role="tab">
                                        Inscriptions
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="tab-absences" data-bs-toggle="pill" data-bs-target="#pane-absences" type="button" role="tab">
                                        Absences
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="tab-paiements" data-bs-toggle="pill" data-bs-target="#pane-paiements" type="button" role="tab">
                                        Paiements
                                    </button>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="tab-content" id="analyticsTrendTabsContent">
                                <div class="tab-pane fade show active" id="pane-inscriptions" role="tabpanel">
                                    <div class="chart-wrap"><canvas id="inscriptionsChart"></canvas></div>
                                </div>
                                <div class="tab-pane fade" id="pane-absences" role="tabpanel">
                                    <div class="chart-wrap"><canvas id="absencesChart"></canvas></div>
                                </div>
                                <div class="tab-pane fade" id="pane-paiements" role="tabpanel">
                                    <div class="chart-wrap"><canvas id="paiementsChart"></canvas></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12">
            <div class="card analytics-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Top 5 eleves par moyenne</span>
                    <span class="text-muted small">Classement dynamique sur evaluations disponibles</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 top-table">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:72px;">Rang</th>
                                    <th>Nom et prenom</th>
                                    <th>Classe</th>
                                    <th class="text-end">Moyenne</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topEleves as $i => $item)
                                <tr>
                                    <td><span class="rank-badge">{{ $i + 1 }}</span></td>
                                    <td>{{ $item['eleve']->nom ?? '-' }} {{ $item['eleve']->prenom ?? '' }}</td>
                                    <td>{{ $item['eleve']->classe->nom ?? '-' }}</td>
                                    <td class="text-end fw-bold">{{ number_format((float) $item['moyenne'], 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Aucun eleve evalue disponible.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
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
    const monthLabels = ['Jan', 'Fev', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aout', 'Sep', 'Oct', 'Nov', 'Dec'];
    const buildMonthSeries = (src) => {
        const map = src || {};
        return Array.from({ length: 12 }, (_, i) => Number(map[i + 1] ?? map[String(i + 1)] ?? 0));
    };

    const inscriptionsData = buildMonthSeries(@json($inscriptionsParMois ?? []));
    const absencesData = buildMonthSeries(@json($absencesParMois ?? []));
    const paiementsData = buildMonthSeries(@json($paiementsParMois ?? []));

    const commonBarOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } };

    const inscriptionsChart = new Chart(document.getElementById('inscriptionsChart'), {
        type: 'bar',
        data: {
            labels: monthLabels,
            datasets: [{ label: 'Inscriptions', data: inscriptionsData, backgroundColor: '#0d6efd88', borderRadius: 6 }]
        },
        options: commonBarOptions
    });

    const absencesChart = new Chart(document.getElementById('absencesChart'), {
        type: 'bar',
        data: {
            labels: monthLabels,
            datasets: [{ label: 'Absences', data: absencesData, backgroundColor: '#fd7e1488', borderRadius: 6 }]
        },
        options: commonBarOptions
    });

    const paiementsChart = new Chart(document.getElementById('paiementsChart'), {
        type: 'line',
        data: {
            labels: monthLabels,
            datasets: [{
                label: 'Paiements (XAF)',
                data: paiementsData,
                fill: true,
                tension: 0.3,
                borderColor: '#198754',
                backgroundColor: 'rgba(25,135,84,0.09)',
                pointBackgroundColor: '#198754',
                pointRadius: 3,
                pointHoverRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ' ' + Number(ctx.parsed.y || 0).toLocaleString() + ' XAF' } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: val => Number(val).toLocaleString() + ' XAF' }
                }
            }
        }
    });

    new Chart(document.getElementById('absenteismeChart'), {
        type: 'doughnut',
        data: {
            labels: ['Absent', 'Present'],
            datasets: [{
                data: [{{ $tauxAbsenteisme ?? 0 }}, {{ max(0, 100 - ($tauxAbsenteisme ?? 0)) }}],
                backgroundColor: ['#dc3545', '#d3e4fd']
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, cutout: '72%' }
    });

    new Chart(document.getElementById('facturesChart'), {
        type: 'doughnut',
        data: {
            labels: ['Payees', 'Impayees'],
            datasets: [{
                data: [{{ $tauxFacturesPayees ?? 0 }}, {{ max(0, 100 - ($tauxFacturesPayees ?? 0)) }}],
                backgroundColor: ['#198754', '#fd7e14']
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, cutout: '72%' }
    });

    document.querySelectorAll('#analyticsTrendTabs button[data-bs-toggle="pill"]').forEach(function(tabBtn) {
        tabBtn.addEventListener('shown.bs.tab', function() {
            inscriptionsChart.resize();
            absencesChart.resize();
            paiementsChart.resize();
        });
    });
});
</script>
@endpush

