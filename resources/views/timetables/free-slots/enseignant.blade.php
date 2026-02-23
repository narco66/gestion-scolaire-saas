@extends('layouts.app')

@section('content')
    @php
        $filterSlot = '
            <label class="form-label fw-semibold">Enseignant</label>
            <select name="enseignant_id" class="form-select" onchange="this.form.submit()">
                <option value="">-- Selectionner --</option>'.
                collect($teachers)->map(fn($t) => '<option value="'.$t->id.'" '.(((int)request('enseignant_id') === (int)$t->id || (!request('enseignant_id') && $selectedTeacher && (int)$selectedTeacher->id === (int)$t->id)) ? 'selected' : '').'>'.e(trim($t->nom.' '.$t->prenom)).'</option>')->implode('').
            '</select>';
        $entityLabel = $selectedTeacher ? 'Enseignant: '.trim($selectedTeacher->nom.' '.$selectedTeacher->prenom) : 'Aucun enseignant selectionne';
    @endphp
    @include('timetables.free-slots._list')
@endsection

