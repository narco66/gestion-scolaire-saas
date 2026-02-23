@extends('layouts.app')
@section('content')
<div class="container-fluid"><h2 class="fw-bold mb-4">Generer un bulletin de paie</h2>
@if(session('error') && !str_contains(session('error'), 'Periode financiere'))
<div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
<div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('payrolls.store') }}">@csrf
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Enseignant</label><select name="enseignant_id" class="form-select" required>@foreach($enseignants as $e)<option value="{{ $e->id }}" @selected(old('enseignant_id')==$e->id)>{{ $e->nom }} {{ $e->prenom }}</option>@endforeach</select></div>
  <div class="col-md-4"><label class="form-label">Annee scolaire</label><select name="school_year_id" class="form-select"><option value="">-- Aucune --</option>@foreach($schoolYears as $y)<option value="{{ $y->id }}" @selected(old('school_year_id')==$y->id)>{{ $y->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><label class="form-label">Annee</label><input type="number" class="form-control" name="period_year" value="{{ old('period_year', now()->year) }}" required></div>
  <div class="col-md-2"><label class="form-label">Mois</label><input type="number" class="form-control" name="period_month" min="1" max="12" value="{{ old('period_month', now()->month) }}" required></div>
  <div class="col-md-3"><label class="form-label">Salaire base (optionnel)</label><input type="number" step="0.01" class="form-control" name="base_salary" value="{{ old('base_salary') }}"></div>
  <div class="col-md-3"><label class="form-label">Heures sup</label><input type="number" step="0.01" class="form-control" name="overtime_hours" value="{{ old('overtime_hours') }}"></div>
  <div class="col-md-3"><label class="form-label">Taux heure sup</label><input type="number" step="0.01" class="form-control" name="hourly_overtime_rate" value="{{ old('hourly_overtime_rate') }}"></div>
  <div class="col-md-3"><label class="form-label">Primes</label><input type="number" step="0.01" class="form-control" name="bonuses_amount" value="{{ old('bonuses_amount', 0) }}"></div>
  <div class="col-md-3"><label class="form-label">Retenues</label><input type="number" step="0.01" class="form-control" name="deductions_amount" value="{{ old('deductions_amount', 0) }}"></div>
  <div class="col-md-3"><label class="form-label">Deduction avances (optionnel)</label><input type="number" step="0.01" class="form-control" name="advances_deducted_amount" value="{{ old('advances_deducted_amount') }}"></div>
  <div class="col-md-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes">{{ old('notes') }}</textarea></div>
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
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Generer bulletin</button><a href="{{ route('payrolls.index') }}" class="btn btn-outline-secondary">Retour</a></div>
</form></div></div></div>
@endsection

