@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Tarif versionne #{{ $feeSchedule->id }}</h2>
            <div class="text-muted">{{ $feeSchedule->feeCategory?->code }} - {{ $feeSchedule->feeCategory?->name }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('fee-schedules.index') }}" class="btn btn-outline-secondary">Retour</a>
            @can('update', $feeSchedule)
                <a href="{{ route('fee-schedules.edit', $feeSchedule) }}" class="btn btn-warning">Modifier</a>
            @endcan
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><b>Categorie:</b><br>{{ $feeSchedule->feeCategory?->name }}</div>
                <div class="col-md-4"><b>Type:</b><br>{{ $feeSchedule->feeCategory?->kind ?? '-' }}</div>
                <div class="col-md-4"><b>Montant:</b><br>{{ number_format((float) $feeSchedule->amount, 0, ',', ' ') }} CFA</div>
                <div class="col-md-4"><b>Frequence:</b><br>{{ $feeSchedule->billing_frequency }}</div>
                <div class="col-md-4"><b>Version:</b><br>v{{ $feeSchedule->version }}</div>
                <div class="col-md-4"><b>Active:</b><br>{{ $feeSchedule->is_active ? 'Oui' : 'Non' }}</div>
                <div class="col-md-4"><b>Annee scolaire:</b><br>{{ $feeSchedule->schoolYear?->name ?? 'Toutes' }}</div>
                <div class="col-md-4"><b>Periode:</b><br>{{ $feeSchedule->academicPeriod?->name ?? 'Toutes' }}</div>
                <div class="col-md-4"><b>Classe:</b><br>{{ $feeSchedule->classe?->nom ?? 'Toutes' }}</div>
                <div class="col-md-4"><b>Effet du:</b><br>{{ optional($feeSchedule->effective_from)->format('d/m/Y') }}</div>
                <div class="col-md-4"><b>Au:</b><br>{{ optional($feeSchedule->effective_to)->format('d/m/Y') ?? 'Non defini' }}</div>
                <div class="col-md-4"><b>Cree par:</b><br>{{ $feeSchedule->creator?->name ?? '-' }}</div>
            </div>
        </div>
    </div>
</div>
@endsection

