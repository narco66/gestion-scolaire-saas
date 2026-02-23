@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Salles</h2>
        <a href="{{ route('salles.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nouvelle salle</a>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Capacité</th>
                        <th>Équipements</th>
                        <th>Disponibilité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salles as $salle)
                    <tr>
                        <td>{{ $salle->id }}</td>
                        <td>{{ $salle->nom }}</td>
                        <td>{{ $salle->capacite }} places</td>
                        <td>
                            @if($salle->equipements)
                                <span class="badge bg-info">{{ $salle->equipements }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $salle->est_disponible ? 'success' : 'danger' }}">{{ $salle->est_disponible ? 'Disponible' : 'Occupée' }}</span>
                        </td>
                        <td>
                            <a href="{{ route('salles.show', $salle) }}" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('salles.edit', $salle) }}" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteSalleModal{{ $salle->id }}"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <!-- Modal suppression -->
                    <div class="modal fade" id="deleteSalleModal{{ $salle->id }}" tabindex="-1" aria-labelledby="deleteSalleLabel{{ $salle->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="deleteSalleLabel{{ $salle->id }}">Suppression salle</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    Confirmez-vous la suppression de la salle <strong>{{ $salle->nom }}</strong> ?
                                </div>
                                <div class="modal-footer">
                                    <form action="{{ route('salles.destroy', $salle) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                        <button type="submit" class="btn btn-danger">Oui, supprimer</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">Aucune salle trouvée.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>{{ $salles->total() }} salle(s)</div>
                <div>{{ $salles->withQueryString()->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
