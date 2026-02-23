@extends('layouts.app')

@section('content')
    @php
        $filterSlot = '
            <label class="form-label fw-semibold">Salle</label>
            <select name="salle_id" class="form-select" onchange="this.form.submit()">
                <option value="">-- Selectionner --</option>'.
                collect($rooms)->map(fn($r) => '<option value="'.$r->id.'" '.(((int)request('salle_id') === (int)$r->id || (!request('salle_id') && $selectedSalle && (int)$selectedSalle->id === (int)$r->id)) ? 'selected' : '').'>'.e($r->nom).'</option>')->implode('').
            '</select>';
        $entityLabel = $selectedSalle ? 'Salle: '.$selectedSalle->nom : 'Aucune salle selectionnee';
    @endphp
    @include('timetables.free-slots._list')
@endsection

