@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Tarifs versionnes</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('finance.invoices.generate.create') }}" class="btn btn-outline-primary">Generer factures</a>
            @can('create', App\Models\FeeSchedule::class)
                <a href="{{ route('fee-schedules.create') }}" class="btn btn-primary">Nouveau tarif</a>
            @endcan
        </div>
    </div>

    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="fee_category_id" class="form-select">
                <option value="">Toutes categories</option>
                @foreach($feeCategories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === (int) $category->id)>{{ $category->code }} - {{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <select name="school_year_id" class="form-select">
                <option value="">Toutes annees</option>
                @foreach($schoolYears as $year)
                    <option value="{{ $year->id }}" @selected($schoolYearId === (int) $year->id)>{{ $year->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a href="{{ route('fee-schedules.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Categorie</th>
                        <th>Scope</th>
                        <th>Frequence</th>
                        <th>Montant</th>
                        <th>Version</th>
                        <th>Periode effet</th>
                        <th>Active</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($feeSchedules as $feeSchedule)
                        <tr>
                            <td>{{ $feeSchedule->id }}</td>
                            <td>{{ $feeSchedule->feeCategory?->code }} - {{ $feeSchedule->feeCategory?->name }}</td>
                            <td>
                                <div>{{ $feeSchedule->classe?->nom ?? 'Toutes classes' }}</div>
                                <small class="text-muted">{{ $feeSchedule->academicPeriod?->name ?? ($feeSchedule->schoolYear?->name ?? 'Toutes periodes') }}</small>
                            </td>
                            <td>{{ $feeSchedule->billing_frequency }}</td>
                            <td>{{ number_format((float) $feeSchedule->amount, 0, ',', ' ') }} CFA</td>
                            <td>v{{ $feeSchedule->version }}</td>
                            <td>{{ optional($feeSchedule->effective_from)->format('d/m/Y') }} - {{ optional($feeSchedule->effective_to)->format('d/m/Y') ?? '...' }}</td>
                            <td>{{ $feeSchedule->is_active ? 'Oui' : 'Non' }}</td>
                            <td class="d-flex gap-1">
                                <a href="{{ route('fee-schedules.show', $feeSchedule) }}" class="btn btn-sm btn-outline-info">Voir</a>
                                @can('update', $feeSchedule)
                                    <a href="{{ route('fee-schedules.edit', $feeSchedule) }}" class="btn btn-sm btn-outline-warning">Modifier</a>
                                @endcan
                                @can('delete', $feeSchedule)
                                    <form method="POST" action="{{ route('fee-schedules.destroy', $feeSchedule) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Aucun tarif versionne.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <div>{{ $feeSchedules->total() }} tarif(s)</div>
            <div>{{ $feeSchedules->withQueryString()->links() }}</div>
        </div>
    </div>
</div>
@endsection
