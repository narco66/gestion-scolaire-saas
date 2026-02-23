@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Modifier exception calendaire</h2>
        <a href="{{ route('timetable-exceptions.index', ['timetable_id' => $timetableException->timetable_id]) }}" class="btn btn-outline-secondary">Retour</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('timetable-exceptions.update', $timetableException) }}" class="card border-0 shadow-sm p-4">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Planning (optionnel)</label>
                <select name="timetable_id" class="form-select">
                    <option value="">Global</option>
                    @foreach($timetables as $tt)
                        <option value="{{ $tt->id }}" @selected((string)old('timetable_id', $timetableException->timetable_id) === (string)$tt->id)>{{ $tt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Date *</label>
                <input type="date" name="exception_date" value="{{ old('exception_date', optional($timetableException->exception_date)->toDateString()) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Type *</label>
                <select name="type" class="form-select" required>
                    @foreach(['holiday'=>'Jour ferie','closure'=>'Fermeture','exam'=>'Examen','event'=>'Evenement','custom'=>'Autre'] as $v=>$l)
                        <option value="{{ $v }}" @selected(old('type', $timetableException->type)===$v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Libelle *</label>
                <input type="text" name="label" value="{{ old('label', $timetableException->label) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Portee *</label>
                <select name="scope" class="form-select" required>
                    @foreach(['all'=>'Tous','class'=>'Classe','teacher'=>'Enseignant','room'=>'Salle'] as $v=>$l)
                        <option value="{{ $v }}" @selected(old('scope', $timetableException->scope)===$v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Statut</label>
                <select name="status" class="form-select">
                    <option value="active" @selected(old('status', $timetableException->status)==='active')>Active</option>
                    <option value="cancelled" @selected(old('status', $timetableException->status)==='cancelled')>Annulee</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Classe</label>
                <select name="classe_id" class="form-select">
                    <option value="">--</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected((string)old('classe_id', $timetableException->classe_id)===(string)$c->id)>{{ $c->nom }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Enseignant</label>
                <select name="enseignant_id" class="form-select">
                    <option value="">--</option>
                    @foreach($teachers as $t)<option value="{{ $t->id }}" @selected((string)old('enseignant_id', $timetableException->enseignant_id)===(string)$t->id)>{{ trim($t->nom.' '.$t->prenom) }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Salle</label>
                <select name="salle_id" class="form-select">
                    <option value="">--</option>
                    @foreach($rooms as $r)<option value="{{ $r->id }}" @selected((string)old('salle_id', $timetableException->salle_id)===(string)$r->id)>{{ $r->nom }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Debut</label>
                <input type="time" name="start_time" value="{{ old('start_time', $timetableException->start_time ? substr($timetableException->start_time,0,5) : null) }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Fin</label>
                <input type="time" name="end_time" value="{{ old('end_time', $timetableException->end_time ? substr($timetableException->end_time,0,5) : null) }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Bloque la planification</label>
                <select name="blocks_scheduling" class="form-select">
                    <option value="1" @selected((string)old('blocks_scheduling', (int)$timetableException->blocks_scheduling)==='1')>Oui</option>
                    <option value="0" @selected((string)old('blocks_scheduling', (int)$timetableException->blocks_scheduling)==='0')>Non</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Notes</label>
                <textarea name="notes" rows="3" class="form-control">{{ old('notes', $timetableException->notes) }}</textarea>
            </div>
        </div>
        <div class="mt-4 text-end"><button class="btn btn-primary" type="submit">Enregistrer les modifications</button></div>
    </form>
</div>
@endsection

