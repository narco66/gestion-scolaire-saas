@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0">Preinscriptions</h2>
        <a href="{{ route('pre-enrollments.create') }}" class="btn btn-primary">Nouvelle preinscription</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nom eleve / responsable">
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Tous statuts</option>
                <option value="pending" @selected(request('status')==='pending')>En attente</option>
                <option value="approved" @selected(request('status')==='approved')>Approuvee</option>
                <option value="rejected" @selected(request('status')==='rejected')>Rejetee</option>
                <option value="enrolled" @selected(request('status')==='enrolled')>Inscrite</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-secondary w-100">Filtrer</button>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Eleve</th>
                        <th>Responsable</th>
                        <th>Classe souhaitee</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($preEnrollments as $item)
                    <tr>
                        <td>{{ $item->student_last_name }} {{ $item->student_first_name }}</td>
                        <td>{{ $item->guardian_name }}</td>
                        <td>{{ $item->desiredClass?->nom ?? '-' }}</td>
                        <td>{{ $item->status }}</td>
                        <td class="d-flex gap-1">
                            <a href="{{ route('pre-enrollments.edit', $item) }}" class="btn btn-sm btn-outline-warning">Editer</a>
                            @if($item->status === 'pending')
                                <form method="POST" action="{{ route('pre-enrollments.approve', $item) }}">@csrf <button class="btn btn-sm btn-outline-success">Approuver</button></form>
                                <form method="POST" action="{{ route('pre-enrollments.reject', $item) }}">@csrf <button class="btn btn-sm btn-outline-danger">Rejeter</button></form>
                            @endif
                            @if($item->status === 'approved')
                                <form method="POST" action="{{ route('pre-enrollments.enroll', $item) }}">@csrf <button class="btn btn-sm btn-success">Inscrire</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Aucune preinscription.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $preEnrollments->withQueryString()->links() }}</div>
    </div>
</div>
@endsection
