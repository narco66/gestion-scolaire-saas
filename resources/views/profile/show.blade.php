@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4">Mon profil</h2>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Nom :</b> {{ Auth::user()->name }}</li>
                        <li class="list-group-item"><b>Email :</b> {{ Auth::user()->email }}</li>
                        <li class="list-group-item"><b>Rôles :</b>
                            @foreach(Auth::user()->roles as $role)
                                <span class="badge bg-primary">{{ ucfirst($role->name) }}</span>
                            @endforeach
                        </li>
                        <li class="list-group-item"><b>MFA :</b>
                            @if(Auth::user()->mfa_enabled)
                                <span class="badge bg-success">Activé</span>
                            @else
                                <span class="badge bg-secondary">Non activé</span>
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-5 d-flex flex-column gap-3">
            <a href="{{ route('profile.edit') }}" class="btn btn-outline-warning"><i class="bi bi-pencil"></i> Modifier mes informations</a>
            <a href="{{ route('profile.password') }}" class="btn btn-outline-primary"><i class="bi bi-lock"></i> Modifier mon mot de passe</a>
            <a href="{{ route('profile.mfa') }}" class="btn btn-outline-secondary"><i class="bi bi-shield-lock"></i> Gérer MFA</a>
        </div>
    </div>
</div>
@endsection
