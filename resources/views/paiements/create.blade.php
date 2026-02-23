@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">{{ isset($paiement) ? 'Modifier le paiement' : 'Nouveau paiement' }}</h2>
        <a href="{{ route('paiements.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour a la liste</a>
    </div>
    <form method="POST" action="{{ isset($paiement) ? route('paiements.update', $paiement) : route('paiements.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        @if(isset($paiement)) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Facture *</label>
                <select name="facture_id" class="form-select" required>
                    <option value="">-- Selectionner --</option>
                    @foreach($factures as $facture)
                        <option value="{{ $facture->id }}" @if(old('facture_id', $paiement->facture_id ?? '') == $facture->id) selected @endif>{{ $facture->numero }} - {{ $facture->eleve?->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Date *</label>
                <input type="date" name="date_paiement" value="{{ old('date_paiement', $paiement->date_paiement ?? '') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Montant *</label>
                <input type="number" name="montant" value="{{ old('montant', $paiement->montant ?? '') }}" class="form-control" min="0" required>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Mode *</label>
                <select name="mode" class="form-select" required>
                    <option value="especes" @if(old('mode', $paiement->mode ?? 'especes')=='especes') selected @endif>Especes</option>
                    <option value="virement" @if(old('mode', $paiement->mode ?? '')=='virement') selected @endif>Virement</option>
                    <option value="cheque" @if(old('mode', $paiement->mode ?? '')=='cheque') selected @endif>Cheque</option>
                    <option value="mobile_money" @if(old('mode', $paiement->mode ?? '')=='mobile_money') selected @endif>Mobile Money</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Statut *</label>
                <select name="statut" class="form-select" required>
                    <option value="valide" @if(old('statut', $paiement->statut ?? 'valide')=='valide') selected @endif>Valide</option>
                    <option value="rejete" @if(old('statut', $paiement->statut ?? '')=='rejete') selected @endif>Rejete</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Caisse (si especes)</label>
                <select name="cashbox_id" class="form-select">
                    <option value="">-- Auto / aucune --</option>
                    @foreach(($cashboxes ?? collect()) as $cashbox)
                        <option value="{{ $cashbox->id }}" @selected(old('cashbox_id', $paiement->cashbox_id ?? '') == $cashbox->id)>
                            {{ $cashbox->name }} ({{ $cashbox->code }}){{ $cashbox->is_default ? ' [defaut]' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Compte banque/mobile (si non especes)</label>
                <select name="bank_account_id" class="form-select">
                    <option value="">-- Auto / aucun --</option>
                    @foreach(($bankAccounts ?? collect()) as $account)
                        <option value="{{ $account->id }}" @selected(old('bank_account_id', $paiement->bank_account_id ?? '') == $account->id)>
                            {{ $account->bank_name }} - {{ $account->account_name }} ({{ $account->code }}){{ $account->is_default ? ' [defaut]' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection
