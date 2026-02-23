@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-3">Modifier periode academique</h2>
    <form method="POST" action="{{ route('academic-periods.update', $academicPeriod) }}" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Annee scolaire</label>
                <select name="school_year_id" class="form-select" required>
                    @foreach($schoolYears as $year)
                        <option value="{{ $year->id }}" @selected(old('school_year_id', $academicPeriod->school_year_id) == $year->id)>{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Nom</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $academicPeriod->name) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Type</label>
                <select name="type" class="form-select" required>
                    <option value="trimester" @selected(old('type', $academicPeriod->type) === 'trimester')>Trimestre</option>
                    <option value="semester" @selected(old('type', $academicPeriod->type) === 'semester')>Semestre</option>
                    <option value="custom" @selected(old('type', $academicPeriod->type) === 'custom')>Personnalise</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Debut</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $academicPeriod->start_date?->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Fin</label>
                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $academicPeriod->end_date?->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="form-check">
                    <input type="checkbox" name="is_closed" value="1" class="form-check-input" id="is_closed" @checked(old('is_closed', $academicPeriod->is_closed))>
                    <label class="form-check-label" for="is_closed">Cloturee</label>
                </div>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('academic-periods.index') }}" class="btn btn-outline-secondary">Retour</a>
            <button class="btn btn-primary">Mettre a jour</button>
        </div>
    </form>
</div>
@endsection
