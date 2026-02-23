@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche utilisateur</h2>
        <a href="{{ route('utilisateurs.edit', $utilisateur) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Nom :</b> {{ $utilisateur->name }}</li>
                        <li class="list-group-item"><b>Email :</b> {{ $utilisateur->email }}</li>
                        <li class="list-group-item"><b>Rôle(s) :</b>
                            @foreach($utilisateur->roles as $role)
                                <span class="badge bg-primary">{{ ucfirst($role->name) }}</span>
                            @endforeach
                        </li>
                        <li class="list-group-item"><b>Statut :</b>
                            <span class="badge bg-{{ $utilisateur->actif ? 'success' : 'danger' }}">{{ $utilisateur->actif ? 'Actif' : 'Inactif' }}</span>
                        </li>
                        <li class="list-group-item"><b>MFA :</b>
                            @if($utilisateur->mfa_enabled)
                                <span class="badge bg-success">Activé</span>
                            @else
                                <span class="badge bg-secondary">Non activé</span>
                            @endif
                        </li>
                        <li class="list-group-item"><b>Créé le :</b> {{ $utilisateur->created_at->format('d/m/Y H:i') }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-5 d-flex align-items-center gap-3">
            <a href="{{ route('utilisateurs.roles', $utilisateur) }}" class="btn btn-outline-primary"><i class="bi bi-shield-lock"></i> Gérer les rôles</a>
            <form action="{{ route('utilisateurs.toggle', $utilisateur) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-{{ $utilisateur->actif ? 'danger' : 'success' }}">
                    <i class="bi bi-toggle-{{ $utilisateur->actif ? 'off' : 'on' }}"></i> {{ $utilisateur->actif ? 'Désactiver' : 'Activer' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
