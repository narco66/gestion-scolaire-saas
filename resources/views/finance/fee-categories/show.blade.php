@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">{{ $feeCategory->name }}</h2>
            <div class="text-muted">{{ $feeCategory->code }} | {{ str_replace('_', ' ', $feeCategory->kind) }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('fee-categories.index') }}" class="btn btn-outline-secondary">Retour</a>
            @can('update', $feeCategory)
                <a href="{{ route('fee-categories.edit', $feeCategory) }}" class="btn btn-warning">Modifier</a>
            @endcan
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>ID:</b> {{ $feeCategory->id }}</li>
                        <li class="list-group-item"><b>Code:</b> {{ $feeCategory->code }}</li>
                        <li class="list-group-item"><b>Nom:</b> {{ $feeCategory->name }}</li>
                        <li class="list-group-item"><b>Type:</b> {{ str_replace('_', ' ', $feeCategory->kind) }}</li>
                        <li class="list-group-item"><b>Active:</b> {{ $feeCategory->is_active ? 'Oui' : 'Non' }}</li>
                        <li class="list-group-item"><b>Description:</b> {{ $feeCategory->description ?: '-' }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <strong>Dernieres versions de tarifs</strong>
                    <a href="{{ route('fee-schedules.create', ['fee_category_id' => $feeCategory->id]) }}" class="btn btn-sm btn-primary">Nouveau tarif</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Version</th>
                                <th>Montant</th>
                                <th>Periode</th>
                                <th>Classe</th>
                                <th>Active</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($feeCategory->schedules as $schedule)
                                <tr>
                                    <td>v{{ $schedule->version }}</td>
                                    <td>{{ number_format((float) $schedule->amount, 0, ',', ' ') }} CFA</td>
                                    <td>{{ $schedule->academicPeriod?->name ?? ($schedule->schoolYear?->name ?? '-') }}</td>
                                    <td>{{ $schedule->classe?->nom ?? 'Toutes' }}</td>
                                    <td>{{ $schedule->is_active ? 'Oui' : 'Non' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Aucun tarif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

