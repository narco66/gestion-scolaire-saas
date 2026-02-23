@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Emplois du temps</h2>
        <a href="{{ route('emplois-du-temps.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nouveau créneau</a>
    </div>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div id="calendar"></div>
        </div>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Classe</th>
                        <th>Jour</th>
                        <th>Heure début</th>
                        <th>Heure fin</th>
                        <th>Matière</th>
                        <th>Enseignant</th>
                        <th>Salle</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($emplois as $emploi)
                    <tr>
                        <td>{{ $emploi->id }}</td>
                        <td>{{ $emploi->classe?->nom }}</td>
                        <td>{{ $emploi->jour }}</td>
                        <td>{{ $emploi->heure_debut }}</td>
                        <td>{{ $emploi->heure_fin }}</td>
                        <td>{{ $emploi->matiere }}</td>
                        <td>{{ $emploi->enseignant?->nom }}</td>
                        <td>{{ $emploi->salle?->nom }}</td>
                        <td>
                            <a href="{{ route('emplois-du-temps.show', $emploi) }}" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('emplois-du-temps.edit', $emploi) }}" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteEmploiModal{{ $emploi->id }}"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <!-- Modal suppression similaire -->
                    @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted">Aucun emploi du temps trouvé.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- Intégration du calendrier JS (FullCalendar ou similaire) -->
@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    if(calendarEl) {
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            locale: 'fr',
            height: 400,
            events: {!! $eventsJson ?? '[]' !!}
        });
        calendar.render();
    }
});
</script>
@endsection
@endsection
