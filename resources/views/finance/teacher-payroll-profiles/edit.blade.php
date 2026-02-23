@extends('layouts.app')
@section('content')
<div class="container-fluid"><h2 class="fw-bold mb-4">Modifier profil de paie</h2><div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" action="{{ route('teacher-payroll-profiles.update', $profile) }}">@csrf @method('PUT')
<div class="row g-3">
  <div class="col-md-4"><label class="form-label">Enseignant</label><input class="form-control" value="{{ $profile->enseignant?->nom }} {{ $profile->enseignant?->prenom }}" disabled></div>
  <div class="col-md-4"><label class="form-label">Salaire de base</label><input type="number" step="0.01" class="form-control" name="base_salary" value="{{ old('base_salary', $profile->base_salary) }}" required></div>
  <div class="col-md-4"><label class="form-label">Taux heure sup</label><input type="number" step="0.01" class="form-control" name="hourly_overtime_rate" value="{{ old('hourly_overtime_rate', $profile->hourly_overtime_rate) }}"></div>
  <div class="col-md-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes">{{ old('notes', $profile->notes) }}</textarea></div>
  <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $profile->is_active)) id="pp_active"><label class="form-check-label" for="pp_active">Actif</label></div></div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Mettre a jour</button><a href="{{ route('teacher-payroll-profiles.index') }}" class="btn btn-outline-secondary">Retour</a></div></form>
</div></div></div>
@endsection

