@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Relances impayes</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('finance.classes') }}" class="btn btn-outline-secondary">Dashboard finance</a>
            <a href="{{ route('cash-movements.index') }}" class="btn btn-outline-secondary">Mouvements</a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="classe_id" class="form-select">
                <option value="">Toutes les classes</option>
                @foreach($classes as $classe)
                    <option value="{{ $classe->id }}" @selected((int) $classeId === (int) $classe->id)>{{ $classe->nom }} ({{ $classe->niveau }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary">Filtrer</button>
            <a href="{{ route('payment-reminders.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><strong>Eleves en impaye / partiel</strong></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Classe</th>
                        <th>Eleve</th>
                        <th>Attendu</th>
                        <th>Paye</th>
                        <th>Reste</th>
                        <th>Factures ouvertes</th>
                        <th>Derniere relance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($overdues as $row)
                    <tr>
                        <td>{{ $row['classe_nom'] ?? '-' }}</td>
                        <td>
                            <div class="fw-semibold">{{ $row['nom'] }} {{ $row['prenom'] }}</div>
                            <small class="text-muted">{{ $row['matricule'] }}</small>
                        </td>
                        <td>{{ number_format($row['expected_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-success">{{ number_format($row['paid_allocated_amount'], 0, ',', ' ') }} CFA</td>
                        <td class="text-danger fw-semibold">{{ number_format($row['remaining_amount'], 0, ',', ' ') }} CFA</td>
                        <td>{{ $row['overdue_invoices_count'] }}</td>
                        <td>{{ $row['last_reminded_at'] ? \Carbon\Carbon::parse($row['last_reminded_at'])->format('d/m/Y H:i') : '-' }}</td>
                        <td class="d-flex gap-1">
                            <a href="{{ route('payment-reminders.show', $row['eleve_id']) }}" class="btn btn-sm btn-outline-primary">Relancer</a>
                            <a href="{{ route('finance.eleves.show', $row['eleve_id']) }}" class="btn btn-sm btn-outline-secondary">Situation</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Aucun impaye.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><strong>Historique des relances</strong></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Eleve</th>
                        <th>Canal</th>
                        <th>Destinataire</th>
                        <th>Statut</th>
                        <th>Facture</th>
                        <th>Operateur</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($history as $item)
                    <tr>
                        <td>{{ optional($item->sent_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $item->eleve?->nom }} {{ $item->eleve?->prenom }}</td>
                        <td>{{ $item->channel }}</td>
                        <td>{{ $item->recipient ?? '-' }}</td>
                        <td>{{ $item->status }}</td>
                        <td>{{ $item->facture?->numero ?? '-' }}</td>
                        <td>{{ $item->sentBy?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">Aucune relance.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $history->withQueryString()->links() }}</div>
    </div>
</div>
@endsection

