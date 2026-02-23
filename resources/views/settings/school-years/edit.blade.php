@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-3">Modifier annee scolaire</h2>
    <form method="POST" action="{{ route('school-years.update', $schoolYear) }}" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Nom</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $schoolYear->name) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date debut</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $schoolYear->start_date?->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date fin</label>
                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $schoolYear->end_date?->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="form-check">
                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" @checked(old('is_active', $schoolYear->is_active))>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('school-years.index') }}" class="btn btn-outline-secondary">Retour</a>
            <button class="btn btn-primary">Mettre a jour</button>
        </div>
    </form>
</div>
@endsection
