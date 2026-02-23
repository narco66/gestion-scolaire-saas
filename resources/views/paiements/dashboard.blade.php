@extends('layouts.app')

@section('title', 'Dashboard Paiements')

@section('content')
<div class="container py-4">
    <h2 class="mb-4">Tableau de bord des paiements</h2>
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card shadow rounded-2xl p-3 text-center">
                <div class="fw-bold fs-5 mb-2">Total annuel</div>
                <div class="display-6 text-success">{{ number_format($totalAnnuel, 2, ',', ' ') }} FCFA</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow rounded-2xl p-3 text-center">
                <div class="fw-bold fs-5 mb-2">Paiements validés</div>
                <div class="display-6 text-primary">{{ number_format($totalValide, 2, ',', ' ') }} FCFA</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow rounded-2xl p-3 text-center">
                <div class="fw-bold fs-5 mb-2">Paiements rejetés</div>
                <div class="display-6 text-danger">{{ number_format($totalRejete, 2, ',', ' ') }} FCFA</div>
            </div>
        </div>
    </div>

    <div class="row gy-4">
        <div class="col-lg-8">
            <div class="card shadow rounded-2xl p-3">
                <div class="fw-bold mb-2">Evolution mensuelle des paiements ({{ date('Y') }})</div>
                <canvas id="paiementsMensuels"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow rounded-2xl p-3">
                <div class="fw-bold mb-2">Répartition par mode de paiement</div>
                <canvas id="paiementsParMode"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="mb-3">
    <a href="{{ route('paiements.export.excel') }}" class="btn btn-outline-success me-2">
        Export Excel
    </a>
    <a href="{{ route('paiements.export.pdf') }}" class="btn btn-outline-primary">
        Export PDF
    </a>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Graphique des paiements mensuels
    const ctxMensuels = document.getElementById('paiementsMensuels').getContext('2d');
    new Chart(ctxMensuels, {
        type: 'bar',
        data: {
            labels: ['Janv', 'Févr', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'],
            datasets: [{
                label: 'Montant (FCFA)',
                data: @json($statsMensuelles),
                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });

    // Graphique des paiements par mode
    const ctxParMode = document.getElementById('paiementsParMode').getContext('2d');
    new Chart(ctxParMode, {
        type: 'pie',
        data: {
            labels: {!! json_encode(array_keys($parMode->toArray())) !!},
            datasets: [{
                data: {!! json_encode(array_values($parMode->toArray())) !!},
                backgroundColor: [
                    'rgba(75,192,192,0.7)', 'rgba(255,205,86,0.7)',
                    'rgba(255,99,132,0.7)', 'rgba(201,203,207,0.7)'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });
</script>
@endsection
