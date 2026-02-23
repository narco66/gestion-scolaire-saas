@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Modifier remplacement</h2>
        <a href="{{ route('timetable-replacements.index', ['timetable_id' => $timetableReplacement->timetable_id]) }}" class="btn btn-outline-secondary">Retour</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('timetable-replacements.update', $timetableReplacement) }}" class="card border-0 shadow-sm p-4">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Planning (filtre)</label>
                <select name="timetable_filter" class="form-select" onchange="window.location='{{ route('timetable-replacements.edit', $timetableReplacement) }}?timetable_id='+this.value">
                    <option value="">-- Tous --</option>
                    @foreach($timetables as $tt)
                        <option value="{{ $tt->id }}" @selected((string)request('timetable_id', $timetableReplacement->timetable_id)===(string)$tt->id)>{{ $tt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Seance source *</label>
                <select name="timetable_entry_id" class="form-select" required>
                    <option value="">-- Selectionner une seance --</option>
                    @foreach($entries as $e)
                        <option value="{{ $e->id }}" @selected((string)old('timetable_entry_id', $timetableReplacement->timetable_entry_id)===(string)$e->id)>
                            [{{ $e->timetable?->name ?? 'Planning' }}] {{ [1=>'Lun',2=>'Mar',3=>'Mer',4=>'Jeu',5=>'Ven',6=>'Sam',7=>'Dim'][$e->day_of_week] ?? $e->day_of_week }}
                            {{ substr($e->start_time,0,5) }}-{{ substr($e->end_time,0,5) }}
                            | {{ $e->classe?->nom ?? '-' }}
                            | {{ $e->matiere?->nom ?? $e->subject_label ?? '-' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Date remplacement *</label>
                <input type="date" name="replacement_date" value="{{ old('replacement_date', optional($timetableReplacement->replacement_date)->toDateString()) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Statut</label>
                <select name="status" class="form-select">
                    <option value="planned" @selected(old('status', $timetableReplacement->status)==='planned')>Planned</option>
                    <option value="confirmed" @selected(old('status', $timetableReplacement->status)==='confirmed')>Confirmed</option>
                    <option value="cancelled" @selected(old('status', $timetableReplacement->status)==='cancelled')>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Debut</label>
                <input type="time" name="start_time" value="{{ old('start_time', $timetableReplacement->start_time ? substr($timetableReplacement->start_time,0,5) : null) }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Fin</label>
                <input type="time" name="end_time" value="{{ old('end_time', $timetableReplacement->end_time ? substr($timetableReplacement->end_time,0,5) : null) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Enseignant remplacant</label>
                <select name="replacement_enseignant_id" class="form-select">
                    <option value="">-- Conserver source --</option>
                    @foreach($teachers as $t)<option value="{{ $t->id }}" @selected((string)old('replacement_enseignant_id', $timetableReplacement->replacement_enseignant_id)===(string)$t->id)>{{ trim($t->nom.' '.$t->prenom) }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Salle de remplacement</label>
                <select name="replacement_salle_id" class="form-select">
                    <option value="">-- Conserver source --</option>
                    @foreach($rooms as $r)<option value="{{ $r->id }}" @selected((string)old('replacement_salle_id', $timetableReplacement->replacement_salle_id)===(string)$r->id)>{{ $r->nom }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Matiere de remplacement</label>
                <select name="replacement_matiere_id" class="form-select">
                    <option value="">-- Conserver source --</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}" @selected((string)old('replacement_matiere_id', $timetableReplacement->replacement_matiere_id)===(string)$s->id)>{{ $s->nom }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Motif</label>
                <input type="text" name="reason" value="{{ old('reason', $timetableReplacement->reason) }}" class="form-control" maxlength="160">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Notes</label>
                <textarea name="notes" class="form-control" rows="3">{{ old('notes', $timetableReplacement->notes) }}</textarea>
            </div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-primary">Enregistrer les modifications</button></div>
    </form>
</div>
@endsection

