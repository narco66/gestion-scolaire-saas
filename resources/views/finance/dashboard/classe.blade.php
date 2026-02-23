@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Classe {{ $classe->nom }} - Situation financiere</h2>
            <div class="text-muted">{{ $classe->niveau }} | {{ $classe->annee_scolaire }}</div>
        </div>
        <a href="{{ route('finance.classes') }}" class="btn btn-outline-secondary">Retour dashboard classes</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Attendu</div><div class="fw-bold">{{ number_format($totals['expected_amount'], 0, ',', ' ') }} CFA</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Paye (impute)</div><div class="fw-bold text-success">{{ number_format($totals['paid_allocated_amount'], 0, ',', ' ') }} CFA</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Reste</div><div class="fw-bold text-danger">{{ number_format($totals['remaining_amount'], 0, ',', ' ') }} CFA</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Credits</div><div class="fw-bold text-info">{{ number_format($totals['credit_amount'], 0, ',', ' ') }} CFA</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Eleve</th>
                        <th>Attendu</th>
                        <th>Paye</th>
                        <th>Reste</th>
                        <th>Credit</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($students as $row)
                    @php($badge = match($row['status']) {'en_regle' => 'bg-success', 'partiel' => 'bg-warning text-dark', 'en_credit' => 'bg-info text-dark', default => 'bg-danger'})
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $row['eleve']->nom }} {{ $row['eleve']->prenom }}</div>
                            <small class="text-muted">{{ $row['eleve']->matricule }}</small>
                        </td>
                        <td>{{ number_format($row['expected_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-success">{{ number_format($row['paid_allocated_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-danger">{{ number_format($row['remaining_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-info">{{ number_format($row['credit_balance'], 0, ',', ' ') }} CFA</td>
                        <td><span class="badge {{ $badge }}">{{ str_replace('_', ' ', $row['status']) }}</span></td>
                        <td>
                            <a href="{{ route('finance.eleves.show', $row['eleve']) }}" class="btn btn-sm btn-outline-primary">Situation eleve</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Aucun eleve dans cette classe.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

