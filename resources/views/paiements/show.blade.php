@extends('layouts.app')
@section('content')
<div class="container-fluid">
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche paiement</h2>
        <div class="d-flex gap-2">
            @if($paiement->receipt)
                <a href="{{ route('recus.show', $paiement->receipt) }}" class="btn btn-outline-info"><i class="bi bi-receipt"></i> Voir recu</a>
                <a href="{{ route('recus.imprimer', $paiement->receipt) }}" target="_blank" class="btn btn-danger"><i class="bi bi-file-earmark-pdf"></i> Recu PDF</a>
            @endif
            @if(!$paiement->cancelled_at)
                <a href="{{ route('paiements.edit', $paiement) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
            @endif
        </div>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Facture :</b> {{ $paiement->facture?->numero }}</li>
                        <li class="list-group-item"><b>Eleve :</b> {{ $paiement->facture?->eleve?->nom }} {{ $paiement->facture?->eleve?->prenom }}</li>
                        <li class="list-group-item"><b>Date :</b> {{ \Carbon\Carbon::parse($paiement->date_paiement)->format('d/m/Y') }}</li>
                        <li class="list-group-item"><b>Montant :</b> <span class="badge bg-info">{{ number_format($paiement->montant, 0, ',', ' ') }} CFA</span></li>
                        <li class="list-group-item"><b>Mode :</b> {{ $paiement->mode }}</li>
                        <li class="list-group-item"><b>Statut :</b> {{ $paiement->cancelled_at ? 'Annule' : ucfirst($paiement->statut) }}</li>
                        <li class="list-group-item"><b>Reference :</b> {{ $paiement->transaction_reference ?? '-' }}</li>
                        <li class="list-group-item"><b>Payeur :</b> {{ $paiement->payer_name ?? '-' }}</li>
                        <li class="list-group-item"><b>Recu :</b> {{ $paiement->receipt?->receipt_number ?? 'Non genere' }}</li>
                        @if($paiement->cancelled_at)
                            <li class="list-group-item"><b>Annule le :</b> {{ optional($paiement->cancelled_at)->format('d/m/Y H:i') }}</li>
                            <li class="list-group-item"><b>Annule par :</b> {{ $paiement->cancelledBy?->name ?? '-' }}</li>
                            <li class="list-group-item"><b>Motif :</b> {{ $paiement->cancellation_reason ?? '-' }}</li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="mb-3">Imputation & credit</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Montant impute :</b> {{ number_format((float) ($paiement->allocations?->sum('amount') ?? 0), 0, ',', ' ') }} CFA</li>
                        <li class="list-group-item"><b>Credit genere :</b> {{ number_format((float) (($paiement->creditEntries?->where('direction', 'credit')->sum('amount')) ?? 0), 0, ',', ' ') }} CFA</li>
                    </ul>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ligne</th>
                                    <th>Categorie</th>
                                    <th>Montant</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($paiement->allocations ?? [] as $allocation)
                                <tr>
                                    <td>{{ $allocation->invoiceItem?->label ?? ('Facture '.$allocation->facture_id) }}</td>
                                    <td>{{ $allocation->invoiceItem?->feeCategory?->name ?? '-' }}</td>
                                    <td>{{ number_format((float) $allocation->amount, 0, ',', ' ') }} CFA</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-muted text-center">Aucune imputation detaillee</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @can('cancel', $paiement)
        @if(!$paiement->cancelled_at && ($paiement->reversals?->count() ?? 0) === 0)
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white"><strong>Annulation par ecriture inverse</strong></div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    Cette operation n'efface pas le paiement. Elle cree une ecriture inverse, annule le recu et restaure les soldes.
                </p>
                <form method="POST" action="{{ route('paiements.cancel', $paiement) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Motif d'annulation</label>
                        <textarea name="cancellation_reason" class="form-control" rows="3" required minlength="5">{{ old('cancellation_reason') }}</textarea>
                        @error('cancellation_reason')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Confirmer l\\'annulation de ce paiement par ecriture inverse ?')">
                        <i class="bi bi-arrow-counterclockwise"></i> Annuler le paiement
                    </button>
                </form>
            </div>
        </div>
        @endif
    @endcan
</div>
@endsection
