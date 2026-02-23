@extends('layouts.app')
@section('content')
<div class="container-fluid"><h2 class="fw-bold mb-4">Nouvelle avance sur salaire</h2>
@if(session('error') && !str_contains(session('error'), 'Periode financiere'))
<div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
<div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('salary-advances.store') }}">@csrf
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Enseignant</label><select name="enseignant_id" class="form-select" required>@foreach($enseignants as $e)<option value="{{ $e->id }}" @selected(old('enseignant_id')==$e->id)>{{ $e->nom }} {{ $e->prenom }}</option>@endforeach</select></div>
  <div class="col-md-4"><label class="form-label">Date</label><input type="date" name="advance_date" class="form-control" value="{{ old('advance_date', now()->format('Y-m-d')) }}" required></div>
  <div class="col-md-4"><label class="form-label">Montant</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required></div>
  <div class="col-md-6"><label class="form-label">Caisse</label><select name="cashbox_id" class="form-select"><option value="">-- Aucune --</option>@foreach($cashboxes as $c)<option value="{{ $c->id }}" @selected(old('cashbox_id')==$c->id)>{{ $c->name }} ({{ $c->code }})</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label">Compte</label><select name="bank_account_id" class="form-select"><option value="">-- Aucun --</option>@foreach($bankAccounts as $b)<option value="{{ $b->id }}" @selected(old('bank_account_id')==$b->id)>{{ $b->bank_name }} - {{ $b->account_name }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label">Reference</label><input name="reference" class="form-control" value="{{ old('reference') }}"></div>
  <div class="col-md-12"><label class="form-label">Description</label><textarea name="description" class="form-control">{{ old('description') }}</textarea></div>
</div>
@if(session('error') && str_contains(session('error'), 'Periode financiere'))
<div class="alert alert-warning rounded-3 border-0 shadow-sm mt-3">
    <div class="d-flex gap-2 align-items-start mb-2">
        <i class="bi bi-lock-fill text-warning fs-5 flex-shrink-0 mt-1"></i>
        <div>
            <strong>Période financière clôturée</strong>
            <p class="mb-1 small">{{ session('error') }}</p>
        </div>
    </div>
    <input type="hidden" name="override_closed_period" value="1">
    <label class="form-label fw-semibold small">Raison de l'override administrateur <span class="text-danger">*</span></label>
    <textarea name="override_reason" class="form-control form-control-sm" rows="2"
              placeholder="Motif justifiant l'écriture dans une période clôturée..." required>{{ old('override_reason') }}</textarea>
    <p class="text-muted small mt-1 mb-0"><i class="bi bi-info-circle me-1"></i>Action auditée et tracée dans les logs.</p>
</div>
@endif
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Enregistrer avance</button><a href="{{ route('salary-advances.index') }}" class="btn btn-outline-secondary">Retour</a></div>
</form></div></div></div>
@endsection

