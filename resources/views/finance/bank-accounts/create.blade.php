@extends('layouts.app')
@section('content')
<div class="container-fluid"><h2 class="fw-bold mb-4">Nouveau compte</h2><div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" action="{{ route('bank-accounts.store') }}">@csrf @include('finance.bank-accounts._form')
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Enregistrer</button><a href="{{ route('bank-accounts.index') }}" class="btn btn-outline-secondary">Retour</a></div>
</form></div></div></div>
@endsection

