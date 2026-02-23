@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0">Classement des eleves</h2>
        <a href="{{ route('bulletins.index') }}" class="btn btn-outline-secondary">Retour bulletins</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="classe_id" class="form-select">
                <option value="">Toutes classes</option>
                @foreach($classes as $classe)
                    <option value="{{ $classe->id }}" @selected((string)request('classe_id')===(string)$classe->id)>{{ $classe->nom }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="academic_period_id" class="form-select">
                <option value="">Toutes periodes</option>
                @foreach($periods as $period)
                    <option value="{{ $period->id }}" @selected((string)request('academic_period_id')===(string)$period->id)>{{ $period->name }}</option>
                @endforeach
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
                        <th>Rang</th>
                        <th>Eleve</th>
                        <th>Classe</th>
                        <th>Periode</th>
                        <th>Moyenne</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($ranking as $line)
                    <tr>
                        <td><span class="badge bg-primary">{{ $line['rank'] }}</span></td>
                        <td>{{ $line['bulletin']->eleve?->nom }} {{ $line['bulletin']->eleve?->prenom }}</td>
                        <td>{{ $line['bulletin']->eleve?->classe?->nom ?? '-' }}</td>
                        <td>{{ $line['bulletin']->period?->name ?? $line['bulletin']->periode }}</td>
                        <td>{{ number_format((float)$line['bulletin']->moyenne, 2) }}/20</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Aucune donnee de classement.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
