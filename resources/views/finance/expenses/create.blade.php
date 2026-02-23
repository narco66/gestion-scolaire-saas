@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Nouvelle depense</h2>
    <div class="d-flex gap-2">
      <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Depenses</a>
      <a href="{{ route('expense-categories.index') }}" class="btn btn-outline-secondary">Categories</a>
    </div>
  </div>
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  <div class="card border-0 shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('expenses.store') }}">
      @csrf
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Date *</label><input type="date" class="form-control" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d')) }}" required></div>
        <div class="col-md-4"><label class="form-label">Montant *</label><input type="number" step="0.01" min="0.01" class="form-control" name="amount" value="{{ old('amount') }}" required></div>
        <div class="col-md-4"><label class="form-label">Devise</label><input class="form-control" name="currency" value="{{ old('currency', 'XOF') }}"></div>
        <div class="col-md-6"><label class="form-label">Categorie</label><select name="expense_category_id" class="form-select"><option value="">-- Aucune --</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('expense_category_id') == $c->id)>{{ $c->code }} - {{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Fournisseur / beneficiaire</label><input class="form-control" name="vendor_name" value="{{ old('vendor_name') }}"></div>
        <div class="col-md-6"><label class="form-label">Caisse</label><select name="cashbox_id" class="form-select"><option value="">-- Aucune --</option>@foreach($cashboxes as $c)<option value="{{ $c->id }}" @selected(old('cashbox_id') == $c->id)>{{ $c->name }} ({{ $c->code }})</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Compte banque/mobile</label><select name="bank_account_id" class="form-select"><option value="">-- Aucun --</option>@foreach($bankAccounts as $b)<option value="{{ $b->id }}" @selected(old('bank_account_id') == $b->id)>{{ $b->bank_name }} - {{ $b->account_name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Mode de paiement</label><input class="form-control" name="payment_mode" value="{{ old('payment_mode') }}"></div>
        <div class="col-md-4"><label class="form-label">Reference</label><input class="form-control" name="reference" value="{{ old('reference') }}"></div>
        <div class="col-md-12"><label class="form-label">Description</label><textarea class="form-control" rows="3" name="description">{{ old('description') }}</textarea></div>
      </div>
      <div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Enregistrer la depense</button><a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Retour</a></div>
    </form>
  </div></div>
</div>
@endsection

