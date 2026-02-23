@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Journal d'audit</h2>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Recherche utilisateur, URL, modèle...">
        </div>
        <div class="col-md-3">
            <select name="event" class="form-select">
                <option value="">Tous évènements</option>
                @foreach($events as $event)
                    <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-secondary w-100">Filtrer</button>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Evènement</th>
                        <th>Ressource</th>
                        <th>Méthode</th>
                        <th>URL</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $log->user?->name ?? '-' }}</td>
                            <td><span class="badge bg-secondary">{{ $log->event }}</span></td>
                            <td>{{ class_basename($log->auditable_type) }}#{{ $log->auditable_id }}</td>
                            <td>{{ $log->method ?? '-' }}</td>
                            <td><small>{{ $log->url ?? '-' }}</small></td>
                            <td>{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">Aucune trace d'audit.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center">
            <div>{{ $logs->total() }} ligne(s)</div>
            <div>{{ $logs->withQueryString()->links() }}</div>
        </div>
    </div>
</div>
@endsection

