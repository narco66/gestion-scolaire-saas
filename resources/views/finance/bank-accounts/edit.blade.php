@extends('layouts.app')
@section('content')
<div class="container-fluid"><h2 class="fw-bold mb-4">Modifier compte</h2><div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" action="{{ route('bank-accounts.update', $bankAccount) }}">@csrf @method('PUT') @include('finance.bank-accounts._form', ['bankAccount' => $bankAccount])
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Mettre a jour</button><a href="{{ route('bank-accounts.index') }}" class="btn btn-outline-secondary">Retour</a></div>
</form></div></div></div>
@endsection

