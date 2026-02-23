@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4">Authentification à deux facteurs (MFA)</h2>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @if(Auth::user()->mfa_enabled)
                <p class="text-success"><i class="bi bi-shield-lock"></i> La double authentification est activée.</p>
                <form method="POST" action="{{ route('profile.mfa.disable') }}">
                    @csrf
                    <button class="btn btn-outline-danger">Désactiver MFA</button>
                </form>
            @else
                <p>Vous pouvez renforcer la sécurité de votre compte avec l’authentification forte (QR code, application mobile, etc).</p>
                <form method="POST" action="{{ route('profile.mfa.enable') }}">
                    @csrf
                    <button class="btn btn-primary">Activer MFA</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
