@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Utilisateurs</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('utilisateurs.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nouvel utilisateur</a>
        </div>
    </div>
    <form method="GET" class="mb-3 row g-2">
        <div class="col-md-3">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Recherche nom, email...">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">Tous roles</option>
                @foreach(($roles ?? collect()) as $role)
                    <option value="{{ $role->name }}" @if(request('role') == $role->name) selected @endif>{{ ucfirst($role->name) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="statut" class="form-select">
                <option value="">Tous statuts</option>
                <option value="actif" @if(($statutFilter ?? request('statut'))==='actif') selected @endif>Actif</option>
                <option value="inactif" @if(($statutFilter ?? request('statut'))==='inactif') selected @endif>Inactif</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-secondary w-100"><i class="bi bi-search"></i> Filtrer</button>
        </div>
    </form>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Statut</th>
                        <th>MFA</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($utilisateurs as $user)
                    <tr>
                        <td>{{ $user->id }}</td>
                        <td>{{ $user->nom }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <span class="badge bg-primary">{{ ucfirst($user->role ?? 'n/a') }}</span>
                        </td>
                        <td>
                            <span class="badge bg-{{ ($user->statut ?? 'inactif') === 'actif' ? 'success' : 'danger' }}">{{ ($user->statut ?? 'inactif') === 'actif' ? 'Actif' : 'Inactif' }}</span>
                        </td>
                        <td>
                            @if(!empty($user->mfa_secret))
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Non</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('utilisateurs.show', $user) }}" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('utilisateurs.edit', $user) }}" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('utilisateurs.toggle', $user) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-{{ ($user->statut ?? 'inactif') === 'actif' ? 'danger' : 'success' }}">
                                    <i class="bi bi-toggle-{{ ($user->statut ?? 'inactif') === 'actif' ? 'off' : 'on' }}"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">Aucun utilisateur trouve.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>{{ $utilisateurs->total() }} utilisateur(s)</div>
                <div>{{ $utilisateurs->withQueryString()->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
