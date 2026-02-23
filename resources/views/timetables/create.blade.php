@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Nouveau planning (V2)</h2>
        <a href="{{ route('timetables.index') }}" class="btn btn-outline-secondary">Retour</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('timetables.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nom *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', 'Planning principal') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Annee scolaire</label>
                <select name="school_year_id" class="form-select">
                    <option value="">--</option>
                    @foreach($schoolYears as $year)
                        <option value="{{ $year->id }}" @selected((string)old('school_year_id') === (string)$year->id)>
                            {{ $year->name }} @if($year->is_active) (active) @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Periode academique</label>
                <select name="academic_period_id" class="form-select">
                    <option value="">--</option>
                    @foreach($periods as $period)
                        <option value="{{ $period->id }}" @selected((string)old('academic_period_id') === (string)$period->id)>{{ $period->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Semaine</label>
                <select name="week_pattern" class="form-select">
                    @foreach(['standard' => 'Standard', 'A' => 'A', 'B' => 'B'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('week_pattern', 'standard') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Statut initial</label>
                <select name="status" class="form-select">
                    <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
                    <option value="published" @selected(old('status') === 'published')>Published</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Plages horaires standard</label>
                <select name="use_time_slots" class="form-select">
                    <option value="1" @selected(old('use_time_slots', '1') == '1')>Oui</option>
                    <option value="0" @selected(old('use_time_slots') == '0')>Non</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Notes</label>
                <textarea name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary">Creer le planning</button>
        </div>
    </form>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body">
            <h6 class="fw-semibold mb-3">Plages horaires standard detectees</h6>
            @if($timeSlots->isEmpty())
                <p class="text-muted mb-0">Aucune plage configuree. Elles seront auto-creees au premier planning.</p>
            @else
                <div class="d-flex flex-wrap gap-2">
                    @foreach($timeSlots as $slot)
                        <span class="badge text-bg-light border">{{ $slot->label }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
