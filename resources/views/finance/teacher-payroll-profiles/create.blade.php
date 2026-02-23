@extends('layouts.app')
@section('content')
<div class="container-fluid"><h2 class="fw-bold mb-4">Nouveau profil de paie</h2><div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" action="{{ route('teacher-payroll-profiles.store') }}">@csrf
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Enseignant</label><select name="enseignant_id" class="form-select" required>@foreach($enseignants as $e)<option value="{{ $e->id }}">{{ $e->nom }} {{ $e->prenom }}</option>@endforeach</select></div>
  <div class="col-md-4"><label class="form-label">Salaire de base</label><input type="number" step="0.01" class="form-control" name="base_salary" required></div>
  <div class="col-md-4"><label class="form-label">Taux heure sup</label><input type="number" step="0.01" class="form-control" name="hourly_overtime_rate" value="0"></div>
  <div class="col-md-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes"></textarea></div>
  <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked id="pp_active"><label class="form-check-label" for="pp_active">Actif</label></div></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Enregistrer</button><a href="{{ route('teacher-payroll-profiles.index') }}" class="btn btn-outline-secondary">Retour</a></div></form>
</div></div></div>
@endsection

