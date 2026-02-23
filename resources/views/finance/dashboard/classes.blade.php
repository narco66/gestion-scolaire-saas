@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Dashboard financier par classe</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('paiements.index') }}" class="btn btn-outline-secondary">Paiements</a>
            <a href="{{ route('recus.index') }}" class="btn btn-outline-secondary">Recus</a>
            <a href="{{ route('cash-movements.index') }}" class="btn btn-outline-secondary">Mouvements</a>
            <a href="{{ route('payment-reminders.index') }}" class="btn btn-outline-secondary">Relances</a>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Depenses</a>
            <a href="{{ route('finance.invoices.generate.create') }}" class="btn btn-primary">Generer factures</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="text-muted small">Total attendu</div>
                <div class="fs-5 fw-bold">{{ number_format((float) $summaries->sum('expected_amount'), 0, ',', ' ') }} CFA</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="text-muted small">Total impute</div>
                <div class="fs-5 fw-bold text-success">{{ number_format((float) $summaries->sum('paid_allocated_amount'), 0, ',', ' ') }} CFA</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="text-muted small">Reste</div>
                <div class="fs-5 fw-bold text-danger">{{ number_format((float) $summaries->sum('remaining_amount'), 0, ',', ' ') }} CFA</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="text-muted small">Credits eleves</div>
                <div class="fs-5 fw-bold text-info">{{ number_format((float) $summaries->sum('credit_amount'), 0, ',', ' ') }} CFA</div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Classe</th>
                        <th>Eleves</th>
                        <th>Attendu</th>
                        <th>Paye (impute)</th>
                        <th>Reste</th>
                        <th>Credit</th>
                        <th>Recouvrement</th>
                        <th>Statuts</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($summaries as $row)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $row['classe']->nom }}</div>
                            <small class="text-muted">{{ $row['classe']->niveau }}</small>
                        </td>
                        <td>{{ $row['eleves_count'] }}</td>
                        <td>{{ number_format($row['expected_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-success">{{ number_format($row['paid_allocated_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-danger">{{ number_format($row['remaining_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-info">{{ number_format($row['credit_amount'], 0, ',', ' ') }} CFA</td>
                        <td>{{ number_format($row['recovery_rate'], 2, ',', ' ') }} %</td>
                        <td class="small">
                            <span class="badge bg-success">Regle: {{ $row['status_counts']['en_regle'] }}</span>
                            <span class="badge bg-warning text-dark">Partiel: {{ $row['status_counts']['partiel'] }}</span>
                            <span class="badge bg-danger">Impaye: {{ $row['status_counts']['impaye'] }}</span>
                            <span class="badge bg-info text-dark">Credit: {{ $row['status_counts']['en_credit'] }}</span>
                        </td>
                        <td>
                            <a href="{{ route('finance.classes.show', $row['classe']) }}" class="btn btn-sm btn-outline-primary">Details</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Aucune classe.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
