@extends('layouts.app')

@section('content')
    @php
        $filterSlot = '
            <label class="form-label fw-semibold">Classe</label>
            <select name="classe_id" class="form-select" onchange="this.form.submit()">
                <option value="">-- Selectionner --</option>'.
                collect($classes)->map(fn($c) => '<option value="'.$c->id.'" '.(((int)request('classe_id') === (int)$c->id || (!request('classe_id') && $selectedClasse && (int)$selectedClasse->id === (int)$c->id)) ? 'selected' : '').'>'.e($c->nom).'</option>')->implode('').
            '</select>';
        $entityLabel = $selectedClasse ? 'Classe: '.$selectedClasse->nom : 'Aucune classe selectionnee';
    @endphp
    @include('timetables.daily._timeline')
@endsection

