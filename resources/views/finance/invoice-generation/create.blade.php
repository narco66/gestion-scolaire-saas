@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Generation de factures depuis les tarifs</h2>
            <div class="text-muted small">Batch par classe / annee / periode (anti-doublon par tarif-eleve-contexte)</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('fee-schedules.index') }}" class="btn btn-outline-secondary">Tarifs</a>
            <a href="{{ route('factures.index') }}" class="btn btn-outline-secondary">Factures</a>
        </div>
    </div>

    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    @if(session('generation_summary'))
        @php($sum = session('generation_summary'))
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><strong>Derniere execution</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-2"><div class="small text-muted">Classe</div><div class="fw-semibold">{{ $sum['classe_nom'] ?? '-' }}</div></div>
                    <div class="col-md-2"><div class="small text-muted">Eleves</div><div class="fw-semibold">{{ $sum['students_count'] ?? 0 }}</div></div>
                    <div class="col-md-2"><div class="small text-muted">Tarifs</div><div class="fw-semibold">{{ $sum['schedules_count'] ?? 0 }}</div></div>
                    <div class="col-md-2"><div class="small text-muted">Factures creees</div><div class="fw-semibold text-success">{{ $sum['invoices_created'] ?? 0 }}</div></div>
                    <div class="col-md-2"><div class="small text-muted">Lignes creees</div><div class="fw-semibold">{{ $sum['items_created'] ?? 0 }}</div></div>
                    <div class="col-md-2"><div class="small text-muted">Doublons ignores</div><div class="fw-semibold text-warning">{{ $sum['duplicate_items_skipped'] ?? 0 }}</div></div>
                </div>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('finance.invoices.generate.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Classe *</label>
                        <select name="classe_id" class="form-select" required>
                            <option value="">Selectionner...</option>
                            @foreach($classes as $classe)
                                <option value="{{ $classe->id }}" @selected((int) old('classe_id') === (int) $classe->id)>{{ $classe->nom }} ({{ $classe->niveau }})</option>
                            @endforeach
                        </select>
                        @error('classe_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Annee scolaire *</label>
                        <select name="school_year_id" class="form-select" required>
                            <option value="">Selectionner...</option>
                            @foreach($schoolYears as $year)
                                <option value="{{ $year->id }}" @selected((int) old('school_year_id') === (int) $year->id)>{{ $year->name }}</option>
                            @endforeach
                        </select>
                        @error('school_year_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Periode academique (optionnel)</label>
                        <select name="academic_period_id" class="form-select">
                            <option value="">Aucune / tarifs generaux uniquement</option>
                            @foreach($academicPeriods as $period)
                                <option value="{{ $period->id }}" @selected((int) old('academic_period_id') === (int) $period->id)>{{ $period->name }}</option>
                            @endforeach
                        </select>
                        @error('academic_period_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Date emission *</label>
                        <input type="date" name="date_emission" class="form-control" value="{{ old('date_emission', now()->format('Y-m-d')) }}" required>
                        @error('date_emission')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Echeance</label>
                        <input type="date" name="echeance" class="form-control" value="{{ old('echeance') }}">
                        @error('echeance')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Prefixe description</label>
                        <input type="text" name="description_prefix" class="form-control" value="{{ old('description_prefix', 'Facturation automatique') }}">
                        @error('description_prefix')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="only_active_schedules" id="only_active_schedules" value="1" @checked(old('only_active_schedules', true))>
                            <label class="form-check-label" for="only_active_schedules">Tarifs actifs</label>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info mt-3 mb-0">
                    Relancer la meme generation ne recree pas les memes lignes (anti-doublon par eleve + tarif + contexte annee/periode).
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Generer les factures</button>
                    <a href="{{ route('finance.classes') }}" class="btn btn-outline-secondary">Retour dashboard finance</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

